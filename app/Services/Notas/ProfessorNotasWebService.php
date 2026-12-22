<?php

namespace App\Services\Notas;

use InvalidArgumentException;

class ProfessorNotasWebService
{
    private ClienteNotasApi $cliente;

    public function __construct(ClienteNotasApi $cliente)
    {
        $this->cliente = $cliente;
    }

    /**
     * Obtém a pauta e abre uma única componente para lançamento.
     * As demais componentes continuam visíveis apenas para consulta.
     */
    public function carregar(
        string $tipo,
        array $contexto,
        ?string $codigoComponente = null
    ): array {
        $tipo = $this->normalizarTipo($tipo);
        $dliId = trim((string) ($contexto['dli_id'] ?? ''));

        /*
         * O portal SIGAM já mantém o utilizador autenticado em session('user').
         * O contexto continua a ter prioridade para permitir reutilização e
         * testes; quando não vier preenchido, usamos o e-mail da sessão.
         */
        $emailProfessor = trim((string) (
            $contexto['email_professor']
                ?? data_get(session('user', []), 'email', '')
        ));

        if ($dliId === '') {
            throw new InvalidArgumentException(
                'Não foi possível identificar a atribuição do docente.'
            );
        }

        if ($emailProfessor === '') {
            throw new InvalidArgumentException(
                'Não foi possível identificar o e-mail do professor autenticado.'
            );
        }

        /*
         * A primeira chamada usa a atribuição apenas como contexto. Não
         * exige que DisciplinaEstudante.dli_id seja o mesmo, pois o professor
         * pode ter sido substituído. A API devolve o professor actual e o
         * catálogo da regra; nenhum valor de professor vindo do navegador é
         * aceite.
         */
        $base = $this->cliente->consultar([
            'modo' => 'LANCAMENTO',
            'dli_id' => $dliId,
            'email_professor' => $emailProfessor,
            'codigo_componente' => '__CATALOGO__',
            'limite' => 1000,
        ]);

        $registosBase = $base['registos'] ?? [];

        if (!is_array($registosBase) || count($registosBase) === 0) {
            throw new InvalidArgumentException(
                'Não foram encontrados estudantes para esta pauta.'
            );
        }

        $primeiro = $registosBase[0];
        $professorStamp = trim((string)
            ($primeiro['atribuicao']['professorstamp'] ?? ''));

        if ($professorStamp === '') {
            throw new InvalidArgumentException(
                'A atribuição não possui professor associado.'
            );
        }

        $componentes = $this->catalogoComponentes(
            $registosBase,
            $tipo
        );

        $componentesLancaveis = array_values(array_filter(
            $componentes,
            fn (array $componente) =>
                (bool) ($componente['autorizado_lancamento'] ?? false)
        ));
        $registosBaseExibicao = $this->filtrarRegistosPorTipo(
            $registosBase,
            $tipo
        );

        if (count($componentesLancaveis) === 0) {
            if (trim((string) $codigoComponente) !== '') {
                throw new InvalidArgumentException(
                    'A autorização para lançar esta nota não existe ' .
                    'ou já expirou.'
                );
            }

            return [
                'tipo' => $tipo,
                'total' => count($registosBaseExibicao),
                'registos' => $registosBaseExibicao,
                'componentes' => $componentes,
                'componentes_lancaveis' => [],
                'codigo_componente' => '',
                'componente_seleccionado' => null,
                'professorstamp' => $professorStamp,
                'dli_id' => $dliId,
                'curso' => $primeiro['curso'] ?? [],
                'disciplina' => $primeiro['disciplina'] ?? [],
                'regra' => $primeiro['regra'] ?? null,
                'mensagem_autorizacao' =>
                    'Não existe autorização activa, geral ou pessoal, ' .
                    'para lançar notas nesta pauta.',
            ];
        }

        $codigo = strtoupper(trim((string) $codigoComponente));
        $codigosValidos = array_column(
            $componentesLancaveis,
            'codigo'
        );

        if ($codigo === '') {
            $codigo = $codigosValidos[0];
        }

        if (!in_array($codigo, $codigosValidos, true)) {
            throw new InvalidArgumentException(
                'A componente seleccionada não pertence a esta pauta.'
            );
        }

        $lancamento = $this->cliente->consultar([
            'modo' => 'LANCAMENTO',
            'dli_id' => $dliId,
            'professorstamp' => $professorStamp,
            'email_professor' => $emailProfessor,
            'codigo_componente' => $codigo,
            'limite' => 1000,
        ]);

        $registos = $lancamento['registos'] ?? [];

        if (!is_array($registos)) {
            throw new InvalidArgumentException(
                'A atribuição não está activa ou não permite este lançamento.'
            );
        }

        $registos = $this->filtrarRegistosPorTipo(
            $registos,
            $tipo
        );
        $primeiroResultado = $registos[0] ?? $primeiro;

        return [
            'tipo' => $tipo,
            'total' => count($registos),
            'registos' => $registos,
            'componentes' => $componentes,
            'componentes_lancaveis' => $componentesLancaveis,
            'codigo_componente' => $codigo,
            'componente_seleccionado' => $this->componentePorCodigo(
                $componentesLancaveis,
                $codigo
            ),
            'professorstamp' => $professorStamp,
            'dli_id' => $dliId,
            'curso' => $primeiroResultado['curso'] ?? [],
            'disciplina' => $primeiroResultado['disciplina'] ?? [],
            'regra' => $primeiroResultado['regra'] ?? null,
        ];
    }

    /**
     * Guarda apenas a componente actualmente aberta. Desta forma não há
     * gravações parciais entre Teste 1, Teste 2, Exame, etc.
     */
    public function guardar(
        string $tipo,
        array $contexto,
        string $codigoComponente,
        array $itensFormulario,
        string $utilizador
    ): array {
        $pautaActual = $this->carregar(
            $tipo,
            $contexto,
            $codigoComponente
        );

        $permitidos = [];

        foreach ($pautaActual['registos'] as $registo) {
            $stamp = trim((string)
                ($registo['disciplina']['disciplina_estudante_stamp']
                    ?? ''));

            if ($stamp !== '') {
                $permitidos[$stamp] = $registo;
            }
        }

        $notas = [];

        foreach ($itensFormulario as $item) {
            if (!is_array($item)) {
                continue;
            }

            $stamp = trim((string)
                ($item['disciplinaestudantestamp'] ?? ''));

            if ($stamp === '' || !isset($permitidos[$stamp])) {
                throw new InvalidArgumentException(
                    'Foi recebida uma inscrição que não pertence à pauta.'
                );
            }

            $registo = $permitidos[$stamp];
            $lancamento = $registo['lancamento'] ?? [];
            $permissoes = $registo['permissoes'] ?? [];
            $remover = filter_var(
                $item['remover'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            );
            $notaTexto = trim((string) ($item['nota'] ?? ''));
            $temNotaActual = (bool)
                ($lancamento['tem_nota'] ?? false);

            if ($remover) {
                if (!$temNotaActual) {
                    continue;
                }

                if (!($permissoes['pode_remover'] ?? false)) {
                    throw new InvalidArgumentException(
                        'Não é permitido remover a nota de ' .
                        ($registo['estudante']['nome'] ?? 'um estudante') . '.'
                    );
                }

                $notas[] = [
                    'disciplinaestudantestamp' => $stamp,
                    'operacao' => 'REMOVER',
                    'actualizado_em' => $this->versaoDoFormulario($item),
                ];
                continue;
            }

            /* Campo vazio sem a opção Remover significa: não alterar. */
            if ($notaTexto === '') {
                continue;
            }

            $notaNormalizada = str_replace(',', '.', $notaTexto);

            if (!is_numeric($notaNormalizada)) {
                throw new InvalidArgumentException(
                    'A nota de ' .
                    ($registo['estudante']['nome'] ?? 'um estudante') .
                    ' não é numérica.'
                );
            }

            $nota = (float) $notaNormalizada;

            if ($nota < 0 || $nota > 20) {
                throw new InvalidArgumentException(
                    'A nota deve estar entre 0 e 20.'
                );
            }

            if (!($permissoes['pode_lancar'] ?? false)) {
                throw new InvalidArgumentException(
                    $lancamento['motivo'] ??
                    'Este lançamento não é permitido.'
                );
            }

            $notaActual = $lancamento['nota'] ?? null;

            if ($temNotaActual && $notaActual !== null &&
                abs((float) $notaActual - $nota) < 0.000001) {
                continue;
            }

            $notas[] = [
                'disciplinaestudantestamp' => $stamp,
                'operacao' => 'GRAVAR',
                'nota' => $nota,
                'actualizado_em' => $this->versaoDoFormulario($item),
            ];
        }

        if (count($notas) === 0) {
            return [
                'alteradas' => 0,
                'data' => $pautaActual,
            ];
        }

        $resultado = $this->cliente->lancar([
            'dli_id' => $pautaActual['dli_id'],
            'professorstamp' => $pautaActual['professorstamp'],
            'codigo_componente' =>
                $pautaActual['codigo_componente'],
            'utilizador' => trim($utilizador),
            'notas' => $notas,
        ]);

        return [
            'alteradas' => count($notas),
            'data' => $resultado,
        ];
    }

    private function catalogoComponentes(
        array $registos,
        string $tipo
    ): array {
        $catalogo = [];

        foreach ($registos as $registo) {
            foreach (($registo['componentes'] ?? []) as $componente) {
                $codigo = strtoupper(trim((string)
                    ($componente['codigo'] ?? '')));
                $origem = strtoupper(trim((string)
                    ($componente['origem_nota'] ?? '')));

                if ($codigo === '' ||
                    !($componente['permite_lancamento'] ?? false) ||
                    !$this->origemPertenceAoTipo($origem, $tipo)) {
                    continue;
                }

                $catalogo[$codigo] = [
                    'codigo' => $codigo,
                    'descricao' => (string)
                        ($componente['descricao'] ?? $codigo),
                    'origem_nota' => $origem,
                    'ordem' => (int) ($componente['ordem'] ?? 0),
                    'peso' => $componente['peso'] ?? null,
                    'nota_minima' =>
                        $componente['nota_minima'] ?? null,
                    'autorizado_lancamento' => (bool)
                        ($componente['autorizado_lancamento'] ?? false),
                    'autorizacao' =>
                        $componente['autorizacao'] ?? null,
                ];
            }
        }

        $catalogo = array_values($catalogo);

        usort($catalogo, function (array $a, array $b) {
            $ordem = $a['ordem'] <=> $b['ordem'];
            return $ordem !== 0
                ? $ordem
                : strcmp($a['descricao'], $b['descricao']);
        });

        return $catalogo;
    }

    private function origemPertenceAoTipo(
        string $origem,
        string $tipo
    ): bool {
        if ($tipo === 'FREQUENCIA') {
            return $origem === 'TESTE';
        }

        return in_array($origem, [
            'EXAME_NORMAL',
            'EXAME_RECORRENCIA',
            'EXAME_ESPECIAL',
        ], true);
    }

    /**
     * Na pauta de exames entram somente estudantes admitidos na etapa de
     * frequência. Excluídos e dispensados permanecem apenas na pauta de
     * frequência.
     */
    private function filtrarRegistosPorTipo(
        array $registos,
        string $tipo
    ): array {
        if ($tipo !== 'EXAME') {
            return array_values($registos);
        }

        return array_values(array_filter(
            $registos,
            function (array $registo): bool {
                $resultado = $registo['calculo']
                    ['resultado_frequencia'] ?? [];
                $texto = strtoupper(trim((string)
                    (($resultado['codigo'] ?? '') . ' ' .
                        ($resultado['descricao'] ?? ''))));

                return str_contains($texto, 'ADMITID');
            }
        ));
    }

    private function componentePorCodigo(
        array $componentes,
        string $codigo
    ): array {
        foreach ($componentes as $componente) {
            if ($componente['codigo'] === $codigo) {
                return $componente;
            }
        }

        throw new InvalidArgumentException(
            'A componente seleccionada não existe.'
        );
    }

    private function versaoDoFormulario(array $item): ?string
    {
        $versao = trim((string) ($item['actualizado_em'] ?? ''));
        return $versao === '' ? null : $versao;
    }

    private function normalizarTipo(string $tipo): string
    {
        $tipo = strtoupper(trim($tipo));

        if (!in_array($tipo, ['FREQUENCIA', 'EXAME'], true)) {
            throw new InvalidArgumentException(
                'Tipo de pauta inválido.'
            );
        }

        return $tipo;
    }
}
