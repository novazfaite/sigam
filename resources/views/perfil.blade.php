@extends('layouts.app')

@section('title', '- Perfil')
@section('content')
    @php
        $valFrequencia = '';
        $valCurso = '';
        $valTurma = '';
    @endphp
    <div class="bg-cover bg-center bg-no-repeat h-60"  style=" 
    @if (config('constants.ABREVIATURA') == 'SIGAM') background-image: url('img/img-1.jpg')
        
    @elseif(config('constants.ABREVIATURA') == 'SIGATEC')
        background-image: url('/img/fundo_inatec.jpg') @endif ">
        <div class="z-10 bg-slate-700/80 backdrop-blur-md h-60 flex items-center justify-center">

        </div>
    </div>

    <div class="h-96 w-full relative">
        <div
            class="p-6 absolute -top-28 h-full w-full flex flex-col md:flex-row items-center space-y-4 md:space-x-4 md:space-y-0">
            <div class="h-auto w-full md:w-auto bg-white border rounded-md p-6">
                <div class="text-center">
                    <svg class="w-24 h-24 mx-auto  text-gray-500 dark:text-white group-hover:text-gray-900"
                        xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24">
                        <path fill-rule="evenodd"
                            d="M12 20a7.966 7.966 0 0 1-5.002-1.756v-.683c0-1.794 1.492-3.25 3.333-3.25h3.334c1.84 0 3.333 1.456 3.333 3.25v.683A7.966 7.966 0 0 1 12 20ZM2 12C2 6.477 6.477 2 12 2s10 4.477 10 10c0 5.5-4.44 9.963-9.932 10H12C6.438 21.962 2 17.5 2 12Zm10-5c-1.84 0-3.333 1.455-3.333 3.25S10.159 13.5 12 13.5c1.84 0 3.333-1.455 3.333-3.25S13.841 7 12 7Z"
                            clip-rule="evenodd" />
                    </svg>
                    <h2 class="mt-4 text-lg font-semibold">{{ session('user')['nome'] ?? 'N/A' }}</h2>
                    <p class="text-sm text-gray-500">{{ session('user')['tipoPerfil'] ?? 'N/A' }}</p>
                </div>
                @if (session('estudante'))
                    <div class="mt-6 space-y-4">
                        <!-- Data de Nascimento -->
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-600 font-medium">Data de nascimento:</span>
                            <span
                                class="text-gray-700">{{ \Carbon\Carbon::parse(session('estudante')[0]['d_nascimento'] ?? 'N/A')->format('d/m/Y') }}</span>
                        </div>

                        <!-- Gênero -->
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-600 font-medium">Gênero:</span>
                            <span class="text-gray-700">{{ session('estudante')[0]['sexo'] }}</span>
                        </div>

                        <!-- Endereço de E-mail -->
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-600 font-medium text-nowrap me-2">Endereço de e-mail:</span>
                            <span class="text-gray-700 truncate">{{ session('user')['email'] ?? 'N/A' }}</span>
                        </div>

                        <!-- Contato -->
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-600 font-medium">Contato:</span>
                            <span class="text-gray-700">{{ session('estudante')[0]['contacto'] ?? 'N/A' }}</span>
                        </div>

                        <!-- Endereço -->
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-600 font-medium text-nowrap">Endereço:</span>
                            <span class="text-gray-700 ms-2 truncate">
                                {{ (session('estudante')[0]['bairro'] ?? 'N/A') . ', ' . (session('estudante')[0]['distrito_residencia'] ?? 'N/A') . ', ' . (session('estudante')[0]['provincia_residencia'] ?? 'N/A') }}
                            </span>

                        </div>


                        <div class="">
                            <a href="{{ route('atualizar_dados_pessoais') }}"
                                class="inline-block w-full bg-cyan-500 px-3 py-1.5 rounded-md text-sm/6 text-white hover:bg-cyan-600">Editar
                                perfil <span class="inline-flex items-center justify-center text-xs">(Dados pessoais) <svg
                                        class="w-5 h-5 ms-2 " aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                        width="24" height="24" fill="none" viewBox="0 0 24 24">
                                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M10.779 17.779 4.36 19.918 6.5 13.5m4.279 4.279 8.364-8.643a3.027 3.027 0 0 0-2.14-5.165 3.03 3.03 0 0 0-2.14.886L6.5 13.5m4.279 4.279L6.499 13.5m2.14 2.14 6.213-6.504M12.75 7.04 17 11.28" />
                                    </svg>
                                </span>
                            </a>
                        </div>
                    </div>
                @elseif (session('professor'))
                    <div class="mt-6 space-y-3">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600 font-medium">Abreviatura do grau:</span>
                            <span
                                class="font-medium text-gray-700">{{ session('professor')[0]['grauabreviatura'] ?? 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600 font-medium">Grau acadêmico:</span>
                            <span
                                class="font-medium  text-gray-700">{{ session('professor')[0]['grauacademico'] ?? 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600 font-medium">Conprin:</span>
                            <span class="font-medium text-gray-700">{{ session('professor')[0]['conprin'] }}</span>
                        </div>

                    </div>
                @else
                    <div class="mt-6 space-y-3">
                @endif
            </div>
            <div class="h-auto w-full bg-white border rounded-md p-6">
                <div class="mb-4 border-b border-gray-200">
                    <ul class="flex -mb-px text-sm font-medium text-center overflow-x-auto" id="default-styled-tab"
                        data-tabs-toggle="#default-styled-tab-content"
                        data-tabs-active-classes="text-cyan-600 hover:text-cyan-600 dark:text-cyan-500 dark:hover:text-cyan-500 border-cyan-600 dark:border-cyan-500"
                        data-tabs-inactive-classes="dark:border-transparent text-gray-500 hover:text-gray-600 dark:text-gray-400 border-gray-100 hover:border-gray-300 dark:border-gray-700 dark:hover:text-gray-300"
                        role="tablist">
                        <li class="me-2" role="presentation">
                            <button class="inline-flex p-4 border-b-2 rounded-t-lg text-nowrap" id="academic-info-tab"
                                data-tabs-target="#styled-academic-info" type="button" role="tab"
                                aria-controls="academic-info" aria-selected="false">Informações Acadêmicas</button>
                        </li>
                        <li class="me-2" role="presentation">
                            <button
                                class="inline-flex p-4 border-b-2 rounded-t-lg text-nowrap hover:text-gray-600 hover:border-gray-300 dark:hover:text-gray-300"
                                id="preference-activity-tab" data-tabs-target="#styled-preference-activity" type="button"
                                role="tab" aria-controls="preference-activity" aria-selected="false">Preferências e
                                Atividades</button>
                        </li>
                        <li class="me-2" role="presentation">
                            <button
                                class="inline-flex p-4 border-b-2 rounded-t-lg text-nowrap hover:text-gray-600 hover:border-gray-300 dark:hover:text-gray-300"
                                id="button-action-tab" data-tabs-target="#styled-button-action" type="button"
                                role="tab" aria-controls="button-action" aria-selected="false">Botões de
                                Ação</button>
                        </li>
                    </ul>
                </div>
                <div id="default-styled-tab-content">
                    @if (session('estudante'))
                        <div class="hidden p-4 rounded-lg" id="styled-academic-info" role="tabpanel"
                            aria-labelledby="academic-info-tab">
                            <div class="mt-6 space-y-3 ">

                                <!-- Ano acadêmico -->
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600 font-medium">Ano acadêmico:</span>
                                    <span
                                        class="text-gray-700 ms-2 truncate">{{ Str::title(session('estudante')[0]['anoacademico'] ?? 'N/A') }}</span>
                                </div>
                                <!-- Curso -->
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600 font-medium">Curso:</span>
                                    <span
                                        class="text-gray-700 ms-2 truncate">{{ Str::title(session('estudante')[0]['curso'] ?? 'N/A') }}</span>
                                </div>

                                <!-- Matrícula ou número de aluno -->
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600 font-medium">Número de aluno:</span>
                                    <span
                                        class="text-gray-700">{{ session('estudante')[0]['numero_estudante'] ?? 'N/A' }}</span>
                                </div>

                                <!-- Turma -->
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600 font-medium">Turma:</span>
                                    <span
                                        class="text-gray-700 ms-2 truncate">{{ Str::title(session('estudante')[0]['turma']) ?? 'N/A' }}</span>
                                </div>


                                <!-- Edição -->
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600 font-medium">Edição:</span>
                                    <span class="text-gray-700">{{ session('estudante')[0]['edicaoret'] ?? 'N/A' }}</span>
                                </div>

                                <!-- Ano de frequência  -->
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600 font-medium">Ano de frequência:</span>
                                    <span
                                        class="text-gray-700">{{ session('estudante')[0]['AnoFrequencia'] ?? 'N/A' }}</span>
                                </div>

                                <!-- Frequência -->
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600 font-medium">Frequência:</span>
                                    <span
                                        class="text-gray-700">{{ session('estudante')[0]['frequencia'] ?? 'N/A' }}</span>
                                </div>

                                <!-- Código da turma -->
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600 font-medium">Código da turma:</span>
                                    <span
                                        class="text-gray-700">{{ session('estudante')[0]['tur_codigo'] ?? 'N/A' }}</span>
                                </div>

                            </div>
                        </div>
                    @endif

                    <div class="hidden p-4 rounded-lg" id="styled-preference-activity" role="tabpanel"
                        aria-labelledby="preference-activity-tab">
                        <div class="flex items-center justify-center p-4 bg-white min-h-64 w-full">
                            <p class="text-gray-600 text-base md:text-lg font-medium">Informação indisponível!</p>

                        </div>
                    </div>
                    <div class="hidden p-4 rounded-lg space-y-4" id="styled-button-action" role="tabpanel"
                        aria-labelledby="button-action-tab">
                        <div>
                            <label for="curso" class="block text-sm text-gray-700 font-medium mb-1">Curso</label>
                            <select id="id_curso"
                                class="w-full md:w-auto px-3 py-1.5 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500">
                                <option value="">
                                    Seleciona o curso
                                </option>
                                @foreach (session('estudante') as $curso)
                                    <option value="{{ $curso['curso'] }}"
                                        {{ $valCurso == $curso['curso'] ? 'selected' : '' }}>
                                        {{ $curso['curso'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="frequencia"
                                class="block text-sm text-gray-700 font-medium mb-1">Frequência</label>
                            <select id="id_frequencia"
                                class="w-full md:w-auto px-3 py-1.5 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500">
                                <option value="">
                                    {{ $anoo = session()->has('aano') ? session('aano') : 'Seleciona a frequência' }}
                                </option>
                                @foreach (session('estudante') as $frequencia)
                                    <option value="{{ $frequencia['frequencia'] }}"
                                        {{ $valFrequencia == $frequencia['frequencia'] ? 'selected' : '' }}>
                                        {{ $frequencia['frequencia'] }} ano</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="turma" class="block text-sm text-gray-700 font-medium mb-1">Turma</label>
                            <select id="id_turma"
                                class="w-full md:w-auto px-3 py-1.5 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500">
                                <option value="">
                                    Seleciona a turma
                                </option>
                                @foreach (session('estudante') as $turma)
                                    <option value="{{ $turma['turma'] }}"
                                        {{ $valTurma == $turma['turma'] ? 'selected' : '' }}>
                                        {{ $turma['turma'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <script>
        $(document).ready(function() {
            $('#id_frequencia').change(function() {

                let frequencia = jQuery(this).val();
                jQuery.ajax({
                    type: 'post',
                    url: "{{ route('atualiza_frequencia') }}",
                    data: 'aano=' + frequencia + '&_token={{ csrf_token() }}',
                    success: function(data) {
                        location.reload();
                    }
                })
            });
        });
    </script>

@endsection
