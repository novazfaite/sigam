@extends('auth.acesso', [
    'tituloAcesso' => __('Senha redefinida'),
    'descricaoAcesso' => __('Já pode entrar na sua conta com a nova senha.'),
])

@section('estado')
    <svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.3">
        <path d="m5 12 4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
@endsection

@section('acesso')
    <a href="{{ route('login') }}" class="acesso-acao">{{ __('Entrar na conta') }}</a>
@endsection
