@extends('layouts.base')

@section('title', __('Teste e-Mola'))

@section('marcaServico')
    <img class="autonomo-marca" src="{{ asset('img/E-mola-logo.png') }}" alt="e-Mola" width="48" height="48">
@endsection

@section('content')
    <h1>{{ __('Teste e-Mola') }}</h1>
    <p class="acesso-descricao">{{ __('Utilize apenas dados de teste neste formulário.') }}</p>
    @php
        // A vista histórica envia GET. Não activar uma cobrança por POST ao mudar a apresentação.
        $envioDisponivel = in_array('GET', app('router')->getRoutes()->getByName('emola.initiatePayment')->methods(), true);
    @endphp
    <form action="{{ route('emola.initiatePayment') }}" method="GET">
        <div class="autonomo-campos">
            <div>
                <label for="numero_telefone">{{ __('Número de telefone') }}</label>
                <input id="numero_telefone" type="number" inputmode="numeric" name="numero_telefone" autocomplete="off" required>
            </div>
            <div>
                <label for="valor">{{ __('Valor em meticais (MZN)') }}</label>
                <input id="valor" type="number" name="valor" inputmode="decimal" required>
            </div>
            <div>
                <label for="descricao">{{ __('Descrição') }}</label>
                <input id="descricao" type="text" name="descricao" required>
            </div>
        </div>
        @unless ($envioDisponivel)
            <p class="autonomo-informacao" id="emola-aviso">{{ __('O envio de pedidos de teste está indisponível neste formulário.') }}</p>
        @endunless
        <button type="submit" class="acesso-acao" @disabled(!$envioDisponivel) @unless($envioDisponivel) aria-describedby="emola-aviso" @endunless>{{ __('Enviar') }}</button>
    </form>
    <a class="acesso-voltar" href="{{ route('home') }}">{{ __('Voltar ao início') }}</a>
@endsection
