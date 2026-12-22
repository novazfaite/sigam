<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('constants.ABREVIATURA') }} - Verificação de e-mail</title>
    @if (config('constants.ABREVIATURA') == 'SIGAM')
        <link rel="shortcut icon" href="{{ asset('img/logo.png') }}" type="image/x-icon">
    @elseif(config('constants.ABREVIATURA') == 'SIGATEC')
        <link rel="shortcut icon" href="{{ asset('img/logo_inatec.png') }}" type="image/x-icon">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])

</head>

@php

    $email = 'emailteste@gmail.com';
@endphp
@if (config('constants.ABREVIATURA') == 'SIGAM')

    <body class="bg-cover bg-center bg-no-repeat h-screen" style="background-image: url('/img/img-1.jpg')">
    @elseif(config('constants.ABREVIATURA') == 'SIGATEC')

        <body class="bg-cover bg-center bg-no-repeat h-screen" style="background-image: url('/img/fundo_inatec.jpg')">
@endif
<div class="z-10 bg-slate-700/80 backdrop-blur-sm h-screen flex items-center justify-center">
    <div class="mx-auto max-w-screen-xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col items-center justify-center h-full">
            <div class="w-full max-w-sm mx-auto">
                <div class="flex flex-col items-center justify-center mb-6">
                    @if (config('constants.ABREVIATURA') == 'SIGAM')
                        <img src="{{ asset('img/logo.png') }}" alt="{{ config('constants.ABREVIATURA') }}"
                            class="h-12 w-12 mb-2">
                    @elseif(config('constants.ABREVIATURA') == 'SIGATEC')
                        <img src="{{ asset('img/logo_inatec.png') }}" alt="Simbolo" class="h-12 w-12 mb-2">
                    @endif
                    <h1 class="text-3xl font-bold text-center text-gray-100">{{ config('constants.ABREVIATURA') }}</h1>
                </div>
            </div>
            <div class="z-30 bg-white w-full max-w-sm mx-auto rounded-lg shadow-lg px-6 py-8">
                <h2 class="text-2xl sm:text-3xl font-bold mb-4 text-center text-cyan-900">
                    {{ __('Verificação de E-mail') }}
                </h2>
                <p class="text-gray-700 text-center">
                    {{ __('Enviamos um e-mail para') }}
                    <span class="font-semibold">{{ $email }}.</span>
                </p>
                <p class="text-gray-700 text-center mb-6">
                    {{ __('Por favor, verifique seu e-mail e siga as instruções para concluir o processo de verificação. Caso não receba a mensagem em alguns minutos, verifique a sua pasta de spam.') }}
                </p>
                <a href="#"
                    class="mt-6 block text-center bg-cyan-500 text-white text-sm font-semibold px-4 py-2 rounded-md w-full hover:bg-cyan-600 transition duration-300 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-cyan-500"
                    aria-label="{{ __('Reenviar e-mail') }}">
                    {{ __('Reenviar e-mail') }}
                </a>
            </div>


        </div>
    </div>
</div>
</body>

</html>
