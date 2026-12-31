@use('App\Support\TextoAcademico')
@php
    $normalizarBooleano = static function ($valor, $padrao = null) {
        if ($valor === null || $valor === '') {
            return $padrao;
        }

        if (is_bool($valor)) {
            return $valor;
        }

        if (is_numeric($valor)) {
            return (int) $valor !== 0;
        }

        $texto = strtolower(trim((string) $valor));

        if (in_array($texto, ['true', 'sim', 'yes', 'on'], true)) {
            return true;
        }

        if (in_array($texto, ['false', 'nao', 'não', 'no', 'off'], true)) {
            return false;
        }

        return $padrao;
    };

    $simNao = static function ($valor) use ($normalizarBooleano) {
        $normalizado = $normalizarBooleano($valor);

        if ($normalizado === null) {
            return 'Não informado';
        }

        return $normalizado ? 'Sim' : 'Não';
    };

    /*
     * Uma excepção pode produzir configurações diferentes dentro da mesma
     * regra. Por isso o agrupamento considera o RegraStamp e a configuração
     * efectiva devolvida para cada disciplina.
     */
    $gruposDeRegra = collect($registosRegra ?? [])
        ->filter(static fn ($registo) => is_array($registo))
        ->groupBy(static function ($registo) {
            $regra = $registo['regra'] ?? [];
            $configuracao = data_get(
                $registo,
                'calculo.configuracao_aplicada',
                []
            );

            return implode('|', [
                (string) ($regra['regra_stamp'] ?? ''),
                json_encode($configuracao),
            ]);
        });
@endphp

@if ($gruposDeRegra->isNotEmpty())
    <section class="border-y border-cyan-100 bg-cyan-50 px-4 py-4 dark:border-gray-700 dark:bg-gray-800">
        <div class="mx-auto space-y-3">
            <div>
                <h2 class="font-semibold text-gray-900 dark:text-white">
                    Regra académica aplicada
                </h2>
                <p class="text-xs text-gray-600 dark:text-gray-300">
                    Informação devolvida pela API depois de aplicar as excepções da disciplina.
                </p>
            </div>

            @foreach ($gruposDeRegra as $grupo)
                @php
                    $registoRegra = $grupo->first();
                    $regra = $registoRegra['regra'] ?? [];
                    $curso = $registoRegra['curso'] ?? [];
                    $configuracao = data_get(
                        $registoRegra,
                        'calculo.configuracao_aplicada',
                        []
                    );

                    $permiteExclusao = array_key_exists('permite_exclusao', $configuracao)
                        ? $configuracao['permite_exclusao']
                        : ($regra['permite_exclusao'] ?? null);
                    $permiteDispensa = array_key_exists('permite_dispensa', $configuracao)
                        ? $configuracao['permite_dispensa']
                        : ($regra['permite_dispensa'] ?? null);
                    $exameObrigatorio = array_key_exists('exame_obrigatorio', $configuracao)
                        ? $configuracao['exame_obrigatorio']
                        : ($regra['exame_obrigatorio'] ?? null);
                    $resultadoFixo = array_key_exists('resultado_frequencia_fixo', $configuracao)
                        ? $configuracao['resultado_frequencia_fixo']
                        : ($regra['resultado_frequencia_fixo'] ?? null);
                    $resultadoFixo = trim((string) $resultadoFixo);
                    $periodoRegra = trim((string) ($regra['periodo'] ?? ''));
                    $disciplinas = $grupo
                        ->map(static fn ($item) => trim((string) data_get($item, 'disciplina.nome', '')))
                        ->filter()
                        ->unique()
                        ->values();
                @endphp

                <div class="rounded-md border border-cyan-200 bg-white p-4 text-sm text-gray-800 shadow-sm dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200">
                    <div class="grid grid-cols-1 gap-x-6 gap-y-2 md:grid-cols-2 xl:grid-cols-5">
                        <div class="md:col-span-2 xl:col-span-2">
                            <span class="font-semibold">Regra:</span>
                            {{ $regra['nome'] ?? 'Não identificada' }}
                        </div>
                        <div>
                            <span class="font-semibold">Âmbito:</span>
                            {{ $regra['ambito'] ?? '-' }}
                        </div>
                        <div>
                            <span class="font-semibold">Versão:</span>
                            {{ $regra['versao'] ?? '-' }}
                        </div>
                        <div>
                            <span class="font-semibold">Ano inicial:</span>
                            {{ $regra['ano_academico'] ?? '-' }}
                        </div>
                        <div>
                            <span class="font-semibold">Período do estudante:</span>
                            {{ TextoAcademico::traduzir($curso['periodo'] ?? '-') }}
                        </div>
                        <div>
                            <span class="font-semibold">Período da regra:</span>
                            {{ $periodoRegra !== '' ? TextoAcademico::traduzir($periodoRegra) : __('Todos os períodos') }}
                        </div>
                        <div>
                            <span class="font-semibold">Tipo de cálculo:</span>
                            {{ $regra['tipo_calculo'] ?? '-' }}
                        </div>
                        <div>
                            <span class="font-semibold">Permite exclusão:</span>
                            {{ $simNao($permiteExclusao) }}
                        </div>
                        <div>
                            <span class="font-semibold">Permite dispensa:</span>
                            {{ $simNao($permiteDispensa) }}
                        </div>
                        <div>
                            <span class="font-semibold">Exame obrigatório:</span>
                            {{ $simNao($exameObrigatorio) }}
                        </div>
                        <div class="md:col-span-2">
                            <span class="font-semibold">Resultado fixo da frequência:</span>
                            {{ $resultadoFixo !== '' ? TextoAcademico::traduzir($resultadoFixo) : 'Determinado pelas faixas configuradas' }}
                        </div>
                    </div>

                    @if ($gruposDeRegra->count() > 1)
                        <div class="mt-3 border-t border-gray-100 pt-2 text-xs text-gray-600 dark:border-gray-700 dark:text-gray-300">
                            <span class="font-semibold">Disciplinas abrangidas:</span>
                            {{ $disciplinas->map(fn ($nome) => TextoAcademico::traduzir($nome))->implode('; ') }}
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endif
