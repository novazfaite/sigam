@extends('layouts.app')
@php
    use App\Classes\Tools;
    $numRow = 1;
    $val = '';
@endphp
@section('title', ' - Disciplina a licionar')

@section('content')
    <!-- Modal de erro acesso negado-->
    @if (session('error'))
        <div id="errorModal" tabindex="-1" aria-hidden="true"
            class="fixed inset-0 z-50 hidden w-full min-h-screen flex items-center justify-center p-4 overflow-y-hidden">
            '<div class="relative p-4 w-full max-w-md ">

                <div class="relative bg-white rounded-lg shadow-md">
                    <button type="button"
                        class="absolute top-3 right-2.5 text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center"
                        data-modal-hide="errorModal">
                        <svg aria-hidden="true" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                                clip-rule="evenodd"></path>
                        </svg>
                        <span class="sr-only">Fechar</span>
                    </button>

                    <div class="p-6 space-y-4 text-center">
                        <svg class="w-12 h-12 text-red-500 mx-auto" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                            width="24" height="24" fill="currentColor" viewBox="0 0 24 24">
                            <path fill-rule="evenodd"
                                d="M2 12C2 6.477 6.477 2 12 2s10 4.477 10 10-4.477 10-10 10S2 17.523 2 12Zm7.707-3.707a1 1 0 0 0-1.414 1.414L10.586 12l-2.293 2.293a1 1 0 1 0 1.414 1.414L12 13.414l2.293 2.293a1 1 0 0 0 1.414-1.414L13.414 12l2.293-2.293a1 1 0 0 0-1.414-1.414L12 10.586 9.707 8.293Z"
                                clip-rule="evenodd" />
                        </svg>

                        <h3 class="text-xl font-semibold text-red-600">{{ session('error')['title'] }}</h3>
                        <p class="text-sm text-gray-500 ">{{ session('error')['message'] }}</p>
                        <button type="button"
                            class="mt-4 bg-red-500 hover:bg-red-600 text-white font-medium py-2 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-300 "
                            data-modal-hide="errorModal">Fechar</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
    <!-- Breadcrumb -->
    <nav class="py-4 px-6 md:py-4 bg-gray-50 border-b border-gray-200 overflow-x-auto text-nowrap"
        aria-label="Breadcrumb">
        <ul class="flex items-center space-x-1 md:space-x-2">
            <li class="flex items-center">
                <a href="{{ route('home') }}"
                    class="flex items-center text-sm md:text-base font-medium text-gray-700 hover:text-sky-600 dark:text-gray-400 dark:hover:text-white">

                    {{ __('Home') }}
                </a>
            </li>
            <li class="flex items-center">
                <svg class="w-4 h-4 text-gray-800 " aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                    height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="m9 5 7 7-7 7" />
                </svg>
                <a href="#"
                    class="ms-1 text-sm md:text-base font-medium text-gray-700 hover:text-sky-600 md:ms-2 dark:text-gray-400 dark:hover:text-white">{{ __('Nota Frequência') }}</a>
            </li>
            <li class="flex items-center">
                <svg class="w-4 h-4 text-gray-800 " aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                    height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="m9 5 7 7-7 7" />
                </svg>
                <span
                    class="ms-1 text-sm md:text-base font-medium text-gray-500 md:ms-2 dark:text-gray-400">{{ __('Disciplina a lecionar') }}</span>
            </li>
        </ul>
    </nav>

    <div class="p-6 bg-white dark:bg-gray-900">
        <h1 class="text-xl md:text-2xl font-medium text-gray-900 ">{{ __('Disciplina a lecionar') }}</h1>
    </div>

    @if (is_array($disciplinas) && count($disciplinas) > 0)
        <!-- Tabela -->
        <div class="overflow-x-auto bg-white p-4 border-y border-gray-200 dark:bg-gray-900 dark:border-gray-700">
            <table id="search-table" class="w-full">
                <thead>
                    <tr class="text-gray-900 border-b text-sm md:text-base  text-nowrap">
                        <th scope="col" class="uppercase font-medium px-4 py-2">N/O</th>
                        <th scope="col" class="uppercase font-medium px-4 py-2 text-left">{{ __('Disciplina') }}</th>
                        <th scope="col" class="uppercase font-medium px-4 py-2 text-center">{{ __('Frequência') }}</th>
                        <th scope="col" class="uppercase font-medium px-4 py-2 text-center">{{ __('Turma') }}</th>
                        <th scope="col" class="uppercase font-medium px-4 py-2 text-center">{{ __('Edição') }}</th>
                        <th scope="col" class="uppercase font-medium px-4 py-2 text-center">{{ __('A.Acadêmico') }}</th>
                        <th scope="col" class="uppercase font-medium px-4 py-2 text-center">{{ __('Módulo/Semestre') }}</th>
                        <th scope="col" class="uppercase font-medium px-4 py-2 text-center">{{ __('Período') }}</th>
                        <th scope="col" class="uppercase font-medium px-4 py-2 text-center">{{ __('Estado') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-sm md:text-base">
                    @php
                        $numRow = 1;
                    @endphp
                    @foreach ($disciplinas as $disciplina)
                        <tr class="even:bg-gray-50 odd:bg-white hover:bg-slate-100">

                            <td class="px-4 py-3 text-gray-700">{{ str_pad($numRow, 2, '0', STR_PAD_LEFT) }}</td>
                            <th scope="row" class="px-4 py-3 font-medium text-gray-900 text-nowrap text-left">
                                {{ $disciplina['Disciplina'] }}
                            </th>
                            <td class="px-4 py-3 text-gray-700 text-nowrap text-center">{{ $disciplina['Frequencia'] }}</td>

                            @if ($disciplina['Activo'] === 'Activo')
                                @php
                                    $disc_id_encrypted = Tools::aesEncriptar($disciplina['dis_id']);
                                    $turma_encrypted = Tools::aesEncriptar($disciplina['Turma']);
                                    $anoac_encrypted = Tools::aesEncriptar($disciplina['aacdemico']);
                                    $edicao_encrypted = Tools::aesEncriptar($disciplina['edicao']);
                                    $frequencia_encrypted = Tools::aesEncriptar($disciplina['Frequencia']);
                                    $periodo_encrypted = Tools::aesEncriptar($disciplina['Periodo']);
                                    $dli_id_encrypted = Tools::aesEncriptar($disciplina['dli_id']);
                                    $link =config('constants.URL_BASE_Home')."professor/turma_professor/$disc_id_encrypted/$turma_encrypted/$anoac_encrypted/$edicao_encrypted/$frequencia_encrypted/$periodo_encrypted/$dli_id_encrypted";
                                @endphp
                                <td class="px-4 py-3 text-gray-700 text-nowrap text-center"><a class="px-3 py-1.5 bg-cyan-500 rounded-lg text-white text-sm shadow-sm hover:bg-cyan-600"
                                        href="{{ $link }}">{{ $disciplina['Turma'] }}</a></td>
                            @else
                                <td class="px-4 py-3 text-gray-700 text-nowrap text-center">{{ $disciplina['Turma'] }}</td>
                            @endif

                            <td class="px-4 py-3 text-gray-700 text-nowrap text-center">{{ $disciplina['edicao'] }}</td>
                            <td class="px-4 py-3 text-gray-700 text-nowrap text-center">{{ $disciplina['aacdemico'] }}</td>
                            <td class="px-4 py-3 text-gray-700 text-nowrap text-center">{{ $disciplina['Semestre'] }}</td>
                            <td class="px-4 py-3 text-gray-700 text-nowrap text-center">{{ $disciplina['Periodo'] }}</td>
                            <td class="px-4 py-3 text-gray-700 text-nowrap text-center">
                                <span
                                    class="text-xs font-medium me-2 px-2.5 py-0.5 rounded-full {{ $disciplina['Activo'] === 'Activo' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                    {{ $disciplina['Activo'] }}
                                </span>
                            </td>
                        </tr>
                        @php
                            $numRow++;
                        @endphp
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="flex items-center justify-center p-4 bg-white h-[60vh] w-full">
            <div class="flex items-center justify-center bg-gray-50 rounded-lg h-full w-full border">
                <p class="text-gray-600 text-lg font-medium">Sem dados para exibir!</p>
            </div>
        </div>
    @endif

    <script>
        if (document.getElementById("search-table") && typeof simpleDatatables.DataTable !== 'undefined') {
            const dataTable = new simpleDatatables.DataTable("#search-table", {
                searchable: true,
                sortable: true,
                paging: true,
                perPage: 20,
                perPageSelect: [20, 25, 30, 50],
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
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modalElement = document.getElementById('errorModal');

            const modal = new Modal(modalElement);
            modal.show();

        });
    </script>
@endsection
