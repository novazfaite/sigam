<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="shortcut icon" href="{{ asset('img/logo.png') }}" type="image/x-icon">
    <title>{{ config('constants.ABREVIATURA') }} @yield('title')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-cover bg-center bg-no-repeat h-svh" style="background-image: url('/img/img-1.jpg')">
    <div class="z-10 bg-slate-700/80 backdrop-blur-sm h-full flex items-center justify-center">
        <div class="mx-auto max-w-xl px-4 sm:px-6 lg:px-8">

            @yield('content')
        </div>

    </div>
</body>

</html>
