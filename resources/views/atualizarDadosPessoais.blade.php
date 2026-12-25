@extends('layouts.app')

@section('title', '- Atualizar dados pessoais')

@section('content')
    <style>
        /* Destaque animado para campos em falta */
        .missing-field-highlight {
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.25);
            border-color: rgba(220, 38, 38, 1) !important;
            animation: pulse-red 1.2s ease-in-out 0s 2;
        }

        @keyframes pulse-red {
            0% {
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.35);
            }

            70% {
                box-shadow: 0 0 0 12px rgba(239, 68, 68, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0);
            }
        }
    </style>
    <!-- Modal de Sucesso de actualizacao de dados -->
    @if (session('success'))
        <div id="updateSuccessModal" tabindex="-1" aria-hidden="true"
            class="fixed inset-0 z-50 hidden w-full min-h-screen flex items-center justify-center p-4 overflow-y-hidden">
            <div class="relative p-4 w-full max-w-md ">

                <div class="relative bg-white rounded-lg shadow-md">
                    <button type="button"
                        class="absolute top-3 right-2.5 text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center"
                        data-modal-hide="updateSuccessModal">
                        <svg aria-hidden="true" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                                clip-rule="evenodd"></path>
                        </svg>
                        <span class="sr-only">Fechar</span>
                    </button>

                    <div class="p-6 space-y-4 text-center">
                        <svg class="w-12 h-12 text-green-500 mx-auto" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.707a1 1 0 00-1.414 0L9 11.586 7.707 10.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4a1 1 0 000-1.414z"
                                clip-rule="evenodd"></path>
                        </svg>
                        <h3 class="text-xl font-semibold text-green-600">{{ session('success')['title'] }}</h3>
                        <p class="text-sm text-gray-500 ">{{ session('success')['message'] }}</p>
                        <button type="button"
                            class="mt-4 bg-green-500 hover:bg-green-600 text-white font-medium py-2 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-300 "
                            data-modal-hide="updateSuccessModal">Fechar</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
    <!-- Modal de Erro: campos em falta -->
    @if (session('campos_em_falta'))
        <div id="updadeErrorModal" tabindex="-1" aria-hidden="true"
            class="fixed inset-0 z-50 hidden w-full min-h-screen flex items-center justify-center p-4 overflow-y-hidden">
            <div class="relative p-4 w-full max-w-md ">
                <div class="relative bg-white rounded-lg shadow-md">
                    <button type="button"
                        class="absolute top-3 right-2.5 text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm p-1.5 ml-auto inline-flex items-center"
                        data-modal-hide="updadeErrorModal">
                        <svg aria-hidden="true" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                                clip-rule="evenodd"></path>
                        </svg>
                        <span class="sr-only">Fechar</span>
                    </button>

                    <div class="p-6 space-y-4 text-center">
                        <svg class="w-12 h-12 text-red-500 mx-auto" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm-1-5V7a1 1 0 112 0v6a1 1 0 11-2 0zm0 4a1 1 0 112 0 1 1 0 01-2 0z"
                                clip-rule="evenodd"></path>
                        </svg>
                        <h3 class="text-xl font-semibold text-red-600">
                            {{ session('campos_em_falta')['title'] ?? 'Campos em falta' }}</h3>
                        <p class="text-sm text-gray-500 ">{{ session('campos_em_falta')['message'] ?? '' }}</p>
                        <ul class="text-left max-h-48 overflow-auto px-4 py-2 space-y-1 text-sm text-gray-700">
                            @foreach (session('campos_em_falta')['fields'] ?? [] as $key => $label)
                                <li class="flex items-center gap-2"><span class="font-medium">•</span> {{ $label }}
                                </li>
                            @endforeach
                        </ul>
                        <div class="flex justify-center gap-2">
                            <button type="button" id="focusFirstMissing"
                                class="mt-4 bg-red-500 hover:bg-red-600 text-white font-medium py-2 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-300 "
                                data-modal-hide="updadeErrorModal">Ir para o primeiro campo</button>
                            <button type="button"
                                class="hidden mt-4 bg-gray-200 hover:bg-gray-300 text-gray-800 font-medium py-2 px-4 rounded-lg focus:outline-none"
                                data-modal-hide="updadeErrorModal">Fechar</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
    <!-- Formulário em telas (Mobile e Desktop) -->
    <div class="siga-ficha">
        <h1 class="siga-titulo">{{ __('Dados pessoais') }}</h1>

        <form action="{{ route('atualizar_dados_pessoais_submit') }}" method="post">
            @csrf
            <!-- Dados Gerais -->
            <div class="space-y-4 py-4">
                <div>
                    <h2 class="text-gray-900 text-lg md:text-xl  mb-4 font-medium">Dados Gerais</h2>
                </div>

                <!-- Nome do Pai -->
                <div class="">
                    <label for="nome_pai" class="block py-1 text-sm md:text-base font-medium text-gray-700">Nome
                        do
                        Pai</label>

                    <input type="text" id="nome_pai" name="nome_pai" value="{{ session('estudante')[0]['pai'] }}"
                        class="border border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base"
                        placeholder="Nome do pai">
                </div>

                <!-- Nome da Mãe -->
                <div class="">
                    <label for="nome_mae" class="block py-1 text-sm md:text-base font-medium text-gray-700">Nome
                        da
                        Mãe</label>
                    <input type="text" id="nome_mae" name="nome_mae" value="{{ session('estudante')[0]['mae'] }}"
                        class="border border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base"
                        placeholder="Nome da mãe">
                </div>


                <div class="flex flex-col md:flex-row items-start justify-between gap-4">
                    <!-- Tipo de documento -->
                    <div class="w-full">
                        <label for="tipo_documento" class="block py-1 text-sm md:text-base font-medium text-gray-700">Tipo
                            de
                            documento
                        </label>

                        @php
                            $tipo_documento = session('estudante')[0]['identificacao'];
                        @endphp

                        <select name="identificacao" id="tipo_documento"
                            class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base">
                            <option value="">Seleciona o tipo de documento</option>
                            <option value="BI" {{ $tipo_documento == 'BI' ? 'selected' : '' }}>BI</option>
                            <option value="DIRE" {{ $tipo_documento == 'DIRE' ? 'selected' : '' }}>DIRE</option>
                            <option value="Passaporte" {{ $tipo_documento == 'passaporte' ? 'selected' : '' }}>Passaporte
                            </option>

                        </select>
                    </div>

                    <!-- Número do documento -->
                    <div class="w-full">
                        <label for="numidentificacao"
                            class="block py-1 text-sm md:text-base font-medium text-gray-700">Número
                            do documento </label>
                        <input type="text" id="numIdentificacao" name="numIdentificacao"
                            value="{{ session('estudante')[0]['numIdentificacao'] }}"
                            class="border border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base"
                            placeholder="Número do documento">
                    </div>

                </div>

                <div class="flex flex-col md:flex-row items-start justify-between gap-4">

                    <!-- Local de emissão -->
                    <div class="w-full">
                        <label for="localEmissao" class="block py-1 text-sm md:text-base font-medium text-gray-700">Local
                            de emissão </label>
                        <input type="text" id="localEmissao" name="localEmissao"
                            value="{{ session('estudante')[0]['localemissao'] ?? '' }}"
                            class="border border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base"
                            placeholder="Local de emissão">
                    </div>

                    <!-- Local de emissão -->

                    <div class="w-full">
                        <label for="dataEmissao" class="block py-1 text-sm md:text-base font-medium text-gray-700">Data de
                            emissão </label>
                        <input type="date" id="dataEmissao" name="dataEmissao"
                            value="{{ date_format(date_create(session('estudante')[0]['dataEmissao']), 'Y-m-d') ?? '' }}"
                            placeholder="Data de emissão"
                            class="border border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500
                            block py-2 w-full px-4 text-sm md:text-base">
                    </div>

                </div>

                {{-- ****************************************************************************** --}}
                {{-- {{dd(session('estudante'));}} --}}
                <!-- Distrito Actual -->
                <div class="flex flex-col md:flex-row items-start justify-between gap-4">
                    <div class="w-full">
                        <label for="provincia_nascimento"
                            class="block py-1 text-sm md:text-base font-medium text-gray-700">Provincia de
                            Nascimento</label>

                        @php
                            $provincia_nascimento = session('estudante')[0]['provincia'];
                        @endphp

                        <select name="provincia_nascimento" id="provincia_nascimento"
                            class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base">
                            <option value="">Seleciona a provincia onde nasceu</option>
                            @foreach ($data['data']['provinces'] as $p)
                                @if ($p['pais'] === session('estudante')[0]['pais'])
                                    <option value={{ $p['provinciastamp'] }}
                                        {{ $p['provincia'] === $provincia_nascimento ? 'selected' : '' }}>
                                        {{ $p['provincia'] }}</option>
                                @endif
                            @endforeach

                        </select>
                    </div>
                    {{-- {{dd(session('estudante')[0]);}} --}}
                    <div class="w-full">
                        <label for="distrito_nascimento"
                            class="block py-1 text-sm md:text-base font-medium text-gray-700">Distrito
                            Nascimento</label>

                        <select name="distrito_nascimento" id="distrito_nascimento"
                            class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base">


                            <option value="">Seleciona o distrito onde nasceu</option>
                            @foreach ($data['data']['districts'] as $d)
                                @if ($d['distrito'] === session('estudante')[0]['nascDistrito'])
                                    <option value={{ $d['distritostamp'] }}
                                        {{ $d['distrito'] === session('estudante')[0]['nascDistrito'] ? 'selected' : '' }}>
                                        {{ $d['distrito'] }}</option>
                                @endif
                            @endforeach

                        </select>
                    </div>
                </div>


                {{-- ****************************************************************************** --}}

            </div>

            <!-- Endereço Actual -->
            <div class="space-y-4 py-4">
                <div>
                    <h2 class="text-gray-900 text-lg md:text-xl  mb-4 font-medium">Endereço Actual</h2>
                </div>

                <div class="flex flex-col md:flex-row items-start justify-between gap-4">
                    <!-- Província Actual -->
                    <div class="w-full">
                        <label for="provincia_atual"
                            class="block py-1 text-sm md:text-base font-medium text-gray-700">Província
                            Actual</label>

                        @php
                            $provincia_atual = session('estudante')[0]['provincia_residencia'];
                        @endphp
                        <select name="provincia_atual" id="provincia_atual"
                            class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base">
                            <option value="">Seleciona a provincia actual</option>
                            @foreach ($data['data']['provinces'] as $p)
                                @if ($p['pais'] === session('estudante')[0]['pais'])
                                    <option value={{ $p['provinciastamp'] }}
                                        {{ $p['provincia'] === $provincia_atual ? 'selected' : '' }}>
                                        {{ $p['provincia'] }}</option>
                                @endif
                            @endforeach

                        </select>
                    </div>


                    <!-- Distrito Actual -->
                    <div class="w-full">
                        <label for="distrito_atual"
                            class="block py-1 text-sm md:text-base font-medium text-gray-700">Distrito
                            Actual</label>

                        @php
                            $distrito_atual = session('estudante')[0]['distrito_residencia'];
                        @endphp
                        <select name="distrito_atual" id="distrito_atual"
                            class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base">
                            <option value="">Seleciona o distrito actual</option>

                            @foreach ($data['data']['districts'] as $d)
                                @if ($d['distrito'] === session('estudante')[0]['resDist'])
                                    <option value={{ $d['distritostamp'] }}
                                        {{ $d['distrito'] === $distrito_atual ? 'selected' : '' }}>
                                        {{ $d['distrito'] }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex flex-col md:flex-row items-start justify-between gap-4">
                    <!-- Posto Administrativo Actual -->
                    <div class="w-full">
                        <label for="posto_administrativo_atual"
                            class="block py-1 text-sm md:text-base font-medium text-gray-700">Posto
                            Administrativo Actual</label>

                        @php
                            $posto_administrativo_atual = '';
                        @endphp
                        <select name="posto_administrativo_atual" id="posto_administrativo_atual"
                            class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base">
                            <option value="">Seleciona o posto administrativo actual</option>

                        </select>
                    </div>

                    <!-- Localidade Actual -->
                    <div class="w-full">
                        <label for="localidade_atual"
                            class="block py-1 text-sm md:text-base font-medium text-gray-700">Localidade
                            Actual</label>


                        @php
                            $localidade_atual = '';
                        @endphp
                        <select name="localidade_atual" id="localidade_atual"
                            class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base">
                            <option value="">Seleciona a localidade actual</option>


                        </select>
                    </div>
                </div>

                <!-- Bairro Actual -->
                <div class="w-full">
                    <label for="bairro_atual" class="block py-1 text-sm md:text-base font-medium text-gray-700">Bairro
                        Actual</label>
                    <input type="text" name="bairro_atual" value="{{ session('estudante')[0]['bairro'] }}"
                        class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base"
                        placeholder="Bairro actual">
                </div>

                <div class="flex flex-col md:flex-row items-start justify-between gap-4">
                    <!-- Número de Quarteirão -->
                    <div class="w-full">
                        <label for="numero_quarteirao"
                            class="block py-1 text-sm md:text-base font-medium text-gray-700">Número
                            de
                            Quarteirão</label>
                        <input type="text" name="numero_quarteirao"
                            value="{{ session('estudante')[0]['quarteirao'] }}"
                            class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base"
                            placeholder="Número de quarteirão">
                    </div>
                    <!-- Número da Casa -->
                    <div class="w-full">
                        <label for="numero_casa" class="block py-1 text-sm md:text-base font-medium text-gray-700">Número
                            da
                            Casa</label>
                        <input type="text" name="numero_casa" value="{{ session('estudante')[0]['numero_casa'] }}"
                            class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base"
                            placeholder="Número da casa">
                    </div>
                </div>


            </div>

            <!-- Caso de Emergência -->
            <div class="space-y-4 py-4">
                <div>
                    <h2 class="text-gray-900 text-lg md:text-xl  mb-4 font-medium">Caso de Emergência</h2>
                </div>

                <div class="flex flex-col md:flex-row items-start justify-between gap-4">
                    <!-- Nome de emergência -->
                    <div class="w-full">
                        <label for="nome_emergencia"
                            class="block py-1 text-sm md:text-base font-medium text-gray-700">Nome de
                            Emergência</label>
                        <input type="text" name="nome_emergencia"
                            value="{{ session('estudante')[0]['numero_casa'] }}"
                            class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base"
                            placeholder="Nome de emergência">
                    </div>

                    <!-- Grau Parentesco -->
                    <div class="w-full">
                        <label for="grau_parentesco"
                            class="block py-1 text-sm md:text-base font-medium text-gray-700">Grau
                            Parentesco</label>
                        @php
                            $grau_parentesco = session('estudante')[0]['grau_parentesco'] ?? null;
                        @endphp
                        <select name="grau_parentesco"
                            class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base">
                            <option
                                value="{{ !empty(session('estudante')[0]['grau_parentesco']) ? session('estudante')[0]['grau_parentesco'] : '' }}">
                                {{ !empty(session('estudante')[0]['grau_parentesco']) ? session('estudante')[0]['grau_parentesco'] : 'Seleciona o grau parentesco' }}
                            </option>
                            <option value="Conjuge" {{ $grau_parentesco === 'Conjuuge' ? 'selected' : '' }}>Conjuge
                            </option>
                            <option value="Pai" {{ $grau_parentesco === 'Pai' ? 'selected' : '' }}>Pai</option>
                            <option value="Mãe" {{ $grau_parentesco === 'Mãe' ? 'selected' : '' }}>Mãe</option>
                            <option value="Filho(a)" {{ $grau_parentesco === 'Filho(a)' ? 'selected' : '' }}>Filho(a)
                            </option>
                            <option value="Avô" {{ $grau_parentesco === 'Avô' ? 'selected' : '' }}>Avô</option>
                            <option value="Avó" {{ $grau_parentesco === 'Avó' ? 'selected' : '' }}>Avó</option>
                            <option value="Tio(a)" {{ $grau_parentesco === 'Tio(a)' ? 'selected' : '' }}>Tio(a)
                            </option>
                            <option value="Irmão" {{ $grau_parentesco === 'Irmão' ? 'selected' : '' }}>Irmão</option>
                            <option value="Irmã" {{ $grau_parentesco === 'Irmã' ? 'selected' : '' }}>Irmã</option>
                            <option value="Outro" {{ $grau_parentesco === 'Outro' ? 'selected' : '' }}>Outro</option>
                        </select>
                    </div>
                </div>

                <div class="flex flex-col md:flex-row items-start justify-between gap-4">
                    <!-- Contacto principal -->
                    <div class="w-full">
                        <label for="contato_principal"
                            class="block py-1 text-sm md:text-base font-medium text-gray-700">Contacto
                            Principal</label>
                        <input type="text" name="contato_principal" value="{{ session('estudante')[0]['contacto'] }}"
                            class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base"
                            placeholder="Contacto principal">
                    </div>

                    <!-- Contacto alternativo -->
                    <div class="w-full">
                        <label for="contato_alternativo"
                            class="block py-1 text-sm md:text-base font-medium text-gray-700">Contacto
                            Alternativo</label>
                        <input type="text" name="contato_alternativo"
                            value="{{ session('estudante')[0]['numero_casa'] }}"
                            class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base"
                            placeholder="Contacto alternativo">
                    </div>
                </div>

                <!-- R/Avenida -->
                <div class="w-full">
                    <label for="r_avenida"
                        class="block py-1 text-sm md:text-base font-medium text-gray-700">R/Avenida</label>
                    <input type="text" name="r_avenida"
                        class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base"
                        placeholder="R/Avenida">
                </div>



            </div>

            <!-- Informação Ocupacional -->
            <div class="space-y-4 py-4">
                <div>
                    <h2 class="text-gray-900 text-lg md:text-xl  mb-4 font-medium">Informação Ocupacional</h2>
                </div>


                <div class="flex flex-col md:flex-row items-start justify-between gap-4">
                    <!-- Ocupação Actual -->
                    <div class="w-full">
                        <label for="ocupacao_atual"
                            class="block py-1 text-sm md:text-base font-medium text-gray-700">Ocupação
                            Actual</label>
                        <input type="text" name="ocupacao_atual"
                            class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base"
                            placeholder="Ocupação actual">
                    </div>

                    <!-- Entidade empragadora -->
                    <div class="w-full">
                        <label for="entidade_empregadora"
                            class="block py-1 text-sm md:text-base font-medium text-gray-700">Entidade
                            Empragadora</label>
                        <input type="text" name="entidade_empregadora"
                            class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base"
                            placeholder="Entidade empragadora">
                    </div>
                </div>

                <div class="flex flex-col md:flex-row items-start justify-between gap-4">
                    <!-- Local de Trabalho -->
                    <div class="w-full">
                        <label for="local_trabalho"
                            class="block py-1 text-sm md:text-base font-medium text-gray-700">Local de
                            Trabalho</label>
                        <input type="text" name="local_trabalho"
                            class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base"
                            placeholder="Local de Trabalho">
                        {{-- <select name="local_trabalho"
                                    class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base">
                                    <option value="">Local de trabalho</option>
                                </select> --}}
                    </div>

                    <!-- Regime contratual -->
                    @php
                        $regime = '';
                    @endphp
                    <div class="w-full">
                        <label for="regime_contratual"
                            class="block py-1 text-sm md:text-base font-medium text-gray-700">Regime
                            Contratual</label>
                        <select name="regime_contratual"
                            class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base">
                            <option value="">Regime contratual</option>
                            <option value="Precário" {{ $regime === 'Precário' ? 'selected' : '' }}>Precário</option>
                            <option value="Efectivo" {{ $regime === 'Efectivo' ? 'selected' : '' }}>Efectivo</option>
                            <option value="Conta própria" {{ $regime === 'Conta própria' ? 'selected' : '' }}>Conta
                                própria</option>
                        </select>
                    </div>
                </div>


            </div>

            <!-- Informação Adicional -->
            <div class="space-y-4 py-4">
                <div>
                    <h2 class="text-gray-900 text-lg md:text-xl  mb-4 font-medium">Informação Adicional</h2>
                </div>


                <div class="flex flex-col md:flex-row items-start justify-between gap-4">

                    @php
                        $recurso = '';
                    @endphp
                    <div class="w-full">
                        <label for="recurso_didatico"
                            class="block py-1 text-sm md:text-base font-medium text-gray-700">Recurso
                            Didático</label>
                        <select name="recurso_didatico"
                            class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base">
                            <option value="">Selecione o recurso didático</option>
                            <option value="Computados" {{ $recurso === 'Computados' ? 'selected' : '' }}>Computados
                            </option>
                            <option value="Tablet" {{ $recurso === 'Tablet' ? 'selected' : '' }}>Tablet</option>
                            <option value="Smartphone" {{ $recurso === 'Smartphone' ? 'selected' : '' }}>Smartphone
                            </option>
                        </select>
                    </div>
                    <!-- Necessidade Especial -->
                    @php
                        $nespecial = '';
                    @endphp
                    <div class="w-full">
                        <label for="necessidade_especial"
                            class="block py-1 text-sm md:text-base font-medium text-gray-700">Necessidade
                            especial</label>
                        <select name="necessidade_especial"
                            class="border-gray-300 text-gray-900 rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block py-2 w-full px-4 text-sm md:text-base">
                            <option value="">Selecione a necessidade especial se for aplicavél</option>
                            <option value="Cadeirante" {{ $nespecial === 'Cadeirante' ? 'selected' : '' }}>Cadeirante
                            </option>
                            <option value="Dificiente visual" {{ $nespecial === 'Dificiente visual' ? 'selected' : '' }}>
                                Dificiente
                                visual</option>
                            <option value="Outros" {{ $nespecial === 'Outros' ? 'selected' : '' }}>Outros</option>
                        </select>
                    </div>
                </div>



            </div>
            <input type="hidden" name="email" value="{{ session('user')['email'] }}">

            <div class="flex justify-end gap-4 my-6">
                <!-- Botão Atualizar -->
                <button type="submit"
                    class="bg-cyan-500 hover:bg-cyan-600 text-white border border-cyan-500 rounded-lg px-6 py-2 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2 transition duration-200 ease-in-out">
                    Atualizar
                </button>

                <!-- Botão Cancelar -->
                <button type="button" id="btn-cancelar"
                    class="bg-gray-500 hover:bg-gray-600 text-white border border-gray-500 rounded-lg px-6 py-2 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition duration-200 ease-in-out">
                    Cancelar
                </button>
            </div>
        </form>

    </div>


    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // helper to show modal even if Flowbite/Modal not available globally
            function showModalElement(modalElement) {
                try {
                    if (typeof Modal !== 'undefined') {
                        const modal = new Modal(modalElement);
                        modal.show();
                        return;
                    }
                } catch (e) {
                    // ignore and fallback to manual
                }

                // fallback: remove hidden and set display
                modalElement.classList.remove('hidden');
                modalElement.style.display = 'block';
                modalElement.setAttribute('aria-hidden', 'false');
                document.body.classList.add('overflow-hidden');
            }

            // click handlers for elements with data-modal-hide (fallback)
            document.body.addEventListener('click', function(e) {
                const btn = e.target.closest('[data-modal-hide]');
                if (!btn) return;
                const modalId = btn.getAttribute('data-modal-hide');
                const modalEl = document.getElementById(modalId);
                if (!modalEl) return;
                // if Flowbite Modal exists, use it
                try {
                    if (typeof Modal !== 'undefined') {
                        const instance = Modal.getInstance ? Modal.getInstance(modalEl) : null;
                        if (instance && instance.hide) {
                            instance.hide();
                            return;
                        }
                    }
                } catch (err) {
                    // continue to fallback
                }
                modalEl.classList.add('hidden');
                modalEl.style.display = 'none';
                modalEl.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('overflow-hidden');
            });
            // Mostrar modal de sucesso apenas se existir a sessão
            @if (session('success'))
                (function() {
                    const modalElement = document.getElementById('updateSuccessModal');
                    console.log('DEBUG: session success present - attempting to show updateSuccessModal', !!
                        modalElement);
                    if (modalElement) {
                        console.log('DEBUG: calling showModalElement for updateSuccessModal');
                        showModalElement(modalElement);
                    }
                })();
            @else
                console.log('DEBUG: session success not present');
            @endif

            // Mostrar modal de campos em falta e realçar campos correspondentes
            @if (session('campos_em_falta'))
                (function() {
                    const modalElement = document.getElementById('updadeErrorModal');
                    console.log('DEBUG: session campos_em_falta present - updadeErrorModal element?', !!
                        modalElement, @json(session('campos_em_falta')));
                    if (!modalElement) return;
                    console.log('DEBUG: calling showModalElement for updadeErrorModal');
                    showModalElement(modalElement);

                    const missingFields = @json(array_keys(session('campos_em_falta')['fields'] ?? []));

                    const fieldMap = {
                        'pai' : 'nome_pai',
                        'mae' : 'nome_mae',
                        'identificacao' : 'tipo_documento',
                        'numIdentificacao' : 'numIdentificacao',
                        'localEmissao' : 'localEmissao',
                        'dataEmissao' : 'dataEmissao',
                        'resProv' : 'provincia_atual',
                        'resDist' : 'distrito_atual',
                        'resBairro' : 'bairro_atual',
                        'grauPeremerge' : 'grau_parentesco',
                        'conPrinc' : 'contato_principal',
                        'conAlter' : 'contato_alternativo',
                        'resAvenida' : 'r_avenida',
                        'NomePeemerge' : 'nome_emergencia',
                    };

                    let firstEl = null;
                    missingFields.forEach(function(f) {
                        const mapped = fieldMap[f] || f;
                        let el = document.getElementById(mapped) || document.querySelector('[name="' +
                            mapped + '"]');
                        if (el) {
                            el.classList.add('missing-field-highlight', 'ring', 'ring-2',
                                'ring-red-500');
                            // remover destaque ao focar/alterar
                            el.addEventListener('focus', function handler() {
                                el.classList.remove('missing-field-highlight', 'ring', 'ring-2',
                                    'ring-red-500');
                                el.removeEventListener('focus', handler);
                            });
                            if (!firstEl) firstEl = el;
                        }
                    });

                    if (firstEl) {
                        firstEl.scrollIntoView({
                            behavior: 'smooth',
                            block: 'center'
                        });
                        if (typeof firstEl.focus === 'function') firstEl.focus();
                    }

                    const btn = document.getElementById('focusFirstMissing');
                    if (btn && firstEl) {
                        btn.addEventListener('click', function() {
                            if (typeof firstEl.focus === 'function') firstEl.focus();
                            firstEl.scrollIntoView({
                                behavior: 'smooth',
                                block: 'center'
                            });
                        });
                    }
                })();
            @endif

        });
    </script>
    {{-- {{dd(session('htmlx'));}} --}}
    <script>
        $(document).ready(function() {
            $('#provincia_nascimento').change(function() {
                let frequencia = jQuery(this).val();
                /* alert(result); */

                jQuery.ajax({
                    type: 'post',
                    url: "{{ route('combos') }}",
                    data: 'provinciastamp=' + frequencia + '&_token={{ csrf_token() }}',
                    success: function(result) {
                        console.log('Resposta bem sucedida');
                        $('#distrito_nascimento').html(result)
                    },
                    error: function(xhr, status, error) {
                        console.error('Estado: ' + status);
                        console.error('erro: ' + error);
                        console.error('Resposta de estatus do servidor: ' + xhr.status);
                        console.error('Resposta servidor: ' + xhr.responseText);

                    }
                });
            });
            $('#distrito_nascimento').change(function() {
                let frequencia = jQuery(this).val();
                /* alert(result); */

                jQuery.ajax({
                    type: 'post',
                    url: "{{ route('combos') }}",
                    data: 'distritostamp=' + frequencia + '&_token={{ csrf_token() }}',
                    success: function(result) {
                        console.log('Resposta bem sucedida');
                        $('#posto_administrativo_nascimento').html(result)
                    },
                    error: function(xhr, status, error) {
                        console.error('Estado: ' + status);
                        console.error('erro: ' + error);
                        console.error('Resposta de estatus do servidor: ' + xhr.status);
                        console.error('Resposta servidor: ' + xhr.responseText);

                    }
                });
            });
            $('#posto_administrativo_nascimento').change(function() {
                let frequencia = jQuery(this).val();
                /* alert(result); */

                jQuery.ajax({
                    type: 'post',
                    url: "{{ route('combos') }}",
                    data: 'postadmstamp=' + frequencia + '&_token={{ csrf_token() }}',
                    success: function(result) {
                        console.log('Resposta bem sucedida');
                        $('#localidade_nascimento').html(result)
                    },
                    error: function(xhr, status, error) {
                        console.error('Estado: ' + status);
                        console.error('erro: ' + error);
                        console.error('Resposta de estatus do servidor: ' + xhr.status);
                        console.error('Resposta servidor: ' + xhr.responseText);

                    }
                });
            });
            $('#provincia_atual').change(function() {
                let frequencia = jQuery(this).val();
                /* alert(result); */

                jQuery.ajax({
                    type: 'post',
                    url: "{{ route('combos') }}",
                    data: 'provinciastamp=' + frequencia + '&_token={{ csrf_token() }}',
                    success: function(result) {
                        console.log('Resposta bem sucedida');
                        $('#distrito_atual').html(result)
                    },
                    error: function(xhr, status, error) {
                        console.error('Estado: ' + status);
                        console.error('erro: ' + error);
                        console.error('Resposta de estatus do servidor: ' + xhr.status);
                        console.error('Resposta servidor: ' + xhr.responseText);

                    }
                });
            });
            $('#distrito_atual').change(function() {
                let frequencia = jQuery(this).val();
                /* alert(result); */

                jQuery.ajax({
                    type: 'post',
                    url: "{{ route('combos') }}",
                    data: 'distritostamp=' + frequencia + '&_token={{ csrf_token() }}',
                    success: function(result) {
                        console.log('Resposta bem sucedida');
                        $('#posto_administrativo_atual').html(result)
                    },
                    error: function(xhr, status, error) {
                        console.error('Estado: ' + status);
                        console.error('erro: ' + error);
                        console.error('Resposta de estatus do servidor: ' + xhr.status);
                        console.error('Resposta servidor: ' + xhr.responseText);

                    }
                });
            });
            $('#posto_administrativo_atual').change(function() {
                let frequencia = jQuery(this).val();
                /* alert(result); */

                jQuery.ajax({
                    type: 'post',
                    url: "{{ route('combos') }}",
                    data: 'postadmstamp=' + frequencia + '&_token={{ csrf_token() }}',
                    success: function(result) {
                        console.log('Resposta bem sucedida');
                        $('#localidade_atual').html(result)
                    },
                    error: function(xhr, status, error) {
                        console.error('Estado: ' + status);
                        console.error('erro: ' + error);
                        console.error('Resposta de estatus do servidor: ' + xhr.status);
                        console.error('Resposta servidor: ' + xhr.responseText);

                    }
                });
            });
            $('#btn-cancelar').click(function() {
                window.history.back();
            });
        });

        // $(document).ready(function() {

        //     $('#provincia_nascimento').change(function() {
        //         var provincia = $(this).val();

        //         $.ajax({
        //             url: "{{ route('combos') }}",
        //             type: 'GET',
        //             data: {
        //                 provinciastamp: provincia
        //             },
        //             success: function(response) {
        //                 alert(response);
        //             },
        //             error: function(error) {
        //                 alert('erro ' + error);
        //             },


        //         });
        //     });
        // });
    </script>
@endsection
