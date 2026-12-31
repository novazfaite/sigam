<section class="agenda-academica" data-agenda
    data-consulta="{{ route('agenda.consulta', ['vista_agenda' => $perfilAgenda]) }}" data-disponibilidade="{{ route('agenda.disponibilidade', ['vista_agenda' => $perfilAgenda]) }}"
    data-perfil="{{ $perfilAgenda }}" data-docente="{{ $perfilAgenda === 'professor' ? '1' : '0' }}" data-zona="{{ config('services.agenda.fuso') }}"
    data-csrf="{{ csrf_token() }}" aria-label="{{ __('Agenda Académica') }}">
    <div class="agenda-cabecalho">
        <h1 class="text-2xl font-semibold text-gray-900">{{ __('Agenda Académica') }}</h1>
        <div class="siga-acoes-agenda">
            @if ($perfilAgenda === 'professor')
                <a data-ir-disponibilidade href="{{ route('agenda.disponibilidade.pagina', ['vista_agenda' => 'professor']) }}">@include('partials.icone',['icone'=>'relogio']) {{ __('Disponibilidade') }}</a>
            @endif
            @include('agenda.sincronizar')
        @if (count($perfisAgenda) > 1)
            <nav class="agenda-perfis" aria-label="{{ __('Perfil da Agenda') }}">
                @foreach ($perfisAgenda as $codigo => $nome)
                    <a href="{{ route('home', ['vista_agenda' => $codigo]) }}"
                       @if ($perfilAgenda === $codigo) aria-current="page" @endif>{{ __($nome) }}</a>
                @endforeach
            </nav>
        @endif
        </div>
    </div>
    <section class="agenda-anuncios" data-anuncios="{{ route('agenda.anuncios', ['vista_agenda' => $perfilAgenda]) }}"
        aria-labelledby="titulo-anuncios" hidden>
        <h2 id="titulo-anuncios">@include('partials.icone',['icone'=>'anuncio']) {{ __('Anúncios da instituição') }}</h2>
        <div data-avisos></div>
        <div data-falha-anuncios hidden>
            <span role="status">{{ __('Não foi possível actualizar os anúncios.') }}</span>
            <button type="button">{{ __('Tentar novamente') }}</button>
        </div>
    </section>
    <div data-erro class="text-sm text-red-700" hidden>
        <span data-mensagem-erro role="status"></span>
        <button type="button" data-repetir-consulta>{{ __('Tentar novamente') }}</button>
    </div>
    <p data-ambito role="status" class="text-sm text-gray-600">{{ __('A carregar os eventos e os indicadores…') }}</p>
    @if ($perfilAgenda === 'funcionario')
        @include('agenda.funcionario')
    @else
        @include('agenda.graficos')
    @endif
    <div class="siga-instantes" aria-live="polite">
        <div class="siga-instante">
            <h2>@include('partials.icone',['icone'=>'relogio']) {{ __('A decorrer') }}</h2><div data-actual>—</div>
        </div>
        <div class="siga-instante">
            <h2>@include('partials.icone',['icone'=>'avancar']) {{ __('Próximo evento') }}</h2><div data-proximo>—</div>
        </div>
    </div>
    <div class="siga-calendario">
        @if ($perfilAgenda === 'professor' && \App\Support\SessaoPortal::propria(request()->session()))
            <p class="sala-ajuda">@include('partials.icone', ['icone'=>'livro']) {{ __('Seleccione uma aula futura no calendário para preparar os materiais. Depois da aula, abra-a para preencher o sumário.') }}</p>
        @endif
        <div data-calendario aria-label="{{ __('Calendário de actividades') }}"></div>
    </div>
    <section data-detalhe class="rounded-md border p-4" tabindex="-1" hidden>
        <h2 class="text-lg font-semibold"></h2><p></p>
    </section>
    @if ($perfilAgenda === 'professor')
        <section data-disponibilidades id="disponibilidade-docente" tabindex="-1" hidden class="space-y-3">
            <h2 class="text-xl font-semibold">{{ __('Disponibilidade para aulas') }}</h2>
            <p class="text-sm">{{ __('Marque os horários em que pode leccionar nas turmas indicadas. Cada alteração é guardada de imediato.') }}</p>
            <div data-periodos></div>
            <p data-estado-disponibilidade role="status"></p>
        </section>
    @endif
    @if (in_array($perfilAgenda, ['professor','estudante'], true) && \App\Support\SessaoPortal::propria(request()->session()))
        @include('agenda.sala')
    @endif
    <script type="application/json" data-legado>{!! json_encode(collect($events)->values(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
</section>
