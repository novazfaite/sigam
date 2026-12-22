<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('constants.ABREVIATURA') }} @yield('title')</title>
     @if (config('constants.ABREVIATURA') == 'SIGAM')
    <link rel="shortcut icon" href="{{ asset('img/logo.png') }}" type="image/x-icon">
@elseif(config('constants.ABREVIATURA') == 'SIGATEC')
    <link rel="shortcut icon" href="{{ asset('img/logo_inatec.png') }}" type="image/x-icon">
    @elseif(config('constants.ABREVIATURA') == 'SIGAU')
    <link rel="shortcut icon" href="{{ asset('img/logo_umbeluzy.png') }}" type="image/x-icon">
@endif
    <link href="https://cdn.jsdelivr.net/npm/flowbite@2.5.1/dist/flowbite.min.css" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js'></script>
    <link rel='stylesheet'
        href='https://cdn-uicons.flaticon.com/2.5.1/uicons-solid-rounded/css/uicons-solid-rounded.css'>
    <link rel='stylesheet'
        href='https://cdn-uicons.flaticon.com/2.5.1/uicons-solid-straight/css/uicons-solid-straight.css'>
    <link rel='stylesheet'
        href='https://cdn-uicons.flaticon.com/2.5.1/uicons-solid-rounded/css/uicons-solid-rounded.css'>
    <lfink rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.6.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.6.0/uicons-thin-rounded/css/uicons-thin-rounded.css'>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.css" />
    <script src="https://cdn.jsdelivr.net/npm/simple-datatables@9.0.3"></script>
  

</head>


 <body>

    <!-- Preloader -->
    <div id="preloader" class="fixed inset-0 bg-gray-100 flex items-center justify-center z-50">
        <div class="animate-spin rounded-full h-16 w-16 border-t-2 border-sky-500"></div>
    </div>


    <div class="h-full ">

        <!-- Barra de Navegação -->
        <nav
            class="bg-white border-b border-gray-200 dark:bg-gray-800 dark:border-gray-700 px-4 py-2.5 fixed left-0 top-0 right-0 z-50">
            <div class="flex items-center justify-between">

                <!-- Botão de Alternar Navegação Lateral -->
                <div class="flex items-center">
                    <button data-drawer-target="navegacao-lateral" data-drawer-toggle="navegacao-lateral"
                        aria-controls="navegacao-lateral"
                        class="p-2 mr-2 text-gray-600 rounded-lg md:hidden hover:text-gray-900 hover:bg-gray-100 focus:ring-2 focus:ring-gray-100">
                        <svg class="w-6 h-6 text-gray-800 dark:text-white" xmlns="http://www.w3.org/2000/svg"
                            fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-width="2"
                                d="M5 7h14M5 12h14M5 17h10" />
                        </svg>
                        <span class="sr-only">{{ __('Alternar barra de navegação') }}</span>
                    </button>
                    <a href="#" class="flex items-center">
                        <img src=" @if(config('constants.ABREVIATURA') == 'SIGAM')
                            {{ asset('img/logo.png') }}
                        @elseif(config('constants.ABREVIATURA') == 'SIGATEC')
                            {{ asset('img/logo_inatec.png') }} 
                            @elseif(config('constants.ABREVIATURA') == 'SIGAU') 
                            {{ asset('img/logo_umbeluzy.png') }}
                            @endif "
                            alt="Logo da instituição" class="h-8 w-8">

                            {{-- @if (config('constants.ABREVIATURA') == 'SIGAM')
                            <img src="img/logo.png" alt="logo" class="h-8 w-8">
                                @elseif(config('constants.ABREVIATURA') == 'SIGATEC')
                                <img src="img/logo_inatec.png" alt="logo" class="h-8 w-8">
                                @elseif(config('constants.ABREVIATURA') == 'SIGAU')
                                <img src="img/logo_umbeluzy.png" alt="logo" class="h-8 w-8">
                                @endif --}}
                        <span
                            class="ml-2 text-2xl font-semibold whitespace-nowrap">{{ config('constants.ABREVIATURA') }}</span>
                    </a>
                </div>


                <div class="flex items-center">
                    <!-- Botão de Notificação -->
                    <button class="p-2 group hover:bg-gray-100 rounded-lg">
                        <svg class="w-6 h-6 text-gray-500 dark:text-white group-hover:text-gray-900"
                            xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24">
                            <path
                                d="M17.133 12.632v-1.8a5.406 5.406 0 0 0-4.154-5.262.955.955 0 0 0 .021-.106V3.1a1 1 0 0 0-2 0v2.364a.955.955 0 0 0 .021.106 5.406 5.406 0 0 0-4.154 5.262v1.8C6.867 15.018 5 15.614 5 16.807 5 17.4 5 18 5.538 18h12.924C19 18 19 17.4 19 16.807c0-1.193-1.867-1.789-1.867-4.175ZM8.823 19a3.453 3.453 0 0 0 6.354 0H8.823Z" />
                        </svg>
                    </button>

                    <!-- Botão de Idiomas -->
                    <button data-dropdown-toggle="listasuspensaIdiomas" class="p-2 hover:bg-gray-100 rounded-lg group"
                        aria-expanded="false">
                        <span class="inline-flex items-center">{{ strtoupper($locale) }} <svg
                                class="w-4 h-4 ml-2  text-gray-800 dark:text-white" aria-hidden="true"
                                xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none"
                                viewBox="0 0 24 24">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" d="m19 9-7 7-7-7" />
                            </svg>
                        </span>
                    </button>

                    <!-- Dropdown de Idiomas -->
                    <div id="listasuspensaIdiomas" class="hidden z-50 py-2 bg-white w-32 text-gray-600 shadow rounded">
                        <ul><a href="{{ route('lang.switch', 'pt') }}"
                                class="block text-sm py-1.5 px-4 hover:bg-gray-100 hover:text-gray-900">{{ __('Português') }}</a>
                        </ul>
                        <ul><a href="{{ route('lang.switch', 'en') }}"
                                class="block text-sm py-1.5 px-4 hover:bg-gray-100 hover:text-gray-900">{{ __('Inglês') }}</a>
                        </ul>
                        <ul><a href="{{ route('lang.switch', 'es') }}"
                                class="block text-sm py-1.5 px-4 hover:bg-gray-100 hover:text-gray-900">{{ __('Espanhol') }}</a>
                        </ul>
                        <ul><a href="{{ route('lang.switch', 'fr') }}"
                                class="block text-sm py-1.5 px-4 hover:bg-gray-100 hover:text-gray-900">{{ __('Francês') }}</a>
                        </ul>
                    </div>

                    <!-- Botão de Usuário -->
                    <button data-dropdown-toggle="menuUsuarioDropdown" class="rounded-full p-1 hover:bg-gray-100 group"
                        aria-expanded="false">
                        <svg class="w-6 h-6 text-gray-500 dark:text-white group-hover:text-gray-900"
                            xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24">
                            <path fill-rule="evenodd"
                                d="M12 20a7.966 7.966 0 0 1-5.002-1.756v-.683c0-1.794 1.492-3.25 3.333-3.25h3.334c1.84 0 3.333 1.456 3.333 3.25v.683A7.966 7.966 0 0 1 12 20ZM2 12C2 6.477 6.477 2 12 2s10 4.477 10 10c0 5.5-4.44 9.963-9.932 10H12C6.438 21.962 2 17.5 2 12Zm10-5c-1.84 0-3.333 1.455-3.333 3.25S10.159 13.5 12 13.5c1.84 0 3.333-1.455 3.333-3.25S13.841 7 12 7Z"
                                clip-rule="evenodd" />
                        </svg>
                        <span class="sr-only">{{ __('Abrir menu de usuário') }}</span>
                    </button>

                    <!-- Dropdown de Usuário -->
                    <div id="menuUsuarioDropdown"
                        class="hidden z-40 my-4 bg-white py-2 divide-y divide-gray-200 text-base w-56 rounded shadow">
                        <div class="py-3 px-4">
                            @if (session('user'))
                                <span class="block text-sm text-gray-900 font-semibold">
                                    {{ session('user')['nome'] }}
                                </span>
                                <span class="block text-sm text-gray-500 truncate">
                                    {{ session('user')['email'] }}
                                </span>
                            @endif

                        </div>

                        <ul class="py-1 text-gray-500">
                            @if (session('user'))
                                <li class="{{ session('user')['Admin'] == 1 ? '' : 'hidden' }}">
                                    <a href="{{ route('loginAs') }}"
                                        class="block text-sm py-1.5 px-4 hover:bg-gray-100 hover:text-gray-900">{{ __('Entrar como') }}</a>
                                </li>
                            @endif
                            <li><a href="{{ route('perfil') }}"
                                    class="block text-sm py-1.5 px-4 hover:bg-gray-100 hover:text-gray-900">{{ __('Perfil') }}</a>
                            </li>
                            <li><a href="{{ route('alterar_senha') }}"
                                    class="block text-sm py-1.5 px-4 hover:bg-gray-100 hover:text-gray-900">{{ __('Alterar senha') }}</a>
                            </li>
                            <li><a href="#"
                                    class="block text-sm py-1.5 px-4 hover:bg-gray-100 hover:text-gray-900">{{ __('Configurações') }}</a>
                            </li>
                        </ul>
                        <ul class="py-1 text-gray-500">
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit"
                                    class="block w-full text-sm text-start py-1.5 px-4 hover:bg-gray-100 hover:text-gray-900">{{ __('Sair') }}</button>

                            </form>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Barra Lateral -->
        <aside id="navegacao-lateral"
            class="fixed top-0 left-0 z-40 w-64  md:w-20 h-full bg-white pt-14 transition-transform -translate-x-full border-r border-gray-200 md:translate-x-0 duration-300">
            <div class="overflow-y-auto py-5 px-3 h-full">
                <ul id="menu-items" class="space-y-2">
                    <li class="group"><a href="{{ route('home') }}" data-tooltip-target="tooltip-home"
                            data-tooltip-placement="right"
                            class="flex items-center md:justify-center justify-start p-2 py-1.5 text-sm md:text-base font-medium text-gray-600 {{ Request::routeIs('home') ? 'text-gray-900 bg-gray-100' : 'text-gray-600' }}  dark:text-white rounded-lg group-hover:text-gray-900 hover:bg-gray-100">
                            <svg class="w-6 h-6 mr-2 text-gray-600 dark:text-white group-hover:text-gray-900"
                                xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24">
                                <path fill-rule="evenodd"
                                    d="M11.293 3.293a1 1 0 0 1 1.414 0l6 6 2 2a1 1 0 0 1-1.414 1.414L19 12.414V19a2 2 0 0 1-2 2h-3a1 1 0 0 1-1-1v-3h-2v3a1 1 0 0 1-1 1H7a2 2 0 0 1-2-2v-6.586l-.293.293a1 1 0 0 1-1.414-1.414l2-2 6-6Z"
                                    clip-rule="evenodd" />
                            </svg>
                            <span class="menu-text md:hidden">{{ __('Home') }}</span></a>
                        <div id="tooltip-home" role="tooltip"
                            class=" absolute z-10 invisible hidden md:inline-block px-3 py-2 text-sm font-medium text-white bg-gray-900 rounded-lg shadow-sm opacity-0 tooltip dark:bg-gray-700">
                            {{ __('Home') }}
                            <div class="tooltip-arrow" data-popper-arrow></div>
                        </div>
                    </li>
                    @if(config('constants.ABREVIATURA') == 'SIGAM')
                        <li class="group {{ session()->has('estudante') === false ? 'hidden' : '' }}"><a
                                href="https://e-poslaboral.am.ac.mz/" data-tooltip-target="tooltip-posLaboral"
                                data-tooltip-placement="right"
                                class="flex items-center md:justify-center justify-start p-2 py-1.5 text-sm md:text-base font-medium text-gray-600 dark:text-white rounded-lg group-hover:text-gray-900 hover:bg-gray-100">
                                <i class="fi fi-sr-school text-xl mr-2 mt-1"></i> <span
                                    class="menu-text md:hidden">{{ __('Pós-laboral') }}</span></a>
                            <div id="tooltip-posLaboral" role="tooltip"
                                class=" absolute z-10 invisible hidden md:inline-block px-3 py-2 text-sm font-medium text-white bg-gray-900 rounded-lg shadow-sm opacity-0 tooltip dark:bg-gray-700">
                                <span class="text-nowrap">{{ __('Pós-laboral') }}</span>
                                <div class="tooltip-arrow" data-popper-arrow></div>
                            </div>
                        </li>
                    @endif
                    <li class="group {{ session()->has('estudante') === false ? 'hidden' : '' }}">
                        <a href="{{ route('bolsa') }}" data-tooltip-target="tooltip-bolsa"
                            data-tooltip-placement="right"
                            class="flex items-center md:justify-center justify-start p-2 py-1.5 text-sm md:text-base font-medium rounded-lg group-hover:text-gray-900 dark:text-white hover:bg-gray-100 {{ Request::routeIs('bolsa') ? 'text-gray-900 bg-gray-100' : 'text-gray-600' }}">
                            <i class="fi fi-ss-budget-alt text-xl mr-2 mt-1"></i><span class="menu-text md:hidden">
                                {{ __('Minha Bolsa') }}</span>
                        </a>
                        <div id="tooltip-bolsa" role="tooltip"
                            class=" absolute z-10 invisible hidden md:inline-block px-3 py-2 text-sm font-medium text-white bg-gray-900 rounded-lg shadow-sm opacity-0 tooltip dark:bg-gray-700">
                            <span class="text-nowrap">{{ __('Minha Bolsa') }}</span>
                            <div class="tooltip-arrow" data-popper-arrow></div>
                        </div>
                    </li>
                    <li class="group {{ session()->has('estudante') === false ? 'hidden' : '' }}"><a
                            href="{{ route('financa') }}" data-tooltip-target="tooltip-financa"
                            data-tooltip-placement="right"
                            class="flex items-center md:justify-center justify-start p-2 py-1.5 text-sm md:text-base font-medium rounded-lg group-hover:text-gray-900 dark:text-white hover:bg-gray-100 {{ Request::routeIs('financa') ? 'text-gray-900 bg-gray-100' : 'text-gray-600' }}">
                            <i class="fi fi-ss-coins text-xl mr-2 mt-1"></i> <span
                                class="menu-text md:hidden">{{ __('Situação Financeira') }}</span></a>
                        <div id="tooltip-financa" role="tooltip"
                            class=" absolute z-10 invisible hidden md:inline-block px-3 py-2 text-sm font-medium text-white bg-gray-900 rounded-lg shadow-sm opacity-0 tooltip dark:bg-gray-700">
                            <span class="text-nowrap">{{ __('Situação Financeira') }}</span>
                            <div class="tooltip-arrow" data-popper-arrow></div>
                        </div>
                    </li>

                    <li class="group {{ session()->has('estudante') === false ? 'hidden' : '' }}"><a
                            href="{{ route('nota_frequencia') }}" data-tooltip-target="tooltip-frequencia"
                            data-tooltip-placement="right"
                            class="flex items-center md:justify-center justify-start p-2 py-1.5 text-sm md:text-base font-medium rounded-lg group-hover:text-gray-900 dark:text-white hover:bg-gray-100 {{ Request::routeIs('nota_frequencia') ? 'text-gray-900 bg-gray-100' : 'text-gray-600' }}">
                            <i class="fi fi-br-arrow-trend-up text-xl mr-2 mt-1"></i> <span
                                class="menu-text md:hidden">{{ __('Nota Frequência') }}</span></a>
                        <div id="tooltip-frequencia" role="tooltip"
                            class=" absolute z-10 invisible hidden md:inline-block px-3 py-2 text-sm font-medium text-white bg-gray-900 rounded-lg shadow-sm opacity-0 tooltip dark:bg-gray-700">
                            <span class="text-nowrap">{{ __('Nota Frequência') }}</span>
                            <div class="tooltip-arrow" data-popper-arrow></div>
                        </div>
                    </li>
                    <li class="group {{ session()->has('estudante') === false ? 'hidden' : '' }}"><a
                            href="{{ route('nota_exame') }}" data-tooltip-target="tooltip-exame"
                            data-tooltip-placement="right"
                            class="flex items-center md:justify-center justify-start p-2 py-1.5 text-sm md:text-base font-medium rounded-lg group-hover:text-gray-900 dark:text-white hover:bg-gray-100 {{ Request::routeIs('nota_exame') ? 'text-gray-900 bg-gray-100' : 'text-gray-600' }}">
                            <i class="fi fi-sr-mobile text-xl mr-2 mt-1"></i> <span
                                class="menu-text md:hidden">{{ __('Nota Exame') }}</span></a>
                        <div id="tooltip-exame" role="tooltip"
                            class=" absolute z-10 invisible hidden md:inline-block px-3 py-2 text-sm font-medium text-white bg-gray-900 rounded-lg shadow-sm opacity-0 tooltip dark:bg-gray-700">
                            <span class="text-nowrap">{{ __('Nota Exame') }}</span>
                            <div class="tooltip-arrow" data-popper-arrow></div>
                        </div>
                    </li>
                    <li class="group {{ session()->has('estudante') === false ? 'hidden' : '' }}"><a
                            href="{{ route('pedidos') }}" data-tooltip-target="tooltip-pedido"
                            data-tooltip-placement="right"
                            class="flex items-center md:justify-center justify-start p-2 py-1.5 text-sm md:text-base font-medium rounded-lg group-hover:text-gray-900 dark:text-white hover:bg-gray-100 {{ Request::routeIs('pedidos') ? 'text-gray-900 bg-gray-100' : 'text-gray-600' }}">
                            <i class="fi fi-ss-hourglass-start text-xl mr-2 mt-1 transform rotate-180"></i> <span
                                class="menu-text md:hidden">{{ __('Pedidos') }}</span></a>
                        <div id="tooltip-pedido" role="tooltip"
                            class=" absolute z-10 invisible hidden md:inline-block px-3 py-2 text-sm font-medium text-white bg-gray-900 rounded-lg shadow-sm opacity-0 tooltip dark:bg-gray-700">
                            <span class="text-nowrap">{{ __('Pedidos') }}</span>
                            <div class="tooltip-arrow" data-popper-arrow></div>
                        </div>
                    </li>
                    <li class="group {{ session()->has('estudante') === false ? 'hidden' : '' }}"><a
                            href="{{ route('respostas') }}" data-tooltip-target="tooltip-resposta"
                            data-tooltip-placement="right"
                            class="flex items-center md:justify-center justify-start p-2 py-1.5 text-sm md:text-base font-medium rounded-lg group-hover:text-gray-900 dark:text-white hover:bg-gray-100 {{ Request::routeIs('respostas') ? 'text-gray-900 bg-gray-100' : 'text-gray-600' }}">
                            <i class="fi fi-ss-hourglass-start text-xl mr-2 mt-1"></i> <span
                                class="menu-text md:hidden">{{ __('Respostas') }}</span></a>
                        <div id="tooltip-resposta" role="tooltip"
                            class=" absolute z-10 invisible hidden md:inline-block px-3 py-2 text-sm font-medium text-white bg-gray-900 rounded-lg shadow-sm opacity-0 tooltip dark:bg-gray-700">
                            <span class="text-nowrap">{{ __('Respostas') }}</span>
                            <div class="tooltip-arrow" data-popper-arrow></div>
                        </div>
                    </li>
                    <li class="group {{ session()->has('estudante') === false ? 'hidden' : '' }}"><a
                            href="{{ route('turma') }}" data-tooltip-target="tooltip-turma"
                            data-tooltip-placement="right"
                            class="flex items-center md:justify-center justify-start p-2 py-1.5 text-sm md:text-base font-medium rounded-lg group-hover:text-gray-900 dark:text-white hover:bg-gray-100 {{ Request::routeIs('turma') ? 'text-gray-900 bg-gray-100' : 'text-gray-600' }}">
                            <i class="fi fi-sr-presentation text-xl mr-2 mt-1"></i> <span
                                class="menu-text md:hidden">{{ __('Minha Turma') }}</span></a>
                        <div id="tooltip-turma" role="tooltip"
                            class=" absolute z-10 invisible hidden md:inline-block px-3 py-2 text-sm font-medium text-white bg-gray-900 rounded-lg shadow-sm opacity-0 tooltip dark:bg-gray-700">
                            <span class="text-nowrap">{{ __('Minha Turma') }}</span>
                            <div class="tooltip-arrow" data-popper-arrow></div>
                        </div>
                    </li>
                    <li class="group" {{ session()->has('professor') === false ? 'hidden' : '' }}><a
                            href="{{ route('disciplina_a_licionar') }}"
                            data-tooltip-target="tooltip-disciplinaLecionar" data-tooltip-placement="right"
                            class="flex items-center md:justify-center justify-start p-2 py-1.5 text-sm md:text-base font-medium rounded-lg group-hover:text-gray-900 dark:text-white hover:bg-gray-100 {{ Request::routeIs('disciplina_a_licionar') ? 'text-gray-900 bg-gray-100' : 'text-gray-600' }}">
                            <i class="fi fi-ss-book-open-cover text-xl mr-2 mt-1"></i>
                            <span class="menu-text md:hidden"> {{ __('Disciplina a lecionar') }}</span></a>
                        <div id="tooltip-disciplinaLecionar" role="tooltip"
                            class=" absolute z-10 invisible hidden md:inline-block px-3 py-2 text-sm font-medium text-white bg-gray-900 rounded-lg shadow-sm opacity-0 tooltip dark:bg-gray-700">
                            <span class="text-nowrap">{{ __('Disciplina a lecionar') }}</span>
                            <div class="tooltip-arrow" data-popper-arrow></div>
                        </div>
                    </li>
                    <li class="group {{ session()->has('estudante') === false ? 'hidden' : '' }}"><a
                            href="{{ route('disciplinaVsCurso') }}" data-tooltip-target="tooltip-disciplinaVsCurso"
                            data-tooltip-placement="right"
                            class="flex items-center md:justify-center justify-start p-2 py-1.5 text-sm md:text-base font-medium rounded-lg group-hover:text-gray-900 dark:text-white hover:bg-gray-100 {{ Request::routeIs('disciplinaVsCurso') ? 'text-gray-900 bg-gray-100' : 'text-gray-600' }}">
                            <i class="fi fi-sr-e-learning text-xl mr-2 mt-1"></i>
                            <span class="menu-text md:hidden"> {{ __('Disciplina vs Curso') }}</span></a>
                        <div id="tooltip-disciplinaVsCurso" role="tooltip"
                            class=" absolute z-10 invisible hidden md:inline-block px-3 py-2 text-sm font-medium text-white bg-gray-900 rounded-lg shadow-sm opacity-0 tooltip dark:bg-gray-700">
                            <span class="text-nowrap">{{ __('Disciplina vs Curso') }}</span>
                            <div class="tooltip-arrow" data-popper-arrow></div>
                        </div>
                    </li>
                </ul>
            </div>
        </aside>

        <!-- Conteúdo Principal -->
        <main id="conteudo-principal" class=" md:ml-20 h-auto pt-16 transition-all duration-300">
            @yield('content')
        </main>
    </div>

    {{-- Modal Convidar Amigo --}}
    @php
        $email = session('user.email');
    if ($email) {
        $email = \App\Classes\Tools::aesEncriptar($email);
    }

   $inviteUrl = url("/convite/{$email}");
    $inviteUrlEncoded = urlencode($inviteUrl);
    $inviteText = urlencode('Olá! Estou a estudar numa excelente instituição e quero convidá-lo a inscrever-se também. Use o meu link de convite: ');
    @endphp
    <div id="inviteModal" tabindex="-1" aria-hidden="true" class="hidden overflow-y-auto overflow-x-hidden fixed inset-0 z-50 justify-center items-center md:p-4">
        <div class="relative w-full h-full md:h-auto md:max-w-md md:mx-auto">
            {{-- Modal content --}}
            <div class="relative bg-white h-full md:h-auto md:rounded-lg shadow dark:bg-gray-700 overflow-y-auto">
                {{-- Modal header --}}
                <div class="flex items-center justify-between p-4 md:p-5 border-b rounded-t dark:border-gray-600">
                    <h3 class="text-xl font-semibold text-gray-900 dark:text-white">
                        {{ __('Convidar Amigo para Inscrição') }}
                    </h3>
                    <button type="button" class="end-2.5 text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm w-8 h-8 ms-auto inline-flex justify-center items-center dark:hover:bg-gray-600 dark:hover:text-white" data-modal-hide="inviteModal">
                        <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                        </svg>
                        <span class="sr-only">{{ __('Fechar modal') }}</span>
                    </button>
                </div>
                {{-- Modal body --}}
                <div class="p-4 space-y-3">
                    {{-- Mensagem motivacional --}}
                    <div class="p-3 text-sm text-cyan-800 rounded-lg bg-cyan-50 dark:bg-gray-800 dark:text-cyan-400" role="alert">
                        <span class="font-medium">{{ __('Ganhe bónus!') }}</span> {{ __('Convide amigos e receba bónus quando eles concluírem a inscrição.') }}
                    </div>

                    {{-- QR Code --}}
                    <div class="text-center">
                        <p class="mb-2 text-sm font-medium text-gray-900 dark:text-white">{{ __('QR Code para Pré-Inscrição') }}</p>
                        <div class="inline-block p-2 bg-white border border-gray-200 rounded-lg dark:bg-gray-600 dark:border-gray-500">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data={{ $inviteUrlEncoded }}"
                                alt="{{ __('QR Code de Convite') }}"
                                class="w-28 h-28 mx-auto" />
                        </div>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Escanear para pré-inscrição') }}</p>
                    </div>

                    {{-- Link de Convite --}}
                    <div>
                        <label for="invite-link-input" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">{{ __('Link de Pré-Inscrição') }}</label>
                        <div class="flex">
                            <input type="text" id="invite-link-input" readonly value="{{ $inviteUrl }}" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-s-lg focus:ring-cyan-500 focus:border-cyan-500 block w-full p-2.5 dark:bg-gray-600 dark:border-gray-500 dark:placeholder-gray-400 dark:text-white">
                            <button type="button" onclick="copyInviteLink()" id="copy-invite-btn" class="inline-flex items-center px-4 py-2.5 text-sm font-medium text-white bg-cyan-700 rounded-e-lg border border-cyan-700 hover:bg-cyan-800 focus:ring-4 focus:outline-none focus:ring-cyan-300 dark:bg-cyan-600 dark:hover:bg-cyan-700 dark:focus:ring-cyan-800">
                                <svg id="copy-icon" class="w-4 h-4 me-2" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 18 20">
                                    <path d="M16 1h-3.278A1.992 1.992 0 0 0 11 0H7a1.993 1.993 0 0 0-1.722 1H2a2 2 0 0 0-2 2v15a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V3a2 2 0 0 0-2-2Zm-3 14H5a1 1 0 0 1 0-2h8a1 1 0 0 1 0 2Zm0-4H5a1 1 0 0 1 0-2h8a1 1 0 1 1 0 2Zm0-5H5a1 1 0 0 1 0-2h2V2h4v2h2a1 1 0 1 1 0 2Z" />
                                </svg>
                                <span id="copy-text">{{ __('Copiar') }}</span>
                            </button>
                        </div>
                    </div>

                    {{-- Partilhar nas Redes Sociais --}}
                    <div>
                        <p class="mb-3 text-sm font-medium text-gray-900 dark:text-white">{{ __('Partilhar nas Redes Sociais') }}</p>
                        <div class="flex flex-wrap gap-3">
                            {{-- WhatsApp --}}
                            <a href="https://wa.me/?text={{ $inviteText }}{{ $inviteUrlEncoded }}" target="_blank" class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 focus:ring-4 focus:outline-none focus:ring-green-300">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z" />
                                </svg>
                            </a>
                            {{-- Facebook --}}
                            <a href="https://www.facebook.com/sharer/sharer.php?u={{ $inviteUrlEncoded }}" target="_blank" class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:ring-4 focus:outline-none focus:ring-blue-300">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
                                </svg>
                            </a>
                            {{-- Instagram (copia link e abre Instagram) --}}
                            <button type="button" onclick="copyAndOpenInstagram('{{ $inviteUrl }}')" class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-gradient-to-r from-purple-500 via-pink-500 to-orange-500 rounded-lg hover:from-purple-600 hover:via-pink-600 hover:to-orange-600 focus:ring-4 focus:outline-none focus:ring-pink-300">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z" />
                                </svg>
                            </button>
                            {{-- Twitter/X --}}
                            <a href="https://twitter.com/intent/tweet?text={{ $inviteText }}{{ $inviteUrlEncoded }}" target="_blank" class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-gray-800 rounded-lg hover:bg-gray-900 focus:ring-4 focus:outline-none focus:ring-gray-300 dark:bg-gray-600 dark:hover:bg-gray-700">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z" />
                                </svg>
                            </a>
                            {{-- Email --}}
                            <a href="mailto:?subject={{ urlencode('Convite para Inscrição') }}&body={{ $inviteText }}{{ $inviteUrlEncoded }}" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-900 bg-gray-100 rounded-lg hover:bg-gray-200 focus:ring-4 focus:outline-none focus:ring-gray-300 dark:bg-gray-600 dark:text-white dark:hover:bg-gray-500">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 16" xmlns="http://www.w3.org/2000/svg">
                                    <path d="m10.036 8.278 9.258-7.79A1.979 1.979 0 0 0 18 0H2A1.987 1.987 0 0 0 .641.541l9.395 7.737Z" />
                                    <path d="M11.241 9.817c-.36.275-.801.425-1.255.427-.428 0-.845-.138-1.187-.395L0 2.6V14a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V2.5l-8.759 7.317Z" />
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener("load", function() {
            document.getElementById("preloader").classList.add("hidden");
        });
        
           function copyInviteLink() {
            const input = document.getElementById('invite-link-input');
            const btn = document.getElementById('copy-invite-btn');
            const text = document.getElementById('copy-text');

            input.select();
            input.setSelectionRange(0, 99999);
            navigator.clipboard.writeText(input.value);

            // Feedback Visual
            const originalText = text.innerText;
            text.innerText = "Copiado!";
            btn.classList.replace('bg-cyan-700', 'bg-green-600');
            btn.classList.replace('border-cyan-700', 'border-green-600');
            btn.classList.replace('hover:bg-cyan-800', 'hover:bg-green-700');

            setTimeout(() => {
                text.innerText = originalText;
                btn.classList.replace('bg-green-600', 'bg-cyan-700');
                btn.classList.replace('border-green-600', 'border-cyan-700');
                btn.classList.replace('hover:bg-green-700', 'hover:bg-cyan-800');
            }, 2000);
        }

        function copyAndOpenInstagram(inviteUrl) {
            const message = 'Olá! Estou a estudar numa excelente instituição e quero convidá-lo a inscrever-se também. Use o meu link de convite: ' + inviteUrl;
            navigator.clipboard.writeText(message).then(function() {
                alert('Link copiado! Cole-o na sua mensagem do Instagram.');
                window.open('https://www.instagram.com/direct/inbox/', '_blank');
            });
        }
    </script>

    <script>
        var setLocale = "{{ app()->getLocale() }}";
    </script>
    

    <!--Start of Tawk.to Script-->
    {{-- <script type="text/javascript">
        var Tawk_API = Tawk_API || {},
            Tawk_LoadStart = new Date();
        (function() {
            var s1 = document.createElement("script"),
                s0 = document.getElementsByTagName("script")[0];
            s1.async = true;
            s1.src = 'https://embed.tawk.to/671960794304e3196ad6dc45/1iati1nrk';
            s1.charset = 'UTF-8';
            s1.setAttribute('crossorigin', '*');
            s0.parentNode.insertBefore(s1, s0);
        })(); --}}
    </script>
    <!--End of Tawk.to Script-->

</body>

</html>
