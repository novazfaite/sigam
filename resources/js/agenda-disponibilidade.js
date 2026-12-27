const dias = ['', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo'];

export function janelaDeResposta(periodo, agora) {
    const inicio = Date.parse(periodo.abre);
    const fim = Date.parse(periodo.fecha);
    if (!Number.isFinite(inicio) || !Number.isFinite(fim) || inicio >= fim || agora >= fim) return 'encerrada';
    return agora < inicio ? 'agendada' : 'aberta';
}

export function resumoRegra({ turma, codigo_turma, disciplina, minutos, minimo, maximo }) {
    const aulas = minimo === maximo ? String(minimo) : minimo + ' a ' + maximo;
    const carga = [Math.floor(minutos / 60) ? Math.floor(minutos / 60) + ' h' : '', minutos % 60 ? minutos % 60 + ' min' : ''].filter(Boolean);
    const codigo = String(codigo_turma ?? '').trim();
    return [codigo ? codigo + ' · ' + turma : turma, disciplina, aulas + (maximo === 1 ? ' aula' : ' aulas') + ' por semana', carga.join(' ')].join(' · ');
}

function criar(tipo, classe, texto) {
    const elemento = document.createElement(tipo);
    elemento.className = classe;
    if (texto) elemento.textContent = texto;
    return elemento;
}

export function iniciarDisponibilidades(agenda, instante, data, guardar, trocar) {
    const painel = agenda.querySelector('[data-disponibilidades]');
    if (!painel) return () => () => {};
    const lista = painel.querySelector('[data-periodos]');
    const estado = painel.querySelector('[data-estado-disponibilidade]');
    const leitura = agenda.dataset.leitura === '1';
    const reler = painel.querySelector('[data-reler]');
    const instrucoes = painel.querySelector('.disp-nota');
    const textoOriginal = instrucoes?.textContent;
    let actualizar = [];
    let gravando = false;
    let versao = 0;
    const verificar = () => actualizar.forEach(fn => fn());
    setInterval(verificar, 15000);
    document.addEventListener('visibilitychange', verificar);

    function montar(periodo) {
        const grupo = criar('fieldset', 'siga-recolha');
        const aviso = criar('p', 'siga-recolha-prazo');
        const regras = criar('ul', 'siga-recolha-regras');
        for (const regra of periodo.regras || []) regras.append(criar('li', '', resumoRegra(regra)));
        const grelha = criar('div', 'siga-recolha-dias');
        const total = criar('p', 'siga-recolha-total');
        grupo.append(criar('legend', '', periodo.titulo), aviso, regras, grelha, total);

        const escolhas = [];
        const troca = criar('details', 'disp-trocar');
        const origem = criar('select', '');
        const destino = criar('select', '');
        const confirmar = criar('button', 'sala-botao', 'Confirmar troca');
        confirmar.type = 'button';
        const podeTrocar = !leitura && trocar && periodo.permite_troca;
        if (podeTrocar) {
            const campos = criar('div', 'disp-campos');
            const de = criar('label', '', 'Faixa marcada');
            const para = criar('label', '', 'Nova faixa');
            de.append(origem);
            para.append(destino);
            campos.append(de, para, confirmar);
            troca.append(criar('summary', '', 'Trocar faixa'), campos);
            grupo.append(troca);
            destino.addEventListener('change', () => { confirmar.disabled = !destino.value; });
            confirmar.addEventListener('click', async () => {
                if (gravando || !origem.value || !destino.value || grupo.disabled) return;
                const a = escolhas.find(f => f.id === origem.value);
                const b = escolhas.find(f => f.id === destino.value);
                await gravar(async () => {
                    const r = await trocar(a.id, b.id);
                    if (String(r?.origem_id) !== a.id || String(r?.destino_id) !== b.id) {
                        throw new Error('Actualize a proposta para confirmar a troca.');
                    }
                    a.input.checked = false;
                    b.input.checked = true;
                    troca.open = false;
                    estado.textContent = 'Faixa trocada de ' + a.texto + ' para ' + b.texto + '.';
                });
                if (!grupo.disabled && !troca.open) b.input.focus({ preventScroll: true });
            });
        }

        function listarEscolhas() {
            if (!podeTrocar) return;
            origem.replaceChildren();
            destino.replaceChildren(new Option('Escolha uma faixa', ''));
            for (const f of escolhas) {
                (f.input.checked ? origem : destino).add(new Option(f.texto, f.id));
            }
            confirmar.disabled = true;
            troca.hidden = !origem.length || destino.length < 2;
        }

        async function gravar(operacao, reverter) {
            gravando = true;
            if (reler) reler.disabled = true;
            versao++;
            verificar();
            estado.textContent = 'A guardar a disponibilidade…';
            try {
                await operacao();
                listarEscolhas();
            } catch (erro) {
                reverter?.();
                if (erro.status === 409) encerrado = true;
                estado.textContent = erro.message;
            } finally {
                gravando = false;
                if (reler) reler.disabled = false;
                versao++;
                verificar();
            }
        }

        let encerrado = false;
        const sincronizar = () => {
            const situacao = encerrado ? 'encerrada' : janelaDeResposta(periodo, +instante());
            grupo.disabled = leitura || situacao !== 'aberta' || gravando;
            const texto = encerrado ? 'Proposta alterada. Actualize para continuar' :
                situacao === 'encerrada' ? 'Recolha encerrada' :
                situacao === 'agendada' ? 'Abre em ' + data(periodo.abre) :
                'Aberta até ' + data(periodo.fecha);
            aviso.textContent = texto + (periodo.obrigatoria === false
                ? ' · As suas escolhas têm prioridade. Outras faixas podem ser usadas.'
                : ' · Só serão usadas as faixas que marcar.');
            const n = grelha.querySelectorAll('input:checked').length;
            const minimo = (periodo.regras || []).reduce((soma, regra) => soma + Number(regra.minimo), 0);
            total.textContent = n + ' de ' + periodo.faixas.length + ' faixas seleccionadas' +
                (minimo ? ' · Mínimo semanal das disciplinas em conjunto — ' + minimo : '');
        };
        for (let d = 1; d <= 7; d++) {
            const doDia = periodo.faixas.filter(f => Number(f.dia_semana) === d);
            if (!doDia.length) continue;
            const coluna = criar('div', 'siga-recolha-dia');
            coluna.append(criar('h3', '', dias[d]));
            for (const faixa of doDia) {
                const intervalo = faixa.inicio.slice(0, 5) + ' – ' + faixa.fim.slice(0, 5);
                const label = criar('label', '');
                const input = criar('input', '');
                input.type = 'checkbox';
                input.checked = Boolean(Number(faixa.disponivel));
                input.setAttribute('aria-label', dias[d] + ' ' + intervalo);
                label.append(input, document.createTextNode(intervalo));
                coluna.append(label);
                escolhas.push({ id: String(faixa.id), texto: dias[d] + ' · ' + intervalo, input });
                if (leitura) continue;
                input.addEventListener('change', async () => {
                    const marcado = input.checked;
                    await gravar(async () => {
                        const resposta = await guardar(faixa.id, marcado);
                        if (resposta?.disponivel !== marcado) throw new Error('Actualize a Agenda para confirmar a disponibilidade.');
                        estado.textContent = dias[d] + ' · ' + intervalo + (marcado ? ' — disponível.' : ' — indisponível.');
                    }, () => { input.checked = !marcado; });
                    if (!grupo.disabled) input.focus({ preventScroll: true });
                });
            }
            grelha.append(coluna);
        }
        listarEscolhas();
        actualizar.push(sincronizar);
        return grupo;
    }

    // Um resumo iniciado antes da gravação não deve repor as escolhas antigas.
    return () => {
        const revisao = versao;
        return periodos => {
            if (gravando || revisao !== versao) return;
            actualizar = [];
            const grupos = (periodos || []).filter(p => p.faixas?.length).map(montar);
            lista.replaceChildren(...grupos);
            if (!reler) painel.hidden = !grupos.length;
            if (instrucoes) {
                instrucoes.hidden = !grupos.length;
                instrucoes.textContent = leitura || periodos.every(p => p.permite_troca) ? textoOriginal :
                    'Para mudar uma faixa, marque primeiro a nova e depois retire a anterior. Cada alteração é guardada de imediato.';
            }
            verificar();
        };
    };
}
