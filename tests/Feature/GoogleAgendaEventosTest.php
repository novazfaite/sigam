<?php

namespace Tests\Feature;

use App\Support\GoogleAgendaEventos;
use App\Support\SubscricoesAgenda;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class GoogleAgendaEventosTest extends TestCase
{
    private const AGENDA = 'https://siga.example.test/api/agenda/consulta';
    private const GOOGLE = 'https://www.googleapis.com/calendar/v3/calendars';
    private const ID = 'secundario@group.calendar.google.com';
    private const PESSOA = 'pessoa@example.test';
    private const NENHUMA = ['criados' => 0, 'actualizados' => 0, 'removidos' => 0];
    private array $origem = [];
    private array $calendario = [];
    private array $google = [];
    private array $escritas = [];
    private ?string $id = null;
    private int $consultas = 0;
    private int $paginas = 0;
    private ?string $falha = null;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null, 'cache.default' => 'array',
            'app.key' => 'base64:'.base64_encode(str_repeat('x', 32)),
            'services.agenda.url' => 'https://siga.example.test/api', 'services.agenda.token' => 'token-siga-ficticio',
            'services.agenda.fuso' => 'Africa/Maputo',
        ]);
        $this->travelTo(Carbon::parse('2026-12-20 12:00:00', 'Africa/Maputo'));
        Schema::create('events', function ($t) {
            $t->id();
            $t->string('title');
            $t->dateTime('start');
            $t->dateTime('end')->nullable();
            $t->boolean('allDay')->nullable();
        });
        $this->origem = [
            ['id' => 'agenda-01', 'title' => 'Álgebra', 'tipo' => 'Aula', 'start' => '2026-12-22T11:00:00+02:00',
                'end' => '2026-12-22T12:30:00+02:00', 'sala' => 'S1', 'turma' => 'T-A', 'description' => 'reserva-privada'],
            ['id' => 'agenda-02', 'title' => 'Exame especial', 'tipo' => 'Exame', 'allDay' => true,
                'start' => '2026-12-23', 'end' => '2026-12-25'],
        ];
        Http::preventStrayRequests();
        Http::fake([
            self::AGENDA => function (Request $r) {
                $this->assertTrue($r->hasHeader('Authorization', 'Bearer token-siga-ficticio'));
                $this->assertSame(self::PESSOA, $r['email']);
                $this->assertSame('professor', $r['perfil']);
                $this->assertFalse($r['incluir_indicadores']);
                $this->consultas++;
                if ($this->falha === 'origem' && $this->consultas % 2 === 0) {
                    return Http::response(['status' => false], 503);
                }

                return Http::response(['status' => true, 'data' => ['eventos' => $this->origem,
                    'indicadores' => ['bolsa' => 'financeiro-privado']]]);
            },
            self::GOOGLE.'*' => fn (Request $r) => $this->simularGoogle($r),
        ]);
    }

    private function simularGoogle(Request $r)
    {
        $this->assertTrue($r->hasHeader('Authorization', 'Bearer token-google-ficticio'));
        $this->assertSame(0, $this->consultas % 2, 'O Google foi contactado antes de concluir a origem.');
        $caminho = explode('?', $r->url())[0];
        $calendario = self::GOOGLE.'/'.rawurlencode(self::ID);
        parse_str((string) parse_url($r->url(), PHP_URL_QUERY), $query);
        if ($caminho === self::GOOGLE && $r->method() === 'POST') {
            $this->calendario = $r->data() + ['id' => self::ID];
            $this->assertSame('Africa/Maputo', $this->calendario['timeZone']);

            return Http::response($this->calendario);
        }
        $this->assertSame(self::ID, $this->id, 'O callback deve guardar o ID antes do primeiro evento.');
        if ($caminho === $calendario && $r->method() === 'GET') {
            return $this->falha === 'eliminado' ? Http::response([], 404) : Http::response($this->calendario);
        }

        $url = $calendario.'/events';
        if ($caminho === $url && $r->method() === 'GET') {
            $this->paginas++;
            $this->assertSame('2026-11-20T00:00:00+02:00', $query['timeMin']);
            $this->assertSame('2027-05-19T00:00:00+02:00', $query['timeMax']);
            $this->assertStringStartsWith('sigaTitular=', $query['privateExtendedProperty']);
            if (!isset($query['pageToken'])) {
                return Http::response(['items' => [], 'nextPageToken' => 'p2']);
            }
            $this->assertSame('p2', $query['pageToken']);
            if ($this->falha === 'paginacao') {
                return Http::response(['items' => [], 'nextPageToken' => 'p2']);
            }

            return Http::response(['items' => array_values($this->google)]);
        }
        if ($r->method() === 'GET') {
            $this->assertSame('conflito', $this->falha);

            return Http::response(['status' => 'cancelled', 'id' => basename($caminho)]);
        }

        $this->assertSame('none', $query['sendUpdates']);
        $this->assertFalse(isset($r['attendees']));
        $this->escritas[] = $r->method();
        if ($r->method() === 'POST') {
            $this->assertSame($url, $caminho);
            $id = $r['id'];
            $this->assertMatchesRegularExpression('/^[0-9a-v]{5,1024}$/D', $id);
            if ($this->falha === 'conflito' && strlen($id) === 64) {
                return Http::response([], 409);
            }
            $this->assertArrayNotHasKey($id, $this->google, 'Importação repetida.');
            $this->google[$id] = $r->data() + ['etag' => '"versao1"', 'status' => 'confirmed'];

            return Http::response($this->google[$id]);
        }
        $id = basename($caminho);
        $this->assertArrayHasKey($id, $this->google);
        $this->assertTrue($r->hasHeader('If-Match', $this->google[$id]['etag']));
        if ($this->falha === 'versao') {
            return Http::response([], 412);
        }
        if ($r->method() === 'PATCH') {
            $this->google[$id] = $r->data() + $this->google[$id];

            return Http::response($this->google[$id]);
        }
        $this->assertSame('DELETE', $r->method());
        unset($this->google[$id]);

        return Http::response('', 204);
    }

    private function sincronizar(): array
    {
        $titular = app(SubscricoesAgenda::class)->titular(self::PESSOA, 'professor');

        return app(GoogleAgendaEventos::class)->sincronizar('token-google-ficticio', self::PESSOA, 'professor',
            $titular, $this->id, function ($novo) { $this->id = $novo; });
    }

    public function test_publica_apenas_dados_academicos_com_horas_de_maputo_e_sem_duplicar(): void
    {
        $this->origem[] = ['id' => 'aniv', 'tipo' => 'Aniversário', 'title' => 'Nome reservado', 'start' => '2026-12-26'];
        $this->origem[] = ['id' => 'fin', 'tipo' => 'Actividade', 'title' => 'Propina', 'start' => '2026-12-26'];
        $this->origem[] = ['id' => 'cancelado', 'estado' => 'Cancelado', 'title' => 'Física', 'start' => '2026-12-26'];
        $this->origem[] = ['id' => 'portal-1', 'title' => 'Duplicado', 'start' => '2026-12-26'];
        DB::table('events')->insert(['id' => 1, 'title' => 'Conferência', 'start' => '2026-12-26 16:00:00']);
        $this->assertSame(['criados' => 3, 'actualizados' => 0, 'removidos' => 0], $this->sincronizar());
        $porNome = array_column($this->google, null, 'summary');
        $this->assertSame('2026-12-22T09:00:00+00:00', $porNome['Aula · Álgebra']['start']['dateTime']);
        $this->assertSame('2026-12-22T10:30:00+00:00', $porNome['Aula · Álgebra']['end']['dateTime']);
        $this->assertSame('2026-12-23', $porNome['Exame especial']['start']['date']);
        $this->assertSame('2026-12-25', $porNome['Exame especial']['end']['date']);
        $this->assertSame('transparent', $porNome['Conferência']['transparency']);
        $this->assertSame('2026-12-26T14:01:00+00:00', $porNome['Conferência']['end']['dateTime']);
        $this->assertSame('Hora de fim não indicada.', $porNome['Conferência']['description']);
        foreach ($this->google as $evento) {
            $this->assertSame('private', $evento['visibility']);
            $this->assertSame('SIGA', $evento['extendedProperties']['private']['sigaOrigem']);
            $this->assertStringStartsWith($evento['extendedProperties']['private']['sigaChave'], $evento['id']);
        }
        foreach ([self::PESSOA, 'Nome reservado', 'Propina', 'agenda-01', 'reserva-privada', 'financeiro-privado', 'Duplicado'] as $texto) {
            $this->assertStringNotContainsString($texto, json_encode($this->google + $this->calendario, JSON_UNESCAPED_UNICODE));
        }
        $this->google[$porNome['Aula · Álgebra']['id']]['start']['dateTime'] = '2026-12-22T11:00:00+02:00';
        $this->assertSame(self::NENHUMA, $this->sincronizar());
        $this->assertSame(['POST', 'POST', 'POST'], $this->escritas);
        $this->assertSame(4, $this->paginas);
    }

    public function test_actualiza_sala_e_remove_cancelamento_sem_tocar_pessoais_ou_fora_da_janela(): void
    {
        $this->sincronizar();
        $this->origem[0]['sala'] = 'Sala nova';
        $this->origem[1]['estado'] = 'Cancelada';
        $modelo = reset($this->google);
        foreach (['pessoal', 'outro-perfil', 'fora', 'convidados'] as $n => $nome) {
            $id = str_repeat((string) $n, 64);
            $evento = ['id' => $id, 'summary' => $nome] + $modelo;
            $evento['extendedProperties']['private']['sigaChave'] = $id;
            if ($n === 0) {
                unset($evento['extendedProperties']);
            } elseif ($n === 1) {
                $evento['extendedProperties']['private']['sigaTitular'] = 'outro';
            } elseif ($n === 2) {
                $evento['start'] = ['date' => '2024-01-01'];
                $evento['end'] = ['date' => '2024-01-02'];
            } else {
                $evento['attendees'] = [['responseStatus' => 'accepted']];
            }
            $this->google[$id] = $evento;
        }
        $this->assertSame(['criados' => 0, 'actualizados' => 1, 'removidos' => 1], $this->sincronizar());
        $this->assertSame(['POST', 'POST', 'PATCH', 'DELETE'], $this->escritas);
        $this->assertCount(5, $this->google);
        $this->assertSame('Sala nova', $this->google[$modelo['id']]['location']);
    }

    public function test_recupera_evento_apagado_mesmo_quando_google_reserva_o_identificador(): void
    {
        $this->sincronizar();
        [$a, $b] = array_keys($this->google);
        $this->google = [$a => ['id' => $a, 'status' => 'cancelled']];
        $this->falha = 'conflito';
        $this->assertSame(2, $this->sincronizar()['criados']);
        $this->assertArrayHasKey($a.'v1', $this->google);
        $this->assertArrayHasKey($b.'v1', $this->google);
        $this->assertSame(self::NENHUMA, $this->sincronizar());
    }

    public function test_recusa_calendario_pessoal_e_recupera_o_secundario_eliminado(): void
    {
        $this->sincronizar();
        $this->falha = 'eliminado';
        $this->google = [];
        $this->assertSame(2, $this->sincronizar()['criados']);
        $this->falha = null;
        foreach (['primary', self::ID] as $id) {
            $this->id = $id;
            $this->calendario['description'] = 'Pessoal';
            try {
                $this->sincronizar();
                $this->fail('O calendário alheio não foi recusado.');
            } catch (RuntimeException $erro) {
                $this->assertStringContainsString('calendário', $erro->getMessage());
            }
        }
        $this->assertCount(4, $this->escritas);
    }

    public function test_nao_remove_eventos_com_falhas_de_leitura_paginacao_ou_versao(): void
    {
        $this->sincronizar();
        $this->origem[0]['sala'] = 'Aula revista';
        array_pop($this->origem);
        $antes = $this->google;
        foreach (['origem', 'paginacao', 'versao'] as $falha) {
            $this->falha = $falha;
            try {
                $this->sincronizar();
                $this->fail('Foi aceite uma operação incompleta.');
            } catch (RuntimeException $erro) {
                $this->assertSame($antes, $this->google);
                $this->assertNotContains('DELETE', $this->escritas);
            }
        }
    }
}
