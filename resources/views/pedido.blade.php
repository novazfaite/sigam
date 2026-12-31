@use('App\Support\TextoAcademico')
@extends('layouts.app')

@section('title', '- '.__('Pedidos'))

@section('content')
    <!-- Modal de Sucesso da submissão do pedido -->
    {{-- {{dd(session('estudante')[0]);}} --}}
    @if (session('success'))
        <div id="submitSuccessModal" tabindex="-1" aria-hidden="true"
            class="fixed inset-0 z-50 hidden w-full min-h-screen flex items-center justify-center p-4 overflow-y-hidden">
            <div class="relative p-4 w-full max-w-md ">

                <div class="relative bg-white rounded-lg shadow-md">
                    <button type="button"
                        class="absolute top-3 right-2.5 text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center"
                        data-modal-hide="submitSuccessModal">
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
                        <p class="text-sm text-gray-500 "> {!! session('success')['message'] !!}</p>
                        <button type="button"
                            class="mt-4 bg-green-500 hover:bg-green-600 text-white font-medium py-2 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-300 "
                            data-modal-hide="submitSuccessModal">{{ __('Fechar') }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
    <!-- Modal de erro na listagem de dados-->
    @if (session('error'))
        <div id="submitErrorModal" tabindex="-1" aria-hidden="true"
            class="fixed inset-0 z-50 hidden w-full min-h-screen flex items-center justify-center p-4 overflow-y-hidden">
            <div class="relative p-4 w-full max-w-md ">

                <div class="relative bg-white rounded-lg shadow-md">
                    <button type="button"
                        class="absolute top-3 right-2.5 text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center"
                        data-modal-hide="submitErrorModal">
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
                            data-modal-hide="submitErrorModal">{{ __('Fechar') }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Breadcrumb -->
    <nav class="py-4 px-6 md:py-4 bg-gray-50 border-b border-gray-200 dark:bg-gray-800 " aria-label="Breadcrumb">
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
                <a href="{{ route('nota_frequencia') }}"
                    class="ms-1 text-sm md:text-base font-medium text-gray-700 hover:text-sky-600 md:ms-2 dark:text-gray-400 dark:hover:text-white">{{ __('Nota Frequência') }}</a>
            </li>
            <li class="flex items-center">
                <svg class="w-4 h-4 text-gray-800 " aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                    height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="m9 5 7 7-7 7" />
                </svg>
                <span
                    class="ms-1 text-sm md:text-base font-medium text-gray-500 md:ms-2 dark:text-gray-400">{{ __('Pedidos') }}</span>
            </li>
        </ul>
    </nav>
    @if (isset(\App\Support\SessaoPortal::perfisAtendimento(app('session.store'))['estudante']))
        <a class="atd-link" href="{{ route('atendimento.lista', ['estudante', 'documentos']) }}">{{ __('Acompanhar os meus pedidos e documentos →') }}</a>
    @endif

    <div class="siga-pedidos">
        <h1 class="siga-titulo">{{ __('Pedidos') }}</h1>

        @if (is_array($pedidos) && count($pedidos) > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @foreach ($pedidos['taxas'] as $taxa)
                    <form action="{{ route('pedido_submit') }}" method="POST">
                        @csrf
                        <div class="bg-white border border-gray-200 p-6 rounded-xl shadow-sm">
                            <h2 class="text-lg font-semibold text-gray-800">{{ TextoAcademico::campo($taxa, 'descricao') }}</h2>
                            <input type="text" name="descricao" value="{{ $taxa['descricao'] }}" hidden>
                            <input type="text" name="curso" value="{{ $taxa['curso'] }}" hidden>
                            <p class="text-gray-500 mt-2 text-sm">{{ $taxa['taxa'] }} MZN</p>

                            @if (session('estudante'))
                                @php
                                    $frequenciaUnica = array_unique(array_column(session('estudante'), 'frequencia'));
                                @endphp
                                <select name="frequencia" 
                                    {{ $taxa['descricao'] === 'Declaração de Notas / Frequência' ? 'required' : '' }}
                                    class="mt-4 w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring focus:ring-cyan-200 text-sm {{ $taxa['descricao'] !== 'Declaração de Notas / Frequência' ? 'hidden' : '' }}">
                                    <option value="">{{ __('Selecione a frequência') }}</option>
                                    @foreach ($frequenciaUnica as $frequencia)
                                        <option value="{{ $frequencia }}">
                                            {{ TextoAcademico::frequencia($frequencia) }}
                                        </option>
                                    @endforeach
                                </select>
                            @endif

                            <select name="dis_id" 
                                {{ in_array($taxa['curso'], ['Teste Perdido', 'Repetição de Cadeira / Módulo', 'Recorreção do Teste', 'Recorreção de Exame', 'Exame Extraordinário', 'Exame de Recorrência', 'Exame Especial']) ? 'required' : '' }}
                                class="mt-4 w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring focus:ring-cyan-200 text-sm 
                                {{ in_array($taxa['descricao'], ['Teste Perdido', 'Repetição de Cadeira / Módulo', 'Recorreção do Teste', 'Recorreção de Exame', 'Exame Extraordinário', 'Exame de Recorrência', 'Exame Especial']) ? '' : 'hidden' }}
                                 ">
                                <option value="">{{ __('Selecione a Disciplina') }}</option>
                                @foreach ($pedidos['disciplinas'] as $disciplina)
                                    <option value="{{ $disciplina['dis_id'] }}">{{ TextoAcademico::campo($disciplina, 'disciplina') }}
                                    </option>
                                @endforeach
                            </select>
                            <button
                                class="mt-6 w-full bg-cyan-600 text-white text-sm font-medium py-2 px-4 rounded-lg hover:bg-cyan-700 transition-colors">
                                {{ __('Submeter pedido') }}
                            </button>
                        </div>
                    </form>
                @endforeach
            </div>
        @else
            <div class="flex items-center justify-center p-4 bg-white h-[60vh] w-full">
                <div class="flex items-center justify-center bg-gray-50 rounded-lg h-full w-full border">
                    <p class="text-gray-600 text-lg font-medium">{{ __('Sem dados para exibir!') }}</p>
                </div>
            </div>
        @endif
    </div>


    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modalElement = document.getElementById('submitErrorModal');

            if (!modalElement || !window.Modal) return;
            const modal = new Modal(modalElement);
            modal.show();

        });
        document.addEventListener('DOMContentLoaded', function() {
            const modalElement = document.getElementById('submitSuccessModal');

            if (!modalElement || !window.Modal) return;
            const modal = new Modal(modalElement);
            modal.show();

        });
    </script>
@endsection
