@extends('auth.acesso', [
    'tituloAcesso' => session('internalErrorServer.title') ?: __('Não foi possível abrir a página'),
    'descricaoAcesso' => session('internalErrorServer.message') ?: __('Volte à página anterior e tente novamente.'),
])

@section('estado')
    <strong class="acesso-codigo">{{ __('Erro') }} {{ session('internalErrorServer.status') ?? '404' }}</strong>
@endsection

@section('acesso')
    <a class="acesso-acao" href="{{ route('home') }}" data-voltar>{{ __('Voltar') }}</a>
@endsection

@section('scriptAcesso')
    <script>
        document.querySelector('.siga-acesso [data-voltar]').addEventListener('click', evento => {
            if (history.length > 1 && document.referrer && new URL(document.referrer).origin === location.origin) {
                evento.preventDefault();
                history.back();
            }
        });
    </script>
@endsection
