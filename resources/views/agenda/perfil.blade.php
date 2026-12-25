@extends('layouts.app')
@section('title', '- Perfil')
@section('content')
<div class="siga-ficha-equipa">
    @include('partials.titulo-perfil')
    <div class="siga-perfil">
        <div class="siga-superficie">
            @include('partials.retrato')
            <p class="siga-email-perfil">{{ session('user.email') }}</p>
        </div>
        <div class="siga-superficie">
            @if($perfilAgenda === 'professor' && session('professor.0.grauacademico'))
                <h2 class="font-semibold">{{ __('Grau académico') }}</h2>
                <p>{{ session('professor.0.grauacademico') }}</p>
            @endif
            @include('agenda.privacidade')
        </div>
    </div>
</div>
@endsection
