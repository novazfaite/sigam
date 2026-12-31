<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    @include('partials.tema-inicial')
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
    <link rel='stylesheet'
        href='https://cdn-uicons.flaticon.com/2.5.1/uicons-solid-rounded/css/uicons-solid-rounded.css'>
    <link rel='stylesheet'
        href='https://cdn-uicons.flaticon.com/2.5.1/uicons-solid-straight/css/uicons-solid-straight.css'>
    <link rel='stylesheet'
        href='https://cdn-uicons.flaticon.com/2.5.1/uicons-solid-rounded/css/uicons-solid-rounded.css'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.6.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.6.0/uicons-thin-rounded/css/uicons-thin-rounded.css'>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.css" />
    <script src="https://cdn.jsdelivr.net/npm/simple-datatables@9.0.3"></script>
  

    @php
        $rotulosGrelha = [
            'placeholder' => __('Pesquisar por...'), 'searchTitle' => __('Pesquisar registos'),
            'perPage' => __('registos por página'), 'noRows' => __('Nenhum registo encontrado'),
            'noResults' => __('Nenhum resultado encontrado'),
            'info' => __('Mostrando {start} a {end} de {rows} registos'),
            'infoFiltered' => __(' - filtrado de {rows} registos no total'),
            'previous' => __('Anterior'), 'next' => __('Próximo'),
        ];
    @endphp
    <script>window.sigaGrelha = {{ Illuminate\Support\Js::from($rotulosGrelha) }};</script>
    @if (request()->routeIs('home', 'agenda.*', 'perfil') && in_array(app()->getLocale(), ['en', 'es', 'fr'], true))
        <script>window.sigaTextosAgenda = {{ Illuminate\Support\Js::from(__('agenda')) }};</script>
    @endif
    @if (request()->routeIs('home'))
        @php
            $rotulosAgenda = [
                'curso' => __('Curso'), 'turma' => __('Turma'), 'periodo' => __('Período'),
                'sala' => __('Sala'), 'ano' => __('Ano de frequência'), 'semValor' => __('Por indicar'),
                'actualizar' => __('Actualizar'), 'consultar' => __('Consultar aulas e actividades publicadas'),
            ];
        @endphp
        <script>window.sigaAgenda = {{ Illuminate\Support\Js::from($rotulosAgenda) }};</script>
    @endif
    @include('partials.fundo-instituicao')
</head>


<body class="siga-portal">
    @include('partials.carregamento')
    @php
        $sigla = config('constants.ABREVIATURA');
        $logo = match ($sigla) {
            'SIGAM' => 'logo.png', 'SIGATEC' => 'logo_inatec.png', 'SIGAU' => 'logo_umbeluzy.png', default => null,
        };
        $utilizador = trim((string) session('user.nome')) ?: __('Utilizador');
        $estudantePortal = session()->has('estudante');
        $docentePortal = session()->has('professor');
        $navegacao = ['Geral' => [['home', 'Agenda académica', 'agenda', [], isset($perfilAgenda) ? ['vista_agenda' => $perfilAgenda] : []]]];
        $perfisAula = \App\Support\PerfilAgenda::aulas(app('session.store'));
        if ($perfisAula) {
            $vistaAula = $perfilAgenda ?? (request()->is('professor/*') ? 'professor' : 'estudante');
            $navegacao['Geral'][] = ['agenda.historico', 'Histórico de aulas', 'historico', [],
                ['vista_agenda' => isset($perfisAula[$vistaAula]) ? $vistaAula : array_key_first($perfisAula)]];
        }
        if ($docentePortal) {
            $navegacao['Docência'] = [['disciplina_a_licionar', 'Disciplinas a leccionar', 'livro', ['turma_professor','exame_frequencia_p']]];
        }
        if (isset($perfisAula['professor'])) {
            $navegacao['Docência'][] = ['agenda.disponibilidade.pagina', 'Disponibilidade', 'relogio', [], ['vista_agenda' => 'professor']];
        }
        if ($estudantePortal) {
            $navegacao['Área académica'] = [
                ['turma', 'Minha turma', 'turma'], ['disciplinaVsCurso', 'Disciplinas do curso', 'livro'],
                ['nota_frequencia', 'Notas de frequência', 'pauta'], ['nota_exame', 'Notas de exame', 'exame'],
            ];
            $navegacao['Finanças'] = [['financa', 'Situação financeira', 'pagamento'], ['bolsa', 'Minha bolsa', 'bolsa']];
            $navegacao['Secretaria'] = [['pedidos', 'Pedidos', 'pedido'], ['respostas', 'Respostas', 'mensagem']];
            if ($sigla === 'SIGAM') {
                $navegacao['Secretaria'][] = [null, 'Pós-laboral', 'externo'];
            }
        }
        $perfisAtendimento = \App\Support\SessaoPortal::perfisAtendimento(app('session.store'));
        if ($perfisAtendimento) {
            $perfilSuporte = $perfilAgenda ?? (request()->is('professor/*') && isset($perfisAtendimento['professor'])
                ? 'professor' : array_key_first($perfisAtendimento));
            if (isset($perfisAtendimento['estudante'])) {
                $navegacao['Atendimento'][] = ['atendimento.lista', 'Documentos e pedidos', 'documentos',
                    ['atendimento.*'], ['perfilAgenda' => 'estudante', 'area' => 'documentos']];
            }
            $navegacao['Atendimento'][] = ['atendimento.lista', 'Suporte', 'suporte',
                ['atendimento.*'], ['perfilAgenda' => $perfilSuporte, 'area' => 'suporte']];
        }
        $idiomas = ['pt'=>'Português', 'en'=>'Inglês', 'es'=>'Espanhol', 'fr'=>'Francês'];
        $idioma = app()->getLocale();
        $formatoData = match ($idioma) {
            'en' => 'dddd, MMMM D, YYYY',
            'fr' => 'dddd D MMMM YYYY',
            default => 'dddd, D [de] MMMM [de] YYYY',
        };
    @endphp
    <a class="siga-saltar" href="#conteudo-principal">{{ __('Saltar para o conteúdo') }}</a>
    <button class="siga-sombra" type="button" tabindex="-1" data-fechar-menu aria-label="{{ __('Fechar navegação') }}" hidden></button>
    <aside class="siga-lateral" id="navegacao-lateral" aria-label="{{ __('Menu principal') }}">
        <a class="siga-marca" href="{{ route('home') }}">
            <span class="siga-emblema">@if ($logo)<img src="{{ asset('img/'.$logo) }}" alt="">@else @include('partials.icone', ['icone'=>'exame']) @endif</span>
            <span class="siga-texto"><strong>{{ $sigla }}</strong><small>{{ __('Portal académico') }}</small></span>
        </a>
        <button class="siga-fechar" type="button" data-fechar-menu aria-label="{{ __('Fechar navegação') }}">@include('partials.icone',['icone'=>'fechar'])</button>
        <nav class="siga-grupos" aria-label="{{ __('Navegação principal') }}">
            @foreach ($navegacao as $grupo => $itens)
                <div class="siga-grupo">
                    <h2 class="siga-texto">{{ __($grupo) }}</h2>
                    @foreach ($itens as $item)
                        @php
                            [$destino, $nomeItem, $iconeItem] = $item;
                            $activo = $destino && request()->routeIs($destino, ...($item[3] ?? []))
                                && (!isset($item[4]['area']) || $item[4]['area'] === request()->route('area'));
                        @endphp
                        <a class="siga-item" href="{{ $destino ? route($destino, $item[4] ?? []) : 'https://e-poslaboral.am.ac.mz/' }}"
                           title="{{ __($nomeItem) }}" aria-label="{{ __($nomeItem) }}" @if ($activo) aria-current="page" @endif>
                            @include('partials.icone',['icone'=>$iconeItem])
                            <span class="siga-texto">{{ __($nomeItem) }}</span>
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
        <a href="{{ route('perfil', isset($perfilAgenda) ? ['vista_agenda' => $perfilAgenda] : []) }}" class="siga-item siga-conta" title="{{ __('O meu perfil') }}" aria-label="{{ __('O meu perfil') }}" @if (request()->routeIs('perfil','atualizar_dados_pessoais')) aria-current="page" @endif>
            @include('partials.icone',['icone'=>'perfil'])<span class="siga-texto">{{ __('O meu perfil') }}</span>
        </a>
    </aside>
    <div class="siga-area">
        <header class="siga-topo">
            <button type="button" class="siga-menu" aria-controls="navegacao-lateral" aria-expanded="true" aria-label="{{ __('Alternar navegação') }}" data-menu>
                @include('partials.icone',['icone'=>'menu'])
            </button>
            <a class="siga-marca-movel" href="{{ route('home') }}">{{ $sigla }}</a>
            <div class="siga-data">@include('partials.icone',['icone'=>'agenda'])<time datetime="{{ now()->toDateString() }}">{{ ucfirst(now()->locale($idioma)->isoFormat($formatoData)) }}</time></div>
            <div class="siga-ferramentas">
                <details class="siga-pop">
                    <summary aria-label="{{ __('Seleccionar idioma') }}">@include('partials.icone',['icone'=>'idioma']){{ strtoupper($idioma) }} @include('partials.icone',['icone'=>'seta'])</summary>
                    <div class="siga-pop-conteudo">
                        @foreach ($idiomas as $codigo => $lingua)
                            <a href="{{ route('lang.switch',$codigo) }}" lang="{{ $codigo }}" @if ($codigo === $idioma) aria-current="true" @endif>{{ __($lingua) }}</a>
                        @endforeach
                    </div>
                </details>
                <details class="siga-pop siga-utilizador">
                    <summary aria-label="{{ __('Menu do utilizador') }}">
                        <span class="siga-avatar">{{ mb_strtoupper(mb_substr($utilizador,0,1)) }}</span>
                        <span class="siga-nome">{{ $utilizador }}</span>
                        @include('partials.icone',['icone'=>'seta'])
                    </summary>
                    <div class="siga-pop-conteudo">
                        <div class="siga-identidade"><strong>{{ $utilizador }}</strong><small>{{ session('user.email') }}</small></div>
                        @if (in_array(session('user.Admin'), [true, 1, '1'], true))
                            <a href="{{ route('loginAs') }}">{{ __('Entrar como') }}</a>
                        @endif
                        <a href="{{ route('perfil', isset($perfilAgenda) ? ['vista_agenda' => $perfilAgenda] : []) }}">{{ __('Perfil') }}</a>
                        <a href="{{ route('alterar_senha') }}">{{ __('Alterar senha') }}</a>
                        @include('partials.tema')
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit">@include('partials.icone',['icone'=>'sair']){{ __('Sair') }}</button>
                        </form>
                    </div>
                </details>
            </div>
        </header>
        <main id="conteudo-principal" class="siga-conteudo" tabindex="-1">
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
    

    @include('partials.assistente')
</body>

</html>
