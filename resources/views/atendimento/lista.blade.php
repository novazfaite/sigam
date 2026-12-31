@use('App\Support\TextoAcademico')
@use('App\Support\TextoAtendimento')
<header class="atd-cabecalho">
    <div>
        <h1 id="atd-titulo">{{ __($tituloArea) }}</h1>
        <p>{{ $documentos ? __('Entregue um documento ou acompanhe um pedido já submetido. Consulte o estado, o sector responsável e o despacho.') : __('Abra um ticket, escolha a área de atendimento e acompanhe as respostas da equipa.') }}</p>
    </div>
    <a class="atd-botao" href="{{ route('atendimento.novo', $rotaAtendimento) }}">
        @include('partials.icone', ['icone' => $documentos ? 'pedido' : 'mensagem']) {{ __($novo) }}
    </a>
</header>
@if ($documentos)
    <div class="atd-aviso">
        <strong>{{ __('Teste, exame ou serviço com taxa?') }}</strong> {{ __('Use o catálogo de pedidos para indicar a disciplina e a frequência.') }}
        <a class="atd-link" href="{{ route('pedidos') }}">{{ __('Ir para Secretaria → Pedidos') }}</a>
    </div>
@else
    <button type="button" class="atd-link" data-abrir-assistente hidden>{{ __('Consultar o assistente antes de abrir um ticket') }}</button>
@endif
<div class="atd-painel">
    @if ($erro)
        <p role="alert" class="atd-vazio">{{ __($erro) }}
            <a class="atd-link" href="{{ route('atendimento.lista', $rotaAtendimento) }}">{{ __('Voltar a consultar') }}</a>
        </p>
    @elseif (!$itens)
        <div class="atd-vazio">
            @include('partials.icone', ['icone' => $documentos ? 'pedido' : 'mensagem'])
            <h2>{{ $documentos ? __('Ainda não tem documentos em acompanhamento.') : __('Ainda não abriu um ticket.') }}</h2>
            <p>{{ $documentos ? __('Quando fizer um pedido, poderá consultar aqui o sector responsável e o histórico.') : __('Os tickets que abrir com este perfil e as respostas da equipa ficarão disponíveis aqui.') }}</p>
        </div>
    @else
        <div data-atd-lista>
            <div class="atd-filtros" data-atd-filtros hidden>
                <label>{{ __('Pesquisar') }} <input type="search" placeholder="{{ __('Número, assunto, categoria ou sector') }}" maxlength="180"></label>
                <label>{{ __('Estado') }}
                    <select>
                        <option value="">{{ __('Todos os estados') }}</option>
                        @foreach (collect($itens)->pluck('estado')->unique()->sort() as $estado)
                            <option value="{{ $estado }}">{{ TextoAcademico::estado($estado) }}</option>
                        @endforeach
                    </select>
                </label>
                <output aria-live="polite" data-de="{{ __('de') }}"></output>
            </div>
            <ul>
                @foreach ($itens as $registo)
                    <li data-estado="{{ $registo['estado'] }}"
                        data-pesquisa="{{ $registo['assunto'] }} {{ $registo['categoria'] }} {{ $registo['sector'] }}">
                        <a class="atd-linha" href="{{ route('atendimento.detalhe', $rotaAtendimento + ['id' => $registo['id']]) }}">
                            <div>
                                <small>{{ $registo['numero'] }} · {{ TextoAcademico::campo($registo, 'categoria') }}</small>
                                <h2>{{ TextoAtendimento::assunto($registo) }}</h2>
                            </div>
                            <div>
                                <span class="atd-estado">{{ TextoAcademico::estado($registo['estado']) }}</span>
                                <p>{{ TextoAcademico::campo($registo, 'sector') }}</p>
                            </div>
                            <div>
                                <small>{{ __('Última alteração') }}</small>
                                <time datetime="{{ $registo['actualizado_em'] }}">{{ $dataLocal($registo['actualizado_em']) }}</time>
                            </div>
                            @include('partials.icone', ['icone' => 'avancar'])
                        </a>
                    </li>
                @endforeach
            </ul>
            <p class="atd-vazio" data-atd-vazio hidden>{{ __('Nenhum registo corresponde à pesquisa. Altere os filtros.') }}</p>
        </div>
    @endif
</div>
