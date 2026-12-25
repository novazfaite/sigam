@extends('auth.acesso', [
    'tituloAcesso' => __('Recuperar senha'),
    'descricaoAcesso' => __('Indique o e-mail da sua conta para receber a ligação de recuperação.'),
    'camposAcesso' => ['email'],
])

@section('acesso')
    <form action="{{ route('recuperar_senha.submit') }}" method="POST">
        @csrf
        @include('auth.campo', ['nome' => 'email', 'rotulo' => __('E-mail'), 'preencher' => 'email'])
        <button class="acesso-acao" type="submit">{{ __('Enviar ligação') }}</button>
    </form>
    <a class="acesso-voltar" href="{{ route('login') }}">{{ __('Voltar ao início de sessão') }}</a>
@endsection
