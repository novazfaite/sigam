@php($parametrosAgenda = ['vista_agenda' => $perfilAgenda])
@php($podeSincronizar = \App\Support\PerfilAgenda::podeSincronizar(request()->session()))
<button class="siga-secundario siga-google" data-abrir-sync type="button" aria-haspopup="dialog" aria-controls="agenda-subscricao">
    <span class="siga-folha" aria-hidden="true">31</span> Google Calendar @if ($podeSincronizar)<span data-google-indicador hidden></span>@endif
</button>
<dialog class="siga-modal-sync" data-sync id="agenda-subscricao" aria-labelledby="titulo-sync"
    @if ($podeSincronizar)
    data-estado="{{ route('agenda.calendario.estado', $parametrosAgenda) }}"
    data-criar="{{ route('agenda.calendario.criar', $parametrosAgenda) }}"
    data-revogar="{{ route('agenda.calendario.revogar', $parametrosAgenda) }}"
    @endif>
    <form method="dialog">
        <button type="submit" class="siga-fechar-sync" aria-label="{{ __('Fechar') }}" autofocus>@include('partials.icone', ['icone'=>'fechar'])</button>
    </form>
    <h2 id="titulo-sync"><span aria-hidden="true" class="siga-folha">31</span> Google Calendar</h2>
    @unless ($podeSincronizar)
        <p class="siga-sync-perfil">{{ __($perfisAgenda[$perfilAgenda] ?? ucfirst($perfilAgenda)) }}</p>
        <section>
            <h3>{{ __('Só o titular pode ligar a conta Google') }}</h3>
            @if (session('agenda_representacao'))
                <p>{{ __('Está a usar «Entrar como». Os compromissos pessoais e as opções de sincronização e exportação ficam privados.') }}</p>
            @else
                <p>{{ __('Esta sessão não permite confirmar a sua identidade. Termine a sessão e volte a entrar com a sua conta.') }}</p>
            @endif
            <p>{{ __('Para sincronizar nos dois sentidos, o titular deve entrar no Portal com a sua conta, escolher este perfil na Agenda Académica e abrir Google Calendar. Depois, deve seleccionar «Ligar conta Google» e autorizar o acesso no Google.') }}</p>
        </section>
    @else
    <p class="siga-sync-perfil">{{ __($perfisAgenda[$perfilAgenda] ?? ucfirst($perfilAgenda)) }} · {{ __('Últimos 30 dias e próximos 150 dias') }}</p>
    <section data-google data-estado="{{ route('agenda.google.estado', $parametrosAgenda) }}"
        data-eventos="{{ route('agenda.google.eventos', $parametrosAgenda) }}"
        data-sincronizar="{{ route('agenda.google.sincronizar', $parametrosAgenda) }}"
        data-desligar="{{ route('agenda.google.desligar', $parametrosAgenda) }}"
        data-sessao="{{ session('agenda_titular') ? 'propria' : 'anterior' }}"
        data-resultado="{{ session('agenda_google_resultado') }}">
        <h3>{{ __('Sincronizar nos dois sentidos') }}</h3>
        <p>{{ __('As actividades institucionais deste perfil vão para um calendário SIGA separado na sua conta Google. Os compromissos da sua agenda principal aparecem aqui como pessoais, visíveis só para si.') }}</p>
        <p class="siga-google-nota">{{ __('O SIGA não altera os compromissos pessoais. Aniversários e indicadores académicos e financeiros ficam fora da exportação.') }}</p>
        <p data-google-estado role="status"></p>
        <p data-google-aviso role="alert" hidden></p>
        <div class="siga-google-acoes">
            <form method="post" action="{{ route('agenda.google.ligar', $parametrosAgenda) }}" data-google-ligar hidden>
                @csrf
                <button class="siga-primario" type="submit">{{ __('Ligar conta Google') }}</button>
            </form>
            <button type="button" class="siga-primario" data-google-actualizar hidden>{{ __('Sincronizar agora') }}</button>
            <button type="button" class="siga-secundario" data-google-desligar hidden>{{ __('Desligar') }}</button>
        </div>
        <p data-google-ajuda hidden>{{ __('Ao desligar, o SIGA elimina as credenciais deste perfil. O calendário já criado fica na sua conta Google.') }}</p>
    </section>
    <details class="siga-alternativa">
        <summary>{{ __('Outras opções de exportação') }}</summary>
        <p>{{ __('Escolha apenas um método para evitar actividades duplicadas no Google Calendar.') }}</p>
    <section>
        <h3>{{ __('Apenas do SIGA para o Google') }}</h3>
        <p data-sync-estado role="status"></p>
        <p data-sync-local hidden>{{ __('O Google precisa de aceder ao Portal por HTTPS. Neste endereço pode descarregar uma cópia da Agenda.') }}</p>
        <div data-sync-publico hidden>
            <p>{{ __('Mantenha a ligação privada. Quem a tiver poderá consultar os seus eventos. O Google decide quando consultar as actualizações.') }}</p>
            <div data-sync-link hidden>
                <label for="endereco-agenda">{{ __('Copie a ligação antes de fechar esta janela.') }}</label>
                <div class="siga-copiar">
                    <input id="endereco-agenda" type="text" aria-label="{{ __('Ligação privada da Agenda') }}" autocomplete="off" readonly>
                    <button type="button" class="siga-secundario" data-copiar>{{ __('Copiar') }}</button>
                </div>
                <p>{{ __('No computador, abra o Google Calendar e escolha Outras agendas → + → A partir do URL. Cole a ligação e adicione a agenda.') }}</p>
                <a class="agenda-ligacao" href="https://calendar.google.com/calendar/" target="_blank" rel="noopener noreferrer">{{ __('Abrir Google Calendar') }} @include('partials.icone', ['icone'=>'externo'])</a>
            </div>
        </div>
        <div class="siga-acoes-sync">
            <button type="button" class="siga-primario" data-gerar hidden>{{ __('Gerar ligação privada') }}</button>
            <button type="button" class="siga-secundario" data-revogar-link hidden>{{ __('Revogar ligação') }}</button>
        </div>
        <p data-sync-erro role="alert" hidden></p>
    </section>
    <section>
        <h3>{{ __('Cópia única') }}</h3>
        <p>{{ __('Pode importar este ficheiro no Google Calendar. A cópia não recebe alterações posteriores.') }}</p>
        <a href="{{ route('agenda.calendario.descarregar', $parametrosAgenda) }}" data-descarregar class="siga-secundario" download>@include('partials.icone',['icone'=>'agenda']) {{ __('Descarregar calendário (.ics)') }}</a>
        <p data-erro-descarga role="alert" hidden></p>
    </section>
    </details>
    @endunless
</dialog>
