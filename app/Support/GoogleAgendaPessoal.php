<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;
use SensitiveParameter;
use Throwable;

final class GoogleAgendaPessoal
{
    public const SCOPE = 'https://www.googleapis.com/auth/calendar.events.owned.readonly';

    private const EVENTOS = 'https://www.googleapis.com/calendar/v3/calendars/primary/events';
    private const FALHA = 'Não foi possível consultar o calendário pessoal do Google.';

    /** A autorização e o titular vêm da sessão do próprio utilizador. Não persistir a resposta. */
    public function consultar(
        #[SensitiveParameter] string $accessToken,
        #[SensitiveParameter] string $titular,
        string $inicio,
        string $fim
    ): array {
        if ($accessToken === '' || preg_match('/[\x00-\x20\x7F]/', $accessToken) || trim($titular) === '') {
            throw new InvalidArgumentException('A ligação ao calendário pessoal é inválida.');
        }
        $zona = new DateTimeZone(config('services.agenda.fuso', 'Africa/Maputo'));
        $de = $this->dia($inicio, $zona);
        $ate = $this->dia($fim, $zona);
        if (!$de || !$ate || $de >= $ate || $ate > $de->modify('+95 days')) {
            throw new InvalidArgumentException('O intervalo da agenda deve ser de 1 a 95 dias.');
        }

        $consulta = [
            'timeMin' => $de->format(DATE_ATOM),
            'timeMax' => $ate->format(DATE_ATOM),
            'timeZone' => $zona->getName(),
            'singleEvents' => 'true',
            'showDeleted' => 'false',
            'orderBy' => 'startTime',
            'maxResults' => 2500,
            'fields' => 'nextPageToken,items(id,iCalUID,status,summary,start(date,dateTime,timeZone),end(date,dateTime,timeZone),extendedProperties/private)',
        ];
        $paginas = [];
        $eventos = [];
        do {
            try {
                $resposta = Http::withToken($accessToken)->acceptJson()->withoutRedirecting()
                    ->connectTimeout(4)->timeout(12)->get(self::EVENTOS, $consulta);
            } catch (Throwable) {
                // A excepção HTTP original pode conter o pedido, os cabeçalhos ou a resposta.
                throw new RuntimeException(self::FALHA);
            }
            if (!$resposta->ok()) {
                throw new RuntimeException(self::FALHA, $resposta->status());
            }
            $pagina = $resposta->object();
            if (!is_object($pagina) || !is_array($pagina->items ?? [])) {
                throw new RuntimeException(self::FALHA);
            }
            foreach ($pagina->items ?? [] as $item) {
                if (is_object($item) && ($evento = $this->normalizar($item, $titular, $de, $ate))) {
                    // Cada ocorrência expandida tem o seu próprio id, ainda que partilhe o iCalUID.
                    $eventos[$evento['id']] = $evento;
                }
            }
            $proxima = $pagina->nextPageToken ?? null;
            if ($proxima !== null) {
                if (!is_string($proxima) || trim($proxima) === '' || isset($paginas[$proxima])) {
                    throw new RuntimeException(self::FALHA);
                }
                $paginas[$proxima] = true;
                $consulta['pageToken'] = $proxima;
            }
        } while ($proxima !== null);

        return array_values($eventos);
    }

    private function normalizar(
        #[SensitiveParameter] object $item,
        #[SensitiveParameter] string $titular,
        DateTimeImmutable $de,
        DateTimeImmutable $ate
    ): ?array {
        if (!is_string($item->id ?? null) || trim($item->id) === ''
            || !in_array($item->status ?? 'confirmed', ['confirmed', 'tentative'], true)
            || ($item->extendedProperties->private->sigaOrigem ?? null) === 'SIGA'
            || (is_string($item->iCalUID ?? null) && str_ends_with(strtolower(trim($item->iCalUID)), '@agenda.siga'))
            || !is_object($item->start ?? null) || !is_object($item->end ?? null)) {
            return null;
        }

        $todoDia = isset($item->start->date);
        $zona = $de->getTimezone();
        $inicio = $todoDia ? $this->dia($item->start->date, $zona) : $this->hora($item->start, $zona);
        $fim = $todoDia ? $this->dia($item->end->date ?? null, $zona) : $this->hora($item->end, $zona);
        if (!$inicio || !$fim || $inicio >= $fim || $fim <= $de || $inicio >= $ate) {
            return null;
        }

        // O fim de um evento de dia inteiro já é exclusivo, como no FullCalendar.
        $formato = $todoDia ? 'Y-m-d' : DATE_ATOM;

        return [
            'id' => 'google-'.hash_hmac('sha256', $item->id, $titular),
            'tipo' => 'Pessoal',
            'origem' => 'google',
            'title' => $this->titulo($item->summary ?? null),
            'start' => $inicio->format($formato),
            'end' => $fim->format($formato),
            'allDay' => $todoDia,
        ];
    }

    private function dia(mixed $valor, DateTimeZone $zona): ?DateTimeImmutable
    {
        if (!is_string($valor) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $valor)) {
            return null;
        }
        $dia = DateTimeImmutable::createFromFormat('!Y-m-d', $valor, $zona);

        return $dia && $dia->format('Y-m-d') === $valor ? $dia : null;
    }

    private function hora(#[SensitiveParameter] object $parte, DateTimeZone $zona): ?DateTimeImmutable
    {
        $valor = $parte->dateTime ?? null;
        if (!is_string($valor) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})?$/D', $valor)) {
            return null;
        }
        try {
            $fuso = isset($parte->timeZone) ? new DateTimeZone($parte->timeZone) : $zona;
            $hora = new DateTimeImmutable($valor, $fuso);

            return DateTimeImmutable::getLastErrors() ? null : $hora->setTimezone($zona);
        } catch (Throwable) {
            return null;
        }
    }

    private function titulo(#[SensitiveParameter] mixed $valor): string
    {
        $texto = is_string($valor) ? strip_tags(html_entity_decode($valor, ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
        $texto = preg_replace('~(?:https?://|www\.|(?:meet|drive|docs)\.google\.com/)\S+|\S+@\S+~iu', ' ', $texto);
        $texto = trim(preg_replace('/[\p{C}\p{Z}\s]+/u', ' ', $texto));

        return $texto === '' ? 'Compromisso pessoal' : mb_substr($texto, 0, 200);
    }
}
