// A numeração dos eventos e dos pedidos é bigint. Manter os IDs como texto.
export function iniciarTrocas(pagina, pedido) {
    const campo = nome => pagina.querySelector('[data-' + nome + ']');
    const leitura = pagina.dataset.leitura === '1';
    const propostas = pagina.querySelector('#propostas');
    const trocas = pagina.querySelector('#trocas');
    const aviso = campo('aviso-troca');
    const lista = campo('pedidos');
    const reler = campo('reler-trocas');
    const pendentes = campo('pendentes');
    const form = campo('pedir-troca');
    const aula = campo('aula');
    const outra = campo('outra');
    const enviar = form.querySelector('button');
    const previsao = campo('previsao');
    const dia = new Intl.DateTimeFormat('pt-PT', {
        timeZone: pagina.dataset.zona, weekday: 'short', day: '2-digit', month: 'short', year: 'numeric',
    });
    const hora = new Intl.DateTimeFormat('pt-PT', { timeZone: pagina.dataset.zona, timeStyle: 'short' });
    // A data vem da faixa de destino. A sala fixa acompanha a turma.
    const horario = (faixa, aula = faixa) => dia.format(new Date(faixa.inicio)) + ' · ' + hora.format(new Date(faixa.inicio)) +
        ' – ' + hora.format(new Date(faixa.fim)) + (aula.sala_fixa ? ' · Sala fixa ' + aula.sala_fixa : ' · Sala ' + faixa.sala);
    const descricao = a => [a.disciplina, a.turma, horario(a)].join(' · ');
    const consulta = (accao, dados = {}) => {
        const url = new URL(pagina.dataset.trocas, location.origin);
        for (const [k, v] of Object.entries({ accao, ...dados })) url.searchParams.set(k, v);
        return pedido(url);
    };
    let minhas = [];
    let opcoes = [];
    let ocupada = false;

    function elemento(tipo, texto, classe = '') {
        const el = document.createElement(tipo);
        el.textContent = texto;
        el.className = classe;
        return el;
    }

    function preencher(select, itens, titulo, comNome) {
        select.replaceChildren(new Option(titulo, ''));
        for (const a of itens) {
            select.add(new Option((comNome ? a.docente + ' · ' : '') + descricao(a), a.id));
        }
        select.disabled = !itens.length;
    }

    function desenhar(pedidos) {
        lista.replaceChildren();
        const n = pedidos.filter(p => !p.enviado && p.estado === 'Pendente').length;
        pendentes.hidden = !n;
        pendentes.textContent = n + (n === 1 ? ' recebido' : ' recebidos');
        if (!pedidos.length) lista.append(elemento('p', 'Sem pedidos de troca recentes.', 'disp-nota'));
        for (const p of pedidos) {
            const minha = p.enviado ? p.aula : p.outra;
            const colega = p.enviado ? p.outra : p.aula;
            const direccao = p.enviado ? 'Enviado a ' : 'Recebido de ';
            const item = elemento('article', '', 'disp-pedido');
            const topo = elemento('div', '', 'disp-topo');
            topo.append(elemento('h3', direccao + colega.docente), elemento('span', p.estado, 'disp-estado'));
            const novo = p.estado === 'Aceite' ? 'Horário aceite' : 'Horário proposto';
            item.append(topo, elemento('p', minha.disciplina + ' · ' + minha.turma),
                elemento('p', 'Horário original · ' + horario(minha), 'disp-nota'),
                elemento('p', novo + ' · ' + horario(colega, minha)),
                elemento('p', 'Aula do colega · ' + colega.disciplina + ' · ' + colega.turma, 'disp-nota'));
            if (!leitura && p.estado === 'Pendente') {
                const accoes = elemento('div', '', 'disp-accoes');
                const botoes = p.enviado ? [['cancelar', 'Cancelar pedido']] : [['aceitar', 'Aceitar troca'], ['recusar', 'Recusar']];
                for (const [accao, texto] of botoes) {
                    const botao = elemento('button', texto, accao === 'aceitar' ? 'sala-botao' : 'disp-botao');
                    botao.type = 'button';
                    botao.addEventListener('click', () => {
                        if (window.confirm(texto + '?\n' + minha.disciplina + ' · ' + minha.turma +
                            '\n' + horario(minha) + '\n→ ' + horario(colega, minha))) {
                            gravar({ accao, pedido_id: p.id });
                        }
                    });
                    accoes.append(botao);
                }
                item.append(accoes);
            }
            lista.append(item);
        }
    }

    function bloquear(valor) {
        ocupada = valor;
        reler.disabled = valor;
        form.querySelector('fieldset').disabled = valor;
        lista.querySelectorAll('button').forEach(b => { b.disabled = valor; });
    }

    async function carregar(mensagem = '') {
        if (ocupada) return;
        bloquear(true);
        form.hidden = true;
        lista.replaceChildren();
        aviso.textContent = mensagem || 'A consultar os pedidos de troca…';
        previsao.textContent = '';
        if (enviar) enviar.disabled = true;
        try {
            const dados = await consulta('consulta');
            desenhar(dados.pedidos);
            aviso.textContent = mensagem;
            if (!trocas.hidden) {
                minhas = (await consulta('aulas')).aulas;
                preencher(aula, minhas, 'Seleccione uma aula', false);
                preencher(outra, [], 'Seleccione primeiro a sua aula', true);
                form.hidden = false;
                if (!minhas.length) previsao.textContent = 'Não há aulas futuras publicadas e livres de pedidos de troca.';
            }
        } catch (erro) {
            aviso.textContent = [mensagem, erro.message].filter(Boolean).join(' ');
            pendentes.hidden = true;
        } finally {
            bloquear(false);
        }
    }

    async function gravar(dados) {
        if (leitura || ocupada) return;
        bloquear(true);
        aviso.textContent = 'A guardar o pedido…';
        let mensagem;
        try {
            const r = await pedido(pagina.dataset.trocas, dados, pagina.dataset.csrf);
            mensagem = r.estado === 'Aceite' ? 'Troca aceite. Os horários das duas aulas foram actualizados.' :
                r.estado === 'Pendente' ? 'Pedido enviado. O horário mantém-se até o colega aceitar.' : 'Pedido ' + r.estado.toLowerCase() + '.';
        } catch (erro) {
            mensagem = erro.message;
        } finally {
            bloquear(false);
        }
        await carregar(mensagem);
    }

    aula.addEventListener('change', async () => {
        if (enviar) enviar.disabled = true;
        previsao.textContent = '';
        preencher(outra, [], 'Seleccione primeiro a sua aula', true);
        if (!aula.value || ocupada) return;
        bloquear(true);
        try {
            previsao.textContent = 'A verificar horários compatíveis…';
            opcoes = (await consulta('opcoes', { aula_id: aula.value })).aulas;
            preencher(outra, opcoes, 'Seleccione a aula do colega', true);
            previsao.textContent = opcoes.length ? '' : 'Não há aulas compatíveis para esta escolha. Experimente outra aula.';
        } catch (erro) {
            previsao.textContent = erro.message;
        } finally {
            bloquear(false);
        }
    });
    outra.addEventListener('change', () => {
        const origem = minhas.find(a => String(a.id) === aula.value);
        const destino = opcoes.find(a => String(a.id) === outra.value);
        if (enviar) enviar.disabled = !destino;
        previsao.textContent = destino ? origem.disciplina + ' passa para ' + horario(destino, origem) +
            '. ' + destino.docente + ' passa para ' + horario(origem, destino) + '.' : '';
    });
    form.addEventListener('submit', e => {
        e.preventDefault();
        if (!leitura && aula.value && outra.value) gravar({ accao: 'pedir', aula_id: aula.value, outra_id: outra.value });
    });
    reler.addEventListener('click', () => carregar());

    function seleccionar() {
        const mostrar = location.hash === '#trocas';
        propostas.hidden = mostrar;
        trocas.hidden = !mostrar;
        for (const link of pagina.querySelectorAll('.disp-nav a')) {
            if (link.hash === (mostrar ? '#trocas' : '#propostas')) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        }
        if (mostrar) carregar();
    }
    window.addEventListener('hashchange', seleccionar);
    seleccionar();
    if (trocas.hidden) carregar();
}
