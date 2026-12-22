<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{config('constants.ABREVIATURA')}} - Escrever email</title>
    <link rel="shortcut icon" href="{{ asset('img/logo.png') }}" type="image/x-icon">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

</head>

<body class="bg-cover bg-center bg-no-repeat h-screen" style="background-image: url('/img/img-1.jpg')">
    <div class="z-10 bg-slate-700/80 backdrop-blur-sm h-screen flex items-center justify-center">
        <div class="bg-white w-full h-full md:h-auto max-w-md mx-auto md:rounded-lg md:shadow-md p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-5">Escrever Email</h2>
            <form action="{{ route('enviar_msg_submit') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @php
                    if (is_array($data['data'])) {
                        //dd($data);
                        session()->flash('email_grupo', $data['data']);
                        $email = ''; // $data;
                        foreach ($data['data'] as $key => $value) {
                            if (empty($email)) {
                                $email = $value;
                            }else
                            $email .= ' , ' . $value;
                        }
                    } else {
                        $email = $data['data'];
                    }
                @endphp
                <div>
                    <input type="email" multiple id="email" name="emailRecipient" value="{{ $email }}"
                        required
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
                    <input type="email" name="emailCc" value="{{$data['emailCc']}}"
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
