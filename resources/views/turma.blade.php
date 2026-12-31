@use('App\Support\TextoAcademico')
@extends('layouts.app')
@php
    use App\Classes\Tools;
    $numRow = 1;
    $val = '';
@endphp

@section('title', '- '.__('Minha turma'))
@section('content')
    <!-- Modal de Sucesso de envio de e-mail -->
    @if (session('success'))
        <div id="sendEmailSuccessModal" tabindex="-1" aria-hidden="true"
            class="fixed inset-0 z-50 hidden w-full min-h-screen flex items-center justify-center p-4 overflow-y-hidden">
            <div class="relative p-4 w-full max-w-md ">

                <div class="relative bg-white rounded-lg shadow-md">
                    <button type="button"
                        class="absolute top-3 right-2.5 text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center"
                        data-modal-hide="sendEmailSuccessModal">
                        <svg aria-hidden="true" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                                clip-rule="evenodd"></path>
                        </svg>
                        <span class="sr-only">{{ __('Fechar') }}</span>
                    </button>

                    <div class="p-6 space-y-4 text-center">
                        <svg class="w-12 h-12 text-green-500 mx-auto" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.707a1 1 0 00-1.414 0L9 11.586 7.707 10.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4a1 1 0 000-1.414z"
                                clip-rule="evenodd"></path>
                        </svg>
                        <h3 class="text-xl font-semibold text-green-600">{{ session('success')['title'] }}</h3>
                        <p class="text-sm text-gray-500 ">{{ session('success')['message'] }}</p>
                        <button type="button"
                            class="mt-4 bg-green-500 hover:bg-green-600 text-white font-medium py-2 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-300 "
                            data-modal-hide="sendEmailSuccessModal">{{ __('Fechar') }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
    <!-- Modal de erro de evio de e-mail -->
    @if (session('error'))
        <div id="sendEmailErrorModal" tabindex="-1" aria-hidden="true"
            class="fixed inset-0 z-50 hidden w-full min-h-screen flex items-center justify-center p-4 overflow-y-hidden">
            <div class="relative p-4 w-full max-w-md ">

                <div class="relative bg-white rounded-lg shadow-md">
                    <button type="button"
                        class="absolute top-3 right-2.5 text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center"
                        data-modal-hide="sendEmailErrorModal">
                        <svg aria-hidden="true" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                                clip-rule="evenodd"></path>
                        </svg>
                        <span class="sr-only">{{ __('Fechar') }}</span>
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
                            data-modal-hide="sendEmailErrorModal">{{ __('Fechar') }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Breadcrumb -->
    <nav class="py-4 px-6 md:py-4 bg-gray-50 border-b border-gray-200 dark:bg-gray-800 dark:border-gray-700"
        aria-label="Breadcrumb">
        <ul class="flex items-center space-x-1 md:space-x-2">
            <li class="flex items-center">
                <a href="{{ route('home') }}"
                    class="flex items-center text-sm md:text-base font-medium text-gray-700 hover:text-cyan-600 dark:text-gray-400 dark:hover:text-white">

                    {{ __('Home') }}
                </a>
            </li>
            <li class="flex items-center">
                <svg class="w-4 h-4 text-gray-800 dark:text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                    width="24" height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="m9 5 7 7-7 7" />
                </svg>
                <a href="{{ route('respostas') }}"
                    class="ms-1 text-sm md:text-base font-medium text-gray-700 hover:text-cyan-600 md:ms-2 dark:text-gray-400 dark:hover:text-white">{{ __('Respostas') }}</a>
            </li>

            <li class="flex items-center">
                <svg class="w-4 h-4 text-gray-800 dark:text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                    width="24" height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="m9 5 7 7-7 7" />
                </svg>
                <span
                    class="ms-1 text-sm md:text-base font-medium text-gray-500 md:ms-2 dark:text-gray-400">{{ __('Minha Turma') }}</span>
            </li>
        </ul>
    </nav>

    <!-- Pesquisa -->
    <div class="siga-titulo p-6 bg-white">
        <div class="flex items-center justify-between">
            <h1 class="text-base md:text-2xl font-medium text-gray-900">{{ __('Minha Turma') }}</h1>
            @if (session('estudante'))
                <p>{{ TextoAcademico::campo(session('estudante')[0], 'turma') }}</p>
            @endif
        </div>

    </div>

    <!-- Tabela -->

    <div
        class="siga-filtros-tabela justify-between">
        <div class="flex flex-col items-center md:flex-row space-y-4 md:space-y-0 md:space-x-4 w-full md:w-auto">
            <input type="text" id="customSearch" aria-label="{{ __('Pesquisar registos') }}"
                class="w-full md:w-auto px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500"
                placeholder="{{ __('Pesquisar por...') }}" />

            <select id="id_frequencia"
                class="w-full md:w-auto px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500">
                <option value="">{{ session()->has('aano') ? TextoAcademico::frequencia(session('aano')) : __('Seleccionar frequência') }}
                </option>
                @foreach (session('estudante') as $c)
                    <option value="{{ $c['frequencia'] }}" <?= $val == $c['frequencia'] ? 'selected' : '' ?>>
                        {{ TextoAcademico::frequencia($c['frequencia'], true) }}</option>
                @endforeach
            </select>
            <label for="btn_submit"
                class="w-full flex items-center justify-center bg-cyan-500 hover:bg-cyan-600 cursor-pointer text-white rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-cyan-600 focus:border-cyan-600">Enviar
                email</label>

        </div>
        <div class="flex items-center space-x-4 w-full md:w-auto">
            <label for="rowsPerPage" class="text-sm text-gray-600">{{ __('registos por página') }}</label>
            <select id="rowsPerPage"
                class="w-full md:w-auto px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500">
                <option value="100">100</option>
                <option value="150">150</option>
                <option value="200">200</option>
            </select>
        </div>
    </div>
    @if (is_array($classes) && count($classes) > 0)

        <div class="overflow-x-auto bg-white p-4 border-y border-gray-200 ">
            <form id="emailForm" method="post"action="{{ route('enviar_grupo') }}" class="w-full md:w-auto">
                @csrf
                <button type="submit" id="btn_submit"
                    class="hidden w-full flex items-center justify-center bg-cyan-500 hover:bg-cyan-600 text-white rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-cyan-600 focus:border-cyan-600">
                    <svg class="w-5 h-5 mr-2" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                        height="24" fill="currentColor" viewBox="0 0 24 24">
                        <path
                            d="M2.038 5.61A2.01 2.01 0 0 0 2 6v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6c0-.12-.01-.238-.03-.352l-.866.65-7.89 6.032a2 2 0 0 1-2.429 0L2.884 6.288l-.846-.677Z" />
                        <path
                            d="M20.677 4.117A1.996 1.996 0 0 0 20 4H4c-.225 0-.44.037-.642.105l.758.607L12 10.742 19.9 4.7l.777-.583Z" />
                    </svg>
                    <span class="text-nowrap"> {{ __('Enviar email') }}</span>
                </button>

                <table id="search-table" class="mx-auto w-full text-left px-4">
                    <thead>
                        <tr class="text-gray-900 border-b text-sm md:text-base dark:text-white">
                            <th scope="col" class="uppercase font-medium px-4 py-2">{{ __('N/O') }}</th>
                            <th scope="col" class="uppercase font-medium px-4 py-2 text-left">{{ __('Nome') }}</th>
                            <th scope="col" class="uppercase font-medium px-4 py-2 text-left">{{ __('Email') }}</th>
                            <th scope="col" class="uppercase font-medium px-4 py-2 text-left">{{ __('Contato') }}</th>
                            <th scope="col" class="px-3 py-3">
                                ...
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-sm md:text-base">

                        @foreach ($classes as $class)
                            @php
                                $email = Tools::aesEncriptar($class['email']);
                            @endphp
                            <tr
                                class="even:bg-gray-50 odd:bg-white hover:bg-slate-100 dark:even:bg-gray-800 dark:odd:bg-gray-900 dark:hover:bg-gray-700">

                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                                    {{ str_pad($numRow, 2, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="px-4 py-3 text-gray-900 font-medium ">{{ $class['nome'] }}</td>
                                <td class="px-4 py-3 text-cyan-600 text-sm  font-medium">
                                    <a href="{{ route('enviar_msg', ['data' => $email]) }}">{{ $class['email'] }}</a>
                                </td>
                                <td class="px-4 py-3 text-gray-700 ">{{ $class['contacto'] }}</td>
                                <td class="px-3 py-3">
                                    <input type="checkbox" name="emails[]" value="{{ $class['email'] }}"
                                        class="rounded border-gray-300 text-cyan-600 focus:ring-cyan-500">
                                </td>
                            </tr>
                            @php
                                $numRow++;
                            @endphp
                        @endforeach
                    </tbody>
                </table>
            </form>
        </div>
        <div class="px-4 flex items-center justify-between">
            <div id="pagination-info" class="text-sm text-gray-500 my-4"></div>
            <div id="pagination-controls" class="my-4 md:my-8"></div>
        </div>
    @else
        <div class="flex items-center justify-center p-4 bg-white h-[60vh] w-full">
            <div class="flex items-center justify-center bg-gray-50 rounded-lg h-full w-full border">
                <p class="text-gray-600 text-lg font-medium">{{ __('Sem dados para exibir!') }}</p>
            </div>
        </div>
    @endif


    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modalElement = document.getElementById('sendEmailErrorModal');

            if (!modalElement || !window.Modal) return;
            const modal = new Modal(modalElement);
            modal.show();

        });
        document.addEventListener('DOMContentLoaded', function() {
            const modalElement = document.getElementById('sendEmailSuccessModal');

            if (!modalElement || !window.Modal) return;
            const modal = new Modal(modalElement);
            modal.show();

        });
    </script>
    {{-- <script>
        if (document.getElementById("search-table") && typeof window.simpleDatatables?.DataTable !== 'undefined') {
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
    </script> --}}
  
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const table = document.getElementById("search-table");
            const rowsPerPageSelect = document.getElementById("rowsPerPage");
            const searchInput = document.getElementById("customSearch");
            const paginationControls = document.getElementById("pagination-controls");
            const paginationInfo = document.getElementById("pagination-info");

            let currentPage = 1;
            let rowsPerPage = parseInt(rowsPerPageSelect.value, 10);
            const originalData = Array.from(table.querySelectorAll("tbody tr"));

            // Função para filtrar os dados com base nos inputs
            const filterData = () => {
                const searchTerm = searchInput.value.toLowerCase();

                return originalData.filter(row => {
                    const cells = row.querySelectorAll("td");
                    const descriptionText = cells[1].textContent.toLowerCase();
                    const valueText = cells[4].textContent.replace(/[^\d]/g,
                        ""); // Remove caracteres não numéricos

                    const matchesSearch = descriptionText.includes(searchTerm);

                    return matchesSearch;
                });
            };

            // Função para atualizar a tabela com os dados filtrados e paginados
            const updateTable = () => {
                const filteredData = filterData();
                const paginatedData = paginateData(filteredData);

                // Limpar e atualizar a tabela
                const tbody = table.querySelector("tbody");
                tbody.innerHTML = "";

                if (filteredData.length === 0) {
                    tbody.replaceChildren();
                    const aviso = tbody.insertRow().insertCell();
                    aviso.colSpan = 5;
                    aviso.textContent = window.sigaGrelha.noResults;
                } else {
                    paginatedData.forEach(row => tbody.appendChild(row));
                }

                // Atualizar controles de paginação
                updatePaginationControls(filteredData.length);
                updatePaginationInfo(filteredData.length);
            };

            // Função para paginar os dados filtrados
            const paginateData = (filteredData) => {
                const start = (currentPage - 1) * rowsPerPage;
                return filteredData.slice(start, start + rowsPerPage);
            };

            // Função para configurar os controles de paginação
            const updatePaginationControls = (totalRows) => {
                const totalPages = Math.ceil(totalRows / rowsPerPage);
                currentPage = Math.min(currentPage, totalPages);

                // Limpar controles de paginação
                paginationControls.innerHTML = "";

                // Criar o contêiner de navegação
                const nav = document.createElement("nav");
                nav.setAttribute("aria-label", "Page navigation example");

                // Criar a lista de botões de paginação
                const ul = document.createElement("ul");
                ul.className = "inline-flex -space-x-px text-base";

                // Botão "Anterior"
                const prevButton = document.createElement("li");
                const prevLink = document.createElement("a");
                prevLink.textContent = window.sigaGrelha.previous;
                prevLink.className =
                    `flex items-center justify-center px-3 h-8 leading-tight text-gray-500 cursor-pointer bg-white border border-e-0 border-gray-300 rounded-l-lg hover:bg-gray-100 hover:text-gray-700 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white`;
                prevLink.disabled = currentPage === 1;
                prevLink.addEventListener("click", () => {
                    if (currentPage > 1) {
                        currentPage--;
                        updateTable();
                    }
                });
                prevButton.appendChild(prevLink);
                ul.appendChild(prevButton);

                // Criar botões de paginação
                for (let page = 1; page <= totalPages; page++) {
                    const pageButton = document.createElement("li");
                    const pageLink = document.createElement("a");
                    pageLink.textContent = page;
                    pageLink.className =
                        `flex items-center justify-center px-3 h-8 leading-tight text-gray-500  bg-white border border-gray-300 hover:bg-gray-100 hover:text-gray-700 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white ${page === currentPage ? "text-cyan-600 border border-gray-300 bg-cyan-50 hover:bg-cyan-100 hover:text-cyan-700 dark:border-gray-700 dark:bg-gray-700 dark:text-white" : ""}`;
                    pageLink.addEventListener("click", () => {
                        currentPage = page;
                        updateTable();
                    });
                    pageButton.appendChild(pageLink);
                    ul.appendChild(pageButton);
                }

                // Botão "Próximo"
                const nextButton = document.createElement("li");
                const nextLink = document.createElement("a");
                nextLink.textContent = window.sigaGrelha.next;
                nextLink.className =
                    `flex items-center justify-center px-3 h-8 leading-tight text-gray-500 cursor-pointer bg-white border border-gray-300 rounded-r-lg hover:bg-gray-100 hover:text-gray-700 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white`;
                nextLink.disabled = currentPage === totalPages;
                nextLink.addEventListener("click", () => {
                    if (currentPage < totalPages) {
                        currentPage++;
                        updateTable();
                    }
                });
                nextButton.appendChild(nextLink);
                ul.appendChild(nextButton);

                nav.appendChild(ul);
                paginationControls.appendChild(nav);
            };

            // Função para atualizar a informação de paginação
            const updatePaginationInfo = (totalRows) => {
                const totalPages = Math.ceil(totalRows / rowsPerPage);
                const startItem = (currentPage - 1) * rowsPerPage + 1;
                const endItem = Math.min(currentPage * rowsPerPage, totalRows);

                paginationInfo.textContent = window.sigaGrelha.info
                    .replace('{start}', totalRows ? startItem : 0).replace('{end}', endItem).replace('{rows}', totalRows);
            };

            // Adicionando listeners aos campos personalizados
            searchInput.addEventListener("input", () => {
                currentPage = 1; // Resetar para a primeira página ao pesquisar
                updateTable();
            });
            numberInput.addEventListener("input", () => {
                currentPage = 1; // Resetar para a primeira página ao aplicar filtro numérico
                updateTable();
            });
            rowsPerPageSelect.addEventListener("change", () => {
                rowsPerPage = parseInt(rowsPerPageSelect.value, 10);
                currentPage = 1; // Resetar para a primeira página
                updateTable();
            });

            // Atualização inicial da tabela
            updateTable();
        });
    </script>
    <script>
        $(document).ready(function() {
            $('#id_frequencia').change(function() {
                <?php session()->put('', $val); ?>

                let proinstituicaoa = jQuery(this).val();
                jQuery.ajax({
                    type: 'post',
                    url: "{{ route('turmaxx') }}",
                    data: 'aano=' + proinstituicaoa + '&_token={{ csrf_token() }}',
                    success: function(data) {
                        location.reload();
                    }
                })
            });
        });
    </script>
@endsection
