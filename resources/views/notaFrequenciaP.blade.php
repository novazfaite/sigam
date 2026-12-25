@extends('layouts.app')

@section('title', '- Nota de frequência')

@section('content')
    <nav class="overflow-x-auto whitespace-nowrap border-b border-gray-200 bg-gray-50 px-6 py-4" aria-label="Breadcrumb">
        <div class="flex items-center gap-2 text-sm md:text-base">
            <a href="{{ route('home') }}" class="font-medium text-gray-700 hover:text-cyan-600">Home</a>
            <span>/</span>
            <a href="{{ route('disciplina_a_licionar') }}" class="font-medium text-gray-700 hover:text-cyan-600">Disciplina a leccionar</a>
            <span>/</span>
            <span class="text-gray-500">Notas de frequência</span>
        </div>
    </nav>

    <div class="siga-titulo my-4 flex flex-col items-start justify-between gap-3 px-4 md:flex-row md:items-center">
        <h1 class="text-xl font-medium text-gray-900 md:text-2xl">Notas de frequência</h1>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('disciplina_a_licionar') }}"
               class="rounded-md bg-gray-100 px-3 py-2 text-gray-800 hover:bg-gray-200">
                Disciplina vs. curso
            </a>
            <a href="{{ route('exame_frequencia_p') }}"
               class="rounded-md bg-cyan-600 px-3 py-2 text-white hover:bg-cyan-700">
                Notas de exame
            </a>
        </div>
    </div>

    @include('_pautaNotasUnificadas')
@endsection
