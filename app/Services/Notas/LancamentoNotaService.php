<?php

namespace App\Services\Notas;

use App\Classes\Tools;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use RuntimeException;

/**
 * Grava uma componente para vários estudantes e devolve a pauta recalculada.
 */
class LancamentoNotaService
{
    private NotaAvaliacaoService $consulta;

    public function __construct(NotaAvaliacaoService $consulta)
    {
        $this->consulta = $consulta;
    }

    public function guardar(array $dados): array
    {
        $dliId = trim((string) ($dados['dli_id'] ?? ''));
        $professorStamp = trim((string)
            ($dados['professorstamp'] ?? ''));
        $codigo = strtoupper(trim((string)
            ($dados['codigo_componente'] ?? '')));
        $utilizador = trim((string) ($dados['utilizador'] ?? ''));
        $notas = $dados['notas'] ?? [];

        $atribuicaoValida = DB::table('disciplinaalicionar')
            ->where('dli_id', $dliId)
            ->where('ProfessorStamp', $professorStamp)
            ->where('Activo', 1)
            ->exists();

        if (!$atribuicaoValida) {
            throw new InvalidArgumentException(
                'O professor não possui uma atribuição activa para esta pauta.'
            );
        }

        $filtros = $this->filtrosLancamento(
            $dliId,
            $professorStamp,
            $codigo
        );
        $contexto = $this->consulta->consultar($filtros);

        if (($contexto['total'] ?? 0) === 0) {
            throw new InvalidArgumentException(
                'A atribuição não possui estudantes disponíveis.'
            );
        }

        $registos = collect($contexto['registos']);
        $porStamp = collect();

        foreach ($registos as $registo) {
            $principal = trim((string)
                ($registo['disciplina']
                    ['disciplina_estudante_stamp'] ?? ''));
            $aliases = $registo['disciplina']
                ['disciplina_estudante_stamps'] ?? [$principal];
            $aliases[] = $principal;

            foreach (array_unique($aliases) as $alias) {
                $porStamp->put(trim((string) $alias), $registo);
            }
        }

        $recebidos = collect($notas)->pluck(
            'disciplinaestudantestamp'
        );

        if ($recebidos->unique()->count() !== $recebidos->count()) {
            throw new InvalidArgumentException(
                'O pedido contém estudantes repetidos.'
            );
        }

        $gruposRecebidos = collect($notas)->map(function ($item) use (
            $porStamp
        ) {
            $registo = $porStamp->get(
                $item['disciplinaestudantestamp']
            );

            if (!is_array($registo)) {
                return '__INVALIDO__' .
                    $item['disciplinaestudantestamp'];
            }

            return $registo['disciplina']
                ['disciplina_estudante_stamp'] ?? null;
        });

        if (
            $gruposRecebidos->filter()->unique()->count() !==
            $gruposRecebidos->filter()->count()
        ) {
            throw new InvalidArgumentException(
                'O pedido repete o mesmo estudante por identificadores ' .
                'antigos diferentes.'
            );
        }

        foreach ($notas as $item) {
            $stamp = $item['disciplinaestudantestamp'];
            $registo = $porStamp->get($stamp);

            if ($registo === null) {
                throw new InvalidArgumentException(
                    'O estudante ' . $stamp .
                    ' não pertence à atribuição informada.'
                );
            }

            if (!(bool) ($registo['lancamento']['permitido'] ?? false)) {
                throw new InvalidArgumentException(
                    'Não é permitido lançar ' . $codigo . ' para ' .
                    $registo['estudante']['nome'] . ': ' .
                    ($registo['lancamento']['motivo'] ??
                        'componente indisponível.')
                );
            }
        }

        DB::transaction(function () use (
            $notas,
            $porStamp,
            $codigo,
            $utilizador
        ) {
            foreach ($notas as $item) {
                $registo = $porStamp->get(
                    $item['disciplinaestudantestamp']
                );
                $componente = collect($registo['componentes'])
                    ->first(fn ($linha) =>
                        strcasecmp(
                            (string) ($linha['codigo'] ?? ''),
                            $codigo
                        ) === 0
                    );

                if ($componente === null) {
                    throw new InvalidArgumentException(
                        'O componente ' . $codigo .
                        ' não existe na regra aplicável.'
                    );
                }

                $origem = strtoupper((string)
                    ($componente['origem_nota'] ?? ''));

                if ($origem === 'TESTE') {
                    $this->guardarTeste(
                        $item,
                        $registo,
                        $componente,
                        $utilizador
                    );
                } elseif (in_array($origem, [
                    'EXAME_NORMAL',
                    'EXAME_RECORRENCIA',
                    'EXAME_ESPECIAL',
                ], true)) {
                    $this->guardarExame(
                        $item,
                        $registo,
                        $componente,
                        $utilizador
                    );
                } else {
                    throw new InvalidArgumentException(
                        'A origem ' . $origem .
                        ' não admite lançamento manual.'
                    );
                }
            }
        }, 3);

        return $this->consulta->consultar($filtros);
    }

    private function guardarTeste(
        array $item,
        array $registo,
        array $componente,
        string $utilizador
    ): void {
        $stamp = $this->stampPrincipal(
            $registo,
            $item['disciplinaestudantestamp']
        );
        $stamps = $this->stampsLogicos($registo, $stamp);
        $descricao = trim((string) $componente['descricao']);
        $agora = now()->format('Y-m-d H:i:s.v');
        $this->obterBloqueioLogico($stamps, $componente['codigo']);
        $linhas = DB::table('teste')
            ->whereIn('DisciplinaEstudanteStamp', $stamps)
            ->whereRaw(
                'LTRIM(RTRIM(descricao)) = ?',
                [$descricao]
            )
            ->whereNull('deleted_at')
            ->orderByRaw('COALESCE(updated_at, created_at) DESC')
            ->orderBy('tes_id', 'desc')
            ->lockForUpdate()
            ->get();

        $this->validarVersao(
            $item['actualizado_em'],
            $this->versaoMaisRecente($linhas),
            $registo['estudante']['nome'],
            $componente['descricao']
        );

        if ($item['operacao'] === 'REMOVER') {
            if ($linhas->isNotEmpty()) {
                DB::table('teste')
                    ->whereIn('tes_id', $linhas->pluck('tes_id')->all())
                    ->update([
                        'deleted_at' => $agora,
                        'updated_at' => $agora,
                        'alterou' => $utilizador,
                    ]);
            }

            return;
        }

        $principal = $linhas->first(fn ($linha) =>
            strcasecmp(
                trim((string) $linha->DisciplinaEstudanteStamp),
                $stamp
            ) === 0
        );

        if ($principal === null) {
            DB::table('teste')->insert([
                'tes_id' => $this->novoStamp(),
                'DisciplinaEstudanteStamp' => $stamp,
                'tes_valor' => $item['nota'],
                'Ano' => $registo['curso']['frequencia'],
                'descricao' => $descricao,
                'created_at' => $agora,
                'updated_at' => $agora,
                'inseriu' => $utilizador,
                'alterou' => $utilizador,
            ]);
            $duplicados = $linhas->pluck('tes_id')->all();
        } else {
            DB::table('teste')
                ->where('tes_id', $principal->tes_id)
                ->update([
                    'tes_valor' => $item['nota'],
                    'Ano' => $registo['curso']['frequencia'],
                    'updated_at' => $agora,
                    'alterou' => $utilizador,
                ]);
            $duplicados = $linhas
                ->reject(fn ($linha) =>
                    (string) $linha->tes_id ===
                    (string) $principal->tes_id
                )
                ->pluck('tes_id')
                ->all();
        }

        if (count($duplicados) > 0) {
            DB::table('teste')
                ->whereIn('tes_id', $duplicados)
                ->update([
                    'deleted_at' => $agora,
                    'updated_at' => $agora,
                    'alterou' => $utilizador,
                ]);
        }
    }

    private function guardarExame(
        array $item,
        array $registo,
        array $componente,
        string $utilizador
    ): void {
        $stamp = $this->stampPrincipal(
            $registo,
            $item['disciplinaestudantestamp']
        );
        $stamps = $this->stampsLogicos($registo, $stamp);
        $agora = now()->format('Y-m-d H:i:s.v');
        $this->obterBloqueioLogico($stamps, 'EXAMES');
        $linhas = DB::table('exames')
            ->whereIn('DisciplinaEstudanteStamp', $stamps)
            ->whereNull('deleted_at')
            ->orderByRaw('COALESCE(updated_at, created_at) DESC')
            ->orderBy('ExameStamp', 'desc')
            ->lockForUpdate()
            ->get();

        $this->validarVersao(
            $item['actualizado_em'],
            $this->versaoMaisRecente($linhas),
            $registo['estudante']['nome'],
            $componente['descricao']
        );

        $coluna = $this->colunaExame(
            (string) $componente['origem_nota']
        );
        $valor = $item['operacao'] === 'REMOVER'
            ? null
            : $item['nota'];

        $consolidadas = [
            'NotaExame' =>
                $this->notaMaisRecente($linhas, 'NotaExame'),
            'NotaExameRecor' =>
                $this->notaMaisRecente($linhas, 'NotaExameRecor'),
            'NotaExameEspec' =>
                $this->notaMaisRecente($linhas, 'NotaExameEspec'),
        ];
        $consolidadas[$coluna] = $valor;
        $principal = $linhas->first(fn ($linha) =>
            strcasecmp(
                trim((string) $linha->DisciplinaEstudanteStamp),
                $stamp
            ) === 0
        );
        $temAlgumaNota = collect($consolidadas)
            ->contains(fn ($nota) => $nota !== null && $nota !== '');

        if ($principal === null && $temAlgumaNota) {
            DB::table('exames')->insert(array_merge($consolidadas, [
                'ExameStamp' => $this->novoStamp(),
                'DisciplinaEstudanteStamp' => $stamp,
                'Ano' => $registo['curso']['frequencia'],
                'Descricao' => $componente['descricao'],
                'created_at' => $agora,
                'updated_at' => $agora,
                'Inseriu' => $utilizador,
                'Alterou' => $utilizador,
            ]));
            $duplicados = $linhas->pluck('ExameStamp')->all();
        } elseif ($principal !== null) {
            DB::table('exames')
                ->where('ExameStamp', $principal->ExameStamp)
                ->update(array_merge($consolidadas, [
                    'Ano' => $registo['curso']['frequencia'],
                    'Descricao' => $componente['descricao'],
                    'updated_at' => $agora,
                    'Alterou' => $utilizador,
                ]));
            $duplicados = $linhas
                ->reject(fn ($linha) =>
                    (string) $linha->ExameStamp ===
                    (string) $principal->ExameStamp
                )
                ->pluck('ExameStamp')
                ->all();
        } else {
            $duplicados = $linhas->pluck('ExameStamp')->all();
        }

        if (count($duplicados) > 0) {
            DB::table('exames')
                ->whereIn('ExameStamp', $duplicados)
                ->update([
                    'deleted_at' => $agora,
                    'updated_at' => $agora,
                    'Alterou' => $utilizador,
                ]);
        }
    }

    private function validarVersao(
        ?string $esperada,
        ?string $actual,
        string $estudante,
        string $componente
    ): void {
        $esperada = $this->normalizarVersao($esperada);
        $actual = $this->normalizarVersao($actual);

        if ($esperada !== $actual) {
            throw new LogicException(
                'A nota de ' . $componente . ' de ' . $estudante .
                ' foi alterada por outro utilizador. Actualize a pauta ' .
                'antes de guardar novamente.'
            );
        }
    }

    private function versaoMaisRecente(Collection $linhas): ?string
    {
        if ($linhas->isEmpty()) {
            return null;
        }

        $versoes = $linhas->map(function ($linha) {
            return $linha->updated_at ?? $linha->created_at ?? null;
        })->filter();

        if ($versoes->isEmpty()) {
            return null;
        }

        return (string) $versoes->sortDesc()->first();
    }

    private function normalizarVersao(?string $valor): ?string
    {
        if ($valor === null || trim($valor) === '') {
            return null;
        }

        return trim(str_replace('T', ' ', $valor));
    }

    private function notaMaisRecente(
        Collection $linhas,
        string $coluna
    ): ?float
    {
        $linha = $linhas->first(fn ($registo) =>
            $registo->{$coluna} !== null &&
            $registo->{$coluna} !== ''
        );

        return $linha === null ? null : (float) $linha->{$coluna};
    }

    private function colunaExame(string $origem): string
    {
        switch (strtoupper(trim($origem))) {
            case 'EXAME_NORMAL':
                return 'NotaExame';
            case 'EXAME_RECORRENCIA':
                return 'NotaExameRecor';
            case 'EXAME_ESPECIAL':
                return 'NotaExameEspec';
            default:
                throw new InvalidArgumentException(
                    'Origem de exame inválida.'
                );
        }
    }

    private function stampsLogicos(array $registo, string $padrao): array
    {
        $stamps = $registo['disciplina']
            ['disciplina_estudante_stamps'] ?? [$padrao];
        $stamps[] = $padrao;

        return collect($stamps)
            ->filter()
            ->map(fn ($valor) => trim((string) $valor))
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    private function stampPrincipal(array $registo, string $padrao): string
    {
        $principal = trim((string) ($registo['disciplina']
            ['disciplina_estudante_stamp'] ?? ''));
        return $principal === '' ? trim($padrao) : $principal;
    }

    private function obterBloqueioLogico(
        array $stamps,
        string $componente
    ): void {
        $recurso = 'SIGAM_NOTA_' . hash(
            'sha256',
            implode('|', $stamps) . '|' . strtoupper($componente)
        );
        $resultado = DB::selectOne(
            "DECLARE @Codigo int; " .
            "EXEC @Codigo = sys.sp_getapplock " .
            "@Resource = ?, @LockMode = 'Exclusive', " .
            "@LockOwner = 'Transaction', @LockTimeout = 10000; " .
            'SELECT @Codigo AS Codigo;',
            [$recurso]
        );
        $codigo = (int) ($resultado->Codigo ?? -999);

        if ($codigo < 0) {
            throw new RuntimeException(
                'Não foi possível bloquear o lançamento concorrente.'
            );
        }
    }

    private function novoStamp(): string
    {
        return Tools::criarStamp() . bin2hex(random_bytes(4));
    }

    private function filtrosLancamento(
        string $dliId,
        string $professorStamp,
        string $codigo
    ): array {
        return [
            'modo' => 'LANCAMENTO',
            'pestamp' => null,
            'cursostamp' => null,
            'tur_id' => null,
            'dli_id' => $dliId,
            'professorstamp' => $professorStamp,
            'codigo_componente' => $codigo,
            'disciplinaestudantestamp' => null,
            'curso' => null,
            'grau' => null,
            'edicao' => null,
            'periodo' => null,
            'anoacademico' => null,
            'frequencia' => null,
            'turma' => null,
            'dis_id' => null,
            'disciplina' => null,
            'limite' => 5000,
        ];
    }
}
