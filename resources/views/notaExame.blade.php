@extends('layouts.app')

@section('title', '- Nota exame')

@section('content')
    @php
        $formatarNota = static function ($nota, $temNota = true, $casas = 2) {
            if (!$temNota || $nota === null || trim((string) $nota) === '') {
                return '—';
            }

            return number_format((float) $nota, $casas, '.', '');
        };
    @endphp

    <nav class="py-4 px-6 bg-gray-50 border-b border-gray-200 dark:bg-gray-800 dark:border-gray-700"
        aria-label="Breadcrumb">
        <ul class="flex items-center space-x-1 md:space-x-2">
            <li>
                <a href="{{ route('home') }}"
                    class="text-sm md:text-base font-medium text-gray-700 hover:text-cyan-600 dark:text-gray-400 dark:hover:text-white">
                    {{ __('Home') }}
                </a>
            </li>
            <li class="text-gray-400">/</li>
            <li>
                <a href="{{ route('nota_frequencia') }}"
                    class="text-sm md:text-base font-medium text-gray-700 hover:text-cyan-600 dark:text-gray-400 dark:hover:text-white">
                    {{ __('Nota frequência') }}
                </a>
            </li>
            <li class="text-gray-400">/</li>
            <li>
                <span class="text-sm md:text-base font-medium text-gray-500 dark:text-gray-400">
                    {{ __('Nota exame') }}
                </span>
            </li>
        </ul>
    </nav>

    <div class="siga-titulo p-6 bg-white dark:bg-gray-900">
        <h1 class="text-base md:text-2xl font-medium text-gray-900 dark:text-white">
            {{ __('Nota exame') }}
        </h1>
        <p class="mt-1 text-sm text-gray-500">
            Consulte os resultados finais, incluindo as disciplinas concluídas por dispensa de exame.
        </p>
    </div>

    @include('partials.regraNotasAplicada', [
        'registosRegra' => $registosRegra ?? $registos,
    ])

    <div class="overflow-x-auto bg-white p-4 border-y border-gray-200 dark:bg-gray-900 dark:border-gray-700">
        @if (empty($registos))
            <div class="rounded-md border border-yellow-200 bg-yellow-50 p-4 text-yellow-800">
                Não existem resultados de exame disponíveis para este curso.
            </div>
        @else
            <table id="search-table" class="mx-auto w-full text-left">
                <thead>
                    <tr class="text-gray-900 border-b text-sm md:text-base dark:text-white dark:border-gray-700">
                        <th class="uppercase font-medium px-4 py-2">N/O</th>
                        <th class="uppercase font-medium px-4 py-2 text-left">{{ __('Disciplina') }}</th>
                        <th class="uppercase font-medium px-4 py-2 text-center whitespace-nowrap">
                            M. Frequência
                        </th>

                        @foreach ($colunasComponentes as $coluna)
                            <th class="uppercase font-medium px-4 py-2 text-center whitespace-nowrap">
                                {{ $coluna['descricao'] }}
                            </th>
                        @endforeach

                        <th class="uppercase font-medium px-4 py-2 text-center whitespace-nowrap">
                            M. Final
                        </th>
                        <th class="uppercase font-medium px-4 py-2 text-center">Resultado</th>
                        <th class="uppercase font-medium px-4 py-2 text-left">Observação</th>
                        <th class="uppercase font-medium px-4 py-2 text-center">Histórico</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-sm md:text-base">
                    @foreach ($registos as $indice => $registo)
                        @php
                            $componentes = collect($registo['componentes'] ?? [])->keyBy(
                                fn ($componente) => strtoupper(trim((string) ($componente['codigo'] ?? '')))
                            );
                            $calculo = $registo['calculo'] ?? [];
                            $apresentacaoResultado = \App\Support\ResultadoNotaApresentacao::deRegisto($registo, 'EXAME');
                            $descricaoResultado = $apresentacaoResultado['descricao'];
                            $anoContexto = (int) data_get(
                                $registo,
                                'curso.ano_frequencia',
                                0
                            );
                            if ($anoContexto <= 0) {
                                $dataAnoFrequencia = (string) data_get(
                                    $registo,
                                    'curso.data_ano_frequencia',
                                    ''
                                );
                                if (preg_match('/(?:19|20)\d{2}/', $dataAnoFrequencia, $partesAno)) {
                                    $anoContexto = (int) $partesAno[0];
                                }
                            }
                            $anoContexto = $anoContexto > 0
                                ? $anoContexto
                                : null;
                            $frequencia = data_get($registo, 'curso.frequencia');
                        @endphp

                        <tr class="even:bg-gray-50 odd:bg-white hover:bg-slate-100 dark:even:bg-gray-800 dark:odd:bg-gray-900 dark:hover:bg-gray-700 align-top">
                            <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                                {{ str_pad($indice + 1, 2, '0', STR_PAD_LEFT) }}
                            </td>
                            <td class="px-4 py-3 text-gray-900 dark:text-gray-100 font-medium min-w-72">
                                {{ data_get($registo, 'disciplina.nome') }}
                                @if ($anoContexto || $frequencia)
                                    <div class="mt-1 text-xs font-normal text-gray-500">
                                        {{ $frequencia }}{{ $frequencia && $anoContexto ? ' · ' : '' }}{{ $anoContexto }}
                                    </div>
                                @endif
                            </td>
                            <td class="text-center px-4 py-3 text-gray-900 dark:text-gray-100 font-semibold">
                                {{ $formatarNota(
                                    $calculo['media_frequencia'] ?? null,
                                    array_key_exists('media_frequencia', $calculo) && $calculo['media_frequencia'] !== null,
                                    2
                                ) }}
                            </td>

                            @foreach ($colunasComponentes as $coluna)
                                @php
                                    $componente = $componentes->get($coluna['codigo']);
                                    $visivel = (bool) ($componente['visivel'] ?? true);
                                    $temNota = $visivel && (bool) ($componente['tem_nota'] ?? false);
                                @endphp
                                <td class="text-center px-4 py-3 text-gray-900 dark:text-gray-100 font-medium">
                                    {{ $formatarNota($componente['nota'] ?? null, $temNota, 2) }}
                                </td>
                            @endforeach

                            <td class="text-center px-4 py-3 text-gray-900 dark:text-gray-100 font-semibold">
                                {{ $formatarNota(
                                    $calculo['media_final'] ?? null,
                                    array_key_exists('media_final', $calculo) && $calculo['media_final'] !== null,
                                    0
                                ) }}
                            </td>
                            <td @class([
                                'text-center px-4 py-3 font-semibold whitespace-nowrap',
                                'text-green-600' => $apresentacaoResultado['estado_visual'] === 'permitido',
                                'text-red-600' => $apresentacaoResultado['estado_visual'] === 'bloqueado',
                                'text-amber-600' => $apresentacaoResultado['estado_visual'] === 'pendente',
                                'text-gray-500' => $apresentacaoResultado['estado_visual'] === 'neutro',
                            ])>
                                {{ $descricaoResultado !== '' ? $descricaoResultado : '—' }}
                            </td>
                            <td class="px-4 py-3 text-gray-700 dark:text-gray-300 min-w-64">
                                {{ $calculo['mensagem'] ?? '' }}
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                @include('partials.historicoNotasEstudante', [
                                    'registo' => $registo,
                                    'indice' => $indice,
                                    'tipoHistorico' => 'exame',
                                    'formatarNota' => $formatarNota,
                                ])
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const tabela = document.getElementById('search-table');

            if (tabela && typeof simpleDatatables !== 'undefined' && simpleDatatables.DataTable) {
                new simpleDatatables.DataTable(tabela, {
                    searchable: true,
                    sortable: true,
                    paging: true,
                    perPage: 100,
                    perPageSelect: [20, 25, 30, 50, 70, 100],
                    labels: {
                        placeholder: 'Pesquisar por...',
                        perPage: 'registos por página',
                        noRows: 'Nenhum registo encontrado',
                        info: 'Mostrando {start} a {end} de {rows} registos',
                        previous: 'Anterior',
                        next: 'Próximo'
                    }
                });
            }
        });
    </script>
@endsection
