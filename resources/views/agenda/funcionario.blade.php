<section data-painel-funcionario aria-label="{{ __('Indicadores do funcionário') }}" hidden>
    <fieldset class="agenda-seleccao" data-filtros-funcionario>
        <legend class="sr-only">{{ __('Filtros dos indicadores') }}</legend>
        <label>{{ __('Ano académico') }}<select name="ano_academico"><option value="">{{ __('Todos') }}</option></select></label>
        <label>{{ __('Período') }}<select name="periodo"><option value="">{{ __('Todos') }}</option></select></label>
        <label>{{ __('Curso') }}<select name="curso"><option value="">{{ __('Todos') }}</option></select></label>
        <label>{{ __('Edição') }}<select name="edicao"><option value="">{{ __('Todas') }}</option></select></label>
        <label>{{ __('Turma') }}<select name="turma_id"><option value="">{{ __('Todas') }}</option></select></label>
        <button type="button" data-limpar-filtros>{{ __('Limpar filtros') }}</button>
    </fieldset>
    <div class="agenda-graficos" data-graficos>
        <section data-area-academica class="agenda-grafico" aria-labelledby="titulo-academico" hidden>
            <header>
                <h2 id="titulo-academico">@include('partials.icone',['icone'=>'grafico']) {{ __('Desempenho académico') }}</h2>
                <p data-totais></p>
            </header>
            <div class="agenda-carga-cabecalho">
                <h3 data-titulo-carga>{{ __('Execução da carga horária') }}</h3>
                <label><span class="sr-only">{{ __('Comparar carga horária') }}</span>
                    <select data-agrupar-carga>
                        <option value="curso">{{ __('Por curso') }}</option>
                        <option value="turma">{{ __('Por turma') }}</option>
                        <option value="disciplina">{{ __('Por disciplina') }}</option>
                    </select>
                </label>
            </div>
            <div data-execucao></div>
            <div data-detalhe-carga></div>
            <h3 class="agenda-resultados-titulo">{{ __('Resultados académicos') }}</h3>
            <div data-academico></div>
            <p class="agenda-nota-grafico" data-publicacao hidden></p>
        </section>
        <section data-area-financeira class="agenda-grafico" aria-labelledby="titulo-financeiro" hidden>
            <header>
                <h2 id="titulo-financeiro">@include('partials.icone',['icone'=>'bolsa']) {{ __('Situação financeira') }}</h2>
                <p>{{ __('Montantes em meticais (MZN)') }}</p>
            </header>
            <div data-financeiro></div>
            <p class="agenda-nota-grafico">{{ __('O saldo da bolsa é o saldo actual das carteiras dos estudantes seleccionados.') }}</p>
        </section>
    </div>
</section>
