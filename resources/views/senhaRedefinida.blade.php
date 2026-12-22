<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{config('constants.ABREVIATURA')}} - Redefinir senha</title>
       @if (config('constants.ABREVIATURA') == 'SIGAM')
    <link rel="shortcut icon" href="{{ asset('img/logo.png') }}" type="image/x-icon">
@elseif(config('constants.ABREVIATURA') == 'SIGATEC')
    <link rel="shortcut icon" href="{{ asset('img/logo_inatec.png') }}" type="image/x-icon">
    @elseif(config('constants.ABREVIATURA') == 'SIGAU')
    <link rel="shortcut icon" href="{{ asset('img/logo_umbeluzy.png') }}" type="image/x-icon">
@endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])

</head>

@if(config('constants.ABREVIATURA')=='SIGAM')
                        <body class="bg-cover bg-center bg-no-repeat h-screen" style="background-image: url('/img/img-1.jpg')">
                        @elseif(config('constants.ABREVIATURA')=='SIGATEC')
                        <body class="bg-cover bg-center bg-no-repeat h-screen" style="background-image: url('/img/fundo_inatec.jpg')">
                        @elseif(config('constants.ABREVIATURA')=='SIGAU')
                        <body class="bg-cover bg-center bg-no-repeat h-screen" style="background-image: url('/img/fundo_umbeluzy.jpg')">
                        @endif
    <div class="z-10 bg-slate-700/80 backdrop-blur-sm h-screen flex items-center justify-center">
        <div class="mx-auto max-w-screen-xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col items-center justify-center h-full">
                <div class="w-full max-w-sm mx-auto">
                    <div class="flex flex-col items-center justify-center mb-6">
                         @if(config('constants.ABREVIATURA')=='SIGAM')
                        <img src="{{ asset('img/logo.png') }}" alt="Simbolo da cademia militar de Moçambique" class="h-12 w-12 mb-2">
                        @elseif(config('constants.ABREVIATURA')=='SIGATEC')
                        <img src="{{ asset('img/logo_inatec.png') }}" alt="Simbolo" class="h-12 w-12 mb-2">
                        @elseif(config('constants.ABREVIATURA')=='SIGAU')
                        <img src="{{ asset('img/logo_umbeluzy.png') }}" alt="Simbolo" class="h-12 w-12 mb-2">
                        @endif
                        <h1 class="text-3xl font-bold text-center text-gray-100">{{config('constants.ABREVIATURA')}}</h1>
                    </div>
                </div>
                <div class="z-30 bg-white w-full max-w-sm mx-auto rounded-lg shadow-lg px-6 py-8">
                    <div class="flex w-full justify-center">
                        <svg class="w-10 h-10 text-green-500 " aria-hidden="true"
                            xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor"
                            viewBox="0 0 24 24">
                            <path fill-rule="evenodd"
                                d="M2 12C2 6.477 6.477 2 12 2s10 4.477 10 10-4.477 10-10 10S2 17.523 2 12Zm13.707-1.293a1 1 0 0 0-1.414-1.414L11 12.586l-1.793-1.793a1 1 0 0 0-1.414 1.414l2.5 2.5a1 1 0 0 0 1.414 0l4-4Z"
                                clip-rule="evenodd" />
                        </svg>

                    </div>
                    <h2 class="text-2xl sm:text-3xl font-bold mb-4 text-center text-green-500">
                        {{ __('Senha redefinida com sucesso!') }}</h2>
                    <a href="{{route('login')}}" class="flex justify-center w-full text-gray-700 mb-6 underline hover:text-cyan-600">
                        {{ __('Ir para login') }}</a>

                </div>
            </div>
        </div>
    </div>
</body>

</html>
