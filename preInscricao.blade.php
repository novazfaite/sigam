<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIGAAM | Pre-inscricao</title>
    <link rel="shortcut icon" href="{{ asset('img/logo.png') }}" type="image/x-icon">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <lfink rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

</head>

<body class="bg-cover bg-no-repeat bg-center h-screen" style="background-image: url('img/img-1.jpg')">

    <div class="z-10 bg-slate-700/80 backdrop-blur-sm h-screen">
        <div class="z-30">
            <nav class="px-4 py-3 bg-white border-b md:border-none">
                <div class="max-w-screen-xl  mx-auto flex justify-between items-center">
                    <a href="#" class="flex space-x-4"><img src="img/logo.png" alt="logo" class="h-8 w-8">
                        <span class="font-semibold  text-xl">SIGAAM</span></a>

                    <button type="button" class="sm:hidden" data-collapse-toggle="navbar">
                        <svg class="w-6 h-6 text-gray-800" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                            width="24" height="24" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-width="2"
                                d="M5 7h14M5 12h14M5 17h14" />
                        </svg>
                    </button>

                    <ul class="hidden sm:flex sm:space-x-6 ">
                        <li><a href="#"
                                class="px-4 py-1.5 rounded text-white bg-gray-500 hover:bg-gray-600">PDF</a>
                        </li>
                        <li><a href="#"
                                class="px-4 py-1.5 rounded text-white bg-yellow-500 hover:bg-yellow-500">{{ __('Resultado') }}</a>
                        </li>
                        <li><a href="#"
                                class="px-4 py-1.5 rounded text-white bg-green-500 hover:bg-green-600">{{ 'Portal' }}</a>
                        </li>
                    </ul>
                </div>

                <div id="navbar" class="hidden">
                    <ul class="flex flex-col space-y-6 mt-6 py-2">
                        <li><a href="#"
                                class="px-4 py-1.5 rounded text-white bg-gray-500 hover:bg-gray-600">PDF</a>
                        </li>
                        <li><a href="#"
                                class="px-4 py-1.5 rounded text-white bg-yellow-400 hover:bg-yellow-500">{{ __('Resultado') }}</a>
                        </li>
                        <li><a href="#"
                                class="px-4 py-1.5 rounded text-white bg-green-500 hover:bg-green-600">{{ 'Portal' }}</a>
                        </li>
                    </ul>
                </div>
            </nav>


            <div class="max-w-screen-md mx-auto bg-white md:border md:rounded-lg md:shadow px-6 py-3 md:mt-6">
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
                                    stroke-width="2"
                                    d="M7 8v8a5 5 0 1 0 10 0V6.5a3.5 3.5 0 1 0-7 0V15a2 2 0 0 0 4 0V8" />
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

                @if (Session::has('edicao_precadastro'))
                    @php
                        $edicaoPreCadastro = Session::get('edicao_precadastro');

                    @endphp
                    <input type="text" value="{{ $edicao }}" id="precadastro_edicao" hidden>
                    <input type="text" value="{{ $nivel }}" id="precadastro_nivel" hidden>
                    <input type="text" value="{{ $ano }}" id="precadastro_ano" hidden>
                    <form action="#" method="POST" enctype="multipart/form-data">
                        @csrf
                        {{-- Informação pessoal --}}
                        <div id="personal-form-id" class="form-group-personal-info">
                            <h1 class="font-semibold text-2xl my-6">{{ __('Dados pessoais') }}</h1>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 md:gap-5">

                                <div class="col-span-1">
                                    <label for="text_name"
                                        class="block py-1 text-sm md:text-base">{{ __('Nome') }}</label>
                                    <input type="text" name="text_name" id="text_name"
                                        value="{{ old('text_name') }}"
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
                                            xmlns="http://www.w3.org/2000/svg" fill="currentColor"
                                            viewBox="0 0 20 20">
                                            <path
                                                d="M20 4a2 2 0 0 0-2-2h-2V1a1 1 0 0 0-2 0v1h-3V1a1 1 0 0 0-2 0v1H6V1a1 1 0 0 0-2 0v1H2a2 2 0 0 0-2 2v2h20V4ZM0 18a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8H0v10Zm5-8h10a1 1 0 0 1 0 2H5a1 1 0 0 1 0-2Z" />
                                        </svg>
                                    </div>
                                    <input datepicker datepicker-autohide type="text" name="date_birth"
                                        id="date_birth" value="{{ old('date_birth') }}"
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
                                        <option value="">{{ __('Selecione um país') }}</option>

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
                                    <label for="tel_number"
                                        class="block py-1 text-sm md:text-base">{{ __('Contato') }}</label>
                                    <input type="tel" name="tel_number" id="tel_number"
                                        value="{{ old('tel_number') }}"
                                        class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500"
                                        placeholder="{{ __('Contato') }}" required>
                                </div>

                                <div class="col-span-1">
                                    <label for="email_email"
                                        class="block py-1 text-sm md:text-base">{{ __('E-mail') }}</label>
                                    <input type="email" name="email_email" id="email_email"
                                        value="{{ old('email_email') }}"
                                        class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500"
                                        placeholder="{{ __('E-mail') }}" required>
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
                                        $academicLevelSelected = old('academicLevel', '');
                                    @endphp
                                    <select name="levelAcademic" id="levelAcademic"
                                        class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500">
                                        <option value="" {{ $academicLevelSelected == '' ? 'selected' : '' }}>
                                            {{ __('Selecione seu nível acadêmico') }}</option>
                                        <option value="Básico ou equivalente"
                                            {{ $academicLevelSelected == 'Básico ou equivalente' ? 'selected' : '' }}>
                                            {{ __('Básico ou equivalente') }}</option>
                                        <option value="Médio ou equivalente"
                                            {{ $academicLevelSelected == 'Médio ou equivalente' ? 'selected' : '' }}>
                                            {{ __('Médio ou equivalente') }}</option>
                                        <option value="Licenciatura"
                                            {{ $academicLevelSelected == 'Licenciatura' ? 'selected' : '' }}>
                                            {{ __('Licenciatura') }}</option>
                                        <option value="Mestrado"
                                            {{ $academicLevelSelected == 'Mestrado' ? 'selected' : '' }}>
                                            {{ __('Mestrado') }}</option>
                                    </select>
                                </div>
                                <div class="col-span-1">
                                    <label for="select_country_Current_level"
                                        class="block py-1 text-sm md:text-base">{{ __('País onde fez o nível atual') }}</label>
                                    <select name="select_country_Current_level" id="select_country_Current_level"
                                        class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500 ">
                                        <option value="">{{ __('Seleciona país') }}</option>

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

                                    </select>

                                    <input type="text" name="input_institution" id="input_institution"
                                        class="w-full rounded-lg border border-gray-300 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500"
                                        placeholder="{{ __('Digita a Intituição onde fez o nível declarado') }}"
                                        style="display: none">
                                </div>
                                <div class="col-span-1 relative">
                                    <label for="year_of_completion"
                                        class="block py-1 text-sm md:text-base">{{ __('Ano de Conclusão') }}</label>
                                    <div
                                        class="absolute inset-y-0 top-6 md:top-8 start-0 flex items-center ps-3.5 pointer-events-none text-sm md:text-base focus:ring-sky-500 focus:border-sky-500">
                                        <svg class="w-4 h-4 text-gray-500" aria-hidden="true"
                                            xmlns="http://www.w3.org/2000/svg" fill="currentColor"
                                            viewBox="0 0 20 20">
                                            <path
                                                d="M20 4a2 2 0 0 0-2-2h-2V1a1 1 0 0 0-2 0v1h-3V1a1 1 0 0 0-2 0v1H6V1a1 1 0 0 0-2 0v1H2a2 2 0 0 0-2 2v2h20V4ZM0 18a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8H0v10Zm5-8h10a1 1 0 0 1 0 2H5a1 1 0 0 1 0-2Z" />
                                        </svg>
                                    </div>
                                    <input datepicker datepicker-autohide type="text" name="year_of_completion"
                                        id="year_of_completion"
                                        class="border-gray-300 text-gray-900 rounded-lg focus:ring-sky-500 focus:border-sky-500 block py-2 w-full ps-10 p-2.5 text-sm md:text-base"
                                        placeholder="{{ __('Selecione o ano de conclusão') }}">
                                </div>
                                <div class="col-span-1">
                                    <label for="final_grade"
                                        class="block py-1 text-sm md:text-base">{{ __('Nota Final') }}</label>
                                    <input type="number" name="final_grade" id="final_grade"
                                        class="w-full rounded-lg border border-gray-300 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500"
                                        placeholder="{{ __('Digite a nota final') }}">
                                </div>
                                <div class="col-span-1">
                                    <label for="intentedLevel"
                                        class="block py-1 text-sm md:text-base">{{ __('Nível pretendido') }}</label>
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
                                <div class="col-span-1">
                                    <label for="motivation"
                                        class="block py-1 text-sm md:text-base">{{ __('Motivação') }}</label>
                                    <select name="motivation" id="motivation"
                                        class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500">
                                        <option value="">{{ __('Selecione a motivação') }}</option>
                                        <option value="Gosto pessoal">{{ __('Gosto pessoal') }}</option>
                                        <option value="Possuí experiência mínima">
                                            {{ __('Possuí experiência mínima') }}</option>
                                        <option value="Outras">{{ __('Outras') }}</option>
                                    </select>
                                </div>
                                <div class="col-span-1">
                                    <label for="financing"
                                        class="block py-1 text-sm md:text-base">{{ __('Financiador') }}</label>
                                    <select name="financing" id="financing"
                                        class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500">
                                        <option value="">{{ __('Selecione a fonte de financiamento') }}</option>
                                        <option value="Auto-Financiamento">{{ __('Auto-Financiamento') }}</option>
                                        <option value="Serviço">{{ __('Serviço') }}</option>
                                        <option value="Parentes, familiares ou amigos">
                                            {{ __('Parentes, familiares ou amigos') }}</option>

                                    </select>
                                </div>
                                <div class="col-span-1 hidden md:flex">

                                </div>
                                <div class="col-span-1">
                                    <label for="period"
                                        class="block py-1 text-sm md:text-base">{{ __('Período') }}</label>
                                    <select name="period" id="period"
                                        class="w-full rounded-lg border border-gray-300 py-2 px-4 text-sm md:text-base focus:ring-sky-500 focus:border-sky-500">
                                        <option value="">{{ __('Selecione o período') }}</option>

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




                        {{-- Anexar arquivo --}}
                        <div id="file-form-id" class="hidden">
                            <div class="flex items-center justify-center w-full">
                                <label for="dropzone-file"
                                    class="flex flex-col items-center justify-center w-full h-64 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 hover:bg-gray-100">
                                    <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                        <svg class="w-8 h-8 mb-4 text-gray-500" aria-hidden="true"
                                            xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 16">
                                            <path stroke="currentColor" stroke-linecap="round"
                                                stroke-linejoin="round" stroke-width="2"
                                                d="M13 13h3a3 3 0 0 0 0-6h-.025A5.56 5.56 0 0 0 16 6.5 5.5 5.5 0 0 0 5.207 5.021C5.137 5.017 5.071 5 5 5a4 4 0 0 0 0 8h2.167M10 15V6m0 0L8 8m2-2 2 2" />
                                        </svg>
                                        <p class="mb-2 text-sm text-gray-500"><span class="font-semibold">Clique para
                                                carregar</span> ou arraste e solte</p>
                                        <p class="text-xs text-gray-500">PDF</p>
                                    </div>
                                    <input id="dropzone-file" type="file" class="hidden"
                                        accept="application/pdf" />
                                </label>
                            </div>

                            {{-- Progress Bar --}}
                            <div id="progress-container" class="w-full bg-gray-200 rounded-full h-2.5  hidden">
                                <div id="progress-bar" class="bg-sky-600 h-2.5 rounded-full"></div>
                            </div>

                            {{-- PDF Preview --}}
                            <div id="preview-container" class="hidden">
                                <iframe id="pdf-preview" class="w-full h-64 mt-4" frameborder="0"></iframe>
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
                                <button type="submit"
                                    class="bg-sky-600 hover:bg-sky-700 text-white block w-full md:w-28 px-4 py-1.5 rounded-lg my-10 md:my-5 text-sm md:text-base">{{ __('Submeter') }}</button>
                            </div>
                        </div>

                    </form>
                @endif
            </div>
        </div>
    </div>




    <script>
        const COUNTRIES = 'https://apisiga.seranice.com/api/get_countries';
        const PROVINCES = 'https://apisiga.seranice.com/api/get_provinces';
        const INSTITUTION = 'https://apisiga.seranice.com/api/get_insticuicao';
        const CURSOS_PRETENDIDOS = 'https://apisiga.seranice.com/api/get_cursopret';
        const PERIODO = 'https://apisiga.seranice.com/api/get_periodopret';
        const EDICAO = $(precadastro_edicao).val();
        const ANO = $(precadastro_ano).val();
        const NIVEL = $(precadastro_nivel).val();

        $(document).ready(function() {
            // Secção de dados pessoais
            // Carrega países
            $.ajax({
                url: COUNTRIES,
                type: 'GET',
                success: function(response) {
                    var countries = response.usuario;
                    AllCountries = countries;
                    var countrySelect = $('#select_country');

                    countrySelect.empty();
                    countrySelect.append($('<option value="">Selecione um país</option>'));

                    $.each(countries, function(index, country) {
                        countrySelect.append($('<option value="' + country.paisStamp + '">' +
                            country.descricao + '</option>'));
                    });
                },
                error: function(error) {
                    console.error('Erro ao carregar os países:', error);
                }
            });

            var allProvinces = [];

            function fetchProvinces() {
                $.ajax({
                    url: PROVINCES,
                    type: 'GET',
                    success: function(response) {
                        allProvinces = response.usuario;
                    },
                    error: function(error) {
                        console.error('Erro ao carregar as províncias:', error);
                    }
                });
            }

            fetchProvinces();

            // Atualiza províncias de acordo com o país selecionado
            $('#select_country').change(function() {
                var paisStamp = $(this).val();
                var provinceSelect = $('#select_province');

                provinceSelect.empty();
                provinceSelect.append($('<option value="">Selecione uma província</option>'));

                if (paisStamp) {
                    var filteredProvinces = allProvinces.filter(function(province) {
                        return province.paisStamp === paisStamp;
                    });

                    $.each(filteredProvinces, function(index, province) {
                        provinceSelect.append($('<option value="' + province.provinceStamp + '">' +
                            province.descricao + '</option>'));
                    });
                } else {
                    provinceSelect.empty().append('<option value="">Selecione um país primeiro</option>');
                }
            });

            // Atualiza o nível pretendido de acordo com o nível atual selecionado

            $('#levelAcademic').change(function() {
                var selectedLevel = $(this).val();
                var select = $('#intentedLevel');
                var selectCourse = $('#desired_course');


                select.empty();


                if (selectedLevel === 'Básico ou equivalente') {
                    select.append('<option value="Técnico Médio" selected>Técnico Médio</option>');
                } else if (selectedLevel === 'Médio ou equivalente') {
                    select.append('<option value="Licenciatura" selected>Licenciatura</option>');
                } else if (selectedLevel === 'Licenciatura') {
                    select.append('<option value="Mestrado" selected>Mestrado</option>');
                } else if (selectedLevel === '') {
                    select.append(
                        '<option value="" selected>Seleciona nível acadêmico atual primeiro</option>');
                } else {
                    select.append('<option value="Doutorado" selected>Doutorado</option>');
                }

                console.log('Carregando cursos...');


                var nivel = select.val();

                // Carrega os cursos de acordo com nível acadêmico selecionado
                if (nivel !== '') {
                    $.ajax({
                        url: CURSOS_PRETENDIDOS + '/' + EDICAO + '/' + ANO +
                            '/' + nivel,
                        type: 'GET',
                        success: function(response) {
                            var courses = response.result;
                            selectCourse.empty();
                            selectCourse.append('<option value="">Selecione o curso</option>');
                            $.each(courses, function(index, course) {
                                selectCourse.append('<option value="' + course.curso +
                                    '">' + course.curso + '</option>');
                            });

                        },
                        error: function(error) {
                            console.error('Erro ao carregar os cursos:', error);
                        }
                    });
                } else {
                    selectCourse.empty();
                    selectCourse.append('<option value="">Selecione o curso</option>');
                }
            });





            // Secção de informação acadêmica
            // Carrega países
            $.ajax({
                url: COUNTRIES,
                type: 'GET',
                success: function(response) {
                    var countries = response.usuario;
                    var countrySelect = $('#select_country_Current_level');

                    countrySelect.empty();
                    countrySelect.append($('<option value="">Selecione um país</option>'));

                    $.each(countries, function(index, country) {
                        countrySelect.append($('<option value="' + country.paisStamp + '">' +
                            country.descricao + '</option>'));
                    });
                },
                error: function(error) {
                    console.error('Erro ao carregar os países:', error);
                }
            });


            // Atualiza províncias e instituições de acordo com o país selecionado
            $('#select_country_Current_level').change(function() {

                var paisStamp = $(this).val();
                var provinceSelect = $('#select_province_current_level');
                var selectInstitution = $('#select_institution');
                var inputInstitution = $('#input_institution');



                if (paisStamp == 147) {
                    inputInstitution.hide();
                    selectInstitution.show();

                } else {
                    selectInstitution.hide();
                    inputInstitution.show();
                }

                if (paisStamp) {
                    var filteredProvinces = allProvinces.filter(function(province) {
                        return province.paisStamp === paisStamp;
                    });

                    provinceSelect.empty();
                    provinceSelect.append('<option value="">Selecione uma província</option>');

                    $.each(filteredProvinces, function(index, province) {
                        provinceSelect.append($('<option value="' + province.descricao + '">' +
                            province.descricao + '</option>'));
                    });

                } else {
                    provinceSelect.empty().append('<option value="">Selecione um país primeiro</option>');
                }
            });

            $('#select_province_current_level').change(function() {
                var provinceSelect = $(this).val();
                var selectInstitution = $('#select_institution');

                if (provinceSelect) {
                    $.ajax({
                        url: INSTITUTION + '/' + provinceSelect,
                        type: 'GET',
                        success: function(response) {
                            var institutions = response
                                .result;
                            selectInstitution.empty();
                            selectInstitution.append(
                                '<option value="">Seleciona a instituição</option>');

                            $.each(institutions, function(index, institution) {
                                selectInstitution.append($('<option value="' +
                                    institution.nome + '">' +
                                    institution.nome + '</option>'));
                            });
                        },
                        error: function(error) {
                            console.error('Erro ao carregar as instituições:', error);
                        }
                    });
                } else {
                    selectInstitution.empty().append(
                        '<option value="">Seleciona uma província primeiro</option>');
                }
            });


            // Carrega períodos

            $('#desired_course').change(function() {
                var selectedCourse = $(this).val();
                var periodSelect = $('#period');

                $.ajax({
                    url: PERIODO + '/' + EDICAO + '/' + ANO + '/' + selectedCourse,
                    type: 'GET',
                    success: function(response) {
                        var periods = response.result;
                        periodSelect.empty();
                        periodSelect.append(
                        '<option value="">Selecione o período</option>');
                        $.each(periods, function(index, period) {
                            periodSelect.append($('<option value="' + period.periodo +
                                '">' + period.periodo + '</option>'));
                        });
                    },
                    error: function(error) {
                        console.error('Erro ao carregar os períodos:', error);
                    }
                });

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
            var allValid = true;

            if (name.value === '') {
                name.classList.remove('border-gray-300');
                name.classList.add('border-red-500');
                allValid = false;
            } else {
                name.classList.remove('border-red-500');
                name.classList.add('border-gray-300');
            }

            if (lastName.value === '') {
                lastName.classList.remove('border-gray-300');
                lastName.classList.add('border-red-500');
                allValid = false;
            } else {
                lastName.classList.remove('border-red-500');
                lastName.classList.add('border-gray-300');
            }

            if (birthDate.value === '') {
                birthDate.classList.remove('border-gray-300');
                birthDate.classList.add('border-red-500');
                allValid = false;
            } else {
                birthDate.classList.remove('border-red-500');
                birthDate.classList.add('border-gray-300');
            }

            if (gender.value === '') {
                gender.classList.remove('border-gray-300');
                gender.classList.add('border-red-500');
                allValid = false;
            } else {
                gender.classList.remove('border-red-500');
                gender.classList.add('border-gray-300');
            }

            if (country.value === '') {
                country.classList.remove('border-gray-300');
                country.classList.add('border-red-500');
                allValid = false;
            } else {
                country.classList.remove('border-red-500');
                country.classList.add('border-gray-300');
            }

            if (province.value === '') {
                province.classList.remove('border-gray-300');
                province.classList.add('border-red-500');
                allValid = false;
            } else {
                province.classList.remove('border-red-500');
                province.classList.add('border-gray-300');
            }

            if (number.value === '') {
                number.classList.remove('border-gray-300');
                number.classList.add('border-red-500');
                allValid = false;
            } else {
                number.classList.remove('border-red-500');
                number.classList.add('border-gray-300');
            }

            if (email.value === '') {
                email.classList.remove('border-gray-300');
                email.classList.add('border-red-500');
                allValid = false;
            } else {
                email.classList.remove('border-red-500');
                email.classList.add('border-gray-300');
            }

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
            var allValid = true;

            if (levelAcademic.value === '') {
                levelAcademic.classList.remove('border-gray-300');
                levelAcademic.classList.add('border-red-500');
                allValid = false;
            } else {
                levelAcademic.classList.remove('border-red-500');
                levelAcademic.classList.add('border-gray-300');
            }

            if (select_country_Current_level.value === '') {
                select_country_Current_level.classList.remove('border-gray-300');
                select_country_Current_level.classList.add('border-red-500');
                allValid = false;
            } else {
                select_country_Current_level.classList.remove('border-red-500');
                select_country_Current_level.classList.add('border-gray-300');
            }

            if (select_province_current_level.value === '') {
                select_province_current_level.classList.remove('border-gray-300');
                select_province_current_level.classList.add('border-red-500');
                allValid = false;
            } else {
                select_province_current_level.classList.remove('border-red-500');
                select_province_current_level.classList.add('border-gray-300');
            }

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
            if (year_of_completion.value === '') {
                year_of_completion.classList.remove('border-gray-300');
                year_of_completion.classList.add('border-red-500');
                allValid = false;
            } else {
                year_of_completion.classList.remove('border-red-500');
                year_of_completion.classList.add('border-gray-300');
            }

            if (final_grade.value === '') {
                final_grade.classList.remove('border-gray-300');
                final_grade.classList.add('border-red-500');
                allValid = false;
            } else {
                final_grade.classList.remove('border-red-500');
                final_grade.classList.add('border-gray-300');
            }

            if (intentedLevel.value === '') {
                intentedLevel.classList.remove('border-gray-300');
                intentedLevel.classList.add('border-red-500');
                allValid = false;
            } else {
                intentedLevel.classList.remove('border-red-500');
                intentedLevel.classList.add('border-gray-300');
            }
            if (desired_course.value === '') {
                desired_course.classList.remove('border-gray-300');
                desired_course.classList.add('border-red-500');
                allValid = false;
            } else {
                motivation.classList.remove('border-red-500');
                motivation.classList.add('border-gray-300');
            }
            if (motivation.value === '') {
                motivation.classList.remove('border-gray-300');
                motivation.classList.add('border-red-500');
                allValid = false;
            } else {
                motivation.classList.remove('border-red-500');
                motivation.classList.add('border-gray-300');
            }
            if (financing.value === '') {
                financing.classList.remove('border-gray-300');
                financing.classList.add('border-red-500');
                allValid = false;
            } else {
                financing.classList.remove('border-red-500');
                financing.classList.add('border-gray-300');
            }

            if (allValid) {
                showArchiveForm();
            }
        }
    </script>

    <script>
        document.getElementById('dropzone-file').addEventListener('change', function(event) {
            const file = event.target.files[0];
            const progressContainer = document.getElementById('progress-container');
            const progressBar = document.getElementById('progress-bar');
            const previewContainer = document.getElementById('preview-container');
            const previewIframe = document.getElementById('pdf-preview');
            const docPreviewContainer = document.getElementById('doc-preview-container');
            const docFileName = document.getElementById('doc-file-name');

            if (file) {
                // Mostra o progresso
                progressContainer.classList.remove('hidden');

                // Simular o progresso do upload (você pode ajustar isso ao seu backend)
                const uploadSimulation = setInterval(function() {
                    let width = parseInt(progressB ar.style.width || '0');
                    if (width >= 100) {
                        clearInterval(uploadSimulation);
                        progressContainer.classList.add('hidden');
                        progressBar.style.width = '0%';

                        // Exibir preview conforme o tipo de arquivo
                        const fileType = file.type;

                        // Se for PDF
                        if (fileType === 'application/pdf') {
                            docPreviewContainer.classList.add('hidden');
                            previewContainer.classList.remove('hidden');
                            const fileURL = URL.createObjectURL(file);
                            previewIframe.src = fileURL;
                            docFileName.textContent = `Arquivo carregado: ${file.name}`;
                        }
                    } else {
                        width += 10;
                        progressBar.style.width = width + '%';
                    }
                }, 100);
            } else {
                alert('Por favor, selecione um arquivo válido.');
            }
        });
    </script>
</body>

</html>
