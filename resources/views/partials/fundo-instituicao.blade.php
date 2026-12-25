@php
    $fundoInstituicao = match (config('constants.ABREVIATURA')) {
        'SIGAM' => 'img/img-1.jpg',
        'SIGATEC' => 'img/fundo_inatec.jpg',
        'SIGAU' => 'img/fundo_umbeluzy.jpg',
        default => null,
    };
@endphp
<style>
    :root { --siga-fundo: @if ($fundoInstituicao) url('{{ asset($fundoInstituicao) }}') @else none @endif; }
</style>
