@extends('layouts.app')

@section('title', '- Minha bolsa')
@section('content')
    <!-- Breadcrumb -->
    <nav class="py-4 px-6 md:py-4 bg-gray-50 border-b border-gray-200 dark:bg-gray-800 dark:border-gray-700"
        aria-label="Breadcrumb">
        <ul class="flex items-center space-x-1 md:space-x-2">
            <li class="flex items-center">
                <a href="{{ route('home') }}"
                    class="flex items-center text-sm md:text-base font-medium text-gray-700 hover:text-sky-600 dark:text-gray-400 dark:hover:text-white">

                    {{ __('Home') }}
                </a>
            </li>
            <li class="flex items-center">
                <svg class="w-4 h-4 text-gray-800 dark:text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                    width="24" height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="m9 5 7 7-7 7" />
                </svg>
                <a href="#"
                    class="ms-1 text-sm md:text-base font-medium text-gray-700 hover:text-sky-600 md:ms-2 dark:text-gray-400 dark:hover:text-white">{{ __('Pós-laboral') }}</a>
            </li>
            <li class="flex items-center">
                <svg class="w-4 h-4 text-gray-800 dark:text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                    width="24" height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="m9 5 7 7-7 7" />
                </svg>
                <span
                    class="ms-1 text-sm md:text-base font-medium text-gray-500 md:ms-2 dark:text-gray-400">{{ __('Minha Bolsa') }}</span>
            </li>
        </ul>
    </nav>


    <div class="siga-titulo p-6 bg-white dark:bg-gray-900">
        <h1 class="text-xl md:text-2xl font-medium text-gray-900 dark:text-white">{{ __('Minha Bolsa') }}</h1>

    </div>

    @if (is_array($bolsas) && count($bolsas) > 0)
        <!-- Tabela -->
        <div class="overflow-x-auto bg-white p-4 border-y border-gray-200 dark:bg-gray-900 dark:border-gray-700">
            <table id="search-table" class="w-full text-left">
                <thead>
                    <tr class="text-gray-900 border-b text-sm md:text-base dark:text-white text-nowrap">
                        <th class="uppercase font-medium px-4 py-2">N/O</th>
                        <th class="uppercase font-medium px-4 py-2">{{ __('Descrição') }}</th>
                        <th class="uppercase font-medium px-4 py-2">{{ __('Quantidade') }}</th>
                        <th class="uppercase font-medium px-4 py-2">{{ __('Preço por unidade') }}</th>
                        <th class="uppercase font-medium px-4 py-2">{{ __('IVA(16%)') }}</th>
                        <th class="uppercase font-medium px-4 py-2">{{ __('Total') }}</th>
                        <th class="uppercase font-medium px-4 py-2 text-right">{{ __('% da Bolsa') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-sm md:text-base">
                        @php
                            $numRow = 1;
                        @endphp
                    @foreach ($bolsas as $bolsa)
                        <tr
                            class="even:bg-gray-50 odd:bg-white hover:bg-slate-100 dark:even:bg-gray-800 dark:odd:bg-gray-900 dark:hover:bg-gray-700">
                            <td class="px-4 py-3 text-gray-700 ">
                                {{ str_pad($numRow, 2, '0', STR_PAD_LEFT) }}</td>
                            <td class="px-4 py-3 text-gray-700 ">{{$bolsa['descricao']}}</td>
                            <td class="px-4 py-3  text-gray-700 ">{{$bolsa['quantidade']}}</td>
                            <td class="px-4 py-3 text-gray-700 ">{{ $bolsa['p_unitario'] }}</td>
                            <td class="px-4 py-3 text-gray-700 ">{{ $bolsa['iva'] }}</td>
                            <td class="px-4 py-3 text-gray-700 ">{{ $bolsa['total'] }}</td>
                            <td class="px-4 py-3 text-gray-700  text-right">{{$bolsa['percentagem'] }}
                            </td>
                        </tr>
                        @php
                            $numRow++;
                        @endphp
                    @endforeach

                </tbody>
            </table>
        </div>
                    {{-- Resumo da conta --}}
                    <div class="siga-resumo-financeiro p-4 mt-4">
                        <h2 class="text-lg md:text-xl font-semibold text-cyan-700 mb-4">Resumo da Conta</h2>
        
        
                        <div class="flex items-center justify-between mb-4">
                            <span class="text-gray-600">Valor pago:</span>
                            <span
                                class="text-lg md:text-xl font-bold text-yellow-600">{{ $financas['contas_pagas'] != null ? number_format($financas['contas_pagas'], 2, '.', ',') . ' MZN' : 'N/A' }}</span>
                        </div>
        
        
                        <div class="flex items-center justify-between mb-4">
                            <span class="text-gray-600">Dívida:</span>
                            <span
                                class="text-lg md:text-xl font-bold text-red-600">{{ $financas['saldo_dividas'] != null ? number_format($financas['saldo_dividas'], 2, '.', ',') . ' MZN' : 'N/A' }}
                            </span>
                        </div>
        
             
                        <div class="flex items-center justify-between mb-4">
                            <span class="text-gray-600">Saldo disponível:</span>
                            <span class="text-lg md:text-xl font-bold text-green-800">
                                {{ $financas['saldo_disponivel'] != null ? number_format($financas['saldo_disponivel'], 2, '.', ',') . ' MZN' : 'N/A' }}
                            </span>
        
                        </div>
        
                    </div>
    @else
        <div class="flex items-center justify-center p-4 bg-white h-[60vh] w-full">
            <div class="flex items-center justify-center bg-gray-50 rounded-lg h-full w-full border">
                <p class="text-gray-600 text-lg font-medium">Sem dados para exibir!</p>
            </div>
        </div>
    @endif


        <script>
        if (document.getElementById("search-table") && typeof window.simpleDatatables?.DataTable !== 'undefined') {
            const dataTable = new simpleDatatables.DataTable("#search-table", {
                searchable: true,
                sortable: true,
                paging: true,
                perPage: 100,
                perPageSelect: [100, 150, 200],
                labels: {
                    placeholder: "Pesquisar por...",
                    perPage: "registros por página",
                    noRows: "Nenhum registro encontrado",
                    info: "Mostrando {start} a {end} de {rows} registros",
                    infoFiltered: " - filtrado de {rows} registros no total",
                    previous: "Anterior",
                    next: "Próximo",
                }
            });
        }
    </script>
@endsection
