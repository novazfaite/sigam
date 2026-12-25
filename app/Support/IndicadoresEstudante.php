<?php

namespace App\Support;

use App\Classes\Tools;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

final class IndicadoresEstudante
{
    // Só depois da autorização da Agenda. Mesma API da instituição, sem enviar o
    // token da Agenda a outros módulos nem devolver fichas ou referências ao browser.
    public static function consultar(string $base, string $email): array
    {
        $dados = ['email' => Tools::aesEncriptar($email)];
        try {
            $respostas = Http::pool(function (Pool $pool) use ($base, $dados) {
                foreach (['plano' => 'discisplina_curso_estudenty', 'financas' => 'post_financa'] as $chave => $rota) {
                    $pool->as($chave)->acceptJson()->withoutRedirecting()->connectTimeout(4)->timeout(12)
                        ->post($base.'/'.$rota, $dados);
                }
            });
        } catch (ConnectionException $e) {
            return [];
        }

        $extra = [];
        $plano = self::dados($respostas['plano'] ?? null);
        if ($plano !== null && array_is_list($plano)) {
            // A grelha Disciplina vs Curso é o plano, não uma lista de inscrições.
            $unidades = [];
            foreach ($plano as $linha) {
                $nome = trim((string) ($linha['Disciplina'] ?? ''));
                if ($nome !== '') {
                    $curso = trim((string) ($linha['Curso'] ?? ''));
                    $unidades[mb_strtoupper($curso)][mb_strtoupper($nome)] = true;
                }
            }
            if ($unidades || !$plano) {
                $extra['disciplinas_plano'] = array_sum(array_map('count', $unidades));
            }
        }

        $saldos = self::dados($respostas['financas'] ?? null)['saldos'][0] ?? [];
        foreach (['debito' => 'movimentos_pagos', 'credito' => 'movimentos_por_pagar'] as $campo => $destino) {
            if (is_numeric($saldos[$campo] ?? null)) {
                $extra[$destino] = $saldos[$campo];
            }
        }

        return $extra;
    }

    private static function dados(mixed $resposta): ?array
    {
        if (!$resposta instanceof Response || !$resposta->successful() || $resposta->json('status') !== true) {
            return null;
        }

        $dados = $resposta->json('data');
        return is_array($dados) ? $dados : null;
    }
}
