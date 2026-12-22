<?php

namespace App\Http\Controllers\Concerns;

use App\Classes\Tools;
use App\Services\Notas\ClienteNotasApi;
use App\Services\Notas\ClienteNotasApiException;
use App\Support\ResultadoNotaApresentacao;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;

/**
 * Consulta das notas do estudante através da API unificada.
 *
 * O Controller continua responsável apenas por sessão e navegação. A API é a
 * única responsável por seleccionar notas, aplicar regras e calcular médias.
 */
trait ConsultaNotasEstudanteUnificadas
{
    protected function abrirNotaFrequenciaUnificada()
    {
        $contexto = $this->consultarNotasDoEstudante();

        if (!is_array($contexto)) {
            return $contexto;
        }

        [, $registos, $dados] = $contexto;

        return view('notaFrequencia', [
            'title' => '',
            'locale' => App::getLocale(),
            'registos' => $registos->values()->all(),
            'registosRegra' => $registos->values()->all(),
            'total' => (int) ($dados['total'] ?? $registos->count()),
            'colunasComponentes' =>
                $this->colunasFrequenciaEstudante($registos),
            'mostrarMediaFinal' =>
                ResultadoNotaApresentacao::mostrarMediaFinalNaFrequencia(
                    $registos->all()
                ),
        ]);
    }

    protected function abrirNotaExameUnificada()
    {
        $contexto = $this->consultarNotasDoEstudante();

        if (!is_array($contexto)) {
            return $contexto;
        }

        [, $registos] = $contexto;

        $registosExame = $registos
            ->filter(fn ($registo) =>
                $this->deveAparecerNaConsultaDeExame($registo)
            )
            ->values();

        return view('notaExame', [
            'title' => '',
            'locale' => App::getLocale(),
            'registos' => $registosExame->all(),
            // Conserva todas as disciplinas para identificar a regra mesmo
            // quando nenhuma delas precisa aparecer na pauta de exames.
            'registosRegra' => $registos->values()->all(),
            'total' => $registosExame->count(),
            'colunasComponentes' =>
                $this->colunasExameEstudante($registosExame),
        ]);
    }

    /**
     * Retorna [dados da sessão, registos, resposta da API] ou uma resposta de
     * redireccionamento. O filtro curso + grau conserva o comportamento do
     * endpoint antigo, mas a identificação passa a ser feita pelo PeStamp.
     */
    private function consultarNotasDoEstudante()
    {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }

        $estudante = session('estudante.0');

        if (!is_array($estudante) || empty($estudante)) {
            return redirect()->route('home')->with('error', [
                'title' => 'Acesso Negado!',
                'message' => 'A sessão não identifica um estudante. ' .
                    'Entre novamente no sistema ou contacte o suporte.',
            ]);
        }

        /*
         * A API de login actual devolve p.pestamp com o alias "id". Os
         * restantes nomes são aceites para manter compatibilidade futura.
         */
        $peStamp = $this->primeiroTextoNaoVazio([
            $estudante['id'] ?? null,
            $estudante['pestamp'] ?? null,
            $estudante['peStamp'] ?? null,
            $estudante['PeStamp'] ?? null,
        ]);

        if ($peStamp === null) {
            return redirect()->route('home')->with('error', [
                'title' => 'Estudante não identificado',
                'message' => 'Não foi possível obter o PeStamp do estudante.',
            ]);
        }

        $filtros = [
            'modo' => 'ESTUDANTE',
            'pestamp' => $peStamp,
            'limite' => 5000,
        ];

        /*
         * PeStamp identifica a pessoa; CursoStamp identifica a inscrição.
         * O mesmo CursoStamp pode passar por várias turmas/anos, inclusive
         * quando o estudante repete. Por isso filtramos a inscrição, mas não
         * filtramos tur_id nem ano académico nesta consulta histórica.
         */
        $cursoStamp = $this->primeiroTextoNaoVazio([
            $estudante['cursostamp'] ?? null,
            $estudante['cursoStamp'] ?? null,
            $estudante['CursoStamp'] ?? null,
        ]);

        if ($cursoStamp !== null) {
            $filtros['cursostamp'] = $cursoStamp;
        }

        /*
         * O método antigo consultava todas as inscrições do estudante para o
         * curso e grau seleccionados. Não se restringe por dli_id, turma,
         * edição ou ano, para não esconder disciplinas repetidas/históricas.
         */
        $curso = $this->primeiroTextoNaoVazio([
            $estudante['curso'] ?? null,
            $estudante['Curso'] ?? null,
        ]);
        $grau = $this->primeiroTextoNaoVazio([
            $estudante['grau'] ?? null,
            $estudante['Grau'] ?? null,
        ]);

        if ($cursoStamp === null && $curso !== null) {
            $filtros['curso'] = $curso;
        }

        if ($grau !== null) {
            $filtros['grau'] = $grau;
        }

        $clienteNotas = app(ClienteNotasApi::class);

        try {
            /*
             * A primeira consulta mantém a pauta actual limpa: a API devolve
             * somente a tentativa mais recente de cada disciplina.
             */
            $dados = $clienteNotas->consultar($filtros);
        } catch (ClienteNotasApiException $erro) {
            return redirect()
                ->route('internal_error_server_e')
                ->with('internalErrorServer', [
                    'status' => $erro->statusHttp() ?? 503,
                    'title' => 'Não foi possível consultar as notas',
                    'message' => $erro->getMessage(),
                ]);
        } catch (\Throwable $erro) {
            report($erro);

            return redirect()
                ->route('internal_error_server_e')
                ->with('internalErrorServer', [
                    'status' => 500,
                    'title' => 'Erro ao consultar as notas',
                    'message' => 'Já estamos a trabalhar para resolver o problema.',
                ]);
        }

        /*
         * O histórico é complementar. Uma falha nesta segunda consulta não
         * deve impedir o estudante de visualizar as notas actuais.
         */
        $dadosHistoricos = ['registos' => []];

        try {
            $filtrosHistoricos = $filtros;
            $filtrosHistoricos['historico'] = true;
            $dadosHistoricos = $clienteNotas->consultar(
                $filtrosHistoricos
            );
        } catch (\Throwable $erro) {
            report($erro);
        }

        $registos = collect($dados['registos'] ?? [])
            ->filter(fn ($registo) => is_array($registo))
            ->sortBy(function ($registo) {
                $anoFrequencia = (int) data_get(
                    $registo,
                    'curso.ano_frequencia',
                    0
                );

                if ($anoFrequencia <= 0) {
                    $dataAnoFrequencia = (string) data_get(
                        $registo,
                        'curso.data_ano_frequencia',
                        ''
                    );

                    if (preg_match(
                        '/(?:19|20)\d{2}/',
                        $dataAnoFrequencia,
                        $partes
                    )) {
                        $anoFrequencia = (int) $partes[0];
                    }
                }

                return implode('|', [
                    (string) data_get($registo, 'curso.cursostamp', ''),
                    str_pad(
                        (string) $anoFrequencia,
                        4,
                        '0',
                        STR_PAD_LEFT
                    ),
                    (string) data_get($registo, 'curso.frequencia', ''),
                    (string) data_get($registo, 'curso.tur_id', ''),
                    (string) data_get($registo, 'disciplina.nome', ''),
                ]);
            })
            ->values();

        $historico = collect($dadosHistoricos['registos'] ?? [])
            ->filter(fn ($registo) => is_array($registo))
            ->values();

        $registos = $this->anexarHistoricoNotasEstudante(
            $registos,
            $historico
        );

        return [$estudante, $registos, $dados];
    }

    /**
     * Liga a cada tentativa actual apenas as tentativas anteriores da mesma
     * inscrição de curso e disciplina. A tentativa actual permanece sempre
     * como linha principal da tabela.
     */
    private function anexarHistoricoNotasEstudante(
        Collection $actuais,
        Collection $historico
    ): Collection {
        $historicoPorDisciplina = $historico->groupBy(
            fn (array $registo) =>
                $this->chaveHistoricoNotasEstudante($registo)
        );

        return $actuais->map(function (array $actual) use (
            $historicoPorDisciplina
        ) {
            $chave = $this->chaveHistoricoNotasEstudante($actual);
            $stampActual = trim((string) data_get(
                $actual,
                'disciplina.disciplina_estudante_stamp',
                ''
            ));
            $turmaActual = trim((string) data_get(
                $actual,
                'curso.tur_id',
                ''
            ));
            $anoActual = $this->anoFrequenciaNotasEstudante($actual);

            $anteriores = collect(
                $historicoPorDisciplina->get($chave, collect())
            )
                ->filter(function (array $tentativa) use (
                    $stampActual,
                    $turmaActual,
                    $anoActual
                ) {
                    $stamp = trim((string) data_get(
                        $tentativa,
                        'disciplina.disciplina_estudante_stamp',
                        ''
                    ));
                    $turma = trim((string) data_get(
                        $tentativa,
                        'curso.tur_id',
                        ''
                    ));
                    $ano = $this->anoFrequenciaNotasEstudante(
                        $tentativa
                    );

                    $mesmaTentativa = $stampActual !== '' &&
                        $stamp === $stampActual;

                    if (!$mesmaTentativa && $turmaActual !== '') {
                        $mesmaTentativa = $turma === $turmaActual;
                    }

                    if ($mesmaTentativa) {
                        return false;
                    }

                    return $anoActual <= 0 || $ano <= 0 ||
                        $ano <= $anoActual;
                })
                ->sortByDesc(function (array $tentativa) {
                    return sprintf(
                        '%04d|%s|%s',
                        $this->anoFrequenciaNotasEstudante($tentativa),
                        (string) data_get(
                            $tentativa,
                            'curso.tur_id',
                            ''
                        ),
                        (string) data_get(
                            $tentativa,
                            'disciplina.disciplina_estudante_stamp',
                            ''
                        )
                    );
                })
                ->values();

            $actual['historico'] = $anteriores->all();

            return $actual;
        })->values();
    }

    private function chaveHistoricoNotasEstudante(
        array $registo
    ): string {
        $cursoStamp = strtoupper(trim((string) data_get(
            $registo,
            'curso.cursostamp',
            ''
        )));
        $disciplinaId = strtoupper(trim((string) data_get(
            $registo,
            'disciplina.dis_id',
            ''
        )));

        if ($disciplinaId === '') {
            $disciplinaId = strtoupper(trim((string) data_get(
                $registo,
                'disciplina.nome',
                ''
            )));
        }

        return $cursoStamp . '|' . $disciplinaId;
    }

    private function anoFrequenciaNotasEstudante(
        array $registo
    ): int {
        $ano = (int) data_get(
            $registo,
            'curso.ano_frequencia',
            0
        );

        if ($ano > 0) {
            return $ano;
        }

        $data = (string) data_get(
            $registo,
            'curso.data_ano_frequencia',
            ''
        );

        if (preg_match('/(?:19|20)\d{2}/', $data, $partes)) {
            return (int) $partes[0];
        }

        return 0;
    }

    private function colunasFrequenciaEstudante(
        Collection $registos
    ): array {
        return $this->colunasComponentesEstudante(
            $registos,
            fn (string $origem) =>
                $origem !== 'CALCULADA' &&
                !str_starts_with($origem, 'EXAME_')
        );
    }

    private function colunasExameEstudante(Collection $registos): array
    {
        return $this->colunasComponentesEstudante(
            $registos,
            fn (string $origem) => str_starts_with($origem, 'EXAME_')
        );
    }

    private function colunasComponentesEstudante(
        Collection $registos,
        callable $aceitarOrigem
    ): array {
        $colunas = collect();

        foreach ($registos as $registo) {
            foreach (($registo['componentes'] ?? []) as $componente) {
                if (!is_array($componente)) {
                    continue;
                }

                $origem = strtoupper(trim((string)
                    ($componente['origem_nota'] ?? '')));

                if (!$aceitarOrigem($origem)) {
                    continue;
                }

                $codigo = strtoupper(trim((string)
                    ($componente['codigo'] ?? '')));

                if ($codigo === '') {
                    continue;
                }

                if (!$colunas->has($codigo)) {
                    $colunas->put($codigo, [
                        'codigo' => $codigo,
                        'descricao' => trim((string) (
                            $componente['descricao'] ?? $codigo
                        )),
                        'etapa_calculo' => strtoupper(trim((string)
                            ($componente['etapa_calculo'] ?? ''))),
                        'ordem' => (int) ($componente['ordem'] ?? 0),
                    ]);
                }
            }
        }

        return $colunas
            ->sortBy(function ($coluna) {
                $etapa = ($coluna['etapa_calculo'] ?? '') === 'FREQUENCIA'
                    ? 0
                    : 1;

                return sprintf(
                    '%d|%06d|%s',
                    $etapa,
                    (int) ($coluna['ordem'] ?? 0),
                    $coluna['codigo'] ?? ''
                );
            })
            ->values()
            ->all();
    }

    private function deveAparecerNaConsultaDeExame(array $registo): bool
    {
        return ResultadoNotaApresentacao::deveAparecerEmConsultaExame($registo);
    }

    private function primeiroTextoNaoVazio(array $valores): ?string
    {
        foreach ($valores as $valor) {
            if ($valor === null) {
                continue;
            }

            $texto = trim((string) $valor);

            if ($texto !== '') {
                return $texto;
            }
        }

        return null;
    }
}
