@use('App\Support\TextoAcademico')
@extends('layouts.app')
@php
    use App\Classes\Tools;
@endphp
@section('title', ' - '.__('Disciplinas a leccionar'))

@section('content')
    <!-- Modal de erro acesso negado-->
    @if (session('error'))
        <div id="errorModal" tabindex="-1" aria-hidden="true"
            class="fixed inset-0 z-50 hidden w-full min-h-screen flex items-center justify-center p-4 overflow-y-hidden">
            <div class="relative p-4 w-full max-w-md ">

                <div class="relative bg-white rounded-lg shadow-md">
                    <button type="button"
                        class="absolute top-3 right-2.5 text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center"
                        data-modal-hide="errorModal">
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
                            data-modal-hide="errorModal">{{ __('Fechar') }}</button>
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
                    class="ms-1 text-sm md:text-base font-medium text-gray-500 md:ms-2 dark:text-gray-400">{{ __('Disciplinas a leccionar') }}</span>
            </li>
        </ul>
    </nav>

    <div class="siga-lista-cabecalho">
        <div>
            <h1>{{ __('Disciplinas a leccionar') }}</h1>
            <p>{{ __('Seleccione uma turma para consultar a pauta e registar notas.') }}</p>
        </div>
        <span class="siga-estado">{{ __('Atribuições activas') }} <strong>{{ count($disciplinas ?? []) }}</strong></span>
    </div>
    @if (!empty($disciplinas))
        @if (!empty($codigosIndisponiveis))
            <p class="siga-aviso-codigos" role="status">
                {{ __('Não foi possível consultar todos os códigos de turma. Pode abrir as pautas pelo nome, ano e período.') }}
                <a href="{{ route('disciplina_a_licionar') }}">{{ __('Tentar novamente') }}</a>
            </p>
        @endif
        <section class="siga-lista" data-lista-docente
                 data-de="{{ __('de') }}" data-registo="{{ __('registo') }}" data-registos="{{ __('registos') }}"
                 data-nenhum="{{ __('Nenhum registo') }}" aria-label="{{ __('Disciplinas e turmas activas') }}">
            <div class="siga-barra-lista">
                <label class="siga-busca">
                    @include('partials.icone', ['icone'=>'pesquisa'])
                    <span class="sr-only">{{ __('Pesquisar disciplinas ou turmas') }}</span>
                    <input type="search" data-pesquisar placeholder="{{ __('Pesquisar disciplina, turma ou código') }}">
                </label>
                <label>{{ __('Ano académico') }}
                    <select data-ano>
                        <option value="">{{ __('Todos') }}</option>
                        @foreach (collect($disciplinas)->pluck('aacdemico')->filter()->unique()->sortDesc() as $ano)
                            <option value="{{ $ano }}">{{ $ano }}</option>
                        @endforeach
                    </select>
                </label>
                <label>{{ __('Por página') }}
                    <select data-quantidade>
                        @foreach ([20, 25, 30, 50, 100] as $q)
                            <option>{{ $q }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <table id="search-table" class="siga-disciplinas">
                <thead>
                    <tr>
                        @foreach (['disciplina'=>'Disciplina','codigo'=>'Cód. turma','turma'=>'Turma','ano'=>'Ano académico','semestre'=>'Módulo / semestre','periodo'=>'Período'] as $campo => $titulo)
                            <th scope="col"><button type="button" data-coluna="{{ $campo }}">{{ __($titulo) }}</button></th>
                        @endforeach
                        <th scope="col"><span class="sr-only">{{ __('Acesso à turma') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($disciplinas as $disciplina)
                        @php
                            $partes = array_map(static fn($k) => Tools::aesEncriptar($disciplina[$k]),
                                ['dis_id','Turma','aacdemico','edicao','Frequencia','Periodo','dli_id']);
                            $link = rtrim(config('constants.URL_BASE_Home'), '/').'/professor/turma_professor/'.implode('/', $partes);
                        @endphp
                        <tr data-ano="{{ $disciplina['aacdemico'] }}" data-disciplina="{{ TextoAcademico::campo($disciplina, 'Disciplina') }}"
                            data-codigo="{{ $disciplina['codigo_turma'] ?? '' }}" data-turma="{{ TextoAcademico::campo($disciplina, 'Turma') }}" data-periodo="{{ TextoAcademico::campo($disciplina, 'Periodo') }}"
                            data-semestre="{{ TextoAcademico::campo($disciplina, 'Semestre') }}">
                            <th scope="row">{{ TextoAcademico::campo($disciplina, 'Disciplina') }}</th>
                            <td data-legenda="{{ __('Cód. turma') }}">
                                @if (($disciplina['codigo_turma'] ?? '') !== '')
                                    <strong class="siga-codigo-turma"><span class="sr-only">{{ __('Código') }} </span>{{ $disciplina['codigo_turma'] }}</strong>
                                @else
                                    <small title="{{ __('Confirme a turma pelo nome, ano académico, edição e período.') }}">{{ !empty($codigosIndisponiveis) ? __('Indisponível') : __('Por confirmar') }}</small>
                                @endif
                            </td>
                            <td data-legenda="{{ __('Turma') }}"><a class="siga-turma-link" href="{{ $link }}">{{ TextoAcademico::campo($disciplina, 'Turma') }}</a></td>
                            <td data-legenda="{{ __('Ano académico') }}">{{ $disciplina['aacdemico'] }}<small>{{ __('Edição') }} {{ $disciplina['edicao'] }}</small></td>
                            <td data-legenda="{{ __('Módulo / semestre') }}">{{ TextoAcademico::campo($disciplina, 'Semestre') }}<small>{{ TextoAcademico::campo($disciplina, 'Frequencia') }}</small></td>
                            <td data-legenda="{{ __('Período') }}">{{ TextoAcademico::campo($disciplina, 'Periodo') }}</td>
                            <td><a class="siga-ver-turma" href="{{ $link }}" aria-label="{{ __('Abrir turma') }} {{ $disciplina['codigo_turma'] ?? '' }} {{ TextoAcademico::campo($disciplina, 'Turma') }} · {{ TextoAcademico::campo($disciplina, 'Disciplina') }}">
                                {{ __('Abrir') }} @include('partials.icone', ['icone'=>'avancar'])
                            </a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div data-sem-linhas class="siga-vazio" hidden>
                <p>{{ __('Nenhuma disciplina corresponde à pesquisa.') }}</p>
                <button type="button" data-repor>{{ __('Limpar filtros') }}</button>
            </div>
            <div class="siga-paginacao">
                <span data-resumo-lista role="status"></span>
                <button type="button" data-anterior disabled>{{ __('Anterior') }}</button>
                <button type="button" data-seguinte disabled>{{ __('Seguinte') }}</button>
            </div>
        </section>
    @else
        <div class="siga-vazio">
            @include('partials.icone', ['icone'=>'livro'])
            <p>{{ __('Não tem turmas activas atribuídas de momento.') }}</p>
        </div>
    @endif
    @if (session('error'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const erro = document.getElementById('errorModal');
                if (erro && window.Modal) new Modal(erro).show();
            });
        </script>
    @endif
@endsection
