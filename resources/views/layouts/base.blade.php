@php
    $siglaPortal = config('constants.ABREVIATURA');
    $logoPortal = match ($siglaPortal) {
        'SIGAM' => 'img/logo.png',
        'SIGATEC' => 'img/logo_inatec.png',
        'SIGAU' => 'img/logo_umbeluzy.png',
        default => null,
    };
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    @include('partials.tema-inicial')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0c3747">
    <title>@yield('title') · {{ $siglaPortal }}</title>
    @if ($logoPortal)
        <link rel="icon" href="{{ asset($logoPortal) }}" type="image/png">
    @endif
    @yield('cabecalho')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.fundo-instituicao')
</head>
<body class="siga-acesso siga-autonomo">
    @include('partials.carregamento')
    <main @class(['acesso-painel', 'autonomo-largo' => $larguraTotal ?? false])>
        <header class="acesso-marca">
            @if ($logoPortal)
                <img src="{{ asset($logoPortal) }}" width="48" height="48" alt="">
            @endif
            <div>
                <strong>{{ $siglaPortal }}</strong>
                <span>{{ __('Portal académico') }}</span>
            </div>
            @yield('marcaServico')
        </header>
        @yield('content')
        @include('partials.tema')
    </main>
    <script>
        (() => {
            const formulario = document.querySelector('.siga-autonomo [data-envio-unico]');
            if (!formulario) return;
            const botao = formulario.querySelector('button[type="submit"]');
            const indicador = botao.querySelector('[data-indicador]');
            function aguardar(activo) {
                botao.disabled = activo;
                botao.setAttribute('aria-busy', String(activo));
                if (indicador) indicador.hidden = !activo;
            }
            formulario.addEventListener('submit', evento => {
                if (evento.defaultPrevented) return;
                if (botao.disabled) {
                    evento.preventDefault();
                    return;
                }
                aguardar(true);
            });
            window.addEventListener('pageshow', () => aguardar(false));
        })();
    </script>
    @yield('scripts')
    @include('partials.assistente')
</body>
</html>
