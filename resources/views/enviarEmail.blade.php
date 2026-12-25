@extends('layouts.base', ['larguraTotal' => true])

@php
    $destino = $data['data'];
    $grupo = is_array($destino);
    if ($grupo) {
        // O controlador de envio usa esta selecção e entrega uma mensagem por destinatário.
        session()->flash('email_grupo', $destino);
    }
    $tituloEmail = ($grupo || ($envioEmGrupo ?? false)) ? __('E-mail à turma') : __('Escrever e-mail');
@endphp

@section('title', $tituloEmail)

@section('content')
    <h1>{{ $tituloEmail }}</h1>
    @if ($grupo)
        <p class="acesso-descricao" id="destinatarios-ajuda">
            {{ __('Cada pessoa seleccionada recebe uma mensagem individual. Para alterar os destinatários, volte à turma.') }}
        </p>
    @endif
    <form action="{{ route('enviar_msg_submit') }}" method="POST" enctype="multipart/form-data" data-envio-unico>
        @csrf
        <div class="autonomo-grelha">
            <div class="autonomo-linha">
                <label for="email">
                    {{ __('Para') }}
                    @if ($grupo)
                        <span class="autonomo-contagem">{{ count($destino) }}</span>
                    @endif
                </label>
                <input type="email" name="emailRecipient" id="email" autocomplete="off"
                    @if ($grupo)
                        multiple readonly value="{{ implode(', ', $destino) }}" aria-describedby="destinatarios-ajuda erro-email"
                    @else
                        required value="{{ old('emailRecipient', $destino) }}" aria-describedby="erro-email"
                    @endif
                    aria-invalid="{{ $errors->hasAny(['email', 'emailRecipient']) ? 'true' : 'false' }}">
                <p id="erro-email" class="acesso-erro" role="alert">{{ $errors->first('emailRecipient') ?: $errors->first('email') }}</p>
            </div>
            <div class="autonomo-linha">
                <label for="emailReplyto">{{ __('Responder a') }}</label>
                <input type="email" id="emailReplyto" name="emailReplyto"
                    value="{{ old('emailReplyto', $data['emailReplyto']) }}" autocomplete="off">
            </div>
            <div>
                <label for="emailCc">{{ __('Cópia (CC)') }}</label>
                <input type="email" id="emailCc" name="emailCc" value="{{ old('emailCc', $data['emailCc']) }}"
                    autocomplete="off" aria-describedby="copias-ajuda">
            </div>
            <div>
                <label for="emailBcc">{{ __('Cópia oculta (BCC)') }}</label>
                <input type="email" id="emailBcc" name="emailBcc" value="{{ old('emailBcc') }}"
                    autocomplete="off" aria-describedby="copias-ajuda">
            </div>
            <p class="autonomo-linha autonomo-nota" id="copias-ajuda">{{ __('O envio actual não inclui cópias em CC ou BCC.') }}</p>
            <div class="autonomo-linha">
                <label for="emailSubject">{{ __('Assunto') }}</label>
                <input type="text" id="emailSubject" name="emailSubject" value="{{ old('emailSubject') }}" required
                    aria-invalid="{{ $errors->has('emailSubject') ? 'true' : 'false' }}" aria-describedby="erro-assunto">
                <p id="erro-assunto" class="acesso-erro" role="alert">{{ $errors->first('emailSubject') }}</p>
            </div>
            <div class="autonomo-linha">
                <label for="emailBody">{{ __('Mensagem') }}</label>
                <textarea id="emailBody" name="emailBody" rows="4" required
                    aria-invalid="{{ $errors->has('emailBody') ? 'true' : 'false' }}" aria-describedby="erro-mensagem">{{ old('emailBody') }}</textarea>
                <p id="erro-mensagem" class="acesso-erro" role="alert">{{ $errors->first('emailBody') }}</p>
            </div>
            <div class="autonomo-linha">
                <label for="emailAttachments">{{ __('Anexos') }} <span class="autonomo-opcional">{{ __('(opcional)') }}</span></label>
                <input type="file" id="emailAttachments" name="emailAttachments[]" multiple>
                @error('emailAttachments.*')
                    <p class="acesso-erro" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>
        <div class="autonomo-acoes">
            <a href="{{ route('turma') }}">{{ __('Voltar à turma') }}</a>
            <button type="submit" class="acesso-acao">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 3 3 10l8 3 3 8 7-18Zm0 0L11 13"/>
                </svg>
                {{ __('Enviar e-mail') }}
            </button>
        </div>
    </form>
@endsection
