@use('App\Support\TextoAcademico')
@php
    $registos = $pauta['registos'] ?? [];
    $componentes = $pauta['componentes'] ?? [];
    $componentesLancaveis =
        $pauta['componentes_lancaveis'] ?? $componentes;
    $codigoSeleccionado = $pauta['codigo_componente'] ?? '';
    $tipoPauta = $pauta['tipo'] ?? 'FREQUENCIA';
    $cursoPauta = $pauta['curso'] ?? [];
    $disciplinaPauta = $pauta['disciplina'] ?? [];
    $mostrarMediaFinal = $tipoPauta === 'EXAME' ||
        \App\Support\ResultadoNotaApresentacao::mostrarMediaFinalNaFrequencia(
            $registos
        );
    $autorizacaoSeleccionada =
        $pauta['componente_seleccionado']['autorizacao'] ?? null;
@endphp

@if (session('error'))
    <div class="mx-4 mb-4 rounded-md border border-red-200 bg-red-50 p-4 text-red-800">
        <div class="font-semibold">{{ session('error.title', 'Erro') }}</div>
        <div class="text-sm">{{ session('error.message') }}</div>
    </div>
@endif

@if (session('success'))
    <div class="mx-4 mb-4 rounded-md border border-green-200 bg-green-50 p-4 text-green-800">
        <div class="font-semibold">{{ session('success.title', 'Concluído') }}</div>
        <div class="text-sm">{{ session('success.message') }}</div>
    </div>
@endif

<div class="mx-4 mb-4 rounded-md border border-gray-200 bg-white p-4">
    <div class="grid grid-cols-1 gap-2 text-sm md:grid-cols-2 xl:grid-cols-4">
        <div><span class="font-semibold">{{ __('Curso') }}:</span> {{ TextoAcademico::campo($cursoPauta, 'nome') ?: '-' }}</div>
        <div><span class="font-semibold">{{ __('Turma') }}:</span> {{ TextoAcademico::campo($cursoPauta, 'turma') ?: '-' }}</div>
        <div><span class="font-semibold">{{ __('Disciplina') }}:</span> {{ TextoAcademico::campo($disciplinaPauta, 'nome') ?: '-' }}</div>
        <div><span class="font-semibold">{{ __('Regra') }}:</span> {{ $pauta['regra']['nome'] ?? 'Sem regra' }}</div>
        @if ($autorizacaoSeleccionada)
            <div title="Autorização válida de {{ $autorizacaoSeleccionada['inicio'] ?? '-' }} até {{ $autorizacaoSeleccionada['termino'] ?? '-' }}.">
                <span class="font-semibold">{{ __('Autorização') }}:</span>
                {{ ucfirst(strtolower($autorizacaoSeleccionada['tipo'] ?? '')) }}
                — até {{ substr((string) ($autorizacaoSeleccionada['termino'] ?? '-'), 0, 16) }}
            </div>
        @endif
    </div>
</div>

<div class="mx-4 mb-4 overflow-x-auto">
    <div class="inline-flex min-w-full gap-2 rounded-md border border-gray-200 bg-white p-2">
        @foreach ($componentesLancaveis as $componente)
            @php
                $activa = $componente['codigo'] === $codigoSeleccionado;
                $autorizacao = $componente['autorizacao'] ?? [];
            @endphp
            <a href="{{ request()->fullUrlWithQuery(['componente' => $componente['codigo']]) }}"
               title="Peso: {{ $componente['peso'] ?? '-' }}; nota mínima: {{ $componente['nota_minima'] ?? '-' }}; autorização: {{ $autorizacao['tipo'] ?? '-' }}; válida até: {{ $autorizacao['termino'] ?? '-' }}"
               class="whitespace-nowrap rounded-md px-4 py-2 text-sm font-medium {{ $activa ? 'bg-cyan-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                {{ TextoAcademico::campo($componente, 'descricao') }}
            </a>
        @endforeach
    </div>
    <p class="mt-2 text-xs text-gray-500">
        @if (count($componentesLancaveis) > 0)
            Seleccione a componente, altere apenas as notas necessárias e guarde. Uma nota 0 é válida;
            para apagar uma nota lançada use a opção “Remover”.
        @else
            <span class="font-medium text-amber-700">
                {{ $pauta['mensagem_autorizacao'] ?? 'A pauta está disponível apenas para consulta.' }}
            </span>
        @endif
    </p>
</div>

<form id="form-notas-unificadas"
      action="{{ $tipoPauta === 'EXAME' ? route('exame_submit') : route('frequencia_submit') }}"
      method="POST">
    @csrf
    <input type="hidden" name="codigo_componente" value="{{ $codigoSeleccionado }}">

    <div class="overflow-x-auto border-y border-gray-200 bg-white p-4">
        <table id="search-table" class="mx-auto w-full min-w-max text-left">
            <thead>
                <tr class="border-b text-sm text-gray-900 md:text-base">
                    <th class="px-3 py-2 font-medium uppercase">{{ __('N/O') }}</th>
                    <th class="px-3 py-2 font-medium uppercase">{{ __('N.º') }}</th>
                    <th class="px-3 py-2 font-medium uppercase">{{ __('Nome completo') }}</th>
                    @foreach ($componentes as $componente)
                        <th class="px-3 py-2 text-center font-medium uppercase {{ $componente['codigo'] === $codigoSeleccionado ? 'bg-cyan-50' : '' }}">
                            {{ TextoAcademico::campo($componente, 'descricao') }}
                        </th>
                    @endforeach
                    <th class="px-3 py-2 text-center font-medium uppercase">{{ __('M. frequência') }}</th>
                    @if ($mostrarMediaFinal)
                        <th class="px-3 py-2 text-center font-medium uppercase">{{ __('M. final') }}</th>
                    @endif
                    <th class="px-3 py-2 font-medium uppercase">{{ __('Resultado') }}</th>
                    <th class="px-3 py-2 font-medium uppercase">{{ __('Observação') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 text-sm md:text-base">
                @forelse ($registos as $indice => $registo)
                    @php
                        $porCodigo = collect($registo['componentes'] ?? [])->keyBy('codigo');
                        $lancamento = $registo['lancamento'] ?? [];
                        $permissoes = $registo['permissoes'] ?? [];
                        $podeLancar = (bool) ($permissoes['pode_lancar'] ?? false);
                        $temNotaSeleccionada = (bool) ($lancamento['tem_nota'] ?? false);
                        $notaSeleccionada = $temNotaSeleccionada ? $lancamento['nota'] : null;
                        $calculo = $registo['calculo'] ?? [];
                        $mediaFrequencia = $calculo['media_frequencia'] ?? null;
                        $mediaFinal = $calculo['media_final'] ?? null;
                        $apresentacaoResultado = \App\Support\ResultadoNotaApresentacao::deRegisto($registo, $tipoPauta);
                        $resultado = $apresentacaoResultado['descricao'];
                        $observacao = $calculo['mensagem'] ?? '';
                    @endphp
                    <tr class="odd:bg-white even:bg-gray-50 hover:bg-slate-100">
                        <td class="px-3 py-3 text-gray-700">
                            {{ str_pad($indice + 1, 2, '0', STR_PAD_LEFT) }}
                        </td>
                        <td class="px-3 py-3 text-gray-700">
                            {{ $registo['estudante']['numero'] ?? '-' }}
                        </td>
                        <td class="px-3 py-3 font-medium text-gray-900">
                            {{ $registo['estudante']['nome'] ?? '-' }}
                        </td>

                        @foreach ($componentes as $componente)
                            @php
                                $codigo = $componente['codigo'];
                                $notaComponente = $porCodigo->get($codigo);
                                $temNota = (bool) ($notaComponente['tem_nota'] ?? false);
                                $valor = $temNota ? $notaComponente['nota'] : null;
                                $seleccionada = $codigo === $codigoSeleccionado;
                            @endphp
                            <td class="px-3 py-3 text-center {{ $seleccionada ? 'bg-cyan-50' : '' }}">
                                @if ($seleccionada)
                                    <input type="hidden"
                                           name="notas[{{ $indice }}][disciplinaestudantestamp]"
                                           value="{{ $registo['disciplina']['disciplina_estudante_stamp'] ?? '' }}">
                                    <input type="hidden"
                                           name="notas[{{ $indice }}][actualizado_em]"
                                           value="{{ $lancamento['actualizado_em'] ?? '' }}">

                                    <input type="text"
                                           inputmode="decimal"
                                           autocomplete="off"
                                           name="notas[{{ $indice }}][nota]"
                                           value="{{ $temNotaSeleccionada ? number_format((float) $notaSeleccionada, 2, '.', '') : '' }}"
                                           aria-label="{{ TextoAcademico::campo($componente, 'descricao') }} de {{ $registo['estudante']['nome'] ?? 'estudante' }}"
                                           title="Introduza uma nota entre 0 e 20. Zero é uma nota válida."
                                           class="mx-auto block w-24 rounded-md border border-gray-300 bg-white px-2 py-2 text-center text-sm focus:border-cyan-500 focus:ring-cyan-500 disabled:cursor-not-allowed disabled:bg-gray-100"
                                           {{ $podeLancar ? '' : 'disabled' }}>

                                    @if ($temNotaSeleccionada)
                                        <label class="mt-2 inline-flex items-center gap-1 text-xs text-red-700"
                                               title="Marque apenas quando pretende apagar a nota; deixar o campo vazio não apaga.">
                                            <input type="checkbox"
                                                   name="notas[{{ $indice }}][remover]"
                                                   value="1"
                                                   {{ ($permissoes['pode_remover'] ?? false) ? '' : 'disabled' }}>
                                            {{ __('Remover') }}
                                        </label>
                                    @endif

                                    @if (!$podeLancar)
                                        <div class="mt-1 max-w-40 text-xs text-amber-700"
                                             title="{{ $permissoes['motivo_bloqueio'] ?? $lancamento['motivo'] ?? '' }}">
                                            {{ $permissoes['motivo_bloqueio'] ?? $lancamento['motivo'] ?? 'Bloqueado' }}
                                        </div>
                                    @endif
                                @else
                                    {{ $temNota ? number_format((float) $valor, 2, '.', '') : '—' }}
                                @endif
                            </td>
                        @endforeach

                        <td class="px-3 py-3 text-center font-medium">
                            {{ $mediaFrequencia === null ? '—' : number_format((float) $mediaFrequencia, 2, '.', '') }}
                        </td>
                        @if ($mostrarMediaFinal)
                            <td class="px-3 py-3 text-center font-semibold">
                                {{-- A média final é sempre apresentada como inteiro. --}}
                                {{ $mediaFinal === null ? '—' : (int) round((float) $mediaFinal, 0, PHP_ROUND_HALF_UP) }}
                            </td>
                        @endif
                        <td @class([
                            'px-3 py-3 font-semibold',
                            'text-green-600' => $apresentacaoResultado['estado_visual'] === 'permitido',
                            'text-red-600' => $apresentacaoResultado['estado_visual'] === 'bloqueado',
                            'text-amber-600' => $apresentacaoResultado['estado_visual'] === 'pendente',
                            'text-gray-500' => $apresentacaoResultado['estado_visual'] === 'neutro',
                        ])>
                            {{ $resultado !== '' ? TextoAcademico::traduzir($resultado) : '—' }}
                        </td>
                        <td class="px-3 py-3 text-gray-600">
                            {{ $observacao !== '' ? $observacao : '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="20" class="px-4 py-8 text-center text-gray-500">
                            {{ __('Não existem estudantes para apresentar.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="flex flex-col items-stretch justify-between gap-3 p-4 md:flex-row md:items-center">
        <div class="text-sm text-gray-600">
            {{ count($registos) }} estudante(s).
            @if ($codigoSeleccionado !== '')
                A guardar: <strong>{{ TextoAcademico::traduzir($pauta['componente_seleccionado']['descricao'] ?? $codigoSeleccionado) }}</strong>.
            @else
                Pauta em modo de consulta.
            @endif
        </div>
        @if ($codigoSeleccionado !== '')
            <button type="submit"
                    id="btn-guardar-notas"
                    class="rounded-md bg-cyan-600 px-6 py-2 font-medium text-white hover:bg-cyan-700 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                {{ __('Guardar componente') }}
            </button>
        @endif
    </div>
</form>

<div id="processando-notas"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/40"
     role="status"
     aria-live="polite">
    <div class="flex min-w-72 flex-col items-center rounded-lg bg-white p-6 shadow-xl">
        <svg class="mb-3 h-9 w-9 animate-spin text-cyan-600"
             xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
        </svg>
        <div class="font-semibold text-gray-900">{{ __('A processar as notas…') }}</div>
        <div class="mt-1 text-sm text-gray-500">{{ __('Por favor aguarde.') }}</div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('form-notas-unificadas');
        const overlay = document.getElementById('processando-notas');
        const botao = document.getElementById('btn-guardar-notas');

        if (!form) return;

        form.addEventListener('submit', function () {
            if (botao) {
                botao.disabled = true;
                botao.textContent = 'A guardar…';
            }

            if (overlay) {
                overlay.classList.remove('hidden');
                overlay.classList.add('flex');
            }
        });
    });
</script>
