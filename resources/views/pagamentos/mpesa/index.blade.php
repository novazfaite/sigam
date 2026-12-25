@extends('layouts.base')

@section('title', __('Pagamento por M-Pesa'))

@section('marcaServico')
    <img class="autonomo-marca" src="{{ asset('img/M-Pesa-logo-2.jpg') }}" alt="M-Pesa" width="48" height="48">
@endsection

@section('content')
    <h1>{{ __('Pagamento por M-Pesa') }}</h1>
    <p class="acesso-descricao">{{ __('Confira a referência e o valor antes de confirmar o pagamento.') }}</p>
    <form id="id-form" action="{{ route('mpesa.initiateC2B') }}" method="POST" data-envio-unico>
        @csrf
        <dl class="autonomo-pagamento">
            <div>
                <dt>{{ __('Referência') }}</dt>
                <dd id="ref-display">{{ $referencia }}</dd>
            </div>
            <div>
                <dt>{{ __('Valor') }}</dt>
                <dd>{{ $valor }}@if (is_numeric($valor)) MZN @endif</dd>
            </div>
        </dl>
        <input id="reference" type="hidden" name="reference" value="{{ $referencia }}">
        <input id="amount" type="hidden" name="amount" value="{{ $valor }}">
        <label for="msisdn">{{ __('Número de telefone') }}</label>
        <input type="tel" name="msisdn" id="msisdn" autocomplete="tel" inputmode="tel" value="{{ old('msisdn') }}"
            required placeholder="258840000000" aria-describedby="mpesa-ajuda message-container">
        <p class="autonomo-informacao" id="mpesa-ajuda">
            {{ __('Depois de confirmar, introduza o PIN apenas no seu telefone.') }}
        </p>
        <div id="message-container" role="alert">
            @php
                $erro = session('error');
                $erro = is_array($erro) ? ($erro['message'] ?? $erro['title'] ?? null) : $erro;
            @endphp
            @if ($erro || $errors->any())
                <p class="acesso-alerta">{{ $erro ?: $errors->first() }}</p>
            @endif
        </div>
        <button type="submit" class="acesso-acao autonomo-confirmar">
            <span id="button-text">{{ __('Confirmar pagamento') }}</span>
            <span id="loading-spinner" data-indicador hidden aria-hidden="true"></span>
        </button>
    </form>
    @if (session()->has('user'))
        <a class="acesso-voltar" href="{{ route('financa') }}">{{ __('Voltar à situação financeira') }}</a>
    @endif
@endsection
