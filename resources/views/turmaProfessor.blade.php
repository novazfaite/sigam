@extends('layouts.app')

@section('title', '- Nota frequência')
@section('content')


    <!-- Breadcrumb -->
    <nav class="py-4 px-6 md:py-4 bg-gray-50 border-b border-gray-200 overflow-x-auto text-nowrap"
        aria-label="Breadcrumb">
        <ul class="flex items-center space-x-1 md:space-x-2">
            <li class="flex items-center">
                <a href="{{ route('home') }}"
                    class="flex items-center text-sm md:text-base font-medium text-gray-700 hover:text-cyan-600 dark:text-gray-400 dark:hover:text-white">

                    {{ __('Home') }}
                </a>
            </li>
            <li class="flex items-center">
                <svg class="w-4 h-4 text-gray-800 " aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                    height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="m9 5 7 7-7 7" />
                </svg>
                <a href="{{ route('disciplina_a_licionar') }}"
                    class="ms-1 text-sm md:text-base font-medium text-gray-700 hover:text-cyan-600 md:ms-2 dark:text-gray-400 dark:hover:text-white">{{ __('Disciplina a lecionar') }}</a>
            </li>

            <li class="flex items-center">
                <svg class="w-4 h-4 text-gray-800 " aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                    height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="m9 5 7 7-7 7" />
                </svg>
                <span
                    class="ms-1 text-sm md:text-base font-medium text-gray-500 md:ms-2 dark:text-gray-400">{{ __('Nota Frequência') }}</span>
            </li>
        </ul>
    </nav>


    <div
        class="flex flex-col md:flex-row justify-between items-center my-4 px-4 w-full space-y-4 md:space-y-0 md:space-x-4">
        <h1 class="text-start w-full md:w-auto  text-xl md:text-2xl font-medium text-gray-900">{{ __('Nota Frequência') }}
        </h1>
        <a href="{{ route('disciplina_a_licionar') }}"
            class="flex items-center justify-center w-full md:w-auto bg-cyan-500 hover:bg-cyan-600 text-white rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500">
            Disciplina vs Curso
        </a>
    </div>

    <!-- Tabela -->
    <div
        class="flex flex-col md:flex-row justify-between items-center mb-4 px-4 w-full space-y-4 md:space-y-0 md:space-x-4">
        <div class="flex flex-col items-center md:flex-row space-y-4 md:space-y-0 md:space-x-4 w-full md:w-auto">
        </div>
    </div>

    <div class="overflow-x-auto bg-white p-4 border-y border-gray-200 ">
        <table id="search-table" class="mx-auto w-full text-left px-4">
            <thead>
                <tr class="text-gray-900 border-b text-sm md:text-base ">
                    <th scope="col" class="uppercase font-medium px-4 py-2">N/O</th>
                    <th scope="col" class="uppercase font-medium px-4 py-2 text-left">{{ __('Nome Completo') }}</th>
                    <th scope="col" class="uppercase font-medium px-4 py-2 text-left">{{ __('T.Frequência') }}
                    </th>
                    <th scope="col" class="uppercase font-medium px-4 py-2 text-left">{{ __('T.Final') }}</th>
                    <th scope="col" class="uppercase font-medium px-4 py-2 text-left">{{ __('T.Recorrência') }}
                    </th>
                    <th scope="col" class="uppercase font-medium px-4 py-2 text-left">{{ __('Média') }}</th>
                    <th scope="col" class="uppercase font-medium px-4 py-2 text-left">{{ __('Resultado') }}</th>
                    <th scope="col" class="uppercase font-medium px-4 py-2 text-left">Obs</th>
                    <th scope="col" class="uppercase font-medium px-4 py-2">...</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-sm md:text-base">
                @php
                    $numRow = 1;
                @endphp
                <tr
                    class="even:bg-gray-50 odd:bg-white hover:bg-slate-100 dark:even:bg-gray-800 dark:odd:bg-gray-900 dark:hover:bg-gray-700">

                    <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                        {{ str_pad($numRow, 2, '0', STR_PAD_LEFT) }}
                    </td>
                    <td class="px-4 py-3 text-gray-900 font-medium "></td>
                    <td class="px-4 py-3 text-gray-900 font-medium "></td>
                    <td class="px-4 py-3 text-gray-900 font-medium "></td>
                    <td class="px-4 py-3 text-gray-900 font-medium "></td>
                    <td class="px-4 py-3 text-gray-900 font-medium "></td>
                    <td class="px-4 py-3 text-gray-900 font-medium "></td>
                    <td class="px-4 py-3 text-gray-900 font-medium "></td>
                    <td class="px-4 py-3 text-gray-900 font-medium">
                        <a href="#" class="text-cyan-500">
                            <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                                height="24" fill="currentColor" viewBox="0 0 24 24">
                                <path
                                    d="M2.038 5.61A2.01 2.01 0 0 0 2 6v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6c0-.12-.01-.238-.03-.352l-.866.65-7.89 6.032a2 2 0 0 1-2.429 0L2.884 6.288l-.846-.677Z" />
                                <path
                                    d="M20.677 4.117A1.996 1.996 0 0 0 20 4H4c-.225 0-.44.037-.642.105l.758.607L12 10.742 19.9 4.7l.777-.583Z" />
                            </svg>
                        </a>
                    </td>


                </tr>
                @php
                    $numRow++;
                @endphp
            </tbody>
        </table>
    </div>

    <div
        class="flex justify-between items-center my-4 px-4 w-full space-x-4">
        <button type="button"
            class="bg-green-500 hover:bg-green-600 text-white text-sm rounded-md px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500">Guardar</button>
        <a href="#"
            class="inline-flex items-center justify-center  text-gray-800">
            <svg class="w-6 h-6 text-gray-800 mr-2" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                height="24" fill="currentColor" viewBox="0 0 24 24">
                <path fill-rule="evenodd"
                    d="M9 2.221V7H4.221a2 2 0 0 1 .365-.5L8.5 2.586A2 2 0 0 1 9 2.22ZM11 2v5a2 2 0 0 1-2 2H4a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2 2 2 0 0 0 2 2h12a2 2 0 0 0 2-2 2 2 0 0 0 2-2v-7a2 2 0 0 0-2-2V4a2 2 0 0 0-2-2h-7Zm-6 9a1 1 0 0 0-1 1v5a1 1 0 1 0 2 0v-1h.5a2.5 2.5 0 0 0 0-5H5Zm1.5 3H6v-1h.5a.5.5 0 0 1 0 1Zm4.5-3a1 1 0 0 0-1 1v5a1 1 0 0 0 1 1h1.376A2.626 2.626 0 0 0 15 15.375v-1.75A2.626 2.626 0 0 0 12.375 11H11Zm1 5v-3h.375a.626.626 0 0 1 .625.626v1.748a.625.625 0 0 1-.626.626H12Zm5-5a1 1 0 0 0-1 1v5a1 1 0 1 0 2 0v-1h1a1 1 0 1 0 0-2h-1v-1h1a1 1 0 1 0 0-2h-2Z"
                    clip-rule="evenodd" />
            </svg>
            <span class="font-medium">
                Pauta
            </span>
        </a>
    </div>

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


@endsection
