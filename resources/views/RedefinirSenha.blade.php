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
                    <h2 class="text-2xl sm:text-3xl font-bold mb-4 text-center text-cyan-900">
                        {{ __('Defina sua nova senha') }}</h2>
                    {{-- <p class="text-gray-700 text-center mb-6 leading-relaxed">
                        {{ __('A nova senha deve ser diferente das senhas usadas anteriormente.') }}</p> --}}
                    <form action="{{ route('reset_password_submit') }}" method="POST">
                        @csrf 
                        <div class="flex flex-col space-y-4">
                            <input type="email" name="email" value="{{$email}}" hidden>
                            <div>
                                <label for="password" 
                                    class="block text-sm font-medium text-gray-700">{{ __('Nova senha') }}</label>
                                <input id="password" type="password" name="password" value="{{old('password')}}"
                                    placeholder="{{ __('Digite nova senha') }}"
                                    class="mt-1 block w-full text-sm py-2 px-4 rounded-md bg-gray-50 border border-gray-300 focus:ring-cyan-500 focus:border-cyan-500"
                                    required>
                            </div>

                            <div>
                                <label for="confirmPassword"
                                    class="block text-sm font-medium text-gray-700">{{ __('Confimar senha') }}</label>
                                <input id="confirmPassword" type="password" name="confirmPassword" value="{{old('confirmPassword')}}"
                                    placeholder="{{ __('Confirme a senha') }}"
                                    class="mt-1 block w-full text-sm py-2 px-4 rounded-md bg-gray-50 border border-gray-300 focus:ring-cyan-500 focus:border-cyan-500"
                                    required>
                            </div>
                        </div>
                        @if ($errors->any())
                        <div class="p-4 mt-2 text-sm text-center text-red-700 bg-red-100 rounded-lg" role="alert">
                            {{ $errors->first()}}
                        </div>
                        @endif
                        <button type="submit"
                            class="mt-6 bg-cyan-500 text-white text-sm font-semibold px-4 py-2 rounded-md w-full hover:bg-cyan-600 transition duration-300 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-cyan-500"
                            aria-label="{{ __('Redefinir senha') }}">
                            {{ __('Confirmar') }}
                        </button>
                    </form>
                </div>




            </div>
        </div>
</body>

</html>
