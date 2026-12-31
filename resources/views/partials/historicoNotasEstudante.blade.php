@use('App\Support\TextoAcademico')
@php
    $tentativasAnteriores = collect($registo['historico'] ?? []);
    $tipoHistorico = $tipoHistorico ?? 'frequencia';
    $identificadorHistorico = 'historico-notas-' . $tipoHistorico . '-' .
        md5((string) data_get($registo, 'disciplina.disciplina_estudante_stamp', $indice));
@endphp

@if ($tentativasAnteriores->isEmpty())
    <span class="text-gray-400">—</span>
@else
    <button type="button"
        class="inline-flex items-center gap-1 rounded-md border border-cyan-600 px-3 py-1.5 text-xs font-semibold text-cyan-700 transition hover:bg-cyan-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 dark:text-cyan-400 dark:hover:bg-gray-800"
        onclick="document.getElementById('{{ $identificadorHistorico }}').showModal()">
        {{ __('Ver anteriores') }}
        <span class="rounded-full bg-cyan-100 px-1.5 py-0.5 text-[10px] text-cyan-800">
            {{ $tentativasAnteriores->count() }}
        </span>
    </button>

    <dialog id="{{ $identificadorHistorico }}"
        class="fixed inset-0 m-auto max-h-[88vh] w-[94vw] max-w-5xl overflow-hidden rounded-xl bg-white p-0 text-left shadow-2xl backdrop:bg-black/50 dark:bg-gray-900">
        <div class="flex max-h-[88vh] flex-col">
            <div class="flex items-start justify-between border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                        {{ __('Notas anteriores') }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        {{ TextoAcademico::campo($registo['disciplina'] ?? [], 'nome') }}
                    </p>
                </div>
                <button type="button"
                    class="rounded-md px-3 py-1 text-xl text-gray-500 hover:bg-gray-100 hover:text-gray-800 dark:hover:bg-gray-800 dark:hover:text-white"
                    aria-label="Fechar"
                    onclick="this.closest('dialog').close()">
                    &times;
                </button>
            </div>

            <div class="space-y-4 overflow-y-auto p-5">
                @foreach ($tentativasAnteriores as $tentativaAnterior)
                    @php
                        $anoAnterior = (int) data_get(
                            $tentativaAnterior,
                            'curso.ano_frequencia',
                            0
                        );
                        if ($anoAnterior <= 0) {
                            $dataAnoAnterior = (string) data_get(
                                $tentativaAnterior,
                                'curso.data_ano_frequencia',
                                ''
                            );
                            if (preg_match('/(?:19|20)\d{2}/', $dataAnoAnterior, $partesAnoAnterior)) {
                                $anoAnterior = (int) $partesAnoAnterior[0];
                            }
                        }

                        $frequenciaAnterior = data_get(
                            $tentativaAnterior,
                            'curso.frequencia'
                        );
                        $calculoAnterior = $tentativaAnterior['calculo'] ?? [];
                        $mostrarMediaFinalAnterior =
                            $tipoHistorico === 'exame' ||
                            !\App\Support\ResultadoNotaApresentacao::regraTemExame(
                                $tentativaAnterior
                            );

                        $componentesAnteriores = collect(
                            $tentativaAnterior['componentes'] ?? []
                        )->filter(function ($componente) use ($tipoHistorico) {
                            if (!is_array($componente) ||
                                !($componente['tem_nota'] ?? false) ||
                                !($componente['visivel'] ?? true)) {
                                return false;
                            }

                            $origem = strtoupper(trim((string)
                                ($componente['origem_nota'] ?? '')));
                            $origensExame = [
                                'EXAME_NORMAL',
                                'EXAME_RECORRENCIA',
                                'EXAME_ESPECIAL',
                            ];

                            return $tipoHistorico === 'exame'
                                ? in_array($origem, $origensExame, true)
                                : $origem !== 'CALCULADA' &&
                                    !in_array($origem, $origensExame, true);
                        })->sortBy(fn ($componente) => sprintf(
                            '%02d|%s',
                            (int) ($componente['ordem'] ?? 0),
                            (string) ($componente['codigo'] ?? '')
                        ));

                        $apresentacaoAnterior = \App\Support\ResultadoNotaApresentacao::deRegisto($tentativaAnterior, $tipoHistorico);
                        $descricaoAnterior = $apresentacaoAnterior['descricao'];
                    @endphp

                    <section class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="font-semibold text-gray-900 dark:text-white">
                                {{ TextoAcademico::frequencia($frequenciaAnterior) }}{{ $frequenciaAnterior && $anoAnterior ? ' · ' : '' }}{{ $anoAnterior > 0 ? $anoAnterior : '' }}
                            </div>
                            <div @class([
                                'font-semibold',
                                'text-green-600' => $apresentacaoAnterior['estado_visual'] === 'permitido',
                                'text-red-600' => $apresentacaoAnterior['estado_visual'] === 'bloqueado',
                                'text-amber-600' => $apresentacaoAnterior['estado_visual'] === 'pendente',
                                'text-gray-500' => $apresentacaoAnterior['estado_visual'] === 'neutro',
                            ])>
                                {{ $descricaoAnterior !== '' ? TextoAcademico::traduzir($descricaoAnterior) : __('Sem resultado') }}
                            </div>
                        </div>

                        <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            @forelse ($componentesAnteriores as $componenteAnterior)
                                <div class="rounded-md bg-white px-3 py-2 dark:bg-gray-900">
                                    <div class="text-xs text-gray-500">
                                        {{ TextoAcademico::traduzir($componenteAnterior['descricao'] ?? $componenteAnterior['codigo']) }}
                                    </div>
                                    <div class="mt-1 font-semibold text-gray-900 dark:text-white">
                                        {{ $formatarNota($componenteAnterior['nota'] ?? null, true, 2) }}
                                    </div>
                                </div>
                            @empty
                                <div class="text-sm text-gray-500">
                                    {{ __('Não existem notas lançadas nesta etapa.') }}
                                </div>
                            @endforelse

                            <div class="rounded-md bg-white px-3 py-2 dark:bg-gray-900">
                                <div class="text-xs text-gray-500">{{ __('M. Frequência') }}</div>
                                <div class="mt-1 font-semibold text-gray-900 dark:text-white">
                                    {{ $formatarNota(
                                        $calculoAnterior['media_frequencia'] ?? null,
                                        array_key_exists('media_frequencia', $calculoAnterior) && $calculoAnterior['media_frequencia'] !== null,
                                        2
                                    ) }}
                                </div>
                            </div>

                            @if ($mostrarMediaFinalAnterior)
                                <div class="rounded-md bg-white px-3 py-2 dark:bg-gray-900">
                                    <div class="text-xs text-gray-500">{{ __('M. Final') }}</div>
                                    <div class="mt-1 font-semibold text-gray-900 dark:text-white">
                                        {{ $formatarNota(
                                            $calculoAnterior['media_final'] ?? null,
                                            array_key_exists('media_final', $calculoAnterior) && $calculoAnterior['media_final'] !== null,
                                            0
                                        ) }}
                                    </div>
                                </div>
                            @endif
                        </div>

                        @if (!empty($calculoAnterior['mensagem']))
                            <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">
                                {{ $calculoAnterior['mensagem'] }}
                            </p>
                        @endif
                    </section>
                @endforeach
            </div>

            <div class="flex justify-end border-t border-gray-200 px-5 py-3 dark:border-gray-700">
                <button type="button"
                    class="rounded-md bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-700"
                    onclick="this.closest('dialog').close()">
                    Fechar
                </button>
            </div>
        </div>
    </dialog>
@endif
