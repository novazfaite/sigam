@php
    $formularioSiga = request()->route()?->getName() ?? 'portal';
    $perfisAjuda = \App\Support\PerfilAgenda::disponiveis(app('session.store'));
    $perfilAjuda = $perfilSuporte ?? $perfilAgenda ?? (request()->is('professor/*') && isset($perfisAjuda['professor'])
        ? 'professor' : array_key_first($perfisAjuda));
    $podeAbrirTicket = isset(\App\Support\SessaoPortal::perfisAtendimento(app('session.store'))[$perfilAjuda]);
@endphp
<div class="siga-assistente" data-assistente data-idioma="{{ app()->getLocale() }}" hidden
     data-contexto="{{ $formularioSiga }}" data-area="{{ request()->route('area') }}"
     data-perfil="{{ session()->has('user') ? $perfilAjuda : 'publico' }}"
     data-preferencia="{{ session()->has('user') ? substr(hash('sha256', session('user.email', '')), 0, 16) : 'publico' }}">
    <button type="button" class="as-abrir" aria-controls="as-painel" aria-expanded="false"
            aria-label="{{ __('Ajuda deste formulário') }}" title="{{ __('Ajuda deste formulário') }}" aria-haspopup="dialog" data-abrir-assistente>
        <span aria-hidden="true">?</span>
    </button>
    <dialog id="as-painel" class="as-painel" aria-labelledby="as-titulo">
        <header>
            <div><strong id="as-titulo">{{ __('Assistente SIGA') }}</strong><p data-as-pagina></p></div>
            <button type="button" aria-label="{{ __('Fechar assistente') }}" data-as-fechar>
                @include('partials.icone', ['icone' => 'fechar'])
            </button>
        </header>
        <label class="as-opcao"><input type="checkbox" data-as-automatico> {{ __('Abrir automaticamente neste formulário') }}</label>
        <div class="as-historico" data-as-historico role="log" aria-live="polite" aria-label="{{ __('Conversa') }}"></div>
        <div class="as-temas" data-as-temas></div>
        <div class="as-pergunta">
            <input type="text" autocomplete="off" maxlength="600" placeholder="{{ __('Escreva a sua dúvida') }}" aria-label="{{ __('Pergunta ao assistente') }}" data-as-pergunta autofocus>
            <button type="button" aria-label="{{ __('Enviar pergunta') }}" data-as-enviar>
                @include('partials.icone', ['icone' => 'avancar'])
            </button>
        </div>
        @if ($podeAbrirTicket)
            <form method="post" action="{{ route('atendimento.novo', [$perfilAjuda, 'suporte']) }}" data-as-ticket>
                @csrf
                <input type="hidden" name="pergunta" value="">
                <input type="hidden" name="sector" value="Suporte">
                <button type="submit">{{ __('Continuar com o atendimento') }} →</button>
            </form>
            <div class="as-contacto" role="status" aria-live="polite"
                 data-as-contacto="{{ route('atendimento.contacto', [$perfilAjuda, 'suporte'], false) }}" hidden>
                <small>{{ __('Também pode escrever à equipa de assistência.') }}</small>
                <a data-as-email></a>
            </div>
        @endif
        <small>{{ __('Respostas automáticas locais. Não indique senhas nem códigos.') }}</small>
    </dialog>
</div>
