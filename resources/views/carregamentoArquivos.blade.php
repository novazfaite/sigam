<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{config('constants.ABREVIATURA')}} @yield('title')</title>
    <link rel="shortcut icon" href="{{ asset('img/logo.png') }}" type="image/x-icon">
    <script src="https://unpkg.com/dropzone@6.0.0-beta.1/dist/dropzone-min.js"></script>
    <link href="https://unpkg.com/dropzone@6.0.0-beta.1/dist/dropzone.css" rel="stylesheet" type="text/css" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-gray-100 font-sans antialiased">

    <div class="min-h-screen flex items-center justify-center py-12">
        <div class="max-w-lg w-full bg-white rounded-xl shadow-xl p-8">
            <h1 class="text-3xl font-semibold text-gray-800 mb-6 text-center">Carregamento de Arquivos</h1>

            <form action="#" method="POST" enctype="multipart/form-data" class="dropzone"
                id="my-dropzone">
                @csrf

                <div
                    class="dropzone p-8 border-4 border-dashed border-gray-300 rounded-xl hover:border-blue-500 transition-all">
                    <div class="text-center">
                        <svg class="flex justify-center mx-auto w-10 h-10 text-gray-400" aria-hidden="true"
                            xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor"
                            viewBox="0 0 24 24">
                            <path
                                d="M13.383 4.076a6.5 6.5 0 0 0-6.887 3.95A5 5 0 0 0 7 18h3v-4a2 2 0 0 1-1.414-3.414l2-2a2 2 0 0 1 2.828 0l2 2A2 2 0 0 1 14 14v4h4a4 4 0 0 0 .988-7.876 6.5 6.5 0 0 0-5.605-6.048Z" />
                            <path
                                d="M12.707 9.293a1 1 0 0 0-1.414 0l-2 2a1 1 0 1 0 1.414 1.414l.293-.293V19a1 1 0 1 0 2 0v-6.586l.293.293a1 1 0 0 0 1.414-1.414l-2-2Z" />
                        </svg>

                        <p class="text-gray-500 text-sm">Arraste seus arquivos aqui ou clique para selecionar.</p>
                    </div>

                </div>
            </form>

            <div id="file-upload-feedback" class="mt-4 text-center text-sm text-gray-600"></div>
        </div>
    </div>

    <script>
        var myDropzone = new Dropzone(".dropzone", {
            acceptedFiles: "image/*,.pdf,.docx,.txt,.xlsx,.pptx", // Tipos de arquivo permitidos
            maxFilesize: 5, // Limite de tamanho em MB
            dictDefaultMessage: "Arraste os arquivos ou clique para selecionar.",
            dictInvalidFileType: "Tipo de arquivo inválido. Apenas imagens e documentos são permitidos.",
            dictFileTooBig: function(file) {
                return "O arquivo é muito grande. O tamanho máximo permitido é " + this.options.maxFilesize +
                    " MB.";
            },
            error: function(file, response) {
                var errorMessage = response.message || "Erro desconhecido ao enviar o arquivo.";
                document.getElementById('file-upload-feedback').innerText = errorMessage;
                console.error(response);
            },
            success: function(file, response) {
                document.getElementById('file-upload-feedback').innerText = "Arquivo enviado com sucesso!";
                console.log(response);
            },
            // Trigger a click on the hidden input when the dropzone area is clicked
            init: function() {
                var dropzoneElement = this.element; // "dropzone" container
                var hiddenInput = dropzoneElement.querySelector('input[type="file"]'); // Hidden file input
                dropzoneElement.addEventListener('click', function() {
                    hiddenInput.click(); // Trigger click on hidden input
                });
            }
        });
    </script>

</body>

</html>
