<?php

namespace App\Support;

use App\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class CalendarioAgenda
{
    private function hoje(): CarbonImmutable
    {
        return CarbonImmutable::today(config('services.agenda.fuso', 'Africa/Maputo'));
    }

    public function confirmarPerfil(string $email, string $perfil): void
    {
        $inicio = $this->hoje();
        $this->consultar($email, $perfil, $inicio, $inicio->addDay());
    }

    private function consultar(string $email, string $perfil, CarbonImmutable $inicio, CarbonImmutable $fim): array
    {
        $url = AgendaEndpoint::url(config('services.agenda.url'));
        $token = (string) config('services.agenda.token');
        if ($url === null || trim($token) === '') {
            throw new RuntimeException('Agenda indisponível.');
        }
        $resposta = Http::acceptJson()->asJson()->withToken($token)->withoutRedirecting()
            ->connectTimeout(AgendaEndpoint::LIGACAO_SEGUNDOS)->timeout(AgendaEndpoint::CONSULTA_SEGUNDOS)
            ->post($url.'/agenda/consulta', [
                'email' => $email, 'perfil' => $perfil, 'incluir_indicadores' => false, 'incluir_aniversarios' => false,
                'inicio' => $inicio->toDateString(), 'fim' => $fim->toDateString(),
            ]);
        $eventos = $resposta->json('data.eventos');
        if (!$resposta->successful() || $resposta->json('status') !== true || !is_array($eventos) || !array_is_list($eventos)
            || $resposta->json('data.perfil', $perfil) !== $perfil) {
            throw new RuntimeException('A consulta da agenda não ficou completa.');
        }

        return $eventos;
    }

    /** Eventos comuns ao ficheiro iCalendar e ao calendário privado do Google. */
    public function janela(string $email, string $perfil, string $titular): array
    {
        // O limite da API é de 95 dias por pedido, com fim exclusivo.
        $inicio = $this->hoje()->subDays(30);
        $fim = $inicio->addDays(180);
        $eventos = [];
        for ($de = $inicio; $de < $fim; $de = $de->addDays(90)) {
            foreach ($this->consultar($email, $perfil, $de, $de->addDays(90)) as $evento) {
                if (!is_array($evento) || !is_scalar($evento['id'] ?? null) || trim((string) $evento['id']) === '') {
                    throw new RuntimeException('Evento incompleto.');
                }
                $eventos[(string) $evento['id']] = $evento;
            }
        }

        // O Portal apresenta estes eventos gerais a todos os perfis. Usar a mesma
        // chave da publicação institucional, evitando duplicados entre fontes.
        $locais = Event::query()->where('start', '<', $fim->toDateTimeString())
            ->where(function ($q) use ($inicio) {
                $q->where('end', '>', $inicio->toDateTimeString())
                    ->orWhere('start', '>=', $inicio->toDateTimeString());
            })->get(['id', 'title', 'start', 'end', 'allDay']);
        foreach ($locais as $local) {
            $id = 'portal-'.$local->getKey();
            $eventos[$id] = ['id' => $id, 'tipo' => 'Actividade', 'title' => $local->title,
                'start' => $local->start, 'end' => $local->end, 'allDay' => (bool) $local->allDay];
        }

        $publicaveis = [];
        ksort($eventos, SORT_STRING);
        foreach ($eventos as $evento) {
            $dados = $this->normalizar($evento);
            if ($dados && $dados['inicio'] < $fim && ($dados['fim'] ? $dados['fim'] > $inicio : $dados['inicio'] >= $inicio)) {
                $chave = hash_hmac('sha256', (string) $evento['id'], $titular);
                $publicaveis[$chave] = $dados;
            }
        }

        return ['inicio' => $inicio, 'fim' => $fim, 'eventos' => $publicaveis];
    }

    public function gerar(string $email, string $perfil, string $titular): string
    {
        $eventos = $this->janela($email, $perfil, $titular)['eventos'];
        $nome = ['professor' => 'Docente', 'estudante' => 'Estudante', 'funcionario' => 'Funcionário'][$perfil];
        $linhas = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//SIGA//Agenda Academica//PT',
            'CALSCALE:GREGORIAN', 'X-WR-CALNAME:SIGA · '.$nome];
        $agora = CarbonImmutable::now('UTC')->format('Ymd\THis\Z');
        foreach ($eventos as $chave => $evento) {
            array_push($linhas, ...$this->formatar($evento, $chave, $agora));
        }
        $linhas[] = 'END:VCALENDAR';

        return implode("\r\n", array_map([$this, 'dobrar'], $linhas))."\r\n";
    }

    private function normalizar(array $evento): ?array
    {
        $estado = mb_strtolower(trim((string) ($evento['estado'] ?? $evento['status'] ?? '')));
        if (in_array($estado, ['cancelado', 'cancelada', 'anulado', 'anulada', 'cancelled', 'canceled'], true)) {
            return null;
        }
        $tipo = trim((string) ($evento['tipo'] ?? 'Actividade'));
        $titulo = trim((string) ($evento['title'] ?? ''));
        // Não exportar aniversários, indicadores financeiros ou texto livre das descrições.
        if (preg_match('/anivers[aá]rio|birthday|propina|pagamento|saldo da bolsa|situa[cç][aã]o financeira/iu', $tipo.' '.$titulo)
            || !in_array(mb_strtolower($tipo), ['aula', 'teste', 'teste especial', 'exame', 'exame especial',
                'actividade', 'atividade', 'autorização', 'defesa', 'evento'], true)) {
            return null;
        }
        if ($titulo === '' || empty($evento['start'])) {
            throw new RuntimeException('Evento sem título ou data.');
        }
        $fuso = config('services.agenda.fuso', 'Africa/Maputo');
        $inicio = CarbonImmutable::parse($evento['start'], $fuso);
        $fim = empty($evento['end']) ? null : CarbonImmutable::parse($evento['end'], $fuso);
        $dia = (bool) ($evento['allDay'] ?? false);
        if ($dia) {
            $inicio = $inicio->setTimezone($fuso)->startOfDay();
            $fim = $fim?->setTimezone($fuso)->startOfDay();
            if (!$fim || $fim <= $inicio) {
                $fim = $inicio->addDay();
            }
        } elseif (!$fim || $fim <= $inicio || !empty($evento['fim_tecnico'])) {
            $fim = null;
        }
        $prefixo = in_array(mb_strtolower($tipo), ['actividade', 'atividade', 'evento'], true)
            || str_starts_with(mb_strtolower($titulo), mb_strtolower($tipo)) ? '' : $tipo.' · ';
        $descricao = [];
        foreach (['disciplina' => 'Disciplina', 'turma' => 'Turma', 'curso' => 'Curso'] as $campo => $rotulo) {
            if (!empty($evento[$campo])) {
                $descricao[] = $rotulo.': '.$evento[$campo];
            }
        }
        return [
            'titulo' => $prefixo.$titulo, 'sala' => (string) ($evento['sala'] ?? ''),
            'descricao' => implode("\n", $descricao), 'inicio' => $inicio, 'fim' => $fim, 'dia' => $dia,
        ];
    }

    private function formatar(array $evento, string $chave, string $agora): array
    {
        $linhas = ['BEGIN:VEVENT', 'UID:'.$chave.'@agenda.siga', 'DTSTAMP:'.$agora, 'CLASS:PRIVATE'];
        $inicio = $evento['inicio'];
        $fim = $evento['fim'];
        if ($evento['dia']) {
            $linhas[] = 'DTSTART;VALUE=DATE:'.$inicio->format('Ymd');
            $linhas[] = 'DTEND;VALUE=DATE:'.$fim->format('Ymd');
        } else {
            $linhas[] = 'DTSTART:'.$inicio->utc()->format('Ymd\THis\Z');
            if ($fim) {
                $linhas[] = 'DTEND:'.$fim->utc()->format('Ymd\THis\Z');
            }
        }
        $linhas[] = 'SUMMARY:'.$this->texto($evento['titulo']);
        if ($evento['sala'] !== '') {
            $linhas[] = 'LOCATION:'.$this->texto($evento['sala']);
        }
        if ($evento['descricao'] !== '') {
            $linhas[] = 'DESCRIPTION:'.$this->texto($evento['descricao']);
        }
        $linhas[] = 'END:VEVENT';

        return $linhas;
    }

    private function texto(string $texto): string
    {
        $texto = preg_replace('/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/', '', $texto);

        return strtr($texto, ["\\" => "\\\\", "\r\n" => "\\n", "\r" => "\\n", "\n" => "\\n", ',' => '\\,', ';' => '\\;']);
    }

    // RFC 5545, secção 3.1. O espaço da linha de continuação também ocupa um octeto.
    private function dobrar(string $linha): string
    {
        $resultado = '';
        while (strlen($linha) > 75) {
            $parte = mb_strcut($linha, 0, 75, 'UTF-8');
            $resultado .= $parte."\r\n";
            $linha = ' '.substr($linha, strlen($parte));
        }

        return $resultado.$linha;
    }
}
