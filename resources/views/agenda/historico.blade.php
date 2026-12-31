@use('App\Support\TextoAcademico')
@extends('layouts.app')

@section('title', __('Histórico de aulas'))

@section('content')
@php
    $vista = ['vista_agenda' => $perfilAgenda];
    $consulta = $vista + $filtros;
@endphp
<div class="siga-inicio">
    <section class="agenda-academica" data-historico-aulas data-zona="{{ config('services.agenda.fuso') }}"
        data-csrf="{{ csrf_token() }}" aria-labelledby="historico-titulo">
        <div class="agenda-cabecalho">
            <h1 id="historico-titulo">{{ __('Histórico de aulas') }}</h1>
            @if (count($perfisAgenda) > 1)
                <nav class="agenda-perfis" aria-label="{{ __('Perfil da Agenda') }}">
                    @foreach ($perfisAgenda as $codigo => $nome)
                        <a href="{{ route('agenda.historico', ['vista_agenda' => $codigo]) }}"
                            @if ($perfilAgenda === $codigo) aria-current="page" @endif>{{ __($nome) }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
        @if (!$titular)
            <div class="siga-superficie">
                <p>{{ __('Para consultar as conversas, tarefas e materiais das suas aulas, entre com a sua própria conta. A sessão actual será encerrada.') }}</p>
                <form method="post" action="{{ route('perfil.entrar', $vista) }}" class="mt-4">
                    @csrf
                    <button class="sala-botao" type="submit">{{ __('Entrar com a minha conta') }}</button>
                </form>
            </div>
        @else
            <p data-ambito>{{ __($perfilAgenda === 'professor'
                ? 'Preencha o sumário de cada aula terminada. As horas só contam depois da confirmação pelo Registo Académico.'
                : 'Consulte as conversas, tarefas e materiais das aulas já terminadas.') }}</p>
            <div class="hist-painel">
                <form method="get" action="{{ route('agenda.historico') }}" class="hist-filtros" role="search">
                    <input type="hidden" name="vista_agenda" value="{{ $perfilAgenda }}">
                    <label>{{ __('Pesquisar') }}
                        <input type="search" name="pesquisa" maxlength="100" value="{{ $filtros['pesquisa'] ?? '' }}"
                            placeholder="{{ __('Disciplina, turma ou sala') }}">
                    </label>
                    <label>{{ __('Mês da aula') }}
                        <input type="month" name="mes" min="1900-01" max="{{ now(config('services.agenda.fuso'))->format('Y-m') }}"
                            placeholder="{{ __('AAAA-MM') }}" value="{{ $filtros['mes'] ?? '' }}">
                    </label>
                    <button type="submit" class="sala-botao">@include('partials.icone', ['icone'=>'pesquisa']) {{ __('Pesquisar') }}</button>
                    @if ($filtros)
                        <a href="{{ route('agenda.historico', $vista) }}">{{ __('Limpar filtros') }}</a>
                    @endif
                </form>
                @if ($errors->any())
                    <p class="hist-aviso" role="alert">{{ __('Verifique o mês e o texto da pesquisa.') }}</p>
                @endif
                @if ($erro)
                    <div class="hist-aviso" role="alert">
                        <p>{{ __($erro) }}</p>
                        <a href="{{ route('agenda.historico', $consulta + ['pagina' => $pagina]) }}">{{ __('Tentar novamente') }}</a>
                    </div>
                @else
                    <ol class="hist-lista">
                        @forelse ($aulas as $aula)
                            <li>
                                <div class="hist-data">
                                    <time datetime="{{ $aula['inicio']->toIso8601String() }}">{{ $aula['inicio']->translatedFormat('d M Y') }}</time>
                                    <span>{{ $aula['inicio']->format('H:i') }} – {{ $aula['fim']->format('H:i') }}</span>
                                </div>
                                <div class="hist-aula">
                                    <h2>{{ TextoAcademico::campo($aula, 'disciplina') }}</h2>
                                    <p>{{ TextoAcademico::campo($aula, 'turma') }} @if (filled($aula['sala'] ?? null)) · {{ __('Sala') }} {{ $aula['sala'] }} @endif</p>
                                    <div class="hist-recursos">
                                        <span>@include('partials.icone',['icone'=>'mensagem']) {{ $aula['mensagens'] }} {{ __($aula['mensagens'] === 1 ? 'mensagem' : 'mensagens') }}</span>
                                        <span>@include('partials.icone',['icone'=>'pauta']) {{ $aula['tarefas'] }} {{ __($aula['tarefas'] === 1 ? 'tarefa' : 'tarefas') }}</span>
                                        <span>@include('partials.icone',['icone'=>'livro']) {{ $aula['materiais'] }} {{ __($aula['materiais'] === 1 ? 'ficheiro' : 'ficheiros') }}</span>
                                    </div>
                                </div>
                                @php
                                    $estado = $aula['estado_sumario'] ?? ($aula['estado'] === 'Realizado' ? 'Confirmado' : 'Pendente');
                                    $confirmado = $estado === 'Confirmado';
                                    $situacao = $aula['situacao'] ?? null;
                                    $rotulo = match (true) {
                                        $confirmado && $situacao === 'NaoDada' => 'Não dada',
                                        $confirmado && $situacao === 'Parcial' => 'Parcial confirmada',
                                        $confirmado => 'Confirmada',
                                        $perfilAgenda !== 'professor' => 'Por confirmar',
                                        $estado === 'Submetido' => 'A aguardar confirmação',
                                        $estado === 'Devolvido' => 'Devolvido para correcção',
                                        default => 'Falta sumário',
                                    };
                                @endphp
                                <span class="hist-estado" @if ($confirmado) data-confirmada @endif>{{ __($rotulo) }}</span>
                                <div class="hist-acoes">
                                    @if ($perfilAgenda === 'professor')
                                        <button class="hist-abrir" type="button" data-abrir-sumario="{{ $aula['evento_id'] }}"
                                            data-estado="{{ $estado }}" data-disciplina="{{ TextoAcademico::campo($aula, 'disciplina') }}"
                                            data-legenda="{{ TextoAcademico::campo($aula, 'turma') }} · {{ $aula['inicio']->format('d/m/Y H:i') }} – {{ $aula['fim']->format('H:i') }}"
                                            aria-haspopup="dialog">{{ __(match ($estado) {
                                                'Pendente' => 'Preencher sumário', 'Devolvido' => 'Corrigir sumário', default => 'Ver sumário',
                                            }) }}</button>
                                    @endif
                                    <button class="hist-abrir" type="button" data-abrir-aula="{{ $aula['evento_id'] }}"
                                        aria-label="{{ __('Consultar aula') }} · {{ TextoAcademico::campo($aula, 'disciplina') }} · {{ $aula['inicio']->format('d/m/Y H:i') }}"
                                        aria-haspopup="dialog">{{ __('Consultar aula') }} @include('partials.icone',['icone'=>'avancar'])</button>
                                </div>
                            </li>
                        @empty
                            <li class="hist-aviso">{{ __($filtros || $pagina > 1 ? 'Não foram encontradas aulas nesta pesquisa.' : 'Ainda não há aulas terminadas neste perfil.') }}</li>
                        @endforelse
                    </ol>
                    @if ($pagina > 1 || $mais)
                        <nav class="hist-paginas" aria-label="{{ __('Páginas do histórico') }}">
                            @if ($pagina > 1)
                                <a rel="prev" href="{{ route('agenda.historico', $consulta + ['pagina' => $pagina - 1]) }}">{{ __('Mais recentes') }}</a>
                            @endif
                            <span aria-current="page">{{ __('Página') }} {{ $pagina }}</span>
                            @if ($mais)
                                <a rel="next" href="{{ route('agenda.historico', $consulta + ['pagina' => $pagina + 1]) }}">{{ __('Mais antigas') }}</a>
                            @endif
                        </nav>
                    @endif
                @endif
            </div>
            @if (!$erro && $aulas)
                @include('agenda.sala')
            @endif
        @endif
    </section>
</div>
@endsection
