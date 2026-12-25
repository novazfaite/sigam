<fieldset class="siga-tema" data-tema-selector hidden>
    <legend>{{ __('Tema') }}</legend>
    <div class="siga-tema-opcoes">
        @foreach (['claro' => 'Claro', 'escuro' => 'Escuro', 'sistema' => 'Sistema'] as $modo => $rotulo)
            <label @if ($modo === 'sistema') title="{{ __('Acompanhar o tema do dispositivo') }}" @endif>
                <input type="radio" name="tema-portal" value="{{ $modo }}" data-tema-opcao>
                <span>@include('partials.icone', ['icone' => $modo]){{ __($rotulo) }}</span>
            </label>
        @endforeach
    </div>
</fieldset>
