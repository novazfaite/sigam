@php
    $senha = $nome !== 'email';
    $erroCampo = $errors->first($nome);
@endphp
<div class="acesso-campo">
    <label for="{{ $nome }}">{{ $rotulo }}</label>
    <div class="acesso-entrada">
        <input id="{{ $nome }}" name="{{ $nome }}" type="{{ $senha ? 'password' : 'email' }}"
            autocomplete="{{ $preencher }}" autocapitalize="none" spellcheck="false" required
            aria-describedby="{{ $nome }}-erro" aria-invalid="{{ $erroCampo ? 'true' : 'false' }}"
            @unless ($senha)
                inputmode="email" value="{{ is_string(old('email')) ? old('email') : '' }}"
                placeholder="{{ __('nome@exemplo.com') }}"
            @endunless
            @isset ($confirmar)
                data-confirmar="{{ $confirmar }}"
            @endisset
        >
        @if ($senha)
            <button type="button" class="acesso-ver" data-revelar hidden
                aria-controls="{{ $nome }}" aria-label="{{ __('Mostrar senha') }} · {{ $rotulo }}"
                title="{{ __('Mostrar senha') }}" data-rotulo="{{ $rotulo }}">
                <svg aria-hidden="true" viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                    <circle cx="12" cy="12" r="3"/>
                    <path class="acesso-risco" d="m3 3 18 18" stroke-linecap="round"/>
                </svg>
            </button>
        @endif
    </div>
    <p id="{{ $nome }}-erro" class="acesso-erro" aria-live="polite">{{ $erroCampo }}</p>
</div>
