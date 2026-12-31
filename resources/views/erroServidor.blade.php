@php
    // A pré-inscrição também utiliza esta rota de erro e conserva a apresentação anterior.
    $origem = basename((string) parse_url(url()->previous(), PHP_URL_PATH));
    $erroCandidatura = !session()->has('user') || in_array($origem, ['preinscricao', 'pre_inscricao', 'preinscricao_submit'], true);
@endphp
@if ($erroCandidatura)
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>config('constants.ABREVIATURA') - Erro {{session('inernalErrorServer')['status'] ?? '404'}}</title>
    <link rel="shortcut icon" href="{{ asset('img/logo.png') }}" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/flowbite@2.5.1/dist/flowbite.min.css" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])




</head>

<body>

    <div class="bg-white min-h-screen flex items-center justify-center">
        <div class="mx-auto px-8 py-6 max-w-screen-xl  lg:py-16 lg:px-4">
            <div class="mx-auto max-w-sm text-center">
                <h1 class="mb-4 text-9xl font-extrabold text-cyan-600">{{session('internalErrorServer')['status'] ?? '404'}}</h1>
                <p class="mb-4 text-3xl font-bold text-gray-900 md:text-4xl">{{session('internalErrorServer')['title'] ?? 'erro interno do servidor'}}</p>
                <p class="mb-6 text-lg text-gray-500">{{session('internalErrorServer')['message'] ?? 'Página não encontrada!'}}</p>
                <a href="javascript:history.back()" class="inline-flex items-center justify-center px-4 py-2 text-sm font-bold text-white bg-cyan-600 rounded-lg transition duration-300 hover:bg-cyan-700 focus:outline-none focus:ring-4 focus:ring-cyan-300">
                    <svg class="w-6 h-6 text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12l4-4m-4 4 4 4"/>
                      </svg>

                    Voltar
                </a>
            </div>
        </div>
    </div>

    @include('partials.assistente')
</body>

</html>
@else
    @include('auth.erro')
@endif
