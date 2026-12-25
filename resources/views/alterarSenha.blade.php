@extends('auth.acesso', [
    'tituloAcesso' => __('Alterar senha'),
    'camposAcesso' => ['password', 'new_password', 'confirm_password'],
])

@section('acesso')
    <form action="{{ route('alterarSenha.submit') }}" method="POST">
        @csrf
        @include('auth.campo', ['nome' => 'password', 'rotulo' => __('Senha actual'), 'preencher' => 'current-password'])
        @include('auth.campo', ['nome' => 'new_password', 'rotulo' => __('Nova senha'), 'preencher' => 'new-password'])
        @include('auth.campo', [
            'nome' => 'confirm_password', 'rotulo' => __('Confirmar nova senha'),
            'preencher' => 'new-password', 'confirmar' => 'new_password',
        ])
        <button class="acesso-acao" type="submit">{{ __('Guardar alterações') }}</button>
    </form>
    <a class="acesso-voltar" href="{{ route('home') }}">{{ __('Cancelar') }}</a>
@endsection
