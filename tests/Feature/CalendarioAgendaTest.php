<?php

namespace Tests\Feature;

use App\Support\SessaoPortal;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CalendarioAgendaTest extends TestCase
{
    private const SUB = '/agenda/calendario/subscricao';
    private const DESCARGA = '/agenda/calendario/descarregar.ics';
    private const API = 'https://siga.example.test/api/agenda/consulta';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'session.driver' => 'array',
            'cache.default' => 'array',
            'cache.stores.file' => ['driver' => 'array'],
            'app.key' => 'base64:'.base64_encode(str_repeat('z', 32)),
            'app.url' => 'http://localhost',
            'services.agenda.url' => 'https://siga.example.test/api',
            'services.agenda.token' => 'credencial-ficticia',
            'services.agenda.origem_eventos_portal' => 'instituicao-1',
            'services.agenda.fuso' => 'Africa/Maputo',
        ]);
        $this->travelTo(Carbon::parse('2026-12-20 12:00:00', 'Africa/Maputo'));
        Storage::fake('local');
        Http::preventStrayRequests();
        Schema::create('events', function ($t) {
            $t->id();
            $t->string('title');
            $t->dateTime('start');
            $t->dateTime('end')->nullable();
            $t->boolean('allDay')->nullable();
        });
    }

    private function entrar(string $email = 'prof@example.test', bool $representacao = false): void
    {
        $this->startSession();
        SessaoPortal::iniciar(app('session.store'), [
            'usuario' => [['email' => $email, 'ProfessorStamp' => 'p1', 'FuncStamp' => 'f1']],
            'estudante' => [['nome' => 'Pessoa fictícia']],
            'professor' => [['nome' => 'Pessoa fictícia']],
        ], [], $representacao);
    }

    private function resposta(array $eventos = []): array
    {
        return ['status' => true, 'data' => ['eventos' => $eventos, 'indicadores' => ['bolsa' => 'dado-financeiro-secreto']]];
    }

    private function criar(string $perfil = 'professor'): string
    {
        $resposta = $this->postJson(self::SUB.'?vista_agenda='.$perfil, ['email' => 'outra@example.test', 'perfil' => 'funcionario'])
            ->assertOk()->assertJsonPath('activa', true)->assertJsonPath('perfil', $perfil);
        $this->assertMatchesRegularExpression('~/agenda/calendario/[a-f0-9]{64}\.ics$~D', $resposta->json('url'));

        return $resposta->json('url');
    }

    public function test_sessao_perfil_e_csrf_obrigatorios_antes_de_qualquer_subscricao(): void
    {
        Http::fake();
        $this->getJson(self::SUB)->assertUnauthorized();
        $this->getJson(self::DESCARGA)->assertUnauthorized();
        $this->postJson(self::SUB)->assertUnauthorized();
        $this->postJson(self::SUB.'/revogar')->assertUnauthorized();
        $this->withSession(['user' => ['email' => 'aluno@example.test'], 'estudante' => [['nome' => 'Teste']]]);
        $this->postJson(self::SUB.'?vista_agenda=professor')->assertForbidden();
        $this->getJson(self::DESCARGA.'?vista_agenda=funcionario')->assertForbidden();
        $this->getJson(self::SUB.'?vista_agenda[]=professor')->assertForbidden();
        // Laravel ignora CSRF em "testing". Activar a verificação real para estes dois pedidos.
        $this->app->instance('env', 'verificar-csrf-local');
        $this->postJson(self::SUB)->assertStatus(419);
        $this->postJson(self::SUB.'/revogar')->assertStatus(419);
        Http::assertNothingSent();
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_so_o_titular_pode_gerir_subscricoes_ou_descarregar_ficheiros(): void
    {
        Http::fake();
        foreach (['anterior', 'representacao', 'conta_alterada', 'representacao_com_marcador'] as $contexto) {
            $this->entrar(representacao: $contexto === 'representacao');
            if ($contexto === 'anterior') {
                app('session.store')->forget('agenda_titular');
            } elseif ($contexto === 'conta_alterada') {
                app('session.store')->put('user.email', 'terceiro@example.test');
            } elseif ($contexto === 'representacao_com_marcador') {
                app('session.store')->put('agenda_representacao', true);
            }
            foreach (['professor', 'estudante', 'funcionario'] as $perfil) {
                $vista = '?vista_agenda='.$perfil;
                $this->getJson(self::SUB.$vista)->assertForbidden();
                $this->postJson(self::SUB.$vista)->assertForbidden();
                $this->postJson(self::SUB.'/revogar'.$vista)->assertForbidden();
                $this->getJson(self::DESCARGA.$vista)->assertForbidden();
            }
        }
        Http::assertNothingSent();
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_token_privado_isolado_por_conta_perfil_e_instituicao_e_revogavel(): void
    {
        Http::fake([self::API => Http::response($this->resposta())]);
        $this->entrar();
        $this->getJson(self::SUB.'?vista_agenda=professor')->assertOk()->assertExactJson([
            'activa' => false, 'url' => null, 'perfil' => 'professor', 'publico' => false,
        ]);
        $primeiro = $this->criar();
        $this->assertStringNotContainsString('prof@example.test', $primeiro);
        $token = basename($primeiro, '.ics');
        $disco = Storage::disk('local');
        $this->assertCount(2, $disco->allFiles());
        foreach ($disco->allFiles() as $ficheiro) {
            $this->assertStringStartsWith('private/agenda-calendarios/', $ficheiro);
            foreach ([$token, 'prof@example.test', 'professor', 'credencial-ficticia'] as $segredo) {
                $this->assertStringNotContainsString($segredo, $ficheiro.$disco->get($ficheiro));
            }
        }
        $this->getJson(self::SUB.'?vista_agenda=professor')->assertJsonPath('activa', true)->assertJsonPath('url', null);
        $this->getJson(self::SUB.'?vista_agenda=estudante')->assertJsonPath('activa', false);
        $aluno = $this->criar('estudante');
        $this->assertNotSame($aluno, $primeiro);
        $this->entrar('outro@example.test');
        $this->getJson(self::SUB.'?vista_agenda=professor')->assertJsonPath('activa', false);
        $this->postJson(self::SUB.'/revogar?vista_agenda=professor', ['token' => $token, 'email' => 'prof@example.test'])
            ->assertJsonPath('activa', false);
        $this->get($primeiro)->assertOk();
        config(['services.agenda.origem_eventos_portal' => 'instituicao-2']);
        $this->get($primeiro)->assertNotFound();
        config(['services.agenda.origem_eventos_portal' => 'instituicao-1']);
        $this->entrar();
        $novo = $this->criar();
        $this->assertNotSame($novo, $primeiro);
        $this->get($primeiro)->assertNotFound();
        $this->get($novo)->assertOk();
        $this->postJson(self::SUB.'/revogar?vista_agenda=professor')->assertOk()
            ->assertJsonPath('activa', false)->assertJsonPath('url', null);
        $this->get($novo)->assertNotFound();
        $this->get($aluno)->assertOk();
        $this->get('/agenda/calendario/'.str_repeat('a', 64).'.ics')->assertNotFound();
    }

    public function test_feed_usa_o_titular_sem_cookies_e_nao_expoe_dados_privados_ou_eventos_duplicados(): void
    {
        $titulo = str_repeat('Álgebra aplicada ', 8).", prova; etapa\\A\r\nATTENDEE:intruso";
        $eventos = [
            ['id' => 'a1', 'tipo' => 'Aula', 'title' => $titulo, 'sala' => 'Sala 2, Bloco A',
                'turma' => 'Turma T', 'disciplina' => 'Álgebra', 'curso' => 'Curso C', 'start' => '2026-12-22T12:00:00+02:00',
                'end' => '2026-12-22T13:30:00+02:00', 'description' => 'descricao-restrita'],
            ['id' => 'x', 'tipo' => 'Aniversário', 'title' => 'Pessoa protegida', 'start' => '2026-12-22', 'allDay' => true],
            ['id' => 'f', 'tipo' => 'Actividade', 'title' => 'Pagamento de propina', 'start' => '2026-12-27'],
            ['id' => 'e', 'tipo' => 'Exame', 'title' => 'Análise', 'start' => '2026-12-23', 'end' => '2026-12-25', 'allDay' => true],
            ['id' => 'portal-1', 'tipo' => 'Actividade', 'title' => 'Cópia duplicada', 'start' => '2026-12-28'],
        ];
        DB::table('events')->insert([
            ['id' => 1, 'title' => 'Evento do Portal', 'start' => '2026-12-28 00:00:00', 'allDay' => true],
            ['id' => 2, 'title' => 'Fora da janela', 'start' => '2024-01-01 00:00:00', 'allDay' => true],
            ['id' => 3, 'title' => 'Aniversário de alguém', 'start' => '2026-12-25 00:00:00', 'allDay' => true],
        ]);
        Http::fake([self::API => Http::response($this->resposta($eventos))]);
        $this->entrar();
        $url = $this->criar();
        $this->flushSession();
        $resposta = $this->get($url.'?vista_agenda=funcionario&email=outra@example.test')
            ->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=UTF-8')
            ->assertHeaderMissing('Set-Cookie')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString('no-store', $resposta->headers->get('Cache-Control'));
        $ics = $resposta->getContent();
        $this->assertStringStartsWith("BEGIN:VCALENDAR\r\nVERSION:2.0\r\n", $ics);
        $this->assertStringEndsWith("END:VCALENDAR\r\n", $ics);
        $this->assertSame(3, substr_count($ics, 'BEGIN:VEVENT'));
        foreach (explode("\r\n", $ics) as $linha) {
            $this->assertLessThanOrEqual(75, strlen($linha));
            $this->assertTrue(mb_check_encoding($linha, 'UTF-8'));
        }
        $semDobras = str_replace("\r\n ", '', $ics);
        foreach (['DTSTART:20261222T100000Z', 'DTEND:20261222T113000Z', 'DTSTART;VALUE=DATE:20261223',
            'DTEND;VALUE=DATE:20261225', 'DTEND;VALUE=DATE:20261229', 'SUMMARY:Evento do Portal',
            'LOCATION:Sala 2\, Bloco A', 'Turma: Turma T', 'SUMMARY:Aula · Álgebra', 'SUMMARY:Exame · Análise',
            '\, prova\; etapa\\\\A\nATTENDEE:intruso'] as $esperado) {
            $this->assertStringContainsString($esperado, $semDobras);
        }
        foreach (['Pessoa protegida', 'Aniversário', 'Pagamento', 'dado-financeiro-secreto', 'descricao-restrita',
            'Fora da janela', 'Cópia duplicada', 'example.test', "\r\nATTENDEE:", 'credencial-ficticia'] as $privado) {
            $this->assertStringNotContainsString($privado, $semDobras);
        }
        Http::assertSentCount(3);
        $pedidos = Http::recorded()->pluck(0);
        foreach ($pedidos as $pedido) {
            $this->assertSame('prof@example.test', $pedido['email']);
            $this->assertSame('professor', $pedido['perfil']);
            $this->assertFalse($pedido['incluir_indicadores']);
            $this->assertFalse($pedido['incluir_aniversarios']);
            $this->assertTrue($pedido->hasHeader('Authorization', 'Bearer credencial-ficticia'));
        }
        $this->assertSame('2026-11-20', $pedidos[1]['inicio']);
        $this->assertSame($pedidos[1]['fim'], $pedidos[2]['inicio']);
        $this->assertSame('2027-05-19', $pedidos[2]['fim']);
        $this->entrar();
        $segundo = $this->get($this->criar())->assertOk()->getContent();
        preg_match_all('/^UID:(.+)$/m', $ics, $uids);
        preg_match_all('/^UID:(.+)$/m', $segundo, $novos);
        $this->assertSame($uids[1], $novos[1]);
        $this->assertCount(3, array_unique($uids[1]));
    }

    public function test_falhas_de_permissao_ou_da_segunda_janela_nao_publicam_um_calendario_parcial(): void
    {
        Http::fake([self::API => Http::sequence()
            ->push($this->resposta())
            ->push(['status' => false], 403)
            ->push($this->resposta())
            ->push(['status' => false], 503)
            ->push(['status' => true, 'data' => []])
            ->push([$this->resposta()], 301, ['Location' => 'https://outra.example.test'])
            ->push($this->resposta())->push($this->resposta())]);
        $this->entrar();
        $url = $this->criar();
        $this->postJson(self::SUB.'?vista_agenda=professor')->assertStatus(503);
        foreach ([1, 2, 3] as $falha) {
            $this->get($url)->assertStatus(503)->assertHeader('Retry-After', '300')->assertDontSee('BEGIN:VCALENDAR');
        }
        $this->get($url)->assertOk()->assertSee('BEGIN:VCALENDAR');
        Http::assertSentCount(8);
    }

    public function test_url_https_usa_o_dominio_configurado_e_recusa_troca_das_fichas_cifradas(): void
    {
        config(['app.url' => 'https://campus.example.test']);
        Http::fake([self::API => Http::response($this->resposta())]);
        $this->entrar();
        $resposta = $this->postJson('https://campus.example.test'.self::SUB.'?vista_agenda=professor')
            ->assertOk()->assertJsonPath('publico', true);
        $url = $resposta->json('url');
        $this->assertStringStartsWith('https://campus.example.test/agenda/calendario/', $url);
        $outro = $this->postJson('https://campus.example.test'.self::SUB.'?vista_agenda=estudante')
            ->assertOk()->json('url');
        $disco = Storage::disk('local');
        $ficheiros = collect($disco->allFiles())->filter(fn ($f) => str_contains($f, '/tokens/'))->keyBy(fn ($f) => basename($f));
        $a = hash('sha256', basename($url, '.ics'));
        $b = hash('sha256', basename($outro, '.ics'));
        $disco->put($ficheiros[$a], $disco->get($ficheiros[$b]));
        $this->get($url)->assertNotFound();
        $disco->put($ficheiros[$b], 'conteudo-ilegivel');
        $this->get($outro)->assertNotFound();
        Http::assertSentCount(2);
    }

    public function test_download_nao_cria_subscricao_e_selecciona_o_perfil_da_vista(): void
    {
        Http::fake([self::API => Http::response($this->resposta())]);
        $this->entrar();
        $this->get(self::DESCARGA.'?vista_agenda=funcionario&perfil=estudante&email=intruso@example.test')
            ->assertOk()->assertDownload('SIGA-funcionario.ics')->assertSee('X-WR-CALNAME:SIGA · Funcionário');
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => $r['email'] === 'prof@example.test' && $r['perfil'] === 'funcionario');
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
