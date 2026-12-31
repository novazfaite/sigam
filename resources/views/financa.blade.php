@use('App\Support\TextoAcademico')
@extends('layouts.app')

@section('title', '- '.__('Situação financeira'))
@section('content')
<div>

    <!-- Modal para adicionar fundo da bolsa -->
    <div id="addFundModal" tabindex="-1" aria-hidden="true"
        class="fixed inset-0 z-50 hidden w-full min-h-screen flex items-center justify-center p-4 overflow-y-hidden ">
        <div class="relative w-full max-w-md bg-white rounded-lg shadow dark:bg-gray-800">

            <div class="flex items-start justify-between p-4 border-b rounded-t dark:border-gray-600">
                <h3 class="text-xl font-semibold text-gray-900 dark:text-white">
                    {{ __('Adicionar Fundo à Bolsa') }}
                </h3>
                <button type="button"
                    class="text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center dark:hover:bg-gray-600 dark:hover:text-white"
                    data-modal-toggle="addFundModal">
                    <svg aria-hidden="true" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"
                        xmlns="http://www.w3.org/2000/svg">
                        <path fill-rule="evenodd"
                            d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                            clip-rule="evenodd"></path>
                    </svg>
                    <span class="sr-only">{{ __('Fechar') }}</span>
                </button>
            </div>


            <div class="p-6 space-y-6">
                <form action="{{ route('adicionar_fundos_bolsa_submit') }}" method="POST">
                    @csrf
                    <label id="value" class="block w-full mb-1 text-sm text-gray-500">
                        Ao adicionar este fundo, você estará criando uma referência específica para posteriormente ser
                        adicionada no seu fundo de bolsa.
                    </label>
                    <input type="number" id="value" name="value" required
                        class="block w-full text-sm  px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500"
                        placeholder="Digite o valor que pretende adicionar" />
                    @if ($errors->any())
                    <div class="text-center">
                        <span class="text-sm text-red-500">{{ $errors->first() }}</span>
                    </div>
                    @endif

                    <div class="flex items-center py-6 space-x-2  border-gray-200  dark:border-gray-600">
                        <button type="submit"
                            class="px-4 py-2 text-white bg-cyan-600 hover:bg-cyan-700 focus:ring-4 focus:outline-none focus:ring-cyan-300 font-medium rounded-lg text-sm dark:bg-cyan-500 dark:hover:bg-cyan-600 dark:focus:ring-cyan-800">
                            {{ __('Confirmar') }}
                        </button>
                        <button data-modal-toggle="addFundModal" type="button"
                            class="px-4 py-2 text-gray-500 bg-white border border-gray-200 rounded-lg hover:bg-gray-100 hover:text-gray-900 focus:ring-4 focus:outline-none focus:ring-gray-300 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-500 dark:hover:bg-gray-600 dark:hover:text-white dark:focus:ring-gray-600">
                            {{ __('Cancelar') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
        <!-- Modal Reficicar os Pagamento de M-Pesa -->
    <div id="addVerifyMpesa" tabindex="-1" aria-hidden="true"
        class="fixed inset-0 z-50 hidden w-full min-h-screen flex items-center justify-center p-4 overflow-y-hidden ">
        <div class="relative w-full max-w-md bg-white rounded-lg shadow dark:bg-gray-800">

            <div class="flex items-start justify-between p-4 border-b rounded-t dark:border-gray-600">
                <h3 class="text-xl font-semibold text-gray-900 dark:text-white">
                    {{ __('Verificar o estado de Pagamento de Mpesa') }}
                </h3>
                <button type="button"
                    class="text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center dark:hover:bg-gray-600 dark:hover:text-white"
                    data-modal-toggle="addVerifyMpesa">
                    <svg aria-hidden="true" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"
                        xmlns="http://www.w3.org/2000/svg">
                        <path fill-rule="evenodd"
                            d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                            clip-rule="evenodd"></path>
                    </svg>
                    <span class="sr-only">{{ __('Fechar') }}</span>
                </button>
            </div>


            <div class="px-4">
                <form action="{{ route('consultar_estado_transacao') }}" method="POST" class="space-y-6">
                    @csrf
                    <label id="value" class="block w-full mb-1 text-sm text-gray-500">
                        {{ __('Por Favor preencha os dados.') }}
                    </label>
                   
                    <input type="number" id="referencia" name="referencia" required
                        class="block w-full text-sm  px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500"
                        placeholder="Digite a referência" />
                        <input type="number" id="msisdn" name="msisdn" required
                        class="block w-full text-sm  px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500"
                        placeholder="Digite a número de telefone (conta debitada)" />
                        <input type="text" id="transaction_id" name="transaction_id" required
                        class="block w-full text-sm  px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500"
                        placeholder="Digite o Id da operação" />
                    @if ($errors->any())
                    <div class="text-center">
                        <span class="text-sm text-red-500">{{ $errors->first() }}</span>
                    </div>
                    @endif

                    <div class="flex items-center py-6 space-x-2  border-gray-200  dark:border-gray-600">
                        <button type="submit"
                            class="px-4 py-2 text-white bg-cyan-600 hover:bg-cyan-700 focus:ring-4 focus:outline-none focus:ring-cyan-300 font-medium rounded-lg text-sm dark:bg-cyan-500 dark:hover:bg-cyan-600 dark:focus:ring-cyan-800">
                            {{ __('Confirmar') }}
                        </button>
                        <button data-modal-toggle="addVerifyMpesa" type="button"
                            class="px-4 py-2 text-gray-500 bg-white border border-gray-200 rounded-lg hover:bg-gray-100 hover:text-gray-900 focus:ring-4 focus:outline-none focus:ring-gray-300 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-500 dark:hover:bg-gray-600 dark:hover:text-white dark:focus:ring-gray-600">
                            {{ __('Cancelar') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de Sucesso de Pagamento -->
    @if (session('success'))
    <div id="paymentSuccessModal" tabindex="-1" aria-hidden="true"
        class="fixed inset-0 z-50 hidden w-full min-h-screen flex items-center justify-center p-4 overflow-y-hidden">
        <div class="relative p-4 w-full max-w-md ">

            <div class="relative bg-white rounded-lg shadow-md">
                <button type="button"
                    class="absolute top-3 right-2.5 text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center"
                    data-modal-hide="paymentSuccessModal">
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
                        data-modal-hide="paymentSuccessModal">{{ __('Fechar') }}</button>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Modal de erro de Pagamento -->
    @if (session('error'))
    <div id="paymentErrorModal" tabindex="-1" aria-hidden="true"
        class="fixed inset-0 z-50 hidden w-full min-h-screen flex items-center justify-center p-4 overflow-y-hidden">
        <div class="relative p-4 w-full max-w-md ">

            <div class="relative bg-white rounded-lg shadow-md">
                <button type="button"
                    class="absolute top-3 right-2.5 text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center"
                    data-modal-hide="paymentErrorModal">
                    <svg aria-hidden="true" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                            clip-rule="evenodd"></path>
                    </svg>
                    <span class="sr-only">{{ __('Fechar') }}</span>
                </button>

                <div class="p-6 space-y-4 text-center">
                    <svg class="w-12 h-12 text-red-500 mx-auto" aria-hidden="true"
                        xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor"
                        viewBox="0 0 24 24">
                        <path fill-rule="evenodd"
                            d="M2 12C2 6.477 6.477 2 12 2s10 4.477 10 10-4.477 10-10 10S2 17.523 2 12Zm7.707-3.707a1 1 0 0 0-1.414 1.414L10.586 12l-2.293 2.293a1 1 0 1 0 1.414 1.414L12 13.414l2.293 2.293a1 1 0 0 0 1.414-1.414L13.414 12l2.293-2.293a1 1 0 0 0-1.414-1.414L12 10.586 9.707 8.293Z"
                            clip-rule="evenodd" />
                    </svg>

                    <h3 class="text-xl font-semibold text-red-600">{{ session('error')['title'] }}</h3>
                    <p class="text-sm text-gray-500 ">{{ session('error')['message'] }}</p>
                    <button type="button"
                        class="mt-4 bg-red-500 hover:bg-red-600 text-white font-medium py-2 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-300 "
                        data-modal-hide="paymentErrorModal">{{ __('Fechar') }}</button>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Breadcrumb -->
    <nav class="py-4 px-6 bg-gray-50 border-b border-gray-200" aria-label="Breadcrumb">
        <ul class="flex items-center space-x-1 md:space-x-2">
            <li class="flex items-center">
                <a href="{{ route('home') }}"
                    class="flex items-center text-sm md:text-base font-medium text-gray-700 hover:text-cyan-600">

                    {{ __('Home') }}
                </a>
            </li>
            <li class="flex items-center">
                <svg class="w-4 h-4 text-gray-800 " aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                    width="24" height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="m9 5 7 7-7 7" />
                </svg>
                <a href="{{ route('bolsa') }}"
                    class="ms-1 text-sm md:text-base font-medium text-gray-700 hover:text-cyan-600 md:ms-2">{{ __('Minha Bolsa') }}</a>
            </li>
            <li class="flex items-center">
                <svg class="w-4 h-4 text-gray-800 " aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                    width="24" height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="m9 5 7 7-7 7" />
                </svg>
                <span
                    class="ms-1 text-sm md:text-base font-medium text-gray-500 md:ms-2">{{ __('Situação Financeira') }}</span>
            </li>
        </ul>
    </nav>


    @if ($alertas)
    <div class="p-4 space-y-4">
        <div id="alerta-entidade-referencia" class=" w-full p-3 text-gray-500 bg-white rounded-lg shadow z-50 "
            role="alert">
            <div class="flex">
                <div class="flex items-center justify-center w-8 h-8 p-3 text-amber-500 bg-amber-100 rounded-lg ">
                    <i class="fi fi-ss-coins text-lg  mt-1"></i>
                    <span class="sr-only">{{ __('Icone de moedas') }}</span>
                </div>
                <div class="ms-3 text-sm font-normal">
                    <span class="mb-1 text-sm font-semibold text-gray-900 ">{{ __('Pagamentos') }}</span>
                    <div class="mb-2 text-sm font-normal">
                        {{ __('Caro estudante, preste atenção ao extrair os dados para efetuar o pagamento em entidade e referência.') }}
                    </div>
                    <div class="grid grid-cols-2 gap-2">

                    </div>
                </div>
                <button type="button"
                    class="ms-auto -mx-1.5 -my-1.5 bg-white items-center justify-center  text-gray-400 hover:text-gray-900 rounded-lg focus:ring-2 focus:ring-gray-300 p-1.5 hover:bg-gray-100 inline-flex h-8 w-8 "
                    data-dismiss-target="#alerta-entidade-referencia" aria-label="Fechar">
                    <span class="sr-only">{{ __('Fechar') }}</span>
                    <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                        viewBox="0 0 14 14">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                            stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                    </svg>
                </button>
            </div>
        </div>

        <div id="alerta-data-pagamento" class=" w-full p-3 text-gray-500 bg-white rounded-lg shadow  z-50 "
            role="alert">
            <div class="flex">
                <div class="flex items-center justify-center w-8 h-8 p-3 text-cyan-500 bg-cyan-100 rounded-lg ">
                    <i class="fi fi-ss-coins text-lg  mt-1"></i>
                    <span class="sr-only">{{ __('Icone de moedas') }}</span>
                </div>
                <div class="ms-3 text-sm font-normal">
                    <span class="mb-1 text-sm font-semibold text-gray-900 ">{{ __('Pagamentos') }}</span>
                    <div class="mb-2 text-sm font-normal">

                        {{ __('Os pagamentos devem ser efetuados no período compreendido entre 20 do mês actual á 10 do mês seguinte.') }}
                    </div>
                </div>
                <button type="button"
                    class="ms-auto -mx-1.5 -my-1.5 bg-white items-center justify-center  text-gray-400 hover:text-gray-900 rounded-lg focus:ring-2 focus:ring-gray-300 p-1.5 hover:bg-gray-100 inline-flex h-8 w-8 "
                    data-dismiss-target="#alerta-data-pagamento" aria-label="{{ __('Fechar') }}">
                    <span class="sr-only">{{ __('Fechar') }}</span>
                    <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                        viewBox="0 0 14 14">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                            stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                    </svg>
                </button>
            </div>
        </div>
    </div>
    @endif




    @if (is_array($lista_pagamentos) && count($lista_pagamentos) > 0)

    <div class="siga-titulo p-6 bg-white ">
        <div class="flex items-center justify-between">
            <h1 class="text-base md:text-2xl font-medium text-gray-900 ">{{ __('Situação Financeira') }}</h1>
            <p>
                {{ __('Entidade - ') . config('constants.ENTIDADE') }}
            </p>
        </div>

    </div>

    <!-- Tabela -->
    <div
        class="siga-filtros-tabela justify-between">
        <div class="flex flex-col items-center md:flex-row space-y-4 md:space-y-0 md:space-x-4 w-full md:w-auto">
            <input type="text" id="customSearch" aria-label="{{ __('Pesquisar registos') }}"
                class="w-full md:w-auto px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500"
                placeholder="{{ __('Pesquisar por...') }}" />
            <form action="{{ route('financa') }}" method="GET" id="financaForm" class="w-full">
                @php
                $year = date('y');
                @endphp
                <input type="number" id="inputYear" aria-label="Ano" name="year" value="{{ $year }}"
                    class="w-full md:w-auto px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500"
                    placeholder="buscar ano letivo" />
            </form>
            <button data-modal-target="addFundModal" data-modal-toggle="addFundModal" type="button"
                class=" md:w-auto whitespace-nowrap flex items-center justify-center  bg-cyan-500 hover:bg-cyan-600 text-white rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-cyan-600 focus:border-cyan-600"><svg
                    class="w-5 h-5 text-white mr-1 " aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                    width="24" height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M5 12h14m-7 7V5" />
                </svg>
                {{ __('Adicionar fundos') }}</button>
                
                <button data-modal-target="addVerifyMpesa" data-modal-toggle="addVerifyMpesa" type="button"
                class="w-auto whitespace-nowrap flex items-center justify-center  bg-cyan-500 hover:bg-cyan-600 text-white rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-cyan-600 focus:border-cyan-600"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-5 text-white mr-1">
  <path fill-rule="evenodd" d="M10.5 3.75a6.75 6.75 0 1 0 0 13.5 6.75 6.75 0 0 0 0-13.5ZM2.25 10.5a8.25 8.25 0 1 1 14.59 5.28l4.69 4.69a.75.75 0 1 1-1.06 1.06l-4.69-4.69A8.25 8.25 0 0 1 2.25 10.5Z" clip-rule="evenodd" />
</svg>

                {{ __('Verificar Mpesa') }}</button>
                
                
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

    <div class="overflow-x-auto bg-white p-4 border-y">

        <table id="search-table" class="mx-auto w-full text-left px-4">
            <thead>
                <tr class="text-gray-900 border-b text-nowrap text-sm md:text-base ">
                    <th class="uppercase font-medium px-4 py-2">{{ __('N/O') }}</th>
                    <th class="uppercase font-medium px-4 py-2">{{ __('Descrição') }}</th>
                    <th class="uppercase font-medium px-4 py-2 text-center">{{ __('Ano') }}</th>
                    <th class="uppercase font-medium px-4 py-2 text-center">{{ __('D. pagamento') }}</th>
                    <th class="uppercase font-medium px-4 py-2 text-center">{{ __('D. limite') }}</th>
                    <th class="uppercase font-medium px-4 py-2 text-right">{{ __('Valor') }}</th>
                    <th class="uppercase font-medium px-4 py-2 text-right"><svg class="w-6 h-6 text-gray-800 "
                            aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                            fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-width="2"
                                d="M6 12h.01m6 0h.01m5.99 0h.01" />
                        </svg>
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y text-sm md:text-base">
                @php
                $numRow = 1;
                @endphp
                @foreach ($lista_pagamentos as $pagamento)
                <tr class="even:bg-gray-50 odd:bg-white hover:bg-slate-100">
                    <td class="px-4 py-3 text-gray-700">{{ str_pad($numRow, 2, '0', STR_PAD_LEFT) }}</td>
                    <td class="px-4 py-3 text-gray-700 text-left">{{ TextoAcademico::campo($pagamento, 'descricao') }}</td>
                    <td class="px-4 py-3 text-gray-700 text-nowrap text-center">
                        {{ $pagamento['ano'] }}
                    </td>
                    <td class="px-4 py-3 text-gray-700 text-nowrap text-center">
                        {{ $pagamento['dataPagamento'] ?? 'N/A' }}
                    </td>
                    <td class="px-4 py-3 text-gray-700 text-nowrap text-center">{{ $pagamento['dataLimite'] }}
                    </td>
                    <td class="px-4 py-3 text-right text-gray-700 text-nowrap">{{ $pagamento['valor'] }}</td>
                    <td class="text-right"> <button
                            class="w-full md:w-auto flex items-center justify-center bg-green-600 hover:bg-green-700 text-white text-sm px-4 py-1 rounded-md {{ $pagamento['dataPagamento'] == null ? 'hidden' : '' }}"
                            data-modal-target="payment-modal-{{ $numRow }}"
                            data-modal-toggle="payment-modal-{{ $numRow }}">
                            <i class="fi fi-ss-coin-up-arrow text-lg mr-2"></i> {{ __('Pago') }} </button>
                        <button
                            class="w-full md:w-auto flex items-center justify-center bg-cyan-600 hover:bg-cyan-700 text-white text-sm px-4 py-1 rounded-md {{ $pagamento['dataPagamento'] != null ? 'hidden' : '' }}"
                            data-modal-target="payment-modal-{{ $numRow }}"
                            data-modal-toggle="payment-modal-{{ $numRow }}">
                            <i class="fi fi-tr-coins text-lg mr-2"></i> {{ __('Pagar') }} </button>
                    </td>

                    {{-- Modal de Pagamento - UX Melhorada --}}
                    @php
                    $isPaid = $pagamento['dataPagamento'] != null;
                    $isBolseiro = $lista_pagamentos[0]['bolseiro'] ?? false;
                    $isAddFunds = strpos($pagamento['descricao'], 'Adicção de fundos -') !== false;
                    $valorEncrypted = Crypt::encrypt($pagamento['valor']);
                    $referenciaEncrypted = Crypt::encrypt($pagamento['referencia']);
                    @endphp

                    <div id="payment-modal-{{ $numRow }}"
                        tabindex="-1"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="payment-modal-title-{{ $numRow }}"
                        class="fixed inset-0 z-50 hidden overflow-y-auto overflow-x-hidden items-center justify-center p-0 md:p-4">

                        {{-- Backdrop --}}
                        <div class="fixed inset-0 bg-black/50 payment-modal-backdrop" data-modal-toggle="payment-modal-{{ $numRow }}"></div>

                        {{-- Modal Content --}}
                        <div class="relative h-full md:h-auto w-full md:max-w-md bg-white md:rounded-2xl md:shadow-xl overflow-hidden payment-modal-content">

                            {{-- Header --}}
                            <div class="flex items-center justify-between p-4 border-b border-gray-100">
                                <div class="flex items-center gap-3">
                                    <h3 id="payment-modal-title-{{ $numRow }}" class="text-lg font-semibold text-gray-900">
                                        {{ __('Pagamento') }}
                                    </h3>
                                    @if($isPaid)
                                    <span class="payment-badge payment-badge-paid">
                                        <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                        </svg>
                                        {{ __('Pago') }}
                                    </span>
                                    @else
                                    <span class="payment-badge payment-badge-pending">
                                        <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd" />
                                        </svg>
                                        {{ __('Pendente') }}
                                    </span>
                                    @endif
                                </div>
                                <button type="button"
                                    class="p-2 text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded-lg transition-colors"
                                    data-modal-toggle="payment-modal-{{ $numRow }}"
                                    aria-label="Fechar modal">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            <div class="p-4 space-y-4 overflow-y-auto max-h-[calc(100vh-80px)] md:max-h-[70vh]">

                                {{-- Valor em Destaque --}}
                                <div class="payment-amount-card text-center">
                                    <p class="text-sm text-gray-500 mb-1">{{ __('Valor a pagar') }}</p>
                                    <p class="payment-amount">{{ $pagamento['valor'] }}</p>
                                    <p class="text-sm text-gray-600 mt-2">{{ TextoAcademico::campo($pagamento, 'descricao') }}</p>
                                </div>

                                {{-- Dados para Pagamento --}}
                                <div class="bg-gray-50 rounded-xl p-4">
                                    <div class="flex items-center gap-2 mb-3">
                                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <span class="text-sm font-medium text-gray-700">{{ __('Dados para Pagamento') }}</span>
                                    </div>

                                    <div class="space-y-0">
                                        <div class="payment-info-row">
                                            <span class="payment-info-label">{{ __('Entidade') }}</span>
                                            <span class="payment-info-value">{{ $pagamento['Entidade'] }}</span>
                                        </div>
                                        <div class="payment-info-row">
                                            <span class="payment-info-label">{{ __('Referência') }}</span>
                                            <div class="flex items-center">
                                                <span class="payment-info-value" id="ref-{{ $numRow }}">{{ $pagamento['referencia'] }}</span>
                                                <button type="button"
                                                    class="copy-btn"
                                                    onclick="copyToClipboard('{{ $pagamento['referencia'] }}', this)"
                                                    aria-label="Copiar referência">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </div>
                                        @if($isPaid)
                                        <div class="payment-info-row">
                                            <span class="payment-info-label">{{ __('Data de Pagamento') }}</span>
                                            <span class="payment-info-value text-green-600">{{ $pagamento['dataPagamento'] }}</span>
                                        </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- Métodos de Pagamento (apenas se não pago) --}}
                                @if(!$isPaid)
                                <div>
                                    <p class="text-sm font-medium text-gray-700 mb-3">{{ __('Escolha como pagar') }}</p>
                                    <div class="grid grid-cols-1 gap-3">
                                        {{-- M-Pesa --}}
                                        <a href="{{ route('pagamento.mpesa', ['valor' => $valorEncrypted, 'referencia' => $referenciaEncrypted]) }}"
                                            class="payment-method-card">
                                            <img src="{{ asset('img/M-pesa-logo.png') }}"
                                                alt="M-Pesa"
                                                class="w-10 h-10 object-contain">
                                            <div class="ml-4">
                                                <span class="font-semibold text-gray-900">M-Pesa</span>
                                                <p class="text-xs text-gray-500">{{ __('Pague com o seu telemóvel') }}</p>
                                            </div>
                                            <svg class="w-5 h-5 ml-auto text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </a>

                                        {{-- Fundos da Bolsa --}}
                                        @if($isBolseiro && !$isAddFunds)
                                        <form action="{{ route('fundos_bolsa_submit') }}" method="POST" class="contents">
                                            @csrf
                                            <input type="hidden" name="modalInputReferencia" value="{{ $pagamento['referencia'] }}">
                                            <input type="hidden" name="modalEmail" value="{{ session('user')['email'] }}">
                                            <button type="submit" class="payment-method-card w-full text-left">
                                                <img src="{{ asset('img/saco-de-dinheiro.png') }}"
                                                    alt="Fundos da Bolsa"
                                                    class="w-10 h-10 object-contain">
                                                <div class="ml-4">
                                                    <span class="font-semibold text-gray-900">{{ __('Fundos da Bolsa') }}</span>
                                                    <p class="text-xs text-gray-500">{{ __('Use o saldo disponível') }}</p>
                                                </div>
                                                <svg class="w-5 h-5 ml-auto text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                                </svg>
                                            </button>
                                        </form>
                                        @endif
                                    </div>
                                </div>
                                @endif

                                {{-- Link para Recibo --}}
                                <a href="{{ route('recibio', ['ref' => $referenciaEncrypted]) }}" class="receipt-link">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                    </svg>
                                    <span>{{ __('Baixar Recibo (PDF)') }}</span>
                                </a>

                            </div>
                        </div>
                    </div>
                    {{-- modal de Mpesa --}}
                    <div id="payment-modal-mpesa" tabindex="-1"
                        class="fixed inset-0 z-50 hidden overflow-y-auto overflow-x-hidden  items-center justify-center p-0 md:p-4">
                        <div
                            class="relative   h-full md:h-auto w-full md:max-w-md  bg-white md:rounded-lg md:shadow dark:bg-gray-700 overflow-y-auto">

                            <div
                                class="flex items-center justify-between p-4 border-b dark:border-gray-600 rounded-t">
                                <h3 class="text-base md:text-lg font-semibold text-gray-900 dark:text-white">
                                    <img src="{{ asset('img/M-pesa-logo.png') }}"
                                        alt="{{ __('Logotipo de m-pesa') }}" class="w-8 h-8 mr-2">
                                    <span class="flex-1">M-pesa</span>

                                </h3>

                            </div>
                            <div class="p-4">
                                <ul class="space-y-4">
                                    <li>
                                        <form action="{{ route('mpesa.initiateC2B') }}">
                                            @csrf
                                            <span class=" text-sm  text-gray-600">{{ __('Digite o numero Mpesa') }}</span>
                                            <input type="number" id="contact" name="value" required
                                                class="block w-full text-sm  px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500"
                                                placeholder="25884xxxxxxx" />
                                            <input type="hidden" name="referencia"
                                                value="{{ '40127401019' }}">
                                            <input type="submit" value="pagar">
                                        </form>


                                    </li>
                                </ul>

                            </div>
                        </div>
                    </div>
                </tr>
                @php $numRow++; @endphp
                @endforeach

            </tbody>
        </table>
    </div>
    {{-- <div class="mx-3 py-4">
                {{ $lista_pagamentos->links() }}
</div> --}}
<div class="px-4 flex items-center justify-between">
    <div id="pagination-info" class="text-sm text-gray-500 my-4"></div>
    <div id="pagination-controls" class="my-4 md:my-8"></div>
</div>


{{-- Resumo da conta --}}
<div class="p-4 mt-4 bg-white  border-t  w-full">
    <h2 class="text-lg md:text-xl font-semibold text-cyan-700 mb-4">{{ __('Resumo da Conta') }}</h2>


    <div class="flex items-center justify-between mb-4">
        <span class="text-gray-600">{{ __('Pago') }}:</span>
        <span
            class="text-lg md:text-xl font-bold text-yellow-600">{{ $saldos['debito'] != null ? number_format($saldos['debito'], 2, '.', ',') . ' MZN' : 'N/A' }}</span>
    </div>


    <div class="flex items-center justify-between mb-4">
        <span class="text-gray-600">{{ __('Dívida') }}:</span>
        <span
            class="text-lg md:text-xl font-bold text-red-600">{{ $saldos['credito'] != null ? number_format($saldos['credito'], 2, '.', ',') . ' MZN' : 'N/A' }}
        </span>
    </div>

    <div class="flex items-center justify-between mb-4">
        <span class="text-gray-600">{{ __('Total') }}:</span>
        <span
            class="text-lg md:text-xl font-bold text-gray-800">{{ ($total = number_format($saldos['debito'] + $saldos['credito'], 2, '.', ',')) != null ? $total . ' MZN' : 'N/A' }}</span>


    </div>
    <div class="flex items-center justify-between mb-4">
        <span class="text-gray-600">{{ __('Saldo disponível') }}:</span>
        <span class="text-lg md:text-xl font-bold text-green-800">
            {{ $saldos['saldo'] != null ? number_format($saldos['saldo'], 2, '.', ',') . ' MZN' : 'N/A' }}
        </span>

    </div>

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
        const modalElement = document.getElementById('paymentErrorModal');

        if (!modalElement || !window.Modal) return;
        const modal = new Modal(modalElement);
        modal.show();

    });
    document.addEventListener('DOMContentLoaded', function() {
        const modalElement = document.getElementById('paymentSuccessModal');

        if (!modalElement || !window.Modal) return;
        const modal = new Modal(modalElement);
        modal.show();

    });
</script>
<script>
    // Função para copiar texto para a área de transferência
    function copyToClipboard(text, button) {
        navigator.clipboard.writeText(text).then(function() {
            // Feedback visual
            const originalHTML = button.innerHTML;
            button.classList.add('copied');
            button.innerHTML = `<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>`;

            setTimeout(function() {
                button.innerHTML = originalHTML;
                button.classList.remove('copied');
            }, 2000);
        }).catch(function(err) {
            console.error('Erro ao copiar: ', err);
        });
    }
</script>
<script>
    function setModalValues(valor, referencia) {
        document.getElementById("modalReferenciaNPaga").innerText = referencia || 'N/A';
        document.getElementById("modalReferencia").innerText = referencia || 'N/A';
        document.getElementById("modalInputReferencia").value = referencia || 'N/A';
        document.getElementById("modalValor").value = valor || 'N/A';
    }
</script>
<script>
    document.getElementById('inputYear').addEventListener('input', function(event) {
        const input = event.target;
        if (input.value.length === 4) {
            document.getElementById('financaForm').requestSubmit();
        }
    });
</script>
<script>
    // if (document.getElementById("search-table") && typeof window.simpleDatatables?.DataTable !== 'undefined') {
    //     const dataTable = new simpleDatatables.DataTable("#search-table", {
    //         searchable: true,
    //         sortable: true,
    //         paging: true,
    //         perPage: 20,
    //         perPageSelect: [20, 25, 30, 50],
    //         labels: {
    //             placeholder: "Pesquisar por...",
    //             perPage: "registros por página",
    //             noRows: "Nenhum registro encontrado",
    //             info: "Mostrando {start} a {end} de {rows} registros",
    //             infoFiltered: " - filtrado de {rows} registros no total",
    //             previous: "Anterior",
    //             next: "Próximo",
    //         }
    //     });
    // }

    document.addEventListener("DOMContentLoaded", () => {
        const table = document.getElementById("search-table");
        const rowsPerPageSelect = document.getElementById("rowsPerPage");
        const searchInput = document.getElementById("customSearch");
        // const numberInput = document.getElementById("numberFilter");
        const paginationControls = document.getElementById("pagination-controls");
        const paginationInfo = document.getElementById("pagination-info");

        let currentPage = 1;
        let rowsPerPage = parseInt(rowsPerPageSelect.value, 10);
        const originalData = Array.from(table.querySelectorAll("tbody tr"));

        // Função para filtrar os dados com base nos inputs
        const filterData = () => {
            const searchTerm = searchInput.value.toLowerCase();
            // const numberFilter = numberInput.value;

            return originalData.filter(row => {
                const cells = row.querySelectorAll("td");
                const descriptionText = cells[1].textContent.toLowerCase();
                const valueText = cells[4].textContent.replace(/[^\d]/g,
                    ""); // Remove caracteres não numéricos

                const matchesSearch = descriptionText.includes(searchTerm);
                // const matchesNumber = numberFilter === "" || valueText.includes(numberFilter);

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


@endsection