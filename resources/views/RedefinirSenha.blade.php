@extends('auth.acesso', [
    'tituloAcesso' => __('Definir nova senha'),
    'descricaoAcesso' => __('Escreva a nova senha nos dois campos.'),
    'camposAcesso' => ['password', 'confirmPassword'],
])

@section('acesso')
    <form action="{{ route('reset_password_submit') }}" method="POST">
        @csrf
        <input type="hidden" name="email" value="{{ $email ?? '' }}">
        @include('auth.campo', ['nome' => 'password', 'rotulo' => __('Nova senha'), 'preencher' => 'new-password'])
        @include('auth.campo', [
            'nome' => 'confirmPassword', 'rotulo' => __('Confirmar nova senha'),
            'preencher' => 'new-password', 'confirmar' => 'password',
        ])
        <button class="acesso-acao" type="submit">{{ __('Guardar senha') }}</button>
    </form>
    <a class="acesso-voltar" href="{{ route('login') }}">{{ __('Voltar ao início de sessão') }}</a>
@endsection
