<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{config('constants.ABREVIATURA')}} - Login</title>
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
                    <h2 class="text-2xl sm:text-3xl font-bold mb-4 text-center text-cyan-900">{{__('Bem-vindo de volta')}}</h2>
                    <p class="text-gray-700 text-center mb-6 leading-relaxed">{{__('Insira suas credenciais para acessar sua conta')}}</p>
                    <form id="loginForm"  action="{{route('login.submit')}}" method="POST">
                        @csrf
                        <div class="flex flex-col space-y-4">
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700">{{__('E-mail')}}</label>
                                <input id="email" type="email" name="email" placeholder="{{__('Digite seu e-mail')}}"
                                    class="mt-1 block w-full text-sm py-2 px-4 rounded-md bg-gray-50 border border-gray-300 focus:ring-cyan-500 focus:border-cyan-500"
                                    required>
                            </div>

                            <div>
                                <label for="password" class="block text-sm font-medium text-gray-700">{{__('Senha')}}</label>
                                <input id="password" type="password" name="password" placeholder="{{__('Digite sua senha')}}"
                                    class="mt-1 block w-full text-sm py-2 px-4 rounded-md bg-gray-50 border border-gray-300 focus:ring-cyan-500 focus:border-cyan-500"
                                    required>
                            </div>
                        </div>

                        <div class="flex justify-between items-center mt-2">
                            <a href="{{route('recuperar_senha')}}" class="text-cyan-600 text-sm hover:underline">{{__('Esqueceu a senha?')}}</a>
                        </div>
                        @if ($errors->any())
                        <div class="p-4 mt-2 text-sm text-center text-red-700 bg-red-100 rounded-lg" role="alert">
                            {{ $errors->first() }}
                        </div>
                        @endif
                        @if (session('error'))
                        <div class="p-4 mt-2 text-sm text-center text-red-700 bg-red-100 rounded-lg" role="alert">
                            {{ session('error') }}
                        </div>
                    @endif
                                 <button id="buttonSubmit" type="submit"
                        class="flex items-center justify-center mt-6 bg-cyan-500  text-white text-sm font-semibold px-4 py-2 rounded-md w-full hover:bg-cyan-600 transition duration-300 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-cyan-500"
                        aria-label="{{ __('Entrar na conta') }}">
                        <span id="textInfo" class="pr-2">{{ __('Entrar') }}</span>
                        <svg id="loading" aria-hidden="true" role="status"
                            class="hidden inline w-5 h-5 me-3 text-white animate-spin" viewBox="0 0 100 101"
                            fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z"
                                fill="#E5E7EB" />
                            <path
                                d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z"
                                fill="currentColor" />
                        </svg>
                    </button>
                        
                        
                            <div id="loading" class="hidden mt-6 flex justify-center items-center">
        <svg class="animate-spin h-6 w-6 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v16a8 8 0 01-8-8z"></path>
        </svg>
    </div>
                    </form>
                    <p class="bg-gray-50 flex items-center justify-center rounded py-1.5 px-2">
                        Ou
                    </p>
                    <a href="{{ route('google.login') }}" class="bg-gray-50 flex items-center justify-center rounded py-1.5 px-2">
                        <img src="https://developers.google.com/identity/images/g-logo.png" class="h-8 w-8 mr-2">Login com Google
                    </a>
                </div>
            </div>
        </div>
    </div>
    
<script>
    const loginForm = document.getElementById('loginForm');
    const submitButton = document.getElementById('buttonSubmit');
    const loadingIcon = document.getElementById('loading');
    const textInfo = document.getElementById('textInfo');


    loginForm.addEventListener('submit', function(event) {
        submitButton.disabled = true;
        submitButton.classList.add('opacity-60', 'cursor-not-allowed', 'pointer-events-none');
        submitButton.classList.remove('hover:bg-cyan-600')
        textInfo.innerText = "";
        loadingIcon.classList.remove('hidden');
    });
</script>

</body>

</html>
