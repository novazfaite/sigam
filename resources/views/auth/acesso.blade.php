@php
    $siglaAcesso = config('constants.ABREVIATURA');
    $logoAcesso = match ($siglaAcesso) {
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
    <title>{{ $tituloAcesso }} · {{ $siglaAcesso }}</title>
    @if ($logoAcesso)
        <link rel="icon" href="{{ asset($logoAcesso) }}" type="image/png">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.fundo-instituicao')
</head>
<body class="siga-acesso">
    @include('partials.carregamento')
    <main class="acesso-painel" aria-labelledby="acesso-titulo">
        <header class="acesso-marca">
            @if ($logoAcesso)
                <img src="{{ asset($logoAcesso) }}" width="48" height="48" alt="">
            @endif
            <div>
                <strong>{{ $siglaAcesso }}</strong>
                <span>{{ __('Portal académico') }}</span>
            </div>
        </header>
        @hasSection('estado')
            <div class="acesso-estado">@yield('estado')</div>
        @endif
        <h1 id="acesso-titulo">{{ $tituloAcesso }}</h1>
        @if (isset($descricaoAcesso))
            <p class="acesso-descricao">{{ $descricaoAcesso }}</p>
        @endif
        @if (isset($camposAcesso))
            @php
                $erroAcesso = session('error');
                if (is_array($erroAcesso)) {
                    $erroAcesso = $erroAcesso['message'] ?? $erroAcesso['title'] ?? null;
                }
                $erroAcesso = $erroAcesso ?: collect($errors->getMessages())->except($camposAcesso)->flatten()->first();
            @endphp
            @if (is_string($erroAcesso) && $erroAcesso !== '')
                <p class="acesso-alerta" role="alert">{{ $erroAcesso }}</p>
            @endif
        @endif
        @yield('acesso')
        @include('partials.tema')
    </main>
    @if (isset($camposAcesso))
        <script>
            (() => {
                const form = document.querySelector('.siga-acesso form');
                if (!form) return;
                const botao = form.querySelector('button[type="submit"]');
                const campos = Array.from(form.querySelectorAll('input[required]'));
                const controlos = form.querySelectorAll('[data-revelar]');
                function revelar(controlo, visivel) {
                    const campo = document.getElementById(controlo.getAttribute('aria-controls'));
                    campo.type = visivel ? 'text' : 'password';
                    controlo.title = visivel ? @js(__('Ocultar senha')) : @js(__('Mostrar senha'));
                    controlo.setAttribute('aria-label', controlo.title + ' · ' + controlo.dataset.rotulo);
                }
                for (const controlo of controlos) {
                    controlo.hidden = false;
                    controlo.addEventListener('click', () => {
                        revelar(controlo, controlo.previousElementSibling.type === 'password');
                    });
                }

                function validar(campo) {
                    const erro = document.getElementById(campo.id + '-erro');
                    const referencia = campo.dataset.confirmar;
                    let mensagem = '';
                    if (campo.validity.valueMissing) {
                        mensagem = campo.type === 'email' ? @js(__('Indique o seu e-mail.')) : @js(__('Preencha este campo.'));
                    } else if (campo.validity.typeMismatch) {
                        mensagem = @js(__('Indique um endereço de e-mail válido.'));
                    } else if (referencia && campo.value !== form.elements.namedItem(referencia).value) {
                        mensagem = @js(__('As senhas não coincidem.'));
                    }
                    campo.setAttribute('aria-invalid', mensagem ? 'true' : 'false');
                    erro.textContent = mensagem;
                    return !mensagem;
                }

                for (const campo of campos) {
                    campo.addEventListener('blur', () => validar(campo));
                    campo.addEventListener('input', () => {
                        if (campo.getAttribute('aria-invalid') === 'true') validar(campo);
                        const confirmacao = campos.find(c => c.dataset.confirmar === campo.id);
                        if (confirmacao?.value) validar(confirmacao);
                    });
                }
                form.addEventListener('submit', evento => {
                    const invalidos = campos.filter(campo => !validar(campo));
                    if (invalidos.length || botao.disabled) {
                        evento.preventDefault();
                        invalidos[0]?.focus();
                        return;
                    }
                    for (const controlo of controlos) revelar(controlo, false);
                    botao.disabled = true;
                    botao.setAttribute('aria-busy', 'true');
                });
                // Sem JavaScript, o navegador continua a validar os campos obrigatórios.
                form.noValidate = true;
                window.addEventListener('pageshow', () => {
                    botao.disabled = false;
                    botao.removeAttribute('aria-busy');
                    for (const controlo of controlos) revelar(controlo, false);
                });
            })();
        </script>
    @endif
    @yield('scriptAcesso')
    @include('partials.assistente')
</body>
</html>
