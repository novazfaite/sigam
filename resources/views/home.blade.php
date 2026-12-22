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
       <div class="p-4 md:p-6">
        @if (session()->has('estudante') && $winBonus)
            {{-- Banner Convidar Amigo --}}
            <div id="invite-banner"
                class="p-4 mb-4 text-cyan-800 border border-cyan-300 rounded-lg bg-cyan-50 dark:bg-gray-800 dark:text-cyan-400 dark:border-cyan-800"
                role="alert">
                <div class="flex items-center">
                    <svg class="flex-shrink-0 w-4 h-4 me-2" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                        fill="currentColor" viewBox="0 0 640 512">
                        <path
                            d="M96 128a128 128 0 1 1 256 0A128 128 0 1 1 96 128zM0 482.3C0 383.8 79.8 304 178.3 304l91.4 0C368.2 304 448 383.8 448 482.3c0 16.4-13.3 29.7-29.7 29.7L29.7 512C13.3 512 0 498.7 0 482.3zM609.3 512l-137.8 0c5.4-9.4 8.6-20.3 8.6-32l0-8c0-60.7-27.1-115.2-69.8-151.8c2.4-.1 4.7-.2 7.1-.2l61.4 0C567.8 320 640 392.2 640 481.3c0 17-13.8 30.7-30.7 30.7zM432 256c-31 0-59-12.6-79.3-32.9C372.4 196.5 384 163.6 384 128c0-26.8-6.6-52.1-18.3-74.3C384.3 40.1 406.8 32 432 32c61.9 0 112 50.1 112 112s-50.1 112-112 112z" />
                    </svg>
                    <span class="sr-only">Info</span>
                    <h3 class="text-lg font-medium">{{ __('Convide amigos e ganhe bónus!') }}</h3>
                </div>
                <div class="mt-2 mb-4 text-sm">
                    {{ __('Convide alguém para estudar na nossa instituição através do seu link exclusivo e ganhe um bónus de :bonus% de uma propina por cada inscrição concluída.', ['bonus' => number_format($bonus, 0)]) }}
                </div>
                <div class="flex">
                    <button type="button" data-modal-target="inviteModal" data-modal-toggle="inviteModal"
                        class="text-white bg-cyan-800 hover:bg-cyan-900 focus:ring-4 focus:outline-none focus:ring-cyan-200 font-medium rounded-lg text-xs px-3 py-1.5 me-2 text-center inline-flex items-center dark:bg-cyan-600 dark:hover:bg-cyan-700 dark:focus:ring-cyan-800">
                        <svg class="me-2 h-3 w-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor"
                            viewBox="0 0 20 18">
                            <path
                                d="M14 2a3.963 3.963 0 0 0-1.4.267 6.439 6.439 0 0 1-1.331 6.638A4 4 0 1 0 14 2Zm1 9h-1.264A6.957 6.957 0 0 1 15 15v2a2.97 2.97 0 0 1-.184 1H19a1 1 0 0 0 1-1v-1a5.006 5.006 0 0 0-5-5ZM6.5 9a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9ZM8 10H5a5.006 5.006 0 0 0-5 5v2a1 1 0 0 0 1 1h11a1 1 0 0 0 1-1v-2a5.006 5.006 0 0 0-5-5Z" />
                        </svg>
                        {{ __('Convidar amigo') }}
                    </button>
                    <button type="button"
                        class="text-cyan-800 bg-transparent border border-cyan-800 hover:bg-cyan-900 hover:text-white focus:ring-4 focus:outline-none focus:ring-cyan-200 font-medium rounded-lg text-xs px-3 py-1.5 text-center dark:hover:bg-cyan-600 dark:border-cyan-600 dark:text-cyan-400 dark:hover:text-white dark:focus:ring-cyan-800"
                        data-dismiss-target="#invite-banner" aria-label="Close">
                        {{ __('Dispensar') }}
                    </button>
                </div>
            </div>
        @endif

        @if ($events->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 h-screen">
                <!-- Calendário -->
                <div class="w-full h-full p-6">
                    <div id="calendar-2" class="mt-5"></div>
                </div>

                <!-- Eventos -->
                <div class="p-6 md:overflow-y-auto">
                    <div class="flex py-3 items-center mt-5
         space-x-4 border-b border-gray-200">
                        <h1 class="text-3xl font-bold">{{ __('Eventos') }}</h1>
                        <div
                            class="flex items-center justify-center w-8 h-8 bg-sky-600 text-white text-xs font-bold rounded-full">
                            {{ $events->count() }}
                        </div>
                    </div>

                    <!-- Lista de eventos -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                        @foreach ($events as $evento)
                            <div class="relative p-6 bg-white hover:bg-gray-100 transition-shadow shadow-sm rounded-lg">
                                <a href="#" class="text-sky-600 hover:text-sky-800 font-medium">
                                    {{ $evento['title'] }}
                                    <br>{{ \Carbon\Carbon::parse($evento['start'])->format('d/m/Y H:i') }}
                                </a>
                                <span class="absolute right-4 top-4 text-gray-400">
                                    <i class="fas fa-clock"></i>
                                </span>
                                <p class="text-gray-700 mt-3">
                                    {{ $evento['description'] }}
                                </p>
                            </div>
                        @endforeach
                    </div>

                </div>

            </div>
        @endif
    </div>
    </div>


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
