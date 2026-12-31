@extends('layouts.app')
@php
    $documentos = $area === 'documentos';
    $tituloArea = $documentos ? 'Documentos e pedidos' : 'Suporte';
    $rotaAtendimento = compact('perfilAgenda', 'area');
    $perfis = \App\Support\SessaoPortal::perfisAtendimento(app('session.store'));
    $novo = $documentos ? 'Entregar documento' : 'Abrir ticket';
    $dataLocal = static fn($data) => \Carbon\CarbonImmutable::parse($data)
        ->setTimezone(config('services.agenda.fuso'))->format('d/m/Y · H:i');
@endphp
@section('title', __($tituloArea))
@section('content')
<section class="atd" aria-labelledby="atd-titulo">
    @if (!request()->routeIs('atendimento.lista'))
        <a class="atd-link" href="{{ route('atendimento.lista', $rotaAtendimento) }}">← {{ __($tituloArea) }}</a>
    @endif
    @unless ($documentos)
        @if ($vista === 'lista' && count($perfis) > 1)
            <nav class="atd-perfis" aria-label="{{ __('Escolher o perfil de suporte') }}">
                <span>{{ __('Os meus tickets como') }}</span>
                @foreach ($perfis as $codigo => $nomePerfil)
                    <a href="{{ route('atendimento.lista', [$codigo, 'suporte']) }}"
                       @if ($codigo === $perfilAgenda) aria-current="page" @endif>{{ __($nomePerfil) }}</a>
                @endforeach
            </nav>
        @else
            <small>{{ __('Perfil de suporte') }} · {{ __($perfis[$perfilAgenda]) }}</small>
        @endif
    @endunless
    @if (session('atendimento_ok'))
        <p role="status" class="atd-aviso">{{ __(session('atendimento_ok')) }}</p>
    @endif
    @if ($errors->any())
        <ul role="alert" class="atd-aviso atd-erro">
            @foreach ($errors->all() as $erroValidacao)
                <li>{{ __($erroValidacao) }}</li>
            @endforeach
        </ul>
    @endif
    @include('atendimento.'.$vista)
</section>
@endsection
