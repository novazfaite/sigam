@php($vistaSala = ['vista_agenda' => $perfilAgenda])
<dialog class="sala-aula" data-sala-aula aria-labelledby="titulo-sala-aula"
    data-consultar="{{ route('agenda.sala.consultar', $vistaSala) }}"
    data-mensagem="{{ route('agenda.sala.mensagem', $vistaSala) }}"
    data-descarregar="{{ route('agenda.sala.descarregar', $vistaSala) }}"
    @if ($perfilAgenda === 'professor')
        data-tarefa="{{ route('agenda.sala.tarefa', $vistaSala) }}"
        data-material="{{ route('agenda.sala.material', $vistaSala) }}"
        data-remover="{{ route('agenda.sala.remover', $vistaSala) }}"
    @endif>
    <header class="sala-topo">
        <div>
            <div class="sala-linha">
                @include('partials.icone', ['icone'=>'livro'])
                <strong>{{ __('Sala de aula') }}</strong>
                <span data-sala-estado role="status"></span>
                @if ($perfilAgenda === 'professor')
                    <button type="button" data-sala-sumario class="sala-botao" aria-haspopup="dialog" hidden>
                        {{ __('Sumário da aula') }}
                    </button>
                @endif
            </div>
            <h2 id="titulo-sala-aula" data-sala-titulo></h2>
            <p data-sala-legenda></p>
        </div>
        <button type="button" data-sala-fechar aria-label="{{ __('Fechar sala') }}" autofocus>
            @include('partials.icone', ['icone'=>'fechar'])
        </button>
    </header>
    <div class="sala-aviso" data-sala-aviso hidden>
        <p data-sala-erro role="alert"></p>
        <button type="button" data-sala-repetir>{{ __('Actualizar') }}</button>
    </div>
    <div class="sala-movel" role="group" aria-label="{{ __('Área da sala') }}">
        <button type="button" data-sala-aba="conversa" aria-controls="sala-conversa">{{ __('Conversa') }}</button>
        <button type="button" data-sala-aba="recursos" aria-controls="sala-recursos">{{ __('Tarefas e materiais') }}</button>
    </div>
    <div class="sala-corpo" data-sala-corpo hidden>
        <section id="sala-recursos" class="sala-recursos" aria-label="{{ __('Tarefas e materiais') }}">
            <div class="sala-linha sala-tarefas">
                <h3>@include('partials.icone', ['icone'=>'pauta']) {{ __('Tarefas') }}</h3>
                <span class="sala-numero" data-sala-total></span>
            </div>
            @if ($perfilAgenda === 'professor')
                <details data-sala-nova hidden>
                    <summary>{{ __('Criar tarefa') }}</summary>
                    <form data-sala-form="tarefa" method="post">
                        <label>{{ __('Título') }}<input type="text" name="titulo" required maxlength="160" placeholder="{{ __('Exercício ou tema de discussão') }}"></label>
                        <label>{{ __('Instruções') }}<textarea name="texto" rows="3" maxlength="4000"></textarea></label>
                        <button type="submit" class="sala-botao">{{ __('Publicar e abrir conversa') }}</button>
                    </form>
                </details>
            @endif
            <nav data-sala-canais aria-label="{{ __('Escolher conversa') }}"></nav>
            <div class="sala-linha">
                <h3>@include('partials.icone', ['icone'=>'livro']) {{ __('Material de apoio') }}</h3>
            </div>
            <p data-sala-contexto></p>
            @if ($perfilAgenda === 'professor')
                <form data-sala-form="material" method="post" enctype="multipart/form-data" hidden>
                    <label>{{ __('Anexar PDF ou DOCX até 10 MB') }}
                        <input type="file" name="ficheiro" accept=".pdf,.docx" required>
                    </label>
                    <div class="sala-acoes-material">
                        <button type="submit" class="sala-botao">{{ __('Partilhar ficheiro') }}</button>
                        <button type="reset" class="sala-secundario" data-sala-limpar hidden>{{ __('Limpar selecção') }}</button>
                    </div>
                </form>
                <template data-sala-remocao>
                    <button type="button" class="sala-remover" aria-expanded="false">{{ __('Remover') }}</button>
                    <form data-sala-form="remover" method="post" hidden>
                        <input type="hidden" name="material_id">
                        <p></p>
                        <div class="sala-acoes-material">
                            <button type="button" class="sala-secundario">{{ __('Cancelar') }}</button>
                            <button type="submit" class="sala-remover">{{ __('Sim, remover') }}</button>
                        </div>
                    </form>
                </template>
            @endif
            <div data-sala-materiais></div>
        </section>
        <section id="sala-conversa" class="sala-conversa" aria-labelledby="sala-assunto">
            <div class="sala-cabeca">
                <h3 id="sala-assunto">@include('partials.icone', ['icone'=>'mensagem']) <span data-sala-assunto></span></h3>
                <p data-sala-instrucoes></p>
                <button type="button" data-sala-geral hidden>{{ __('Voltar à conversa geral') }}</button>
            </div>
            <div data-sala-mensagens role="log" aria-label="{{ __('Mensagens') }}" tabindex="0"></div>
            <form data-sala-form="mensagem" method="post" hidden>
                <textarea name="texto" rows="2" maxlength="2000" required aria-label="{{ __('Mensagem') }}" placeholder="{{ __('Escreva uma mensagem…') }}"></textarea>
                <button type="submit" class="sala-botao">{{ __('Enviar') }} @include('partials.icone', ['icone'=>'avancar'])</button>
            </form>
            <p data-sala-historico hidden>{{ __('A aula terminou. Pode consultar as conversas, as tarefas e os materiais.') }}</p>
        </section>
    </div>
    <p class="sala-retorno" role="status" data-sala-retorno></p>
</dialog>
@if ($perfilAgenda === 'professor')
    @include('agenda.sumario')
@endif
