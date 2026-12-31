<?php

namespace App\Support;

final class TextoAtendimento
{
    public static function assunto(array $item): string
    {
        $assunto = (string) ($item['assunto'] ?? '');
        if (!self::academico($item) || app()->getLocale() === 'pt') {
            return $assunto;
        }

        // O SIGA junta o serviço e a disciplina. Cada parte pode ter tradução própria.
        $partes = explode(' · ', $assunto, 2);

        return implode(' · ', array_map([TextoAcademico::class, 'traduzir'], $partes));
    }

    private static function academico(array $item): bool
    {
        return ($item['tipo'] ?? 'Documento') === 'Documento'
            && filter_var($item['pedido_academico'] ?? (($item['categoria'] ?? '') === 'Pedido académico'), FILTER_VALIDATE_BOOLEAN);
    }

    public static function autor(array $passo): string
    {
        $autor = $passo['autor'];
        if (in_array($autor, ['Estudante', 'Docente', 'Funcionário'], true)) {
            return __($autor);
        }

        return $autor === $passo['sector'] ? TextoAcademico::campo($passo, 'sector') : $autor;
    }

    public static function mensagem(array $item, array $passo): string
    {
        $texto = (string) $passo['mensagem'];
        if (app()->getLocale() === 'pt') {
            return $texto;
        }

        // Limitar a tradução aos modelos automáticos. As respostas das pessoas ficam intactas.
        if (self::academico($item) && $passo['autor'] === 'Estudante' && $passo['estado'] === 'Submetido'
            && $texto === $item['assunto']) {
            return self::assunto($item);
        }
        if ($passo['autor'] === 'SIGA') {
            if ($texto === $passo['estado']) {
                return TextoAcademico::estado($texto);
            }
            if ($passo['estado'] === 'Marcado'
                && preg_match('~^Prova marcada para (\d{2}/\d{2}/\d{4}) às (\d{2}:\d{2})(?: · Sala (.+))?$~u', $texto, $m)) {
                return __('Prova marcada para :data às :hora', ['data' => $m[1], 'hora' => $m[2]])
                    .(isset($m[3]) ? ' · '.__('Sala').' '.$m[3] : '');
            }
        }
        if ($passo['autor'] === $passo['sector']) {
            $sector = TextoAcademico::campo($passo, 'sector');

            return match ($texto) {
                'Encaminhado para '.$passo['sector'].'.' => __('Encaminhado para :sector.', ['sector' => $sector]),
                'Recebido em '.$passo['sector'].'.' => __('Recebido em :sector.', ['sector' => $sector]),
                default => $texto,
            };
        }

        return $texto;
    }
}
