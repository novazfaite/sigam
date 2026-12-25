<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class GoogleAgendaEventos
{
    private const API = 'https://www.googleapis.com/calendar/v3/calendars';

    public function __construct(private readonly CalendarioAgenda $agenda = new CalendarioAgenda()) {}

    /** O chamador serializa as sincronizações do mesmo titular e guarda o ID na ligação privada. */
    public function sincronizar(
        string $accessToken, string $email, string $perfil, string $titular,
        ?string $calendarId, callable $guardarCalendario
    ): array {
        if (trim($accessToken) === '' || trim($titular) === '' || !in_array($perfil, ['professor', 'estudante', 'funcionario'], true)) {
            throw new RuntimeException('Ligação ao calendário inválida.');
        }

        // Primeiro concluir a leitura das duas janelas e dos eventos gerais do Portal.
        $janela = $this->agenda->janela($email, $perfil, $titular);
        $marca = hash_hmac('sha256', 'SIGA/calendario/v1', $titular);
        $http = Http::acceptJson()->asJson()->withToken($accessToken)->withoutRedirecting()->connectTimeout(4)->timeout(12);
        try {
            $id = $this->calendario($http, $calendarId, $guardarCalendario, $marca, $perfil);
            $url = self::API.'/'.rawurlencode($id).'/events';
            [$existentes, $apagados] = $this->listar($http, $url, $marca, $janela);
            $contagem = ['criados' => 0, 'actualizados' => 0, 'removidos' => 0];
            foreach ($janela['eventos'] as $chave => $evento) {
                $dados = $this->dados($evento, $marca, $chave);
                $actual = $existentes[$chave] ?? null;
                unset($existentes[$chave]);
                $operacao = $this->guardar($http, $url, $dados, $actual, $apagados);
                if ($operacao !== null) {
                    $contagem[$operacao]++;
                }
            }

            // Nenhuma remoção antes de todas as páginas e gravações terem terminado.
            foreach ($existentes as $evento) {
                if (!$this->naJanela($evento, $janela)) {
                    continue;
                }
                $resposta = $this->condicional($http, $evento)
                    ->delete($url.'/'.rawurlencode($evento['id']).'?sendUpdates=none');
                if (in_array($resposta->status(), [404, 410], true)) {
                    continue;
                }
                $this->exigirSucesso($resposta);
                $contagem['removidos']++;
            }

            return $contagem;
        } catch (ConnectionException) {
            throw new RuntimeException('Não foi possível contactar o Google Calendar.', 503);
        }
    }

    private function calendario(PendingRequest $http, ?string $id, callable $guardar, string $marca, string $perfil): string
    {
        $descricao = 'Agenda académica do SIGA · '.$marca;
        if ($id !== null) {
            if (trim($id) === '' || strtolower(trim($id)) === 'primary') {
                throw new RuntimeException('É necessário um calendário secundário do SIGA.');
            }
            $resposta = $http->get(self::API.'/'.rawurlencode($id), ['fields' => 'id,description']);
            if ($resposta->status() !== 404) {
                $this->exigirSucesso($resposta);
                if ($resposta->json('id') !== $id || $resposta->json('description') !== $descricao) {
                    throw new RuntimeException('O calendário seleccionado não pertence a esta ligação do SIGA.');
                }

                return $id;
            }
        }

        $nome = ['professor' => 'Docente', 'estudante' => 'Estudante', 'funcionario' => 'Funcionário'][$perfil];
        $resposta = $http->post(self::API, [
            'summary' => 'SIGA · '.$nome, 'description' => $descricao,
            'timeZone' => config('services.agenda.fuso', 'Africa/Maputo'),
        ]);
        $this->exigirSucesso($resposta);
        $id = $resposta->json('id');
        if (!is_string($id) || trim($id) === '' || strtolower(trim($id)) === 'primary') {
            throw new RuntimeException('O Google não devolveu o identificador do calendário.');
        }
        $guardar($id);

        return $id;
    }

    private function listar(PendingRequest $http, string $url, string $marca, array $janela): array
    {
        $consulta = [
            'timeMin' => $janela['inicio']->toRfc3339String(), 'timeMax' => $janela['fim']->toRfc3339String(),
            'privateExtendedProperty' => 'sigaTitular='.$marca, 'maxResults' => 2500, 'showDeleted' => 'true',
            'fields' => 'nextPageToken,items(id,etag,status,visibility,summary,description,location,start,end,transparency,extendedProperties,recurrence,recurringEventId,attendees(responseStatus))',
        ];
        $activos = $apagados = $paginas = [];
        do {
            $resposta = $http->get($url, $consulta);
            $this->exigirSucesso($resposta);
            $itens = $resposta->json('items');
            $proxima = $resposta->json('nextPageToken');
            if (!is_array($itens) || !array_is_list($itens)
                || ($proxima !== null && (!is_string($proxima) || $proxima === '' || isset($paginas[$proxima])))) {
                throw new RuntimeException('A listagem do Google Calendar está incompleta.');
            }
            foreach ($itens as $evento) {
                if (!is_array($evento) || !is_string($evento['id'] ?? null)) {
                    throw new RuntimeException('O Google devolveu um evento inválido.');
                }
                if (($evento['status'] ?? null) === 'cancelled') {
                    $apagados[$evento['id']] = true;
                    continue;
                }
                $chave = $this->chave($evento, $marca);
                if ($chave !== null) {
                    $activos[$chave] = $evento;
                }
            }
            if ($proxima !== null) {
                $paginas[$proxima] = true;
                $consulta['pageToken'] = $proxima;
            }
        } while ($proxima !== null);

        return [$activos, $apagados];
    }

    private function chave(array $evento, string $marca): ?string
    {
        $dados = $evento['extendedProperties']['private'] ?? [];
        $chave = $dados['sigaChave'] ?? null;
        if (($dados['sigaOrigem'] ?? null) !== 'SIGA' || ($dados['sigaTitular'] ?? null) !== $marca
            || !is_string($chave) || !preg_match('/\A[a-f0-9]{64}\z/', $chave)
            || !preg_match('/\A'.$chave.'(?:v[1-9][0-9]*)?\z/', $evento['id'] ?? '')
            || !empty($evento['recurrence']) || !empty($evento['recurringEventId']) || !empty($evento['attendees'])) {
            return null;
        }

        return $chave;
    }

    private function naJanela(array $evento, array $janela): bool
    {
        $inicio = $evento['start']['dateTime'] ?? $evento['start']['date'] ?? null;
        $fim = $evento['end']['dateTime'] ?? $evento['end']['date'] ?? null;
        if (!$inicio || !$fim) {
            return false;
        }
        $fuso = $janela['inicio']->getTimezone();

        return CarbonImmutable::parse($inicio, $fuso) < $janela['fim'] && CarbonImmutable::parse($fim, $fuso) > $janela['inicio'];
    }

    private function dados(array $evento, string $marca, string $chave): array
    {
        $dia = $evento['dia'];
        $inicio = $evento['inicio'];
        $fim = $evento['fim'];
        // O Google exige um fim. Seguir o minuto técnico das defesas e deixar o período livre.
        $descricao = $evento['descricao'];
        if ($fim === null) {
            $descricao = trim($descricao."\nHora de fim não indicada.");
        }

        return [
            'summary' => $evento['titulo'], 'location' => $evento['sala'], 'description' => $descricao,
            'visibility' => 'private',
            'start' => $dia ? ['date' => $inicio->toDateString()] : ['dateTime' => $inicio->utc()->toRfc3339String()],
            'end' => $dia ? ['date' => $fim->toDateString()] : ['dateTime' => ($fim ?? $inicio->addMinute())->utc()->toRfc3339String()],
            'transparency' => $fim === null ? 'transparent' : 'opaque',
            'extendedProperties' => ['private' => ['sigaOrigem' => 'SIGA', 'sigaTitular' => $marca, 'sigaChave' => $chave]],
        ];
    }

    private function igual(array $actual, array $dados): bool
    {
        foreach (['summary', 'description', 'location', 'visibility'] as $campo) {
            if (($actual[$campo] ?? '') !== $dados[$campo]) {
                return false;
            }
        }
        if (($actual['transparency'] ?? 'opaque') !== $dados['transparency']) {
            return false;
        }
        foreach (['start', 'end'] as $campo) {
            if (isset($dados[$campo]['date'])) {
                if (($actual[$campo]['date'] ?? null) !== $dados[$campo]['date']) {
                    return false;
                }
            } elseif (empty($actual[$campo]['dateTime'])
                || CarbonImmutable::parse($actual[$campo]['dateTime'])->getTimestamp() !== CarbonImmutable::parse($dados[$campo]['dateTime'])->getTimestamp()) {
                return false;
            }
        }

        return true;
    }

    private function guardar(PendingRequest $http, string $url, array $dados, ?array $actual, array $apagados): ?string
    {
        $privado = $dados['extendedProperties']['private'];
        $chave = $privado['sigaChave'];
        // Um ID eliminado pode continuar reservado pelo Google. Para cada recuperação
        // usar uma variante determinística, sem gerar duplicados se houver nova tentativa.
        for ($i = 0, $conflitos = 0; $conflitos < 8; $i++) {
            if ($actual !== null) {
                if ($this->igual($actual, $dados)) {
                    return null;
                }
                $resposta = $this->condicional($http, $actual)
                    ->patch($url.'/'.rawurlencode($actual['id']).'?sendUpdates=none', $dados);
                if (!in_array($resposta->status(), [404, 410], true)) {
                    $this->exigirSucesso($resposta);

                    return 'actualizados';
                }
                $apagados[$actual['id']] = true;
                $actual = null;
            }
            $id = $chave.($i ? 'v'.$i : '');
            if (isset($apagados[$id])) {
                continue;
            }
            $resposta = $http->post($url.'?sendUpdates=none', ['id' => $id] + $dados);
            if ($resposta->status() !== 409) {
                $this->exigirSucesso($resposta);

                return 'criados';
            }
            $conflitos++;
            $consulta = $http->get($url.'/'.rawurlencode($id));
            if ($consulta->status() === 410 || ($consulta->successful() && $consulta->json('status') === 'cancelled')) {
                continue;
            }
            $this->exigirSucesso($consulta);
            $actual = $consulta->json();
            if (!is_array($actual) || ($actual['id'] ?? null) !== $id || $this->chave($actual, $privado['sigaTitular']) !== $chave) {
                throw new RuntimeException('O identificador já está ocupado por outro evento.');
            }
        }

        throw new RuntimeException('Não foi possível recuperar o evento eliminado do calendário.');
    }

    private function condicional(PendingRequest $http, array $evento): PendingRequest
    {
        if (empty($evento['etag'])) {
            throw new RuntimeException('Não foi possível validar a versão do evento.');
        }

        return (clone $http)->withHeaders(['If-Match' => $evento['etag']]);
    }

    private function exigirSucesso(Response $resposta): void
    {
        if (!$resposta->successful()) {
            throw new RuntimeException('O Google Calendar não concluiu a sincronização.', $resposta->status());
        }
    }
}
