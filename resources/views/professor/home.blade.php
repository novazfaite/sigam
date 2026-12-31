@extends('layouts.app')

@section('title', __('Agenda Académica'))

@section('content')
    <!-- Modal de erro na listagem de dados-->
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
                        <span class="sr-only">{{ __('Fechar modal') }}</span>
                    </button>
                    <div class="w-12 h-12 rounded-full bg-green-100  p-2 flex items-center justify-center mx-auto mb-3.5">
                        <svg aria-hidden="true" class="w-8 h-8 text-green-500 " fill="currentColor" viewBox="0 0 20 20"
                            xmlns="http://www.w3.org/2000/svg">
                            <path fill-rule="evenodd"
                                d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                clip-rule="evenodd"></path>
                        </svg>
                        <span class="sr-only">{{ __('Sucesso') }}</span>
                    </div>
                    <p class="mb-4 text-lg font-semibold text-gray-900 ">{{ session('success') }}</p>
                    <button data-modal-toggle="successModal" type="button"
                        class="py-2 px-3 text-sm font-medium text-center text-white rounded-lg bg-cyan-600 hover:bg-cyan-700 focus:ring-4 focus:outline-none focus:ring-cyan-300 ">
                        {{ __('Continuar') }}
                    </button>
                </div>
            </div>
        </div>
    @endif
    <div class="siga-inicio">
        @include('agenda.calendario')
    </div>
    <!-- Script para exibir o modal automaticamente -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modalElement = document.getElementById('successModal');
            if (!modalElement) return;

            // Usa o Flowbite para ativar o modal
            if (!modalElement || !window.Modal) return;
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
            if (!modalElement) return;

            // Usa o Flowbite para ativar o modal
            if (!modalElement || !window.Modal) return;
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
