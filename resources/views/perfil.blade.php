@use('App\Support\TextoAcademico')
@extends('layouts.app')

@section('title', '- '.__('Perfil'))
@section('content')
    @php
        // Cada lista é independente. Normalizar apenas o texto visível e conservar o valor recebido.
        $rotuloPerfil = static function ($valor, string $campo): string {
            $texto = is_string($valor) || is_numeric($valor) ? Str::squish((string) $valor) : '';
            if ($campo === 'frequencia' && $texto !== '' && !preg_match('/\bano$/iu', $texto)) {
                $texto .= ' ano';
            }
            return $texto;
        };
        $frequenciaGuardada = session('aano');
        $frequenciaActual = Str::lower($rotuloPerfil($frequenciaGuardada, 'frequencia'));
        $opcoesPerfil = ['curso' => [], 'frequencia' => [], 'turma' => []];
        foreach (session('estudante', []) as $registo) {
            foreach (array_keys($opcoesPerfil) as $campo) {
                $valor = $registo[$campo] ?? null;
                $rotulo = $rotuloPerfil($valor, $campo);
                if ($rotulo === '') {
                    continue;
                }
                $chave = Str::lower($rotulo);
                if (!isset($opcoesPerfil[$campo][$chave]) || ($campo === 'frequencia' && $valor === $frequenciaGuardada)) {
                    $opcoesPerfil[$campo][$chave] = ['valor' => $valor, 'rotulo' => $rotulo];
                }
            }
        }
    @endphp
    @include('partials.titulo-perfil')
    <div>
        <div class="siga-perfil">
            <div class="h-auto w-full md:w-auto bg-white border rounded-md p-6">
                @include('partials.retrato')
                @include('agenda.privacidade')
                @if (session('estudante'))
                    <div class="mt-6 space-y-4">
                        <!-- Data de Nascimento -->
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-600 font-medium">{{ __('Data de nascimento') }}:</span>
                            <span
                                class="text-gray-700">{{ session('estudante.0.d_nascimento') ? \Carbon\Carbon::parse(session('estudante.0.d_nascimento'))->format('d/m/Y') : '—' }}</span>
                        </div>

                        <!-- Gênero -->
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-600 font-medium">{{ __('Género') }}:</span>
                            <span class="text-gray-700">{{ session('estudante.0.sexo') ?? 'N/A' }}</span>
                        </div>

                        <!-- Endereço de E-mail -->
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-600 font-medium text-nowrap me-2">{{ __('Endereço de e-mail') }}:</span>
                            <span class="text-gray-700 truncate">{{ session('user')['email'] ?? 'N/A' }}</span>
                        </div>

                        <!-- Contato -->
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-600 font-medium">{{ __('Contacto') }}:</span>
                            <span class="text-gray-700">{{ session('estudante')[0]['contacto'] ?? 'N/A' }}</span>
                        </div>

                        <!-- Endereço -->
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-600 font-medium text-nowrap">{{ __('Endereço') }}:</span>
                            <span class="text-gray-700 ms-2 truncate">
                                {{ (session('estudante')[0]['bairro'] ?? 'N/A') . ', ' . (session('estudante')[0]['distrito_residencia'] ?? 'N/A') . ', ' . (session('estudante')[0]['provincia_residencia'] ?? 'N/A') }}
                            </span>

                        </div>


                        <div class="">
                            <a href="{{ route('atualizar_dados_pessoais') }}"
                                class="inline-block w-full bg-cyan-500 px-3 py-1.5 rounded-md text-sm/6 text-white hover:bg-cyan-600">Editar
                                perfil <span class="inline-flex items-center justify-center text-xs">(Dados pessoais) <svg
                                        class="w-5 h-5 ms-2 " aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                        width="24" height="24" fill="none" viewBox="0 0 24 24">
                                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M10.779 17.779 4.36 19.918 6.5 13.5m4.279 4.279 8.364-8.643a3.027 3.027 0 0 0-2.14-5.165 3.03 3.03 0 0 0-2.14.886L6.5 13.5m4.279 4.279L6.499 13.5m2.14 2.14 6.213-6.504M12.75 7.04 17 11.28" />
                                    </svg>
                                </span>
                            </a>
                        </div>
                    </div>

                @endif
            </div>
            <div class="siga-superficie">
                @include('partials.documentos-inscricao')
                <details class="siga-bloco-perfil" open>
                    <summary>{{ __('Informações académicas') }}</summary>
                            <div class="mt-6 space-y-3 ">

                                <!-- Ano acadêmico -->
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600 font-medium">{{ __('Ano académico') }}:</span>
                                    <span
                                        class="text-gray-700 ms-2 truncate">{{ Str::title(session('estudante')[0]['anoacademico'] ?? 'N/A') }}</span>
                                </div>
                                <!-- Curso -->
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600 font-medium">{{ __('Curso') }}:</span>
                                    <span
                                        class="text-gray-700 ms-2 truncate">{{ TextoAcademico::campo(session('estudante')[0] ?? [], 'curso') ?: 'N/A' }}</span>
                                </div>

                                <!-- Matrícula ou número de aluno -->
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600 font-medium">{{ __('Número de aluno') }}:</span>
                                    <span
                                        class="text-gray-700">{{ session('estudante')[0]['numero_estudante'] ?? 'N/A' }}</span>
                                </div>

                                <!-- Turma -->
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600 font-medium">{{ __('Turma') }}:</span>
                                    <span
                                        class="text-gray-700 ms-2 truncate">{{ TextoAcademico::campo(session('estudante')[0] ?? [], 'turma') ?: 'N/A' }}</span>
                                </div>


                                <!-- Edição -->
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600 font-medium">{{ __('Edição') }}:</span>
                                    <span class="text-gray-700">{{ session('estudante')[0]['edicaoret'] ?? 'N/A' }}</span>
                                </div>

                                <!-- Ano de frequência  -->
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600 font-medium">{{ __('Ano de frequência') }}:</span>
                                    <span
                                        class="text-gray-700">{{ TextoAcademico::campo(session('estudante')[0] ?? [], 'AnoFrequencia') ?: 'N/A' }}</span>
                                </div>

                                <!-- Frequência -->
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600 font-medium">{{ __('Frequência') }}:</span>
                                    <span
                                        class="text-gray-700">{{ TextoAcademico::campo(session('estudante')[0] ?? [], 'frequencia') ?: 'N/A' }}</span>
                                </div>

                                <!-- Código da turma -->
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600 font-medium">{{ __('Código da turma') }}:</span>
                                    <span
                                        class="text-gray-700">{{ session('estudante')[0]['tur_codigo'] ?? 'N/A' }}</span>
                                </div>

                            </div>

                </details>
                <details class="siga-bloco-perfil">
                    <summary>{{ __('Curso, frequência e turma') }}</summary>
                    <div class="space-y-4 mt-4">
                        <div>
                            <label for="id_curso" class="block text-sm text-gray-700 font-medium mb-1">{{ __('Curso') }}</label>
                            <select id="id_curso"
                                class="w-full md:w-auto px-3 py-1.5 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500">
                                <option value="">
                                    {{ __('Seleccione o curso') }}
                                </option>
                                @foreach ($opcoesPerfil['curso'] as $opcao)
                                    <option value="{{ $opcao['valor'] }}">{{ TextoAcademico::traduzir($opcao['rotulo']) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="id_frequencia"
                                class="block text-sm text-gray-700 font-medium mb-1">{{ __('Frequência') }}</label>
                            <select id="id_frequencia"
                                class="w-full md:w-auto px-3 py-1.5 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500">
                                <option value="">
                                    {{ __('Seleccione a frequência') }}
                                </option>
                                @foreach ($opcoesPerfil['frequencia'] as $chave => $opcao)
                                    <option value="{{ $opcao['valor'] }}" @selected($chave === $frequenciaActual)>{{ TextoAcademico::traduzir($opcao['rotulo']) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="id_turma" class="block text-sm text-gray-700 font-medium mb-1">{{ __('Turma') }}</label>
                            <select id="id_turma"
                                class="w-full md:w-auto px-3 py-1.5 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500">
                                <option value="">
                                    {{ __('Seleccione a turma') }}
                                </option>
                                @foreach ($opcoesPerfil['turma'] as $opcao)
                                    <option value="{{ $opcao['valor'] }}">{{ TextoAcademico::traduzir($opcao['rotulo']) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </details>
            </div>
        </div>
    </div>


    <script>
        $(document).ready(function() {
            $('#id_frequencia').change(function() {

                let frequencia = jQuery(this).val();
                jQuery.ajax({
                    type: 'post',
                    url: "{{ route('atualiza_frequencia') }}",
                    data: 'aano=' + frequencia + '&_token={{ csrf_token() }}',
                    success: function(data) {
                        location.reload();
                    }
                })
            });
        });
    </script>

@endsection
