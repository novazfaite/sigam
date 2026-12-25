@extends('auth.acesso', ['tituloAcesso' => __(match ($cartao['tipo_titular'] ?? null) {
    'Docente' => 'Cartão de docente',
    'Funcionário' => 'Cartão de funcionário',
    'Estudante' => 'Cartão de estudante',
    default => 'Verificação de cartão',
})])

@section('acesso')
    @if ($cartao)
        @php
            [$numero, $unidade, $funcao] = match ($cartao['tipo_titular']) {
                'Estudante' => ['Estudante n.º', 'Curso', 'Grau académico'],
                'Docente' => ['Ficha n.º', 'Delegação', 'Categoria'],
                'Funcionário' => ['Ficha n.º', 'Sector', 'Cargo'],
            };
            $classe = match ($cartao['estado']) {
                'Válido' => 'valido',
                'Expirado' => 'expirado',
                'Revogado' => 'revogado',
            };
        @endphp
        <section class="siga-validacao">
            <div class="siga-estado-cartao {{ $classe }}" role="status">
                <strong>{{ __($cartao['estado']) }}</strong>
                <span>{{ $cartao['numero'] }}</span>
            </div>
            <p class="siga-entidade-cartao">{{ $cartao['instituicao'] }}</p>
            <div class="siga-titular-cartao">
                @if ($cartao['fotografia'])
                    <img width="96" height="128" src="{{ $cartao['fotografia'] }}" alt="{{ __('Fotografia à data de emissão') }}">
                @endif
                <div>
                    <h2>{{ $cartao['nome'] }}</h2>
                    <p>{{ __($numero) }} {{ $cartao['numero_estudante'] }}</p>
                </div>
            </div>
            <dl class="acesso-dados">
                <div><dt>{{ __($unidade) }}</dt><dd>{{ $cartao['curso'] }}</dd></div>
                <div><dt>{{ __($funcao) }}</dt><dd>{{ $cartao['grau'] }}</dd></div>
                <div><dt>{{ __('Operador da emissão') }}</dt><dd>{{ $cartao['operador'] }}</dd></div>
                <div><dt>{{ __('Emitido em') }}</dt><dd>{{ $cartao['emitido_em'] }}</dd></div>
                <div><dt>{{ __('Válido até') }}</dt><dd>{{ $cartao['valido_ate'] }}</dd></div>
                @isset($cartao['revogado_em'])
                    <div><dt>{{ __('Revogado em') }}</dt><dd>{{ $cartao['revogado_em'] }}</dd></div>
                @endisset
            </dl>
            @if ($cartao['contactos'] !== '')
                <p class="siga-contactos-cartao">{{ $cartao['contactos'] }}</p>
            @endif
            <p class="acesso-descricao">{{ $classe === 'valido' ? __('Confira a fotografia, o nome e o número com o cartão apresentado.') : __('Este cartão já não é válido.') }}</p>
        </section>
    @else
        <p class="acesso-alerta" role="alert">{{ __(match($estado) {
            400 => 'O código do cartão está incompleto ou tem um formato inválido.',
            404 => 'Não foi encontrada uma emissão para este código nesta instituição.',
            429 => 'Foram feitas várias consultas seguidas. Tente novamente dentro de um minuto.',
            default => 'O serviço de verificação está indisponível. Não foi possível confirmar a validade do cartão.',
        }) }}</p>
    @endif
    <a class="acesso-acao" href="{{ route('login') }}">{{ __('Voltar ao portal') }}</a>
@endsection
