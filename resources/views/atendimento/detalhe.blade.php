@use('App\Support\TextoAcademico')
@use('App\Support\TextoAtendimento')
<header class="atd-cabecalho">
    <div>
        <small>{{ $item['numero'] }} · {{ TextoAcademico::campo($item, 'categoria') }}</small>
        <h1 id="atd-titulo">{{ TextoAtendimento::assunto($item) }}</h1>
    </div>
    <a class="atd-link" href="{{ route('atendimento.detalhe', $rotaAtendimento + ['id' => $item['id']]) }}">{{ __('Actualizar') }}</a>
</header>
<div class="atd-processo">
    <aside class="atd-painel atd-ficha">
        <div>
            <h2>{{ __('Estado actual') }}</h2>
            <span class="atd-estado">{{ TextoAcademico::estado($item['estado']) }}</span>
        </div>
        <dl>
            <dt>{{ __('Sector responsável') }}</dt>
            <dd>{{ TextoAcademico::campo($item, 'sector') }}</dd>
            <dt>{{ __('Submissão') }}</dt>
            <dd>{{ $dataLocal($item['criado_em']) }}</dd>
            <dt>{{ __('Última alteração') }}</dt>
            <dd>{{ $dataLocal($item['actualizado_em']) }}</dd>
        </dl>
        @if ($item['nome_anexo'])
            <a class="atd-link" href="{{ route('atendimento.anexo', $rotaAtendimento + ['id' => $item['id']]) }}" download>
                {{ __('Descarregar PDF') }} · {{ $item['nome_anexo'] }}
            </a>
        @endif
        @if ($documentos && $item['pedido_academico'])
            @if ($item['estado'] === 'Aprovado · aguarda pagamento')
                <p>{{ __('Consulte a referência e o valor da taxa antes de efectuar o pagamento.') }}</p>
                <a class="atd-link" href="{{ route('financa') }}">{{ __('Consultar situação financeira →') }}</a>
            @elseif (in_array($item['estado'], ['Pago · aguarda marcação', 'Marcado'], true))
                <p>{{ $item['estado'] === 'Marcado' ? __('Confira a data, a hora e a sala no histórico.') : __('Pagamento confirmado. Aguarde a marcação pelo Registo Académico.') }}</p>
                <a class="atd-link" href="{{ route('home', ['vista_agenda' => 'estudante']) }}">{{ __('Consultar agenda →') }}</a>
            @endif
        @endif
    </aside>
    <section class="atd-painel atd-percurso">
        <h2>{{ $documentos ? __('Percurso do documento') : __('Histórico do atendimento') }}</h2>
        <ol>
            @foreach (collect($historico)->sortBy('id') as $passo)
                <li>
                    <div>
                        <strong>{{ TextoAcademico::estado($passo['estado']) }}</strong>
                        <time datetime="{{ $passo['data'] }}">{{ $dataLocal($passo['data']) }}</time>
                    </div>
                    <small>{{ TextoAtendimento::autor($passo) }} · {{ TextoAcademico::campo($passo, 'sector') }}</small>
                    @if ($passo['mensagem'])
                        <p>{{ TextoAtendimento::mensagem($item, $passo) }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
        @php $reabrir = !$documentos && $item['pode_reabrir']; @endphp
        @if ($item['pode_responder'] || $reabrir)
            <form method="post" class="atd-form" data-atd-envio
                  action="{{ route('atendimento.responder', $rotaAtendimento + ['id' => $item['id'], 'accao' => $reabrir ? 'reabrir' : 'responder']) }}">
                @csrf
                <input type="hidden" name="versao" value="{{ $item['versao'] }}">
                <label>{{ $reabrir ? __('O que ficou por resolver?') : __('A sua resposta') }}
                    <textarea name="mensagem" maxlength="3000" rows="4" required
                        placeholder="{{ __('Não inclua senhas nem códigos de confirmação.') }}">{{ old('mensagem') }}</textarea>
                </label>
                <div class="atd-acoes">
                    <button class="atd-botao" type="submit">{{ $reabrir ? __('Reabrir ticket') : __('Enviar resposta') }}</button>
                </div>
            </form>
        @endif
    </section>
</div>
