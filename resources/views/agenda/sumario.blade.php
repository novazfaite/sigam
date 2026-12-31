<dialog class="sala-sumario" data-sumario-aula aria-labelledby="sumario-titulo"
    data-consultar="{{ route('agenda.sala.sumario', $vistaSala) }}"
    data-submeter="{{ route('agenda.sala.submeter', $vistaSala) }}">
    <header class="sala-topo">
        <div>
            <div class="sala-linha">@include('partials.icone', ['icone'=>'pauta']) <strong>{{ __('Sumário da aula') }}</strong></div>
            <h2 id="sumario-titulo" data-sumario-titulo></h2>
            <p data-sumario-legenda></p>
        </div>
        <button type="button" data-sumario-fechar aria-label="{{ __('Fechar sumário') }}" autofocus>
            @include('partials.icone', ['icone'=>'fechar'])
        </button>
    </header>
    <div class="sumario-conteudo">
        <p class="sumario-estado" data-sumario-estado role="status"></p>
        <p class="sumario-nota" data-sumario-nota hidden></p>
        <form data-sumario-form method="post" hidden>
            <fieldset>
                <div class="sumario-tempo">
                    <label>{{ __('Como decorreu a aula?') }}
                        <select name="situacao" required>
                            <option value="Dada">{{ __('Dada na íntegra') }}</option>
                            <option value="Parcial">{{ __('Parcialmente dada') }}</option>
                            <option value="NaoDada">{{ __('Não dada') }}</option>
                        </select>
                    </label>
                    <label>{{ __('Minutos leccionados') }}
                        <span class="sumario-minutos"><input type="number" name="minutos" step="1" required>
                            <span data-sumario-previstos></span></span>
                    </label>
                </div>
                <label data-sumario-texto>{{ __('Sumário') }}
                    <textarea name="sumario" rows="5" maxlength="4000" placeholder="{{ __('Descreva os conteúdos leccionados e as actividades realizadas.') }}"></textarea>
                </label>
                <label data-sumario-motivo>{{ __('Justificação') }}
                    <textarea name="justificacao" rows="3" maxlength="1000" placeholder="{{ __('Justifique a ausência ou os minutos em falta.') }}"></textarea>
                </label>
            </fieldset>
            <div class="sumario-enviar" data-sumario-enviar>
                <p>{{ __('Apenas os minutos confirmados pelo Registo Académico contam para a carga horária.') }}</p>
                <button class="sala-botao" type="submit">{{ __('Enviar para confirmação') }}</button>
            </div>
        </form>
        <div class="sumario-erro" data-sumario-erro hidden>
            <span role="alert"></span>
            <button type="button" class="sala-secundario" data-sumario-reler>{{ __('Consultar de novo') }}</button>
        </div>
    </div>
</dialog>
