<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagamento - {{config('constants.ABREVIATURA')}}</title>
   
      @if (config('constants.ABREVIATURA') == 'SIGAM')
    <link rel="shortcut icon" href="{{ asset('img/logo.png') }}" type="image/x-icon">
@elseif(config('constants.ABREVIATURA') == 'SIGATEC')
    <link rel="shortcut icon" href="{{ asset('img/logo_inatec.png') }}" type="image/x-icon">
    @elseif(config('constants.ABREVIATURA') == 'SIGAU')
    <link rel="shortcut icon" href="{{ asset('img/logo_umbeluzy.png') }}" type="image/x-icon">
@endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
</head>


@if(config('constants.ABREVIATURA')=='SIGAM')
                        <body class="bg-cover bg-center bg-no-repeat h-screen" style="background-image: url('/img/img-1.jpg')">
                        @elseif(config('constants.ABREVIATURA')=='SIGATEC')
                        <body class="bg-cover bg-center bg-no-repeat h-screen" style="background-image: url('/img/fundo_inatec.jpg')">
                        @elseif(config('constants.ABREVIATURA')=='SIGAU')
                        <body class="bg-cover bg-center bg-no-repeat h-screen" style="background-image: url('/img/fundo_umbeluzy.jpg')">
                        @endif

<div class="z-10 w-full min-h-screen bg-slate-700/80 backdrop-blur-sm">
    <div class="mx-auto max-w-screen-xl md:px-4 sm:px-6 lg:px-8 md:py-8">
        <div class="flex flex-col items-center justify-center">

            <div
                class="w-full h-screen md:h-auto max-w-sm mx-auto bg-white md:rounded-xl md:shadow-2xl overflow-hidden">

                <div class="px-6 py-4 bg-[#74B944]">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-white text-xl font-semibold">Pagamento via M-Pesa</h2>
                            <p class="text-white/80 text-sm mt-1">Complete os dados para prosseguir</p>
                        </div>
                        <img src="{{ asset('img/M-Pesa-logo-2.jpg') }}" alt="Logotipo M-Pesa"
                            class="h-12 w-12 rounded-lg shadow-lg">
                    </div>
                </div>

                <!-- Formulário -->
                <div class="px-6 py-6 bg-[#ED1F29]">
                    <form id="id-form" class="space-y-6" action="{{ route('preinscricao.mpesa.initiateC2B') }}" method="POST">
                        @csrf
                        <div class="p-4">
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-white">Referência:</span>
                                <span class="font-medium text-white/80" id="ref-display">{{ $referencia }}</span>
                            </div>
                            <div class="flex justify-between items-center mt-2">
                                <span class="text-sm text-white">Valor:</span>
                                <span class="font-medium text-white/80">{{ $valor }}</span>
                            </div>
                        </div>

                        <input id="reference" type="hidden" name="reference" value="{{ $referencia }}">
                        <input id="amount" type="hidden" name="amount" value="{{ $valor }}">


                        <div class="p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-white" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd"
                                            d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                            clip-rule="evenodd" />
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm text-white">
                                        Clique em <span class="font-medium">confirmar pagamento</span>, depois
                                        insira o PIN
                                        no seu telefone.
                                    </p>
                                </div>
                            </div>
                        </div>


                        <div class="space-y-1">
                            <label for="msisdn" class="block text-sm font-medium text-white">
                                Número de telefone
                            </label>
                            <div class="relative mt-1">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                    </svg>
                                </div>
                                <input type="tel" name="msisdn" id="msisdn"
                                    class="block w-full pl-10 pr-4 py-3 text-gray-900 placeholder-gray-500 border border-gray-300 rounded-lg focus:ring-2 focus:ring-cyan-500 focus:border-transparent"
                                    placeholder="258 84 000 0000">
                            </div>
                        </div>


                        <div id="message-container" class="text-white text-sm">
                            @if (session('error'))
                                <p> {{ session('error') }}</p>
                            @endif
                        </div>


                        <button type="submit"
                            class="w-full flex justify-center items-center py-3 px-4 border border-transparent rounded-lg text-base font-medium text-white bg-[#74B944] hover:bg-[#70c931] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#ED1F29] transition-all duration-300">
                            <span id="button-text">Confirmar pagamento</span>
                            <svg id="loading-spinner" class="hidden animate-spin ml-3 h-5 w-5 text-white"
                                xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>


    @include('partials.assistente')
</body>

</html>
