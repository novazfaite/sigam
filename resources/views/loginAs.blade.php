@extends('auth.acesso', [
    'tituloAcesso' => __('Entrar como'),
    'descricaoAcesso' => __('Indique o e-mail da conta que pretende utilizar.'),
    'camposAcesso' => ['email'],
])

@section('acesso')
    <form action="{{ route('loginAs_submit') }}" method="POST">
        @csrf
        @include('auth.campo', ['nome' => 'email', 'rotulo' => __('E-mail da conta'), 'preencher' => 'off'])
        <button class="acesso-acao" type="submit">{{ __('Entrar na conta') }}</button>
    </form>
    <a class="acesso-voltar" href="{{ route('home') }}">{{ __('Voltar ao início') }}</a>
@endsection
