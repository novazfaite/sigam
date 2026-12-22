{{-- @extends('layouts.app')

@section('content')
    <div class="container pt-2 pb-5">
        <div class="row">
            <div class="col-xl-6 col-lg-6 col-sm-12 col-12 m-auto">
                <form action="{{ route('enviar_msg_submit') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="card shadow">


                        @if (Session::has('success'))
                            <div class="alert alert-success alert-dismissible"><button type="button"
                                    class="close">&times;</button>{{ Session::get('success') }}</div>
                        @elseif(Session::has('failed'))
                            <div class="alert alert-danger alert-dismissible"><button type="button"
                                    class="close">&times;</button>{{ Session::get('failed') }}</div>
                        @endif

                        <div class="card-header">
                            <h4 class="card-title"><i class="fa fa-envelope" aria-hidden="true"></i></a> Escrever e enviar
                                email</h4>
                        </div>

                        <div class="card-body">
                            <div class="form-group form-floating">
                                <?php
                                if (is_array($data)) {
                                    session()->flash('email_grupo', $data);
                                    $email = ''; // $data;
                                    foreach ($data as $key => $value) {
                                        if ($key == 1) {
                                            $email = $value;
                                        }
                                        $email .= ' , ' . $value;
                                    }
                                } else {
                                    $email = $data;
                                }
                                
                                ?>
                                <input type="email" multiple name="emailRecipient" id="emailRecipient"
                                    class="form-control" placeholder="Destinatário" value="{{ $email }}">
                                <label for="emailRecipient">Destinatário(s)</label>

                            </div>

                            <div class="form-group form-floating">
                                <input type="email" name="emailemailReplyto" id="emailReplyto" class="form-control"
                                    placeholder="Mail CC">
                                <label for="emailReplyto">Responder a </label>
                            </div>
                            <div class="form-group form-floating">
                                <input type="email" name="emailCc" id="emailCc" class="form-control"
                                    placeholder="Mail CC">
                                <label for="emailCc">CC </label>
                            </div>

                            <div class="form-group form-floating">
                                <input type="email" name="emailBcc" id="emailBcc" class="form-control"
                                    placeholder="Mail BCC">
                                <label for="emailBcc">BCC </label>
                            </div>

                            <div class="form-group form-floating">
                                <input type="text" name="emailSubject" id="emailSubject" class="form-control"
                                    placeholder="Assunto" required>
                                <label for="emailSubject">Assunto </label>
                            </div>

                            <div class="form-group form-floating">
                                <textarea name="emailBody" id="emailBody" class="form-control" placeholder="Mensagem" required></textarea>
                                <label for="emailBody">Mensagem </label>
                            </div>
                            <div class="form-group">
                                <input type="file" name="emailAttachments[]" multiple="multiple" id="emailAttachments"
                                    class="form-control">

                                <label for="emailAttachments">Arquivo(s) </label>
                            </div>
                        </div>

                        <div class="card-footer">
                            <button type="submit" class="col-12 btn btn-success">Enviar</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection --}}
<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>config('constants.ABREVIATURA') - Escrever email</title>
    <link rel="shortcut icon" href="{{ asset('img/logo.png') }}" type="image/x-icon">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

</head>

<body class="bg-cover bg-center bg-no-repeat h-screen" style="background-image: url('/img/img-1.jpg')">
    <div class="z-10 bg-slate-700/80 backdrop-blur-sm h-screen flex items-center justify-center">
        <div class="bg-white w-full h-full md:h-auto max-w-md mx-auto md:rounded-lg md:shadow-md p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-5">Escrever Email</h2>
            <form action="{{ route('enviar_msg_submit') }}" method="POST" enctype="multipart/form-data"
                class="space-y-4">
                @csrf
                <div>
                    @php
                        if (is_array($data['data'])) {
                            session()->flash('email_grupo', $data['data']);
                            $email = ''; // $data;
                            foreach ($data['data'] as $key => $value) {
                                if ($key == 1) {
                                    $email = $value;
                                }
                                $email .= ' , ' . $value;
                            }
                        } else {
                            $email = $data['data'];
                        }
                    @endphp
                </div>
                <div>
                    <input type="email" id="email" name="emailRecipient" value="{{ $email }}" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-cyan-500 focus:border-transparent"
                        placeholder="Destinatário(s)" />
                    <div class="text-sm/6 text-red-500">
                        {{ $errors->first('email') }}
                    </div>
                </div>


                <div>
                    <input type="email" name="emailReplyto" value="{{$data['emailReplyto']}}"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-cyan-500 focus:border-transparent"
                        placeholder="Responder a " />

                </div>


                <div>
                    <input type="email" name="emailCc" value="{{ $data['emailCc'] }}" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-cyan-500 focus:border-transparent"
                        placeholder="CC " />
                </div>


                <div>
                    <input type="email" name="emailBcc"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-cyan-500 focus:border-transparent"
                        placeholder="BCC " />
                </div>


                <div>
                    <input type="text" name="emailSubject" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-cyan-500 focus:border-transparent"
                        placeholder="Assunto " />
                    <div class="text-sm/6 text-red-500">
                        {{ $errors->first('emailSubject') }}
                    </div>
                </div>


                <div>
                    <textarea name="emailBody" rows="4" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-cyan-500 focus:border-transparent"
                        placeholder="Mensagem "></textarea>
                    <div class="text-sm/6 text-red-500">
                        {{ $errors->first('emailBody') }}
                    </div>
                </div>


                <div>
                    <label for="emailAttachments" class="block text-sm font-medium text-gray-700">Anexo(s)</label>
                    <input type="file" id="emailAttachments" name="emailAttachments[]" multiple="multiple"
                        class="block w-full text-sm text-gray-900 border border-gray-300 rounded-lg cursor-pointer bg-gray-50">
                </div>


                <button type="submit"
                    class="w-full md:w-auto py-2 px-4 bg-cyan-600 text-white font-medium rounded-md hover:bg-cyan-700 focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2 transition-colors duration-200">
                    Enviar
                </button>
            </form>

        </div>
    </div>

</body>

</html>
