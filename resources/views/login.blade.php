@extends('auth.acesso', [
    'tituloAcesso' => session()->has('perfil_retorno') ? __('Entrar na minha conta') : __('Bem-vindo de volta'),
    'descricaoAcesso' => session()->has('perfil_retorno')
        ? __('A sessão anterior terminou. Entre com a sua conta para abrir o seu perfil e anexar ficheiros.')
        : __('Entre com o e-mail e a senha da sua conta.'),
    'camposAcesso' => ['email', 'password'],
])

@section('acesso')
    <form id="loginForm" action="{{ route('login.submit') }}" method="POST">
        @csrf
        @include('auth.campo', ['nome' => 'email', 'rotulo' => __('E-mail'), 'preencher' => 'username'])
        @include('auth.campo', ['nome' => 'password', 'rotulo' => __('Senha'), 'preencher' => 'current-password'])
        <a class="acesso-recuperar" href="{{ route('recuperar_senha') }}">{{ __('Esqueceu a senha?') }}</a>
        <button id="buttonSubmit" class="acesso-acao" type="submit">{{ __('Entrar') }}</button>
    </form>
    <div class="acesso-ou">{{ __('ou') }}</div>
    <a class="acesso-google" href="{{ route('google.login') }}">
        <img src="https://developers.google.com/identity/images/g-logo.png" alt="" width="20" height="20" referrerpolicy="no-referrer">
        {{ __('Entrar com Google') }}
    </a>
@endsection
