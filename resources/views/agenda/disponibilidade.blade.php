@extends('layouts.app')

@section('title', __('Disponibilidade para aulas'))

@section('content')
@php($vista = ['vista_agenda' => 'professor'])
<div class="siga-inicio">
    <section class="agenda-academica" aria-labelledby="disp-titulo"
        @if ($titular || $representacao)
            data-pagina-disponibilidade data-leitura="{{ $titular ? '0' : '1' }}"
            data-consulta="{{ route('agenda.consulta', $vista) }}" data-trocas="{{ route('agenda.trocas', $vista) }}"
            data-zona="{{ config('services.agenda.fuso') }}"
            @if ($titular)
                data-disponibilidade="{{ route('agenda.disponibilidade', $vista) }}" data-csrf="{{ csrf_token() }}"
            @endif
        @endif>
        <div class="agenda-cabecalho">
            <h1 id="disp-titulo">{{ __('Disponibilidade para aulas') }}</h1>
            <a data-ir-disponibilidade href="{{ route('home', $vista) }}">@include('partials.icone',['icone'=>'agenda']) {{ __('Agenda académica') }}</a>
        </div>
        @if (!$titular && !$representacao)
            <div class="siga-superficie">
                <p>{{ __('Volte a iniciar sessão para consultar as propostas e pedir uma troca. A sessão actual será encerrada.') }}</p>
                <form method="post" action="{{ route('perfil.entrar', $vista) }}" class="mt-4">
                    @csrf
                    <button class="sala-botao" type="submit">{{ __('Entrar com a minha conta') }}</button>
                </form>
            </div>
        @else
            @if ($representacao)
                <p class="disp-leitura">{{ __('Modo «Entrar como» · Apenas consulta. Só o docente pode alterar as suas faixas e decidir sobre trocas.') }}</p>
            @endif
            <nav class="disp-nav" aria-label="{{ __('Horários') }}">
                <a href="#propostas" aria-current="page">@include('partials.icone',['icone'=>'relogio']) {{ __('Propostas') }}</a>
                <a href="#trocas">@include('partials.icone',['icone'=>'turma']) {{ __('Trocas de aulas') }} <span data-pendentes hidden></span></a>
            </nav>
            <section id="propostas" data-disponibilidades aria-labelledby="propostas-titulo">
                <div class="disp-topo">
                    <h2 id="propostas-titulo">{{ __('Disponibilidade semanal') }}</h2>
                    <button type="button" class="disp-botao" data-reler>{{ __('Actualizar') }}</button>
                </div>
                <p class="disp-nota">{{ $titular
                    ? __('Marque os horários em que pode leccionar. Cada escolha fica guardada de imediato. Para substituir uma escolha, use «Trocar faixa».')
                    : __('As faixas assinaladas são as que o docente marcou para cada proposta.') }}</p>
                <p data-estado-disponibilidade role="status">{{ __('A consultar as propostas…') }}</p>
                <div data-periodos></div>
            </section>
            <section id="trocas" class="siga-superficie" aria-labelledby="trocas-titulo" hidden>
                <div class="disp-topo">
                    <h2 id="trocas-titulo">{{ __('Trocas de aulas publicadas') }}</h2>
                    <button type="button" class="disp-botao" data-reler-trocas>{{ __('Actualizar') }}</button>
                </div>
                <p class="disp-nota">{{ __('As duas aulas devem pertencer à mesma semana e ao mesmo período lectivo e ter a mesma duração. Se o colega aceitar, trocam de horário. Cada turma mantém a sua sala fixa. Sem sala fixa, a aula passa para a sala do novo horário.') }}</p>
                <p role="status" data-aviso-troca></p>
                <div data-pedidos></div>
                <form data-pedir-troca hidden>
                    <fieldset class="disp-form">
                        <legend>{{ __('Pedir troca a outro docente') }}</legend>
                        <div class="disp-campos">
                            <label>{{ __('Aula do titular') }}
                                <select data-aula required></select>
                            </label>
                            <label>{{ __('Aula compatível de outro docente') }}
                                <select data-outra required disabled></select>
                            </label>
                        </div>
                        <p role="status" data-previsao></p>
                        @if ($titular)
                            <button type="submit" class="sala-botao" disabled>{{ __('Enviar pedido de troca') }}</button>
                        @endif
                    </fieldset>
                </form>
            </section>
        @endif
    </section>
</div>
@endsection
