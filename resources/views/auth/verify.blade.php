@extends('auth.acesso', ['tituloAcesso' => __('Verificação')])

@section('acesso')
    @php
        $registo = $data['result'][0] ?? [];
        $elementos = [
            __('Acção') => $registo['acao'] ?? null,
            __('Objecto') => $registo['objecto'] ?? null,
            __('Perfil') => $registo['Estudante'] ?? $registo['Funcionario'] ?? $registo['Professor'] ?? null,
        ];
        $elementos = array_filter($elementos, fn ($valor) => is_scalar($valor) && filled($valor));
    @endphp
    @if ($elementos)
        @if (preg_match('/cart[aã]o/iu', ($registo['objecto'] ?? '').' '.($registo['acao'] ?? '')))
            <p class="acesso-descricao">{{ __('Este código antigo confirma o registo de impressão. A validade individual do cartão deve ser confirmada na Secretaria.') }}</p>
        @endif
        <dl class="acesso-dados">
            @foreach ($elementos as $campo => $valor)
                <div>
                    <dt>{{ $campo }}</dt>
                    <dd>{{ $valor }}</dd>
                </div>
            @endforeach
        </dl>
    @else
        <p class="acesso-descricao">{{ __('Não foi possível encontrar os dados desta verificação.') }}</p>
    @endif
    <a class="acesso-acao" href="{{ route('login') }}">{{ __('Voltar ao portal') }}</a>
@endsection
