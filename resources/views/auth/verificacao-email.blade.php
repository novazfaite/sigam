@extends('auth.acesso', ['tituloAcesso' => __('Confirme o seu e-mail')])

@section('acesso')
    <p class="acesso-descricao">
        @if (!empty($email))
            {{ __('Siga as instruções da mensagem enviada para') }} <strong>{{ $email }}</strong>.
        @else
            {{ __('Abra a mensagem de verificação enviada para o e-mail da sua conta e siga as instruções.') }}
        @endif
    </p>
    <p class="acesso-descricao">{{ __('Se não encontrar a mensagem, consulte a pasta de correio indesejado.') }}</p>
    <a class="acesso-acao" href="{{ route('login') }}">{{ __('Voltar ao portal') }}</a>
@endsection
