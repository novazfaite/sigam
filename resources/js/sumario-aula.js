// O estado e a duração vêm da API. A submissão nunca altera os minutos confirmados.
export function limitesSumario(situacao, duracao) {
    if (situacao === 'NaoDada') return {min:0, max:0};
    if (situacao === 'Parcial') return {min:1, max:duracao - 1};
    return {min:duracao, max:duracao};
}

export function acaoSumario(estado) {
    if (estado === 'Pendente') return 'Preencher sumário';
    if (estado === 'Devolvido') return 'Corrigir sumário';
    return 'Ver sumário';
}

function estadoAula(dados) {
    if (dados.estado === 'Confirmado') {
        if (dados.situacao === 'NaoDada') return 'Não dada';
        return dados.situacao === 'Parcial' ? 'Parcial confirmada' : 'Confirmada';
    }
    return {Pendente:'Falta sumário', Submetido:'A aguardar confirmação', Devolvido:'Devolvido para correcção'}[dados.estado];
}

export function iniciarSumario(agenda, pedido) {
    const janela = agenda.querySelector('[data-sumario-aula]');
    if (!janela) return null;
    const campo = nome => janela.querySelector('[data-sumario-' + nome + ']');
    const form = campo('form');
    const {situacao, minutos, sumario, justificacao} = form.elements;
    const grupo = form.querySelector('fieldset');
    const enviar = form.querySelector('[type=submit]');
    const erro = campo('erro');
    let actual;

    function ajustar(quantidade) {
        const {min, max} = limitesSumario(situacao.value, actual.dados.duracao);
        minutos.min = min;
        minutos.max = max;
        minutos.readOnly = situacao.value !== 'Parcial';
        minutos.value = minutos.readOnly ? min : quantidade ?? '';
        campo('texto').hidden = situacao.value === 'NaoDada';
        campo('motivo').hidden = situacao.value === 'Dada';
        sumario.required = !campo('texto').hidden;
        justificacao.required = situacao.value !== 'Dada';
    }

    function mostrar(aula, dados) {
        aula.dados = dados;
        aula.reler = false;
        const editavel = dados.pode_submeter;
        const legado = dados.estado === 'Confirmado' && !dados.sumario && dados.versao === 0;
        const estado = estadoAula(dados);
        const descricao = {
            Pendente:editavel ? 'Preencha o sumário para enviar ao Registo Académico.' : 'Só pode enviar o sumário após o fim da aula.',
            Submetido:'Sumário enviado. Aguarda confirmação do Registo Académico.',
            Devolvido:'O Registo Académico devolveu o sumário. Corrija os dados e envie novamente.',
            Confirmado:estado + ' · ' + dados.minutos + ' min contabilizados.',
        };
        campo('estado').textContent = descricao[dados.estado];
        campo('nota').textContent = legado ? 'A confirmação desta aula é anterior ao registo de sumários.' : dados.observacao || '';
        campo('nota').hidden = !campo('nota').textContent;
        campo('previstos').textContent = 'de ' + dados.duracao + ' min';
        situacao.value = dados.situacao || 'Dada';
        situacao.querySelector('[value="Parcial"]').disabled = dados.duracao < 2;
        sumario.value = dados.sumario || '';
        justificacao.value = dados.justificacao || '';
        ajustar(dados.minutos);
        grupo.disabled = !editavel;
        campo('enviar').hidden = !editavel;
        enviar.textContent = dados.estado === 'Devolvido' ? 'Reenviar para confirmação' : 'Enviar para confirmação';
        form.hidden = legado || (!editavel && dados.estado === 'Pendente');
        janela.scrollTop = 0;

        // Manter os botões do histórico e da sala coerentes, mesmo se ambos estiverem abertos.
        for (const botao of agenda.querySelectorAll('[data-abrir-sumario],[data-sala-sumario]')) {
            if (String(botao.dataset.abrirSumario ?? botao.dataset.evento) !== String(aula.id)) continue;
            botao.textContent = acaoSumario(dados.estado);
            botao.dataset.estado = dados.estado;
            const indicador = botao.closest('li')?.querySelector('.hist-estado');
            if (indicador) {
                indicador.textContent = estado;
                indicador.toggleAttribute('data-confirmada', dados.estado === 'Confirmado');
            }
        }
    }

    async function carregar(aula, conteudo = null) {
        if (!aula || aula.ocupada) return;
        aula.ocupada = true;
        erro.hidden = true;
        campo('estado').textContent = conteudo ? 'A enviar o sumário…' : 'A consultar o sumário…';
        grupo.disabled = enviar.disabled = true;
        try {
            const destino = conteudo ? janela.dataset.submeter : janela.dataset.consultar;
            const dados = await pedido(destino, aula.vida.signal, {evento_id:aula.id}, conteudo, agenda.dataset.csrf);
            if (actual === aula) mostrar(aula, dados);
        } catch (falha) {
            if (actual !== aula) return;
            const negado = [401,403,419].includes(falha.status);
            if (negado) {
                form.reset();
                form.hidden = true;
            }
            campo('estado').textContent = conteudo ? 'Não foi possível confirmar o envio.' : 'Não foi possível consultar o sumário.';
            erro.querySelector('span').textContent = falha.message;
            campo('reler').hidden = negado || (conteudo && falha.status === 422);
            erro.hidden = false;
            grupo.disabled = !aula.dados?.pode_submeter || negado;
            if (falha.status === 409 || (conteudo && (!falha.status || falha.status >= 500))) {
                aula.reler = true;
                erro.querySelector('span').textContent += ' Guarde uma cópia do seu texto antes de voltar a consultar.';
            }
            erro.scrollIntoView({block:'nearest'});
        } finally {
            aula.ocupada = false;
            if (actual === aula) enviar.disabled = !!aula.reler;
        }
    }

    function abrir(id, disciplina, legenda) {
        actual?.vida.abort();
        actual = {id, vida:new AbortController()};
        campo('titulo').textContent = disciplina;
        campo('legenda').textContent = legenda;
        campo('nota').hidden = form.hidden = true;
        form.reset();
        janela.showModal();
        carregar(actual);
    }

    for (const botao of agenda.querySelectorAll('[data-abrir-sumario]')) {
        botao.addEventListener('click', () => abrir(botao.dataset.abrirSumario, botao.dataset.disciplina, botao.dataset.legenda));
    }
    situacao.addEventListener('change', () => ajustar());
    form.addEventListener('submit', e => {
        e.preventDefault();
        if (!actual?.dados?.pode_submeter || actual.ocupada || actual.reler) return;
        for (const texto of [sumario, justificacao]) {
            if (texto.required && !texto.value.trim()) {
                texto.value = '';
                texto.reportValidity();
                return;
            }
        }
        const dados = new FormData(form);
        dados.set('versao', actual.dados.versao);
        if (situacao.value === 'NaoDada') dados.delete('sumario');
        if (situacao.value === 'Dada') dados.delete('justificacao');
        carregar(actual, dados);
    });
    campo('fechar').addEventListener('click', () => janela.close());
    campo('reler').addEventListener('click', () => carregar(actual));
    janela.addEventListener('close', () => {
        if (janela.open) return;
        actual?.vida.abort();
        actual = null;
        form.reset();
        campo('nota').textContent = '';
    });
    window.addEventListener('pagehide', () => { if (janela.open) janela.close(); });
    return abrir;
}
