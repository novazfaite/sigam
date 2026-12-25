<div class="siga-titulo siga-perfil-topo">
    <h1>{{ __('O meu perfil') }}</h1>
    <div class="siga-acoes-agenda">
        <a class="siga-secundario siga-google" href="{{ route('home', ['vista_agenda' => $perfilAgenda]) }}#google-calendar">
            <span class="siga-folha" aria-hidden="true">31</span> Google Calendar
        </a>
        @if (count($perfisAgenda ?? []) > 1)
            <nav class="agenda-perfis" aria-label="{{ __('Ficha do perfil') }}">
                @foreach ($perfisAgenda as $codigo => $rotulo)
                    <a href="{{ route('perfil', ['vista_agenda' => $codigo]) }}" @if($perfilAgenda === $codigo) aria-current="page" @endif>{{ __($rotulo) }}</a>
                @endforeach
            </nav>
        @endif
    </div>
</div>
