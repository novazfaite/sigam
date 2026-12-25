@extends('layouts.base')

@section('title', __('Carregamento de ficheiros'))

@section('cabecalho')
    <link rel="stylesheet" href="https://unpkg.com/dropzone@6.0.0-beta.1/dist/dropzone.css">
    <script defer src="https://unpkg.com/dropzone@6.0.0-beta.1/dist/dropzone-min.js"></script>
@endsection

@section('content')
    <h1>{{ __('Carregamento de ficheiros') }}</h1>
    <p class="acesso-descricao" id="ficheiros-formatos">
        {{ __('Pode seleccionar imagens, PDF, DOCX, TXT, XLSX ou PPTX até 5 MB por ficheiro.') }}
    </p>
    <form action="#" method="POST" enctype="multipart/form-data" id="my-dropzone">
        @csrf
        <div class="autonomo-zona" id="ficheiros-zona" hidden>
            <svg aria-hidden="true" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 16V3m-5 5 5-5 5 5M4 15v4a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4"/>
            </svg>
            <span>{{ __('Arraste os ficheiros para aqui ou') }}</span>
            <button type="button" id="ficheiros-escolher" aria-describedby="ficheiros-formatos ficheiros-aviso">{{ __('Escolha os ficheiros') }}</button>
        </div>
        <div id="ficheiros-local">
            <label for="ficheiros">{{ __('Escolher ficheiros') }}</label>
            <input id="ficheiros" type="file" multiple accept="image/*,.pdf,.docx,.txt,.xlsx,.pptx"
                aria-describedby="ficheiros-formatos ficheiros-aviso">
        </div>
        <div class="dropzone-previews" id="ficheiros-lista"></div>
    </form>
    <p id="file-upload-feedback" role="status" class="acesso-erro"></p>
    <p class="autonomo-informacao" id="ficheiros-aviso">
        {{ __('O envio está indisponível. Os ficheiros seleccionados permanecem no seu dispositivo.') }}
    </p>
    <a class="acesso-voltar" href="{{ route('home') }}">{{ __('Voltar ao início') }}</a>
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const Biblioteca = window.Dropzone?.default ?? window.Dropzone?.Dropzone ?? window.Dropzone;
            if (typeof Biblioteca !== 'function') return;
            const form = document.getElementById('my-dropzone');
            const aviso = document.getElementById('file-upload-feedback');
            // Existe apenas uma rota GET para esta página. Nunca enviar um ficheiro para o próprio formulário.
            const zona = new Biblioteca(form, {
                autoProcessQueue: false,
                acceptedFiles: 'image/*,.pdf,.docx,.txt,.xlsx,.pptx',
                maxFilesize: 5,
                clickable: '#ficheiros-escolher',
                previewsContainer: '#ficheiros-lista',
                addRemoveLinks: true,
                dictRemoveFile: @js(__('Remover')),
                dictInvalidFileType: @js(__('O formato deste ficheiro não é aceite.')),
                dictFileTooBig: @js(__('O ficheiro ultrapassa o limite de 5 MB.')),
            });
            zona.on('error', (ficheiro, mensagem) => {
                aviso.textContent = ficheiro.name + ' — ' + mensagem;
            });
            zona.on('removedfile', () => { aviso.textContent = ''; });
            document.getElementById('ficheiros-local').hidden = true;
            document.getElementById('ficheiros-zona').hidden = false;
        });
    </script>
@endsection
