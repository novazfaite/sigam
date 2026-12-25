@if ($perfilAgenda === 'professor')
    <div class="siga-atribuidas" data-filtros-turmas hidden>
        <details class="siga-escolha" data-escolha-turma>
            <summary><span class="siga-icone-turma">@include('partials.icone',['icone'=>'turma'])</span>
                <span class="siga-rotulo-turma"><small>{{ __('Turma') }}</small><strong data-nome-turma></strong><span data-contexto-turma></span></span>
                @include('partials.icone',['icone'=>'seta'])
            </summary>
            <div class="siga-popover-turmas">
                <input data-procurar-turma type="search" aria-label="{{ __('Pesquisar turmas') }}" placeholder="{{ __('Pesquisar turma, curso ou ano…') }}">
                <div data-opcoes-turma></div>
                <p data-nenhuma-turma hidden role="status">{{ __('Nenhuma turma corresponde à pesquisa.') }}</p>
            </div>
        </details>
        <select data-filtro-turma hidden aria-label="{{ __('Turma') }}"></select>
        <a class="siga-secundario" href="{{ route('disciplina_a_licionar') }}">@include('partials.icone',['icone'=>'livro']) {{ __('Ver disciplinas') }}</a>
    </div>
@endif
<div class="agenda-graficos" data-graficos>
    <figure class="agenda-grafico" aria-labelledby="agenda-titulo-academico">
        <figcaption>
            <h2 id="agenda-titulo-academico">@include('partials.icone',['icone'=>'grafico']) {{ $perfilAgenda === 'professor' ? __('Resultados por turma') : __('Desempenho académico') }}</h2>
            <p data-disciplinas></p>
        </figcaption>
        <div data-academico></div>
        <p class="agenda-nota-grafico" data-publicacao hidden></p>
        @if ($perfilAgenda === 'estudante')
            <a class="agenda-ligacao" href="{{ route('disciplinaVsCurso') }}">{{ __('Ver disciplinas do curso') }}</a>
        @endif
    </figure>
    @if ($perfilAgenda === 'professor')
        <figure class="agenda-grafico" aria-labelledby="agenda-titulo-carga">
            <figcaption>
                <h2 id="agenda-titulo-carga">@include('partials.icone',['icone'=>'relogio']) {{ __('Carga horária por turma') }}</h2>
                <p>{{ __('Horas previstas e confirmadas') }}</p>
            </figcaption>
            <div data-carga></div>
        </figure>
    @else
        <figure class="agenda-grafico" aria-labelledby="agenda-titulo-financeiro">
            <figcaption><h2 id="agenda-titulo-financeiro">@include('partials.icone',['icone'=>'bolsa']) {{ __('Situação financeira') }}</h2><p>{{ __('Montantes em meticais (MZN)') }}</p></figcaption>
            <div data-financeiro></div>
            <p class="agenda-nota-grafico" data-bolsa hidden></p>
            @if ($perfilAgenda === 'estudante')
                <a class="agenda-ligacao" href="{{ route('financa') }}">{{ __('Ver movimentos financeiros') }}</a>
            @endif
        </figure>
    @endif
</div>
