@extends('auth.acesso', ['tituloAcesso' => __('Verifique o seu e-mail')])

@section('acesso')
    <p class="acesso-descricao">
        {{ __('Enviámos uma ligação para redefinir a senha para') }} <strong>{{ $email }}</strong>.
    </p>
    <p class="acesso-descricao">{{ __('Se a mensagem demorar alguns minutos, consulte a pasta de correio indesejado.') }}</p>
    <a class="acesso-acao" href="{{ route('login') }}">{{ __('Voltar ao início de sessão') }}</a>
    <a class="acesso-voltar" href="{{ route('recuperar_senha') }}">{{ __('Usar outro e-mail') }}</a>
@endsection
