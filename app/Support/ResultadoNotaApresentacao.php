<?php

namespace App\Support;

/**
 * Apresenta a decisão devolvida pela API, sem recalcular ou classificar notas.
 * Versão: 2026.10.08-RESULTADOS-POR-CONTEXTO-V12.
 */
final class ResultadoNotaApresentacao
{
    public static function deRegisto(
        array $registo,
        string $contexto = 'FINAL'
    ): array {
        $contexto = strtoupper(trim($contexto));
        $tipoCalculo = strtoupper(trim((string)
            ($registo['regra']['tipo_calculo'] ?? '')));
        $temEtapaExame = $tipoCalculo === 'FREQUENCIA_EXAME' ||
            ($tipoCalculo === '' && self::regraTemExame($registo));

        // Mestrado e outras regras sem etapa de exame usam a conclusão.
        if ($contexto === 'FREQUENCIA' && !$temEtapaExame) {
            $contexto = 'FINAL';
        }

        $qualitativo = str_contains(strtoupper((string)
            ($registo['regra']['tipo_resultado'] ?? '')), 'QUALIT');
        return self::deCalculo(
            $registo['calculo'] ?? [], $contexto, $qualitativo
        );
    }

    public static function deCalculo(
        array $calculo,
        string $contexto = 'AUTO',
        bool $qualitativo = false
    ): array {
        $contexto = strtoupper(trim($contexto));
        if (!in_array($contexto, ['AUTO', 'FREQUENCIA', 'EXAME', 'FINAL'], true)) {
            throw new \InvalidArgumentException('Contexto de resultado inválido.');
        }
        $apresentacao = [
            'resultado' => null,
            'origem' => null,
            'descricao' => '',
            'estado_visual' => 'neutro',
        ];

        $origens = $contexto === 'FREQUENCIA'
            ? ['resultado_frequencia']
            : ($contexto === 'AUTO'
                ? ['resultado_final', 'resultado_frequencia']
                : ['resultado_final']);
        $apenasConclusao = in_array($contexto, ['EXAME', 'FINAL'], true);

        if ($apenasConclusao &&
            (self::booleanoOuNulo($calculo['calculavel'] ?? null) !== true ||
             self::booleanoOuNulo($calculo['completo'] ?? null) !== true)) {
            $apresentacao['estado_visual'] = 'pendente';
            return $apresentacao;
        }

        foreach ($origens as $origem) {
            $resultado = $calculo[$origem] ?? null;
            if (!is_array($resultado)) {
                continue;
            }

            // Uma decisão de passagem a exame não é uma conclusão final.
            if ($apenasConclusao && !$qualitativo &&
                !self::eResultadoFinal($resultado)) {
                $apresentacao['estado_visual'] = 'pendente';
                continue;
            }

            $descricao = trim((string) ($resultado['descricao'] ?? ''));
            if ($descricao === '') {
                $descricao = trim((string) ($resultado['codigo'] ?? ''));
            }
            if ($descricao === '') {
                continue;
            }

            $apresentacao['resultado'] = $resultado;
            $apresentacao['origem'] = $origem;
            $apresentacao['descricao'] = $descricao;
            $bloqueia = self::booleanoOuNulo(
                $resultado['bloqueia_progressao'] ?? null
            );
            $completo = self::booleanoOuNulo($calculo['completo'] ?? null);
            $temPendencia = trim((string) ($calculo['pendencia'] ?? '')) !== '';

            if ($bloqueia === true) {
                $apresentacao['estado_visual'] = 'bloqueado';
            } elseif ($origem === 'resultado_final' &&
                $completo === false && $temPendencia) {
                $apresentacao['estado_visual'] = 'pendente';
            } elseif ($bloqueia === false) {
                $apresentacao['estado_visual'] = 'permitido';
            }

            return $apresentacao;
        }

        return $apresentacao;
    }

    private static function eResultadoFinal(array $resultado): bool
    {
        $codigo = strtoupper(trim((string) ($resultado['codigo'] ?? '')));
        $descricao = strtoupper(trim((string) ($resultado['descricao'] ?? '')));
        return in_array($codigo, ['APROVADO', 'REPROVADO'], true) ||
            in_array($descricao, ['APROVADO', 'REPROVADO'], true);
    }

    /**
     * Consulta do estudante: inclui também a conclusão por dispensa ou
     * exclusão. Não altera a elegibilidade para lançamento de exames.
     */
    public static function deveAparecerEmConsultaExame(array $registo): bool
    {
        if (self::deveAparecerEmExame($registo)) {
            return true;
        }

        $tipo = strtoupper(trim((string)
            ($registo['regra']['tipo_calculo'] ?? '')));
        if ($tipo !== 'FREQUENCIA_EXAME' && !self::regraTemExame($registo)) {
            return false;
        }

        return self::deRegisto($registo, 'FINAL')['resultado'] !== null;
    }

    /**
     * Indica se a regra possui uma etapa de exame, usando as componentes
     * devolvidas pela API. Não depende do grau, período ou nome da regra.
     */
    public static function regraTemExame(array $registo): bool
    {
        foreach (($registo['componentes'] ?? []) as $componente) {
            if (!is_array($componente)) {
                continue;
            }

            $origem = strtoupper(trim((string)
                ($componente['origem_nota'] ?? '')));

            if (str_starts_with($origem, 'EXAME_')) {
                return true;
            }
        }

        return false;
    }

    /**
     * A entrada na pauta de exames é uma decisão da API/regra. Uma nota de
     * exame já lançada mantém o registo consultável mesmo depois da decisão.
     */
    public static function deveAparecerEmExame(array $registo): bool
    {
        if (!self::regraTemExame($registo)) {
            return false;
        }

        $calculo = is_array($registo['calculo'] ?? null)
            ? $registo['calculo']
            : [];
        $resultadoFrequencia = is_array(
            $calculo['resultado_frequencia'] ?? null
        ) ? $calculo['resultado_frequencia'] : [];

        $exigeExame = self::booleanoOuNulo(
            $calculo['exige_exame'] ?? null
        ) === true || self::booleanoOuNulo(
            $resultadoFrequencia['exige_exame'] ?? null
        ) === true;

        if ($exigeExame) {
            return true;
        }

        foreach (($registo['componentes'] ?? []) as $componente) {
            if (!is_array($componente)) {
                continue;
            }

            $origem = strtoupper(trim((string)
                ($componente['origem_nota'] ?? '')));
            $temNota = self::booleanoOuNulo(
                $componente['tem_nota'] ?? null
            ) === true;

            if (str_starts_with($origem, 'EXAME_') && $temNota) {
                return true;
            }
        }

        return false;
    }

    /**
     * Em regras sem exame, a média final pertence à própria pauta de
     * frequência. A decisão é obtida das componentes da regra aplicada.
     */
    public static function mostrarMediaFinalNaFrequencia(
        array $registos
    ): bool {
        foreach ($registos as $registo) {
            if (!is_array($registo) || ($registo['regra'] ?? null) === null) {
                continue;
            }

            if (!self::regraTemExame($registo)) {
                return true;
            }
        }

        return false;
    }

    private static function booleanoOuNulo($valor): ?bool
    {
        if ($valor === null || $valor === '' || !is_scalar($valor)) {
            return null;
        }

        return filter_var($valor, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    }
}
