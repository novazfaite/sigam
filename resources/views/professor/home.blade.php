@extends('layouts.app')

@section('title')

@section('content')
    <!-- Modal de erro na listagem de dados-->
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
    @if (session('success'))
        <div id="successModal" tabindex="-1" aria-hidden="true"
            class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-modal md:h-full">
            <div class="relative p-4 w-full max-w-md h-full md:h-auto">

                {{-- Modal --}}
                <div class="relative p-4 text-center bg-white rounded-lg shadow  sm:p-5">
                    <button type="button"
                        class="text-gray-400 absolute top-2.5 right-2.5 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center "
                        data-modal-toggle="successModal">
                        <svg aria-hidden="true" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"
                            xmlns="http://www.w3.org/2000/svg">
                            <path fill-rule="evenodd"
                                d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                                clip-rule="evenodd"></path>
                        </svg>
                        <span class="sr-only">Fechar modal</span>
                    </button>
                    <div class="w-12 h-12 rounded-full bg-green-100  p-2 flex items-center justify-center mx-auto mb-3.5">
                        <svg aria-hidden="true" class="w-8 h-8 text-green-500 " fill="currentColor" viewBox="0 0 20 20"
                            xmlns="http://www.w3.org/2000/svg">
                            <path fill-rule="evenodd"
                                d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                clip-rule="evenodd"></path>
                        </svg>
                        <span class="sr-only">Success</span>
                    </div>
                    <p class="mb-4 text-lg font-semibold text-gray-900 ">{{ session('success') }}</p>
                    <button data-modal-toggle="successModal" type="button"
                        class="py-2 px-3 text-sm font-medium text-center text-white rounded-lg bg-cyan-600 hover:bg-cyan-700 focus:ring-4 focus:outline-none focus:ring-cyan-300 ">
                        Continuar
                    </button>
                </div>
            </div>
        </div>
    @endif
    <div class="container mx-auto sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 min-h-screen">
            <!-- Calendário -->
            <div class="w-full h-full bg-white p-6">
                <div id="calendar-1" class="mt-5"></div>
            </div>

            <!-- Eventos -->
            <div class="bg-white p-6 md:overflow-y-auto">
                <div class="flex items-center space-x-4 border-b border-gray-200 pb-4">
                    <h1 class="text-xl md:text-3xl font-bold text-gray-900">{{ __('Eventos') }}</h1>
                    <div
                        class="flex items-center justify-center w-8 h-8 bg-sky-600 hover:bg-sky-700 transition-colors text-white text-xs font-bold rounded-full">
                        {{ is_array($data) ? count($data):'0' }}
                    </div>
                </div>

                <!-- Lista de eventos -->
                <div class="mt-6 space-y-6">
                    @if (is_array($data) && !empty($data))
                    @foreach ($data as $evento)
                        @php
                            $hoje = now();
                            $inicio = \Carbon\Carbon::parse($evento['inicio']);
                            $termino = \Carbon\Carbon::parse($evento['termino']);

                            if ($termino->isPast()) {
                                $status = 'Finalizado';
                                $statusClass = 'bg-gray-100 text-gray-800';
                            } elseif ($inicio->isFuture()) {
                                $status = 'Agendado';
                                $statusClass = 'bg-blue-100 text-blue-800';
                            } else {
                                $status = 'Em andamento';
                                $statusClass = 'bg-green-100 text-green-800';
                            }

                            $muduloOuSemestre;
                            if ($evento['nivel'] === 'Licenciatura') {
                                $muduloOuSemestre = 'Semestre';
                               
                            } else {
                                $muduloOuSemestre = 'Módulo';
                            }
                            
                        @endphp

                        <div class="bg-gray-50 rounded-lg p-6 hover:bg-gray-100 transition-colors">
                            <div class="flex justify-between items-start">
                                <h2 class="text-base md:text-lg font-semibold text-gray-900">{{ $evento['descricao'] }}</h2>
                                <span class="px-3 py-1 rounded-full text-xs md:text-sm font-medium text-nowrap {{ $statusClass }}">
                                    {{ $status }}
                                </span>
                            </div>

                            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-gray-600">
                                <div class="space-y-2">
                                    @if ($evento['nivel'] === '' ? '' : 'hidden')
                                        <p class="flex items-center space-x-2 text-sm md:text-base">
                                            <span class="font-medium text-gray-700">Nível:</span>
                                            <span>{{ trim($evento['nivel']) }}</span>
                                        </p>
                                    @endif
                                    <p class="flex items-center space-x-2 text-sm md:text-base">
                                        <span class="font-medium text-gray-700">Início:</span>
                                        <span>{{ $inicio->format('d/m/Y H:i') }}</span>
                                    </p>
                                    <p class="flex items-center space-x-2 text-sm md:text-base">
                                        <span class="font-medium text-gray-700">Término:</span>
                                        <span>{{ $termino->format('d/m/Y H:i') }}</span>
                                    </p>

                                    <p class="flex items-center space-x-2 text-sm md:text-base">
                                        <span class="font-medium text-gray-700">Frequência:</span>
                                        <span>{{ trim($evento['frequencia']) }}</span>
                                    </p>
                                    @if ($evento['nivel'] === '' ? '' : 'hidden')
                                        <p class="flex items-center space-x-2 text-sm md:text-base">
                                            <span class="font-medium text-gray-700">{{$muduloOuSemestre}}:</span>
                                            <span>{{ trim($evento['semestre']) }}</span>
                                        </p>
                                    @endif
                                    @if ($evento['disciplina'])
                                        <p class="flex items-start space-x-2 text-sm md:text-base">
                                            <span class="font-medium text-gray-700">Disciplina:</span>
                                            <span>{{ trim($evento['disciplina']) }}</span>
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                    @endif
                </div>
            </div>
        </div>
    </div>
    </div>

    <script>
        window.events = @json($events);
    </script>

    <!-- Script para exibir o modal automaticamente -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modalElement = document.getElementById('successModal');

            // Usa o Flowbite para ativar o modal
            const modal = new Modal(modalElement);

            // Adiciona classes de transição
            modalElement.classList.add('modal-enter-active');
            modal.show();

            // Remove classes de transição após a exibição
            modalElement.addEventListener('transitionend', () => {
                modalElement.classList.remove('modal-enter', 'modal-enter-active');
            });

            // Adiciona classes de transição ao fechar
            modalElement.addEventListener('hide.bs.modal', () => {
                modalElement.classList.add('modal-exit-active');
            });

            // Remove classes de transição após o fechamento
            modalElement.addEventListener('hidden.bs.modal', () => {
                modalElement.classList.remove('modal-exit', 'modal-exit-active');
            });
        });
        document.addEventListener('DOMContentLoaded', function() {
            const modalElement = document.getElementById('errorModal');

            // Usa o Flowbite para ativar o modal
            const modal = new Modal(modalElement);

            // Adiciona classes de transição
            modalElement.classList.add('modal-enter-active');
            modal.show();

            // Remove classes de transição após a exibição
            modalElement.addEventListener('transitionend', () => {
                modalElement.classList.remove('modal-enter', 'modal-enter-active');
            });

            // Adiciona classes de transição ao fechar
            modalElement.addEventListener('hide.bs.modal', () => {
                modalElement.classList.add('modal-exit-active');
            });

            // Remove classes de transição após o fechamento
            modalElement.addEventListener('hidden.bs.modal', () => {
                modalElement.classList.remove('modal-exit', 'modal-exit-active');
            });
        });
    </script>
@endsection
