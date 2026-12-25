<?php

namespace Tests\Feature;

use App\Support\GoogleAgendaPessoal;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

final class GoogleAgendaPessoalTest extends TestCase
{
    private const URL = 'https://www.googleapis.com/calendar/v3/calendars/primary/events';
    private const TOKEN = 'acesso-ficticio';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.agenda.fuso' => 'Africa/Maputo']);
        Http::preventStrayRequests();
    }

    private function consultar(string $titular = 'titular-a'): array
    {
        return (new GoogleAgendaPessoal)->consultar(self::TOKEN, $titular, '2026-12-01', '2027-01-01');
    }

    private function compromisso(string $id = 'original'): array
    {
        return [
            'id' => $id, 'iCalUID' => 'serie-ficticia@example.invalid', 'status' => 'confirmed',
            'summary' => 'Consulta',
            'start' => ['dateTime' => '2026-12-01T08:15:00Z'],
            'end' => ['dateTime' => '2026-12-01T10:45:00+02:00'],
        ];
    }

    public function test_le_apenas_o_calendario_principal_e_minimiza_os_dados_da_resposta(): void
    {
        $item = $this->compromisso();
        $item['summary'] = " <b>Consulta</b>\n  &amp; retorno  ana@example.invalid https://meet.google.com/privado ";
        $item['description'] = 'Descrição reservada';
        $item['attendees'] = [['email' => 'pessoa@example.invalid']];
        $item['location'] = 'Morada privada';
        $item['attachments'] = [['fileUrl' => 'https://docs.google.com/privado']];
        $item['conferenceData'] = ['conferenceId' => 'codigo-privado'];
        Http::fake([self::URL.'*' => Http::response(['items' => [$item]])]);

        $eventos = $this->consultar();
        $this->assertCount(1, $eventos);
        $this->assertMatchesRegularExpression('/^google-[a-f0-9]{64}$/D', $eventos[0]['id']);
        $this->assertSame([
            'id' => $eventos[0]['id'], 'tipo' => 'Pessoal', 'origem' => 'google', 'title' => 'Consulta & retorno',
            'start' => '2026-12-01T10:15:00+02:00', 'end' => '2026-12-01T10:45:00+02:00', 'allDay' => false,
        ], $eventos[0]);
        $this->assertSame($eventos, $this->consultar());
        $this->assertNotSame($eventos[0]['id'], $this->consultar('titular-b')[0]['id']);
        Http::assertSentCount(3);
        foreach (Http::recorded() as [$pedido]) {
            $this->assertSame('GET', $pedido->method());
            $this->assertSame(self::URL, explode('?', $pedido->url())[0]);
            $this->assertTrue($pedido->hasHeader('Authorization', 'Bearer '.self::TOKEN));
            $this->assertSame('', $pedido->body());
            $this->assertStringNotContainsString(self::TOKEN, $pedido->url());
            $this->assertStringNotContainsString('titular-', $pedido->url());
            parse_str(parse_url($pedido->url(), PHP_URL_QUERY), $params);
            $this->assertSame('2026-12-01T00:00:00+02:00', $params['timeMin']);
            $this->assertSame('2027-01-01T00:00:00+02:00', $params['timeMax']);
            $this->assertSame('Africa/Maputo', $params['timeZone']);
            $this->assertSame('true', $params['singleEvents']);
            $this->assertSame('false', $params['showDeleted']);
            $this->assertSame('startTime', $params['orderBy']);
            $this->assertDoesNotMatchRegularExpression('/description|attendees|location|conferenceData|attachments|organizer|creator|hangoutLink/', $params['fields']);
        }
    }

    public function test_percorre_paginas_e_preserva_ocorrencias_diferentes_da_mesma_serie(): void
    {
        $a = $this->compromisso('serie-1');
        $b = $this->compromisso('serie-2');
        $b['status'] = 'tentative';
        $b['start'] = ['dateTime' => '2026-12-08T08:15:00', 'timeZone' => 'Europe/Lisbon'];
        $b['end'] = ['dateTime' => '2026-12-08T08:45:00.123Z'];
        Http::fakeSequence()
            ->push(['items' => [$a], 'nextPageToken' => 'pagina+2/='])
            ->push(['items' => [], 'nextPageToken' => 'pagina-3'])
            ->push(['items' => [$a, $b]]);

        $eventos = $this->consultar();
        $this->assertCount(2, $eventos);
        $this->assertNotSame($eventos[0]['id'], $eventos[1]['id']);
        $this->assertSame('2026-12-08T10:15:00+02:00', $eventos[1]['start']);
        Http::assertSentCount(3);
        $paginas = Http::recorded()->map(static function ($par) {
            parse_str(parse_url($par[0]->url(), PHP_URL_QUERY), $params);

            return $params['pageToken'] ?? null;
        });
        $this->assertSame([null, 'pagina+2/=', 'pagina-3'], $paginas->all());
    }

    public function test_conserva_fim_exclusivo_e_ignora_cancelados_copias_siga_e_datas_invalidas(): void
    {
        $dia = ['id' => 'dia', 'start' => ['date' => '2026-11-30'], 'end' => ['date' => '2026-12-03']];
        Http::fake([self::URL.'*' => Http::response(['items' => [
            $dia,
            ['id' => 'cancelado', 'status' => 'cancelled'] + $dia,
            ['id' => 'exportado', 'iCalUID' => 'privado@agenda.siga'] + $dia,
            ['id' => 'sincronizado', 'extendedProperties' => ['private' => ['sigaOrigem' => 'SIGA']]] + $dia,
            ['id' => 'depois', 'start' => ['date' => '2027-01-01'], 'end' => ['date' => '2027-01-02']],
            ['id' => 'antes', 'end' => ['date' => '2026-12-01']] + $dia,
            ['id' => 'invalido', 'start' => ['date' => '2026-11-31']] + $dia,
            ['id' => 'invertido', 'end' => ['date' => '2026-11-29']] + $dia,
            ['id' => 'sem-fim', 'start' => ['date' => '2026-12-03']],
            ['id' => 'fuso-invalido', 'start' => ['timeZone' => 'Inválido', 'dateTime' => '2026-12-01T08:00:00']] + $this->compromisso(),
            null,
        ]])]);

        $eventos = $this->consultar();
        $this->assertCount(1, $eventos);
        $this->assertTrue($eventos[0]['allDay']);
        $this->assertSame('2026-11-30', $eventos[0]['start']);
        $this->assertSame('2026-12-03', $eventos[0]['end']);
        $this->assertSame('Compromisso pessoal', $eventos[0]['title']);
    }

    public function test_valida_o_intervalo_antes_de_enviar_e_calcula_95_dias_no_fuso_configurado(): void
    {
        Http::fake([self::URL.'*' => Http::response(['items' => []])]);
        $leitor = new GoogleAgendaPessoal;
        foreach ([['2026-02-30', '2026-03-04'], ['2026-01-02', '2026-01-02'], ['2026-01-02', '2026-01-01'],
            ['2026-01-01', '2026-04-07'], ['2026-1-1', '2026-03-01']] as [$inicio, $fim]) {
            try {
                $leitor->consultar(self::TOKEN, 'titular', $inicio, $fim);
                $this->fail('Aceitou um intervalo inválido.');
            } catch (InvalidArgumentException) {
                Http::assertNothingSent();
            }
        }
        config(['services.agenda.fuso' => 'Europe/Lisbon']);
        $this->assertSame([], $leitor->consultar(self::TOKEN, 'titular', '2026-01-01', '2026-04-06'));
        Http::assertSent(function (Request $pedido) {
            parse_str(parse_url($pedido->url(), PHP_URL_QUERY), $params);

            return $params['timeMin'] === '2026-01-01T00:00:00+00:00' && $params['timeMax'] === '2026-04-06T00:00:00+01:00';
        });
    }

    public static function falhas(): array
    {
        return [
            'token expirado' => [401], 'acesso recusado' => [403], 'redireccionamento' => [302],
            'indisponível' => [503], 'ligação' => [0], 'resposta inválida' => [200],
        ];
    }

    #[DataProvider('falhas')]
    public function test_nao_expoe_credenciais_ou_dados_em_erros(int $estado): void
    {
        Http::fake([self::URL.'*' => $estado === 0
            ? Http::failedConnection('privado '.self::TOKEN)
            : Http::response('privado '.self::TOKEN, $estado)]);
        try {
            $this->consultar();
            $this->fail('Uma leitura inválida não pode parecer um calendário vazio.');
        } catch (RuntimeException $e) {
            $this->assertSame($estado === 200 ? 0 : $estado, $e->getCode());
            $this->assertNull($e->getPrevious());
            $this->assertStringNotContainsString('privado', $e->getMessage());
            $this->assertStringNotContainsString(self::TOKEN, $e->getMessage());
        }
    }

    public function test_paginacao_ciclica_nao_envia_dados_parciais_nem_repete_o_pedido(): void
    {
        Http::fakeSequence()
            ->push(['items' => [$this->compromisso()], 'nextPageToken' => 'pagina-2'])
            ->push(['items' => [], 'nextPageToken' => 'pagina-2']);
        try {
            $this->consultar();
            $this->fail('A paginação incompleta deve ser rejeitada.');
        } catch (RuntimeException $e) {
            $this->assertStringNotContainsString('pagina-2', $e->getMessage());
            Http::assertSentCount(2);
        }
    }
}
