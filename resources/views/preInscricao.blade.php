<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('constants.ABREVIATURA') }} | Pre-inscricao</title>
    
        @if (config('constants.ABREVIATURA') == 'SIGAM')
    <link rel="shortcut icon" href="{{ asset('img/logo.png') }}" type="image/x-icon">
@elseif(config('constants.ABREVIATURA') == 'SIGATEC')
    <link rel="shortcut icon" href="{{ asset('img/logo_inatec.png') }}" type="image/x-icon">
    @elseif(config('constants.ABREVIATURA') == 'SIGAU')
    <link rel="shortcut icon" href="{{ asset('img/logo_umbeluzy.png') }}" type="image/x-icon">
@endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <lfink rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>


</head>
@if(config('constants.ABREVIATURA')=='SIGAM')
                        <body class="bg-cover bg-center bg-no-repeat h-screen" style="background-image: url('/img/img-1.jpg')">
                        @elseif(config('constants.ABREVIATURA')=='SIGATEC')
                        <body class="bg-cover bg-center bg-no-repeat h-screen" style="background-image: url('/img/fundo_inatec.jpg')">
                        @elseif(config('constants.ABREVIATURA')=='SIGAU')
                        <body class="bg-cover bg-center bg-no-repeat h-screen" style="background-image: url('/img/fundo_umbeluzy.jpg')">
                        @endif
<!-- Modal para gerar PDF -->
<div id="pdfGenerate" tabindex="-1" aria-hidden="true"
    class="fixed inset-0 z-50 hidden w-full min-h-screen flex items-center justify-center p-4 overflow-y-hidden">
    <div class="relative p-4 w-full max-w-md ">

        <div class="relative bg-white rounded-lg shadow-md">
            <button type="button"
                class="absolute top-3 right-2.5 text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center"
                data-modal-hide="pdfGenerate">
                <svg aria-hidden="true" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                        d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                        clip-rule="evenodd"></path>
                </svg>
                <span class="sr-only">Fechar</span>
            </button>

            <form action="{{ route('regerar_pdf') }}" method="POST">
                @csrf
                  
                <input type="hidden" name="amigo" value="{{ $convite }}">
                <div class="p-6 space-y-4 mt-4">
                    <div>
                        
                        <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                        <input type="email" name="email" id="email" placeholder="Insira o e-mail" required
                            class="mt-1 block w-full text-sm py-2 px-4 rounded-md bg-gray-50 border border-gray-300 focus:ring-cyan-500 focus:border-cyan-500">
                    </div>

                    <div>
                        <label for="course" class="block text-sm font-medium text-gray-700">Curso</label>
                        <select name="course" id="course"
                            class="mt-1 block w-full text-sm py-2 px-4 rounded-md bg-gray-50 border border-gray-300 focus:ring-cyan-500 focus:border-cyan-500">
                            <option value="">Seleciona o curso</option>
                        </select>
                    </div>

                    {{-- <img src="../img/E-mola-logo.png"/>  --}}
                    <div class="flex items-center justify-between space-x-4 py-6">
                        <a href="{{route('preinscricao_mobile_mpesa')}}"
                            class="w-full text-sm md:text-base font-medium text-white py-2 px-4 rounded-md bg-gray-100 hover:bg-gray-200">
                            <img src="{{ asset('img\M-pesa-logo.png') }}" alt="m-pesa" class="h-6 w-8 mx-auto">
                        </a>
                        {{-- <a href="#"
                            class="w-full text-sm md:text-base font-medium text-white py-2 px-4 rounded-md bg-gray-100 hover:bg-gray-200">
                            <img src="{{ asset('img\E-mola-logo.png') }}" alt="e-mola" class="h-6 w-8 mx-auto">
                        </a> --}}
                        <button type="submit"
                            class="w-full text-sm md:text-base font-medium text-white py-2 px-4 rounded-md bg-cyan-500 hover:bg-cyan-600">Gerar
                            PDF</button>
                    </div>

                    {{-- <div class="flex justify-end">


                        <button type="submit"
                            class="text-sm md:text-base font-medium text-white py-2 px-4 rounded-md bg-cyan-500 hover:bg-cyan-600">Gerar
                            PDF</button>
                    </div> --}}
                </div>
                <script>
                    //Dados pessoais
                    $(document).ready(function() {
                        $('#course').change(function() {
                            let frequencia = jQuery(this).val();
                            jQuery.ajax({
                                type: 'post',
                                url: "{{ route('combos') }}",
                                data: 'course_pdf=' + frequencia + '&_token={{ csrf_token() }}',
                                success: function(result) {
                                    /*console.log('Resposta bem sucedida');
                                    $('#course').html(result)*/
                                },
                                error: function(xhr, status, error) {
                                    console.error('Estado: ' + status);
                                    console.error('erro: ' + error);
                                    console.error('Resposta de estatus do servidor: ' + xhr.status);
                                    console.error('Resposta servidor: ' + xhr.responseText);

                                }
                            });
                        });
                        $('#email').blur(function() {
                            let frequencia = jQuery(this).val();
                            alert('OK');
                            $('#course').html('<option value="">Carregando!!!!...</option>');

                            jQuery.ajax({
                                type: 'post',
                                url: "{{ route('combos') }}",
                                data: 'email_pdf=' + frequencia + '&_token={{ csrf_token() }}',
                                success: function(result) {
                                    console.log('Resposta bem sucedida');
                                    $('#course').html(result)
                                },
                                error: function(xhr, status, error) {
                                    console.error('Estado: ' + status);
                                    console.error('erro: ' + error);
                                    console.error('Resposta de estatus do servidor: ' + xhr.status);
                                    console.error('Resposta servidor: ' + xhr.responseText);

                                }
                            });
                        });

                    });
                </script>
            </form>
        </div>
    </div>
</div>

<!-- Modal de resultado -->
<div id="result" tabindex="-1" aria-hidden="true"
    class="fixed inset-0 z-50 hidden w-full min-h-screen flex items-center justify-center p-4 overflow-y-hidden">
    <div class="relative p-4 w-full max-w-md ">

        <div class="relative bg-white rounded-lg shadow-md">
            <button type="button"
                class="absolute top-3 right-2.5 text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center"
                data-modal-hide="result">
                <svg aria-hidden="true" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                        d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                        clip-rule="evenodd"></path>
                </svg>
                <span class="sr-only">Fechar</span>
            </button>

            <form action="{{ route('resultados') }}" method="POST">
                @csrf
                <div class="p-6 space-y-4 mt-4">

                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                        <input type="email" name="email1" id="email1" placeholder="Insira o e-mail" required
                            class="mt-1 block w-full text-sm py-2 px-4 rounded-md bg-gray-50 border border-gray-300 focus:ring-cyan-500 focus:border-cyan-500">
                    </div>

                    <div>
                        <label for="course" class="block text-sm font-medium text-gray-700">Curso</label>
                        <select name="course" id="course1"
                            class="mt-1 block w-full text-sm py-2 px-4 rounded-md bg-gray-50 border border-gray-300 focus:ring-cyan-500 focus:border-cyan-500">
                            <option value="">Seleciona o curso</option>
                        </select>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit"
                            class="text-sm md:text-base font-medium text-white py-2 px-4 rounded-md bg-cyan-500
                                hover:bg-cyan-600">Ver
                            resultados</button>
                    </div>
                </div>
                <script>
                    //Dados pessoais
                    $(document).ready(function() {
                        $('#email1').blur(function() {
                            let frequencia = jQuery(this).val();
                            $('#course1').html('<option value="">Carregando...</option>');

                            jQuery.ajax({
                                type: 'post',
                                url: "{{ route('combos') }}",
                                data: 'email_pdf=' + frequencia + '&_token={{ csrf_token() }}',
                                success: function(result) {
                                    console.log('Resposta bem sucedida');
                                    $('#course1').html(result)
                                },
                                error: function(xhr, status, error) {
                                    console.error('Estado: ' + status);
                                    console.error('erro: ' + error);
                                    console.error('Resposta de estatus do servidor: ' + xhr.status);
                                    console.error('Resposta servidor: ' + xhr.responseText);
                                }
                            });
                        });
                    });
                </script>
            </form>
        </div>
    </div>
</div>

<!-- Modal para consultar estado sa transação -->
<div id="consultaModal" tabindex="-1" aria-hidden="true"
class="fixed inset-0 z-50 hidden w-full min-h-screen flex items-center justify-center p-4 overflow-y-hidden ">
<div class="relative w-full max-w-md bg-white rounded-lg shadow dark:bg-gray-800">

    <div class="flex items-start justify-between p-4 border-b rounded-t dark:border-gray-600">
        <h3 class="text-xl font-semibold text-gray-900 dark:text-white">
            Consultar estado da transação
        </h3>
        <button type="button"
            class="text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center dark:hover:bg-gray-600 dark:hover:text-white"
            data-modal-toggle="consultaModal">
            <svg aria-hidden="true" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"
                xmlns="http://www.w3.org/2000/svg">
                <path fill-rule="evenodd"
                    d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                    clip-rule="evenodd"></path>
            </svg>
            <span class="sr-only">Fechar</span>
        </button>
    </div>


    <div class="p-6 space-y-6">
        <form action="{{ route('consultar_estado_transacao') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label id="referencia" class="block w-full mb-1 text-sm text-gray-500">
                    Referência
                </label>
                <input type="text" id="referencia" name="referencia" required
                    class="block w-full text-sm  px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500"
                    placeholder="Referência" />
               
            </div>
           
          
            <div>

                <label id="transaction_id" class="block w-full mb-1 text-sm text-gray-500">
                    ID da transação
                </label>
                <input type="text" id="transaction_id" name="transaction_id" required
                    class="block w-full text-sm  px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500"
                    placeholder="ID da transação" />
            </div>
            <div>

                <label id="email" class="block w-full mb-1 text-sm text-gray-500">
                    Email
                </label>
                <input type="email" id="email" name="email" required
                    class="block w-full text-sm  px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500"
                    placeholder="Email" />
            </div>

            @if ($errors->any())
                <div class="text-center">
                    <span class="text-sm text-red-500">{{ $errors->first() }}</span>
                </div>
            @endif

            <div class="flex items-center py-6 space-x-2  border-gray-200  dark:border-gray-600">
                <button type="submit"
                    class="px-4 py-2 text-white bg-cyan-600 hover:bg-cyan-700 focus:ring-4 focus:outline-none focus:ring-cyan-300 font-medium rounded-lg text-sm dark:bg-cyan-500 dark:hover:bg-cyan-600 dark:focus:ring-cyan-800">
                    Confirmar
                </button>
                <button data-modal-toggle="consultaModal" type="button"
                    class="px-4 py-2 text-gray-500 bg-white border border-gray-200 rounded-lg hover:bg-gray-100 hover:text-gray-900 focus:ring-4 focus:outline-none focus:ring-gray-300 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-500 dark:hover:bg-gray-600 dark:hover:text-white dark:focus:ring-gray-600">
                    Cancelar
                </button>
            </div>
        </form>
    </div>
</div>
</div>
<!-- Modal de Sucesso -->
@if (session('success'))
    <div id="successModal" tabindex="-1" aria-hidden="true"
        class="fixed inset-0 z-50 hidden w-full min-h-screen flex items-center justify-center p-4 overflow-y-hidden">
        '<div class="relative p-4 w-full max-w-md ">

            <div class="relative bg-white rounded-lg shadow-md">
                <button type="button"
                    class="absolute top-3 right-2.5 text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center"
                    data-modal-hide="successModal">
                    <svg aria-hidden="true" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                            clip-rule="evenodd"></path>
                    </svg>
                    <span class="sr-only">Fechar</span>
                </button>

                <div class="p-6 space-y-4 text-center">
                    <svg class="w-12 h-12 text-green-500 mx-auto" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.707a1 1 0 00-1.414 0L9 11.586 7.707 10.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4a1 1 0 000-1.414z"
                            clip-rule="evenodd"></path>
                    </svg>
                    <h3 class="text-xl font-semibold text-green-600">{{ session('success')['title'] }}</h3>
                    <p class="text-sm text-gray-500">{{ session('success')['message'] }}</p>
                    <div>
                        <a href="{{ route('gerar_pdf') }}"
                            class="mt-4 bg-green-500 hover:bg-green-600 text-white font-medium py-2 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-300 ">PDF</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

<!-- Modal de erro -->
@if (session('error'))
    <div id="errorModal" tabindex="-1" aria-hidden="true"
        class="fixed inset-0 z-50 hidden w-full min-h-screen flex items-center justify-center p-4 overflow-y-hidden">
        '<div class="relative p-4 w-full max-w-md ">

            <div class="relative bg-white rounded-lg shadow-md">
                <button type="button"
                    class="absolute top-3 right-2.5 text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center"
                    data-modal-hide="errorModal">
                    <svg aria-hidden="true" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                            clip-rule="evenodd"></path>
                    </svg>
                    <span class="sr-only">Fechar</span>
                </button>

                <div class="p-6 space-y-4 text-center">
                    <svg class="w-12 h-12 text-red-500 mx-auto" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                        width="24" height="24" fill="currentColor" viewBox="0 0 24 24">
                        <path fill-rule="evenodd"
                            d="M2 12C2 6.477 6.477 2 12 2s10 4.477 10 10-4.477 10-10 10S2 17.523 2 12Zm7.707-3.707a1 1 0 0 0-1.414 1.414L10.586 12l-2.293 2.293a1 1 0 1 0 1.414 1.414L12 13.414l2.293 2.293a1 1 0 0 0 1.414-1.414L13.414 12l2.293-2.293a1 1 0 0 0-1.414-1.414L12 10.586 9.707 8.293Z"
                            clip-rule="evenodd" />
                    </svg>

                    <h3 class="text-xl font-semibold text-red-600">Erro</h3>
                    <p class="text-sm text-gray-500 ">{{ session('error') }}</p>
                    <button type="button"
                        class="mt-4 bg-red-500 hover:bg-red-600 text-white font-medium py-2 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-300 "
                        data-modal-hide="errorModal">Fechar</button>
                </div>
            </div>
        </div>
    </div>
@endif

@if (!($data['editionIsOpen'] ?? true))
    <div id="inscricoes-encerradas" tabindex="-1" role="dialog" aria-modal="true"
        aria-labelledby="inscricoes-encerradas-title"
        class="fixed inset-0 z-50 hidden overflow-y-auto overflow-x-hidden">
        <div class="fixed inset-0 bg-slate-700/80 backdrop-blur-lg" aria-hidden="true"></div>

        <div class="relative z-10 min-h-full flex items-center justify-center p-4">
            <div class="w-full max-w-md bg-white rounded-2xl shadow-xl overflow-hidden">
                <div class="p-6 space-y-4 text-center">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-100 text-amber-600">
                        <svg class="w-7 h-7" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor"
                            viewBox="0 0 24 24">
                            <path fill-rule="evenodd"
                                d="M2 12C2 6.477 6.477 2 12 2s10 4.477 10 10-4.477 10-10 10S2 17.523 2 12Zm11-5a1 1 0 1 0-2 0v6a1 1 0 1 0 2 0V7Zm-1 10a1.25 1.25 0 1 0 0-2.5A1.25 1.25 0 0 0 12 17Z"
                                clip-rule="evenodd" />
                        </svg>
                    </div>

                    <h3 id="inscricoes-encerradas-title" class="text-xl font-semibold text-gray-900">
                        Inscrições encerradas
                    </h3
                

                    <p class="text-sm text-gray-600">
                        As pré-inscrições da {{ $data['edicaoprecadastro'][0]['Edicao'] }} edição do ano académico
                        {{ $data['edicaoprecadastro'][0]['Ano'] }} já foram encerradas.
                    </p>

                    <p class="text-sm text-gray-500">
                        O prazo terminou em
                        {{ \Carbon\Carbon::parse($data['edicaoprecadastro'][0]['Fim'])->format('d/m/Y') }}.
                        Aguarde a abertura de uma nova edição.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endif

<!--  Pop-up categorias de cursos -->
@if (($data['editionIsOpen'] ?? true) && ($mostrarPopupCategoria ?? !session()->has('curtaduracao')))
<div id="categoria-cursos" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="categoria-cursos-title"
    data-modal-backdrop="static"
    class="fixed inset-0 z-50 hidden overflow-y-auto overflow-x-hidden flex items-center justify-center p-0 md:p-4">

    {{-- Backdrop (sem fechar ao clicar) --}}
    <div class="fixed inset-0 bg-slate-700/80 backdrop-blur-lg categoria-cursos-backdrop" aria-hidden="true"></div>

    {{-- Modal Content --}}
    <div
        class="relative z-10 h-full md:h-auto w-full md:max-w-md bg-white md:rounded-2xl md:shadow-xl overflow-hidden categoria-cursos-content">
        <div class="p-4 space-y-4 overflow-y-auto max-h-[calc(100vh-80px)] md:max-h-[70vh]">
            <div class="payment-amount-card text-center">
                <p id="categoria-cursos-title" class="payment-amount">{{$data['edicaoprecadastro'][0]['Edicao']}} Edição do Ano Académico {{$data['edicaoprecadastro'][0]['Ano']}} </p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-700 mb-3">Escolha uma categoria para continuar</p>
                <div class="grid grid-cols-1 gap-3">
                    {{-- Cursos ordinários --}}
                    <form action="{{ route('welcome.submit') }}" method="POST">
                        @csrf
                        <button type="submit" name="curtaduracao" value="0" class="w-full text-left payment-method-card">
                            <div class="ml-4">
                                <span class="font-semibold text-gray-900">Cursos Ordinários</span>
                                <p class="text-xs text-gray-500">Graduação e formação superior</p>
                            </div>
                            <svg class="w-5 h-5 ml-auto text-gray-400" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </button>
                    </form>

                    {{-- Cursos de Curta Duração --}}
                    <form action="{{ route('welcome.submit') }}" method="POST">
                        @csrf
                        <button type="submit" name="curtaduracao" value="1" class="w-full text-left payment-method-card">
                            <div class="ml-4">
                                <span class="font-semibold text-gray-900">Cursos de Curta Duração</span>
                                <p class="text-xs text-gray-500">Capacitações técnicas</p>
                            </div>
                            <svg class="w-5 h-5 ml-auto text-gray-400" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 5l7 7-7 7" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

<div class="z-10 bg-slate-700/80 backdrop-blur-sm h-full">
    <div class="z-30">

        <!-- Barra de navegação -->
        <nav class="px-4 py-3 bg-white border border-b">
            <div class="max-w-screen-xl  mx-auto flex justify-between items-center">
                <a href="#" class="flex space-x-4">
                    
                      @if (config('constants.ABREVIATURA') == 'SIGAM')
        <img src="img/logo.png" alt="logo" class="h-8 w-8">
            @elseif(config('constants.ABREVIATURA') == 'SIGATEC')
            <img src="img/logo_inatec.png" alt="logo" class="h-8 w-8">
            @elseif(config('constants.ABREVIATURA') == 'SIGAU')
            <img src="img/logo_umbeluzy.png" alt="logo" class="h-8 w-8">
            @endif
                    
                    
                    <span class="font-semibold  text-xl">{{ config('constants.ABREVIATURA') }}</span></a>

                <button type="button" class="sm:hidden" data-collapse-toggle="navbar">
                    <svg class="w-6 h-6 text-gray-800" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                        width="24" height="24" fill="none" viewBox="0 0 24 24">
                        <path stroke="currentColor" stroke-linecap="round" stroke-width="2"
                            d="M5 7h14M5 12h14M5 17h14" />
                    </svg>
                </button>

                <ul class="hidden sm:flex  items-center sm:space-x-6 ">
                    <li>
                        <button type="button" data-modal-target="pdfGenerate" data-modal-toggle="pdfGenerate"
                            class="px-2 py-1.5  rounded text-white bg-gray-500 hover:bg-gray-600">PDF/Pagamento</button>
                    </li>
                    <li>
                        <button data-modal-target="consultaModal" data-modal-toggle="consultaModal" type="button"
                        class="w-full flex items-center justify-center  bg-cyan-500 hover:bg-cyan-600 text-white rounded-md px-2 py-1.5  focus:outline-none focus:ring-2 focus:ring-cyan-600 focus:border-cyan-600">

                        Consultar Mpesa</button>
                    </li>
                    <li>
                        <button type="button" data-modal-target="result" data-modal-toggle="result"
                            class="px-2 py-1.5 rounded text-white bg-yellow-500 hover:bg-yellow-600">Resultado</button>
                    </li>
                    <li><a href="{{ config('constants.URL_BASE_Home') }}"
                            class="px-2 py-1.5 rounded text-white bg-green-500 hover:bg-green-600">{{ 'Portal' }}</a>
                    </li>
                </ul>
            </div>

            <div id="navbar" class="hidden">
                <ul class="flex flex-col space-y-6 mt-6 py-2">
                    <li>
                        <button type="button" data-modal-target="pdfGenerate" data-modal-toggle="pdfGenerate"
                            class="px-4 py-1.5 rounded text-white bg-gray-500 hover:bg-gray-600">PDF/Pagamento</button>
                    </li>
                    <li>
                        <button data-modal-target="consultaModal" data-modal-toggle="consultaModal" type="button"
                        class="  bg-cyan-500 hover:bg-cyan-600 text-white rounded-md px-2 py-1.5  
                        focus:outline-none focus:ring-2 focus:ring-cyan-600 focus:border-cyan-600">

                        Consultar Mpesa</button>
                    </li>
                    <li>
                        <button type="button" data-modal-target="result" data-modal-toggle="result"
                            class="px-4 py-1.5 rounded text-white bg-yellow-500 hover:bg-yellow-600">Resultado</button>
                    </li>
                    <li><a href="#"
                            class="px-4 py-1.5 rounded text-white bg-green-500 hover:bg-green-600">{{ 'Portal' }}</a>
                    </li>
                </ul>
            </div>
        </nav>


        <div class="max-w-screen-md mx-auto bg-white md:border md:rounded-lg shadow px-6 py-3 md:mt-6">
            <ol class="flex items-center justify-center w-full py-5">
                <li id="active-step-1"
                    class="flex w-full items-center text-gray-500 after:content-[''] after:w-full after:h-1 after:border-b after:border-gray-100 after:border-4 after:inline-block ">
                    <span id="circle-step-1"
                        class="flex items-center justify-center w-10 h-10 bg-sky-100 rounded-full lg:h-12 lg:w-12  shrink-0">

                        <svg class="w-4 h-4 lg:w-5 lg:h-5 " aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                            fill="currentColor" viewBox="0 0 20 16">
                            <path
                                d="M18 0H2a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2ZM6.5 3a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5ZM3.014 13.021l.157-.625A3.427 3.427 0 0 1 6.5 9.571a3.426 3.426 0 0 1 3.322 2.805l.159.622-6.967.023ZM16 12h-3a1 1 0 0 1 0-2h3a1 1 0 0 1 0 2Zm0-3h-3a1 1 0 1 1 0-2h3a1 1 0 1 1 0 2Zm0-3h-3a1 1 0 1 1 0-2h3a1 1 0 1 1 0 2Z" />
                        </svg>

                    </span>
                </li>

                <li id="active-step-2"
                    class="flex w-full items-center text-gray-500  after:content-[''] after:w-full after:h-1 after:border-b after:border-gray-100 after:border-4 after:inline-block ">
                    <span id="circle-step-2"
                        class="flex items-center justify-center w-10 h-10 bg-gray-100 rounded-full lg:h-12 lg:w-12  shrink-0">
                        <svg class="w-6 h-6" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                            height="24" fill="currentColor" viewBox="0 0 24 24">
                            <path fill-rule="evenodd"
                                d="M11 4.717c-2.286-.58-4.16-.756-7.045-.71A1.99 1.99 0 0 0 2 6v11c0 1.133.934 2.022 2.044 2.007 2.759-.038 4.5.16 6.956.791V4.717Zm2 15.081c2.456-.631 4.198-.829 6.956-.791A2.013 2.013 0 0 0 22 16.999V6a1.99 1.99 0 0 0-1.955-1.993c-2.885-.046-4.76.13-7.045.71v15.081Z"
                                clip-rule="evenodd" />
                        </svg>

                    </span>
                </li>
                <li id="active-step-3"
                    class="flex w-full items-center text-gray-500  after:content-[''] after:w-full after:h-1 after:border-b after:border-gray-100 after:border-4 after:inline-block ">
                    <span id="circle-step-3"
                        class="flex items-center justify-center w-10 h-10 bg-gray-100 rounded-full lg:h-12 lg:w-12  shrink-0">
                        <svg class="w-6 h-6" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                            height="24" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="2" d="M7 8v8a5 5 0 1 0 10 0V6.5a3.5 3.5 0 1 0-7 0V15a2 2 0 0 0 4 0V8" />
                        </svg>

                    </span>
                </li>
                <li id="active-step-4" class="flex items-center w-auto">
                    <span id="circle-step-4"
                        class="flex items-center text-gray-500  justify-center w-10 h-10 bg-gray-100 rounded-full lg:h-12 lg:w-12  shrink-0">
                        <svg class="w-4 h-4  lg:w-5 lg:h-5 " aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                            fill="currentColor" viewBox="0 0 18 20">
                            <path
                                d="M16 1h-3.278A1.992 1.992 0 0 0 11 0H7a1.993 1.993 0 0 0-1.722 1H2a2 2 0 0 0-2 2v15a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V3a2 2 0 0 0-2-2ZM7 2h4v3H7V2Zm5.7 8.289-3.975 3.857a1 1 0 0 1-1.393 0L5.3 12.182a1.002 1.002 0 1 1 1.4-1.436l1.328 1.289 3.28-3.181a1 1 0 1 1 1.392 1.435Z" />
                        </svg>
                    </span>
                </li>
            </ol>
            {{-- {{dd(session('aaa'));}} --}}
            {{-- @if (Session::has('edicao_precadastro')) --}}
            {{-- @php
                        $edicaoPreCadastro = Session::get('edicao_precadastro');
                    @endphp --}}
            <form action="{{ route('preinscricao_submit') }}" method="POST" enctype="multipart/form-data">
                @csrf

                {{-- Informação pessoal --}}
                <div id="personal-form-id" class="form-group-personal-info">
                    <h1 class="font-semibold text-2xl my-6">{{ __('Dados pessoais') }}</h1>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 md:gap-5">

                        <div class="col-span-1">
                            <label for="text_name"
                                class="block py-1 text-sm md:text-base">{{ __('Nome') }}</label>
                            <input type="text" name="text_name" id="text_name" value="{{ old('text_name') }}"
                                class="w-full rounded-lg border border-gray-300 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500"
                                placeholder="{{ __('Nome') }}" required>
                        </div>

                        <div class="col-span-1">
                            <label for="text_last_name"
                                class="block py-1 text-sm md:text-base">{{ __('Apelido') }}</label>
                            <input type="text" name="text_last_name" id="text_last_name"
                                value="{{ old('text_last_name') }}"
                                class="w-full rounded-lg border border-gray-300 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500"
                                placeholder="{{ __('Apelido') }}" required>
                        </div>

                        <div class="col-span-1 relative">
                            <label for="date_birth"
                                class="block py-1 text-sm md:text-base">{{ __('Data de nascimento') }}</label>
                            <div
                                class="absolute inset-y-0 top-6 md:top-8 left-0 flex items-center pl-3 pointer-events-none text-sm md:text-base">
                                <svg class="w-4 h-4 text-gray-500" aria-hidden="true"
                                    xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 20 20">
                                    <path
                                        d="M20 4a2 2 0 0 0-2-2h-2V1a1 1 0 0 0-2 0v1h-3V1a1 1 0 0 0-2 0v1H6V1a1 1 0 0 0-2 0v1H2a2 2 0 0 0-2 2v2h20V4ZM0 18a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8H0v10Zm5-8h10a1 1 0 0 1 0 2H5a1 1 0 0 1 0-2Z" />
                                </svg>
                            </div>
                            <input datepicker datepicker-autohide type="text" name="date_birth" id="date_birth"
                                value="{{ old('date_birth') }}"
                                class="border-gray-300 text-gray-900 rounded-lg focus:ring-sky-500 focus:border-sky-500 block py-2 w-full pl-10 p-2.5 text-sm md:text-base"
                                placeholder="{{ __('Selecione data de nascimento') }}" required>
                        </div>

                        <div class="col-span-1">
                            <label for="gender_select"
                                class="block py-1 text-sm md:text-base">{{ __('Sexo') }}</label>
                            <select name="gender_select" id="gender_select"
                                class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500"
                                required>
                                <option value="">{{ __('Selecione o sexo') }}</option>
                                <option value="Masculino">{{ __('Masculino') }}</option>
                                <option value="Feminino">{{ __('Feminino') }}</option>
                            </select>
                        </div>

                        <div class="col-span-1">
                            <label for="select_country"
                                class="block py-1 text-sm md:text-base">{{ __('Nacionalidade') }}</label>
                            <select name="select_country" id="select_country"
                                class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500"
                                required>
                                <option value="">{{ __('Selecione a nacionalidade') }}</option>

                                @foreach ($data['countries']['usuario'] as $country)
                                    <option value="{{ $country['paisStamp'] }}">{{ $country['descricao'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-span-1">
                            <label for="select_province"
                                class="block py-1 text-sm md:text-base">{{ __('Província de nascimento') }}</label>
                            <select name="select_province" id="select_province"
                                class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500"
                                required>
                                <option value="">{{ __('Selecione a província') }}</option>
                            </select>
                        </div>

                        <div class="col-span-1">
                            <label for="email_email"
                                class="block py-1 text-sm md:text-base">{{ __('E-mail') }}</label>
                            <input type="email" name="email_email" id="email_email"
                                value="{{ old('email_email') }}"
                                class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500"
                                placeholder="{{ __('E-mail') }}" required>
                        </div>


                        <div class="flex flex-col md:flex-row items-center space-y-3 md:space-y-0 md:space-x-4">
                            <div class="w-full">
                                <label for="tel_number"
                                    class="block py-1 text-sm md:text-base">{{ __('Contato') }}</label>
                                <input type="tel" name="tel_number" id="tel_number"
                                    value="{{ old('tel_number') }}"
                                    class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500"
                                    placeholder="+258 8X XXXXXXX" required>
                            </div>

                            <div class="w-full">
                                <label for="nuit"
                                    class="block py-1 text-sm md:text-base">{{ __('NUIT') }}</label>
                                <input type="text" name="nuit" id="nuit" value="{{ old('nuit') }}"
                                    class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500"
                                    placeholder="NUIT" required>
                            </div>
                        </div>

                    </div>

                    <div class="col-span-2 flex justify-end">
                        <button type="button"
                            class="bg-sky-600 hover:bg-sky-700 text-white block w-full md:w-28 px-4 py-1.5 rounded-lg my-10 md:my-5 text-sm md:text-base"
                            onclick="validatePersonalForm()">{{ __('Próximo') }}</button>
                    </div>
                </div>

                {{-- Informação Acadêmica --}}
                <div id="academic-form-id" class="form-group-academic-info hidden">
                    <h1 class="font-semibold text-2xl my-6">{{ __('Informação acadêmica') }}</h1>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 md:gap-5">
                        <div class="col-span-1">
                            <label for="levelAcademic"
                                class="block py-1 text-sm md:text-base">{{ __('Nível acadêmico atual') }}</label>
                            @php
                                $academicLevelSelected = old('levelAcademic', '');
                            @endphp
                            <select name="levelAcademic" id="levelAcademic"
                                class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500">
                                <option value="" {{ $academicLevelSelected == '' ? 'selected' : '' }}>
                                    {{ __('Selecione seu nível acadêmico') }}</option>
                               
                               <option value="Elementar"
                                   {{ $academicLevelSelected == 'Elementar' ? 'selected' : '' }}>
                                    {{ __('Elementar  (7ª Classe)') }}
                                    </option>
                               
                                <option value="Básico"
                                   {{ $academicLevelSelected == 'Básico' ? 'selected' : '' }}>
                                    {{ __('Básico ou equivalente (10ª Classe)') }}
                                    </option>
                                <option value="Médio"
                                   {{ $academicLevelSelected == 'Médio' ? 'selected' : '' }}>
                                    {{ __('Médio ou equivalente') }}</option>
                                <option value="Licenciatura"
                                    {{ $academicLevelSelected == 'Licenciatura' ? 'selected' : '' }}>
                                    {{ __('Licenciatura') }}</option>
                                <option value="Mestrado" {{ $academicLevelSelected == 'Mestrado' ? 'selected' : '' }}>
                                    {{ __('Mestrado') }}</option>
                            </select>
                        </div>
                        <div class="col-span-1">
                            <label for="select_country_Current_level"
                                class="block py-1 text-sm md:text-base">{{ __('País onde fez o nível atual') }}</label>
                            <select name="select_country_Current_level" id="select_country_Current_level"
                                class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500 ">
                                <option value="">{{ __('Seleciona país') }}</option>
                                @foreach ($data['countries']['usuario'] as $country)
                                    <option value="{{ $country['paisStamp'] }}">{{ $country['descricao'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-1">
                            <label for="select_province_current_level"
                                class="block py-1 text-sm md:text-base">{{ __('Província onde fez o nível atual') }}</label>
                            <select name="select_province_current_level" id="select_province_current_level"
                                class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500 ">
                                <option value="">{{ __('Selecione a província') }}</option>
                            </select>
                        </div>
                        <div class="col-span-1">
                            @php
                                $institutionSelected = old('institutionOld', '');
                            @endphp
                            <label for="#"
                                class="block py-1 text-sm md:text-base">{{ __('Instituição') }}</label>
                            <select name="select_institution" id="select_institution"
                                class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500 ">
                                <option value="">{{ __('Intituição onde fez o nível declarado') }}
                                </option>
                                @foreach ($data['institutions']['usuario'] as $institution)
                                    <option value="{{ $institution['instituicaoStamp'] }}"
                                        {{ $institutionSelected === $institution['descricao'] ? 'selected' : '' }}>
                                        {{ $institution['descricao'] }}</option>
                                @endforeach
                            </select>

                            <input type="text" name="input_institution" id="input_institution"
                                class="w-full rounded-lg border border-gray-300 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500 hidden"
                                placeholder="{{ __('Digita a Intituição onde fez o nível declarado') }}">
                        </div>
                        <div class="flex flex-col md:flex-row items-center space-y-3 md:space-y-0 md:space-x-4">
                            <div class="w-full">
                                <label for="year_of_completion"
                                    class="block py-1 text-sm md:text-base">{{ __('Ano de Conclusão') }}</label>
                                <input type="number" name="year_of_completion" id="year_of_completion"
                                    class="w-full rounded-lg border border-gray-300 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500"
                                    placeholder="{{ __('Digite o ano de conclusão') }}">
                            </div>
                            <div class="w-full">
                                <label for="final_grade"
                                    class="block py-1 text-sm md:text-base">{{ __('Nota Final') }}</label>
                                <input type="number" name="final_grade" step="any" id="final_grade"
                                    class="w-full rounded-lg border border-gray-300 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500"
                                    placeholder="{{ __('Digite a nota final') }}">
                            </div>
                        </div>
                        <div class="col-span-1">
                            <label for="intentedLevel"
                                class="block py-1 text-sm md:text-base">{{ __('Escolaridade mínima exigida no curso') }}</label>
                            <select name="intentedLevel" id="intentedLevel"
                                class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500">
                                <option value="">{{ __('Selecione o nível pretendido') }}</option>
                            </select>
                        </div>
                        <div class="col-span-1">
                            <label for="desired_course"
                                class="block py-1 text-sm md:text-base">{{ __('Curso pretendido') }}</label>
                            <select name="desired_course" id="desired_course"
                                class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500">
                                <option value="">{{ __('Selecione o curso pretendido') }}</option>

                            </select>
                        </div>
                        @php
                            $mot = '';
                        @endphp
                        <div class="col-span-1">
                            <label for="motivation"
                                class="block py-1 text-sm md:text-base">{{ __('Indique a movivação da sua escolha') }}</label>
                            <select name="motivation" id="motivation"
                                class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500">
                                <option value="">{{ __('Indique a motivação') }}</option>
                                <option value="Gosto pessoal" {{ $mot === 'Gosto pessoal' ? 'selected' : '' }}>
                                    {{ __('Gosto pessoal') }}</option>
                                <option
                                    value="Possui experiência mínima"{{ $mot === 'Possui experiência mínima' ? 'selected' : '' }}>
                                    {{ __('Possui experiência mínima') }}</option>
                                <option value="Outras" {{ $mot === 'Outras' ? 'selected' : '' }}>
                                    {{ __('Outras') }}
                                </option>

                            </select>
                        </div>
                        <div class="col-span-1">
                            <label for="desired_period"
                                class="block py-1 text-sm md:text-base">{{ __('Periodo pretendido') }}</label>
                            <select name="desired_period" id="desired_period"
                                class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500">
                                <option value="">{{ __('Selecione o periodo pretendido') }}</option>

                            </select>
                        </div>
                        @php
                            $fin = '';
                        @endphp
                        <div class="col-span-1">
                            <label for="financiador"
                                class="block py-1 text-sm md:text-base">{{ __('Indique o modo de financiamento') }}</label>
                            <select name="financiador" id="financiador"
                                class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500">
                                <option value="">{{ __('Indique o financiador') }}</option>
                                <option value="Auto-financiamento"
                                    {{ $fin === 'Auto-financiamento' ? 'selected' : '' }}>
                                    {{ __('Auto-financiamento') }}
                                </option>
                                <option value="Serviço"{{ $fin === 'Serviço' ? 'selected' : '' }}>
                                    {{ __('Serviço') }}
                                </option>
                                <option value="Parente, familiar ou amigo"
                                    {{ $fin === 'Parente, familiar ou amigo' ? 'selected' : '' }}>
                                    {{ __('Parente, familiar ou amigo') }}</option>

                            </select>
                        </div>



                    </div>

                    <div class="col-span-2 flex justify-end space-x-4">
                        <button type="button"
                            class="bg-gray-700 text-white block w-full md:w-28 px-4 py-1.5 rounded-lg my-10 md:my-5 text-sm md:text-base"
                            onclick="showPersonalForm()">{{ __('Voltar') }}</button>
                        <button type="button" id="next"
                            class="bg-sky-600 hover:bg-sky-700 text-white block w-full md:w-28 px-4 py-1.5 rounded-lg my-10 md:my-5 text-sm md:text-base"
                            onclick="validateAcademicForm()">{{ __('Próximo') }}</button>
                    </div>
                </div>

                {{-- Anexar arquivos --}}
                <div id="file-form-id" class="form-group-academic-info hidden">
                    <div class="flex items-start justify-between w-full " id="arquivo">
                        <div class="w-full">
                            <label for="dropzone-file-1"
                                class="flex flex-col items-center justify-center w-full h-64 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 hover:bg-gray-100">
                                <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                    <svg class="w-8 h-8 mb-4 text-gray-500" aria-hidden="true"
                                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 16">
                                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M13 13h3a3 3 0 0 0 0-6h-.025A5.56 5.56 0 0 0 16 6.5 5.5 5.5 0 0 0 5.207 5.021C5.137 5.017 5.071 5 5 5a4 4 0 0 0 0 8h2.167M10 15V6m0 0L8 8m2-2 2 2" />
                                    </svg>
                                    <p class="mb-2 text-sm text-gray-500 text-center" id="id_list">
                                        <span class="font-semibold">Clique para carregar</span> ou arraste e solte
                                        <b>Documento de Identidade</b>
                                    </p>
                                    <br>
                                    <br>
                                    <br>
                                    <small><i>
                                            <p class="text-xs text-gray-500">Formato suportado PDF</p>
                                        </i></small>
                                </div>
                            </label>
                            <input id="dropzone-file-1" type="file" class="hidden mt-4" name="file[]"
                                accept="application/pdf" multiple required=""
                                onchange="displayFileName(this, 'file-name-1', 'doc-preview-container-1')" />

                            <div id="doc-preview-container-1" class="hidden mt-2">
                                <p id="file-name-1" class="text-gray-700"></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-span-2 flex justify-end space-x-4">
                        <button type="button"
                            class="bg-gray-700 text-white block w-full md:w-28 px-4 py-1.5 rounded-lg my-10 md:my-5 text-sm md:text-base"
                            onclick="showAcademicForm()">{{ __('Voltar') }}</button>
                        <button type="button" id="next"
                            class="bg-sky-600 hover:bg-sky-700 text-white block w-full md:w-28 px-4 py-1.5 rounded-lg my-10 md:my-5 text-sm md:text-base"
                            onclick="showFinalizationForm()">{{ __('Próximo') }}</button>
                    </div>
                </div>

                {{-- Finalização de pré-inscrição --}}
                <div id="finalization-form-id" class="hidden">
                    <h1 class="font-bold text-2xl text-gray-800 mb-4">Revisão e Finalização da Inscrição</h1>

                    <p class="leading-7 text-gray-600 mb-4">
                        Parabéns! Você está a um passo de concluir sua inscrição. Por favor, revise todas as
                        informações fornecidas para garantir que estão corretas e completas.
                    </p>

                    <p class="leading-7 text-gray-600 mb-4">
                        Ao clicar em <strong>"Submeter"</strong>, você confirma que todas as informações estão
                        corretas e concorda com os termos e condições da nossa instituição.
                    </p>

                    <h2 class="font-semibold text-xl text-gray-700 my-6">Passos Anteriores:</h2>

                    <ol class="list-decimal list-inside space-y-2 text-gray-600">
                        <li>Informações Pessoais</li>
                        <li>Informações Acadêmicas</li>
                        <li>Documentos Necessários</li>
                    </ol>

                    <p class="leading-7 text-gray-600 mt-6">
                        Se precisar fazer alguma correção, clique em <strong>"Voltar"</strong> para ajustar as
                        informações. Caso todas as informações estejam corretas, clique em
                        <strong>"Submeter"</strong> para concluir a sua inscrição.
                    </p>

                    <p class="leading-7 text-gray-600 mt-4">
                        Agradecemos pelo seu interesse e estamos ansiosos para tê-lo(a) conosco!
                    </p>

                    <div class="col-span-2 flex justify-end space-x-4">
                        <button type="button"
                            class="bg-gray-700 text-white block w-full md:w-28 px-4 py-1.5 rounded-lg my-10 md:my-5 text-sm md:text-base"
                            onclick="showArchiveForm()">{{ __('Voltar') }}</button>
                        <input type="submit" value="Submeter"
                            class="bg-sky-600 hover:bg-sky-700 text-white block w-full md:w-28 px-4 py-1.5 rounded-lg my-10 md:my-5 text-sm md:text-base">
                    </div>
                </div>

            </form>

        </div>
    </div>
</div>

<!-- Validação do campo 'Contato' e do campo 'NUIT' -->
<script>
    $(document).ready(function() {
        $('#tel_number').mask('+258 00 0000000');
        $('#nuit').mask('000000000');
    });
</script>


{{-- Formulario de preinscrição --}}
<script>
    //Dados pessoais
    $(document).ready(function() {
        $('#select_country').change(function() {
            let frequencia = jQuery(this).val();
            $('#select_province').html('<option value="">Carregando...</option>');
            jQuery.ajax({
                type: 'post',
                url: "{{ route('combos') }}",
                data: 'paisstamp=' + frequencia + '&_token={{ csrf_token() }}',
                success: function(result) {
                    console.log('Resposta bem sucedida');
                    $('#select_province').html(result)
                },
                error: function(xhr, status, error) {
                    console.error('Estado: ' + status);
                    console.error('erro: ' + error);
                    console.error('Resposta de estatus do servidor: ' + xhr.status);
                    console.error('Resposta servidor: ' + xhr.responseText);

                }
            });
        });
        $('#select_country_Current_level').change(function() {
            let frequencia = jQuery(this).val();
            $('#select_province_current_level').html('<option value="">Carregando...</option>');
            jQuery.ajax({
                type: 'post',
                url: "{{ route('combos') }}",
                data: 'paisstamp=' + frequencia + '&_token={{ csrf_token() }}',
                success: function(result) {
                    console.log('Resposta bem sucedida');
                    $('#select_province_current_level').html(result)
                },
                error: function(xhr, status, error) {
                    console.error('Estado: ' + status);
                    console.error('erro: ' + error);
                    console.error('Resposta de estatus do servidor: ' + xhr.status);
                    console.error('Resposta servidor: ' + xhr.responseText);

                }
            });
        });
        $('#levelAcademic').change(function() {
            let frequencia = jQuery(this).val();
            $('#intentedLevel').html('<option value="">Carregando...</option>');
            /* alert(frequencia) */
            jQuery.ajax({
                type: 'post',
                url: "{{ route('combos') }}",
                data: 'levelAcademic=' + frequencia + '&_token={{ csrf_token() }}',
                success: function(result) {
                    console.log('Resposta bem sucedida');
                    $('#intentedLevel').html(result)
                },
                error: function(xhr, status, error) {
                    console.error('Estado: ' + status);
                    console.error('erro: ' + error);
                    console.error('Resposta de estatus do servidor: ' + xhr.status);
                    console.error('Resposta servidor: ' + xhr.responseText);

                }
            });
        });
        $('#intentedLevel').change(function() {
            let frequencia = jQuery(this).val();
            $('#desired_course').html('<option value="">Carregando...</option>');
            jQuery.ajax({
                type: 'post',
                url: "{{ route('combos') }}",
                data: 'intentedLevel=' + frequencia + '&_token={{ csrf_token() }}',
                success: function(result) {
                    console.log('Resposta bem sucedida');
                    $('#desired_course').html(result)
                },
                error: function(xhr, status, error) {
                    console.error('Estado: ' + status);
                    console.error('erro: ' + error);
                    console.error('Resposta de estatus do servidor: ' + xhr.status);
                    console.error('Resposta servidor: ' + xhr.responseText);

                }
            });
        });
        $('#desired_course').change(function() {
            let frequencia = jQuery(this).val();
            $('#desired_period').html('<option value="">Carregando...</option>');
            $('#id_list').html(
                '<span class="font-semibold">Clique para carregar</span> ou arraste e solte</p>');
            jQuery.ajax({
                type: 'post',
                url: "{{ route('combos') }}",
                data: 'desired_course=' + frequencia + '&_token={{ csrf_token() }}',
                success: function(result) {
                    console.log('Resposta bem sucedida');
                    $('#desired_period').html(result)
                },
                error: function(xhr, status, error) {
                    console.error('Estado: ' + status);
                    console.error('erro: ' + error);
                    console.error('Resposta de estatus do servidor: ' + xhr.status);
                    console.error('Resposta servidor: ' + xhr.responseText);

                }
            });
            jQuery.ajax({
                type: 'post',
                url: "{{ route('combos') }}",
                data: 'id_list=' + frequencia + '&_token={{ csrf_token() }}',
                success: function(result) {
                    console.log('Resposta bem sucedida');
                    $('#id_list').html(result)
                },
                error: function(xhr, status, error) {
                    console.error('Estado: ' + status);
                    console.error('erro: ' + error);
                    console.error('Resposta de estatus do servidor: ' + xhr.status);
                    console.error('Resposta servidor: ' + xhr.responseText);

                }
            });
        });
        $('#select_province_current_level').change(function() {
            let frequencia = jQuery(this).val();
            $('#select_institution').html('<option value="">Carregando...</option>');
            jQuery.ajax({
                type: 'post',
                url: "{{ route('combos') }}",
                data: 'select_province_current_level=' + frequencia +
                    '&_token={{ csrf_token() }}',
                success: function(result) {
                    console.log('Resposta bem sucedida');
                    $('#select_institution').html(result)
                },
                error: function(xhr, status, error) {
                    console.error('Estado: ' + status);
                    console.error('erro: ' + error);
                    console.error('Resposta de estatus do servidor: ' + xhr.status);
                    console.error('Resposta servidor: ' + xhr.responseText);

                }
            });
        });
    });

    //Carregar exibir instituições de acordo com cada província
    function leadInstitutions() {
        var province = $('#select_province_current_level').val();
        var institution = $('#select_institution');

        institution.empty().append('<option value="">Carregando...</option>');
        $.ajax({
            url: '/get-institution/' + province,
            type: 'GET',
            success: function(data) {
                institution.empty().append('<option value="">Seleciona a instituição</option>');
                data.forEach(function(institution) {
                    institution.append('<option value="' + institution.instituicaoStamp + '">' +
                        institution.descricao + '</option>');
                });
            },
            error: function() {
                institution.empty().append('<option value="">Erro ao carregar Instituições</option>');
            }
        });
    }

    //Mostra ou oculta campos de seleção de província e de inserção de província
    $(document).ready(function() {
        $('#select_country_Current_level').on('change', function() {
            var selectedValue = $(this).val();

            if (selectedValue != 147) {
                $('#select_institution').hide();
                $('#input_institution').show();
            } else {
                $('#select_institution').show();
                $('#input_institution').hide();
            }
        });
    });
</script>

<!-- Modal de sucess e de error-->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const errorModalEl = document.getElementById('errorModal');
        if (errorModalEl) {
            const modal = new Modal(errorModalEl);
            modal.show();
        }

        const successModalEl = document.getElementById('successModal');
        if (successModalEl) {
            const modal = new Modal(successModalEl);
            modal.show();
        }
        
        const closedEditionModalEl = document.getElementById('inscricoes-encerradas');
        if (closedEditionModalEl) {
            const modal = new Modal(closedEditionModalEl, {
                backdrop: 'static',
                closable: false,
            });
            modal.show();
            document.body.classList.add('overflow-hidden');
        }

        // Pop-up obrigatório de categoria de cursos (só fecha ao selecionar uma opção)
        const modalElement = document.getElementById('categoria-cursos');
        if (!modalElement) {
            return;
        }

        const modal = new Modal(modalElement, {
            backdrop: 'static',
            closable: false,
        });
        modal.show();

        document.body.classList.add('overflow-hidden');

        modalElement.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
            }
        });
    });
</script>

<script>
    // Carregar nível pretendido
    function nivelPretendido() {
        $(document).ready(function() {
            $('#levelAcademic').change(function() {
                var nivel = $(this).val();
                $.ajax({
                    url: '/get-niveis-pretendidos',
                    type: 'GET',
                    data: {
                        nivel: nivel
                    },
                    success: function(data) {
                        var options = '';
                        $.each(data, function(index, value) {
                            options += '<option value="' + value + '">' + value +
                                '</option>';
                        });
                        $('#intentedLevel').html(options);
                    }
                });
            });
        });
    }
</script>

<script>
    $(document).ready(function() {

        // Parâmetros que serão enviados na requisição
        var nivelPret = 'técnico médio';
        var objecto = 'estudante';
        var edicao = '01';
        var ano = '2024';

        // Chamada AJAX
        $.ajax({
            url: 'https://apisiga.seranice.com/api/carregar',
            method: 'POST',
            data: {
                nivelpret: nivelPret,
                objecto: objecto,
                edicao: edicao,
                ano: ano
            },
            success: function(response) {
                console.log(response);

            },
            error: function(xhr, status, error) {
                console.log('Erro: ' + error);
            }
        });
    });
</script>

<script>
    var step1 = document.getElementById('active-step-1');
    var step2 = document.getElementById('active-step-2');
    var step3 = document.getElementById('active-step-3');
    var step4 = document.getElementById('active-step-4');

    var circleStep1 = document.getElementById('circle-step-1');
    var circleStep2 = document.getElementById('circle-step-2');
    var circleStep3 = document.getElementById('circle-step-3');
    var circleStep4 = document.getElementById('circle-step-4');

    var academicForm = document.getElementById('academic-form-id');
    var personalForm = document.getElementById('personal-form-id');
    var fileForm = document.getElementById('file-form-id');
    var finalizationForm = document.getElementById('finalization-form-id');

    function showPersonalForm() {
        if (personalForm && academicForm && fileForm && finalizationForm) {
            personalForm.classList.remove('hidden');
            academicForm.classList.add('hidden');
            fileForm.classList.add('hidden');
            finalizationForm.classList.add('hidden');
        }
        if (step1 && step2 && step3 && step4) {
            step1.classList.remove('after:border-sky-500');
            step1.classList.add('after:border-gray-100');
            step2.classList.remove('after:border-sky-500');
            step3.classList.remove('after:border-sky-500');
            step4.classList.remove('after:border-sky-500');
        }
        if (circleStep1 && circleStep2 && circleStep3 && circleStep4) {
            circleStep1.classList.add('bg-sky-100');
            circleStep1.classList.remove('bg-sky-500');
            circleStep1.classList.remove('text-gray-50');
            circleStep1.classList.add('text-gray-500');
            circleStep2.classList.remove('bg-sky-100');
            circleStep2.classList.add('bg-gray-100');
            circleStep3.classList.remove('bg-sky-500');
            circleStep4.classList.remove('bg-sky-500');

        }

    }

    function showAcademicForm() {
        if (academicForm && personalForm && fileForm && finalizationForm) {
            academicForm.classList.remove('hidden');
            personalForm.classList.add('hidden');
            fileForm.classList.add('hidden');
            finalizationForm.classList.add('hidden');
        }

        if (circleStep1 && circleStep2 && circleStep3 && circleStep4) {
            circleStep1.classList.remove('bg-sky-100');
            circleStep1.classList.add('bg-sky-500');
            circleStep1.classList.remove('text-gray-500');
            circleStep1.classList.add('text-gray-100');

            circleStep2.classList.remove('bg-sky-500');
            circleStep2.classList.add('bg-sky-100');
            circleStep2.classList.remove('text-gray-50');
            circleStep2.classList.add('text-gray-500');

            circleStep3.classList.remove('bg-sky-100');
            circleStep3.classList.add('bg-gray-100');
        }

        if (step1 && step2 && step3 && step4) {
            step1.classList.add('after:border-gray-100');
            step1.classList.add('after:border-sky-500');
            step2.classList.remove('after:border-sky-500');
            step2.classList.add('after:border-gray-100');

        }


    }

    function showArchiveForm() {
        if (fileForm && personalForm && academicForm && finalizationForm) {
            fileForm.classList.remove('hidden');
            personalForm.classList.add('hidden');
            academicForm.classList.add('hidden');
            finalizationForm.classList.add('hidden');
        }

        if (circleStep1 && circleStep2 && circleStep3 && circleStep4) {
            circleStep1.classList.remove('bg-sky-100');
            circleStep1.classList.add('bg-sky-500');
            circleStep1.classList.remove('text-gray-500');
            circleStep1.classList.add('text-gray-100');

            circleStep2.classList.remove('bg-sky-100');
            circleStep2.classList.add('bg-sky-500');
            circleStep2.classList.remove('text-gray-500');
            circleStep2.classList.add('text-gray-100');


            circleStep3.classList.remove('text-gray-100');
            circleStep3.classList.add('text-gray-500');

            if (circleStep3.classList.contains('bg-gray-100')) {
                circleStep3.classList.remove('bg-gray-100');
                circleStep3.classList.add('bg-sky-100');
            } else if (circleStep3.classList.contains('bg-sky-500')) {
                circleStep3.classList.remove('bg-sky-500');
                circleStep3.classList.add('bg-sky-100');
            } else {
                circleStep3.classList.remove('bg-sky-100');
                circleStep3.classList.add('bg-gray-100');
            }
            circleStep4.classList.remove('bg-sky-500');
            circleStep4.classList.add('bg-gray-100');
            circleStep4.classList.remove('text-gray-100');
            circleStep4.classList.add('text-gray-500');
        }

        if (step1 && step2 && step3 && step4) {
            step1.classList.remove('after:border-gray-100');
            step1.classList.add('after:border-sky-500');

            step2.classList.remove('after:border-gray-100');
            step2.classList.add('after:border-sky-500');

            step3.classList.remove('after:border-sky-500');
            step3.classList.add('after:border-gray-100');
        }

    }

    function showFinalizationForm() {

        if (fileForm && personalForm && academicForm && finalizationForm) {
            finalizationForm.classList.remove('hidden');
            fileForm.classList.add('hidden');
            personalForm.classList.add('hidden');
            academicForm.classList.add('hidden');

        }

        if (circleStep1 && circleStep2 && circleStep3 && circleStep4) {
            circleStep1.classList.remove('bg-sky-100');
            circleStep1.classList.add('bg-sky-500');
            circleStep1.classList.remove('text-gray-500');
            circleStep1.classList.add('text-gray-100');

            circleStep2.classList.remove('bg-sky-100');
            circleStep2.classList.add('bg-sky-500');
            circleStep2.classList.remove('text-gray-500');
            circleStep2.classList.add('text-gray-100');

            circleStep3.classList.remove('bg-sky-100');
            circleStep3.classList.add('bg-sky-500');
            circleStep3.classList.remove('text-gray-500');
            circleStep3.classList.add('text-gray-100');

            circleStep4.classList.remove('bg-gray-100');
            circleStep4.classList.add('bg-sky-500');
            circleStep4.classList.remove('text-gray-500');
            circleStep4.classList.add('text-gray-100');
        }

        if (step1 && step2 && step3 && step4) {
            step1.classList.add('after:border-gray-100');
            step1.classList.add('after:border-sky-500');

            step2.classList.add('after:border-gray-100');
            step2.classList.add('after:border-sky-500');

            step3.classList.add('after:border-gray-100');
            step3.classList.add('after:border-sky-500');
        }
    }

    function validatePersonalForm() {

        var name = document.getElementById('text_name');
        var lastName = document.getElementById('text_last_name');
        var birthDate = document.getElementById('date_birth');
        var gender = document.getElementById('gender_select');
        var country = document.getElementById('select_country');
        var province = document.getElementById('select_province');
        var number = document.getElementById('tel_number');
        var email = document.getElementById('email_email');
        const telNumber = number.value;
        const nuit = document.getElementById('nuit').value;
        const phoneRegex = /^\+258\s?(8[2-7]|83|85|86)\s?[0-9]{7}$/;
        const nuitRegex = /^[0-9]{9}$/;

        var allValid = true;


        function validateField(field, regex = null) {
            if (field.value === '' || (regex && !regex.test(field.value))) {
                field.classList.remove('border-gray-300');
                field.classList.add('border-red-500');
                allValid = false;
            } else {
                field.classList.remove('border-red-500');
                field.classList.add('border-gray-300');
            }
        }


        validateField(name);
        validateField(lastName);
        validateField(birthDate);
        validateField(gender);
        validateField(country);
        validateField(province);
        validateField(number, phoneRegex);
        validateField(document.getElementById('nuit'), nuitRegex);
        validateField(email);


        if (allValid) {
            showAcademicForm();
        }
    }


    function validateAcademicForm() {
        var levelAcademic = document.getElementById('levelAcademic');
        var select_country_Current_level = document.getElementById('select_country_Current_level');
        var select_province_current_level = document.getElementById('select_province_current_level');
        var select_institution = document.getElementById('select_institution');
        var input_institution = document.getElementById('input_institution');
        var year_of_completion = document.getElementById('year_of_completion');
        var final_grade = document.getElementById('final_grade');
        var intentedLevel = document.getElementById('intentedLevel');

        const currentYear = new Date().getFullYear();
        const minGrade = 0;
        const maxGrade = 20;

        var allValid = true;


        function validateField(field, regex = null, minValue = null, maxValue = null) {
            if (field.value === '' ||
                (regex && !regex.test(field.value)) ||
                (minValue !== null && Number(field.value) < minValue) ||
                (maxValue !== null && Number(field.value) > maxValue)) {
                field.classList.remove('border-gray-300');
                field.classList.add('border-red-500');
                allValid = false;
            } else {
                field.classList.remove('border-red-500');
                field.classList.add('border-gray-300');
            }
        }


        validateField(levelAcademic);

        validateField(select_country_Current_level);

        validateField(select_province_current_level);

        if (select_institution.value === '' && input_institution.value === '') {
            select_institution.classList.remove('border-gray-300');
            select_institution.classList.add('border-red-500');
            input_institution.classList.remove('border-gray-300');
            input_institution.classList.add('border-red-500');
            allValid = false;
        } else {
            select_institution.classList.remove('border-red-500');
            select_institution.classList.add('border-gray-300');
            input_institution.classList.remove('border-red-500');
            input_institution.classList.add('border-gray-300');
        }

        validateField(year_of_completion, null, 1900, currentYear);

        validateField(final_grade, /^[0-9]*\.?[0-9]+$/, minGrade, maxGrade);

        validateField(intentedLevel);

        if (allValid) {
            showArchiveForm();
        } else {
            console.log("Campos inválidos. Verifique os dados.");
        }
    }
</script>

<script>
    function displayFileName(input, fileNameContainerId, previewContainerId) {
        const fileInput = input;
        const fileNameContainer = document.getElementById(fileNameContainerId);
        const previewContainer = document.getElementById(previewContainerId);

        // Cria uma lista de arquivos
        let fileNames = [];

        // Adiciona os nomes dos arquivos previamente selecionados
        if (fileNameContainer.innerHTML) {
            fileNames = fileNameContainer.innerHTML.split('<br>');
        }

        // Adiciona os novos arquivos à lista

        for (let i = 0; i < fileInput.files.length; i++) {
            fileNames.push((i + 1) + '. ' + fileInput.files[i].name);
        }

        // Exibe os nomes dos arquivos (mantendo os anteriores)
        fileNameContainer.innerHTML = 'Documentos anexados:<br>' + fileNames.join('<br>');

        // Torna o contêiner visível se houver arquivos
        if (fileNames.length > 0) {
            previewContainer.classList.remove('hidden');
        } else {
            previewContainer.classList.add('hidden');
        }
    }
</script>
    @include('partials.assistente')
</body>

</html>
