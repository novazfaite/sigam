import { acaoSumario, iniciarSumario } from './sumario-aula.js';
import { iniciarCarregamento } from './carregamento.js';

// O relógio da Agenda já está no fuso da instituição. A API volta a validar a
// aula, o vínculo e a janela de escrita em cada operação.
export function idAula(evento, agora, perfil) {
    const id = /^agenda-([1-9]\d*)$/.exec(evento.id)?.[1];
    if (!id || evento.tipo !== 'Aula' || !evento.start) return null;
    const inicio = new Date(evento.start);
    if (inicio <= agora) return id;
    return inicio > agora && perfil === 'professor' && evento.estado === 'Previsto' ? id : null;
}

export function podeGravar(dados, operacao, materialId) {
    const aberta = dados?.aberta === true;
    if (operacao === 'mensagem' || operacao === 'tarefa') return aberta;
    if (!aberta && dados?.preparacao !== true) return false;
    if (operacao === 'remover') {
        return dados.materiais?.some(m => m.pode_remover === true && String(m.id) === String(materialId)) === true;
    }
    return operacao === 'material';
}

export function canal(item) {
    return item.tarefa_id == null ? '' : String(item.tarefa_id);
}

export function mensagensNovas(lista, cursor) {
    const novas = [];
    for (const mensagem of lista) {
        const id = Number(mensagem.id);
        if (!Number.isSafeInteger(id) || id <= cursor) continue;
        novas.push(mensagem);
        cursor = id;
    }
    return {novas, cursor};
}

function elemento(tag, texto) {
    const el = document.createElement(tag);
    el.textContent = texto;
    return el;
}

async function pedido(url, sinal, parametros, form, csrf) {
    const destino = new URL(url, location.origin);
    const headers = {Accept:'application/json'};
    if (form) {
        headers['X-CSRF-TOKEN'] = csrf;
        for (const [nome, valor] of Object.entries(parametros)) form.set(nome, valor);
    } else {
        for (const [nome, valor] of Object.entries(parametros)) destino.searchParams.set(nome, valor);
    }
    let resposta;
    try {
        resposta = await fetch(destino, {method:form ? 'POST' : 'GET', headers, body:form, signal:sinal, cache:'no-store', redirect:'error'});
    } catch {
        throw new Error('Falha de ligação à sala. Verifique a ligação e tente novamente.');
    }
    if (resposta.ok && resposta.headers.get('content-disposition')?.startsWith('attachment')) return resposta.blob();
    const json = await resposta.json().catch(() => null);
    if (!resposta.ok || !json?.data) {
        let descricao = json?.message || 'Não foi possível concluir o pedido.';
        if (resposta.status === 422) descricao = form?.has('situacao')
            ? 'Confira a situação, os minutos, o sumário e a justificação.'
            : 'Verifique o texto e o ficheiro. São aceites PDF e DOCX até 10 MB.';
        if (resposta.status === 413) descricao = 'O ficheiro excede o limite do servidor.';
        if ([401,419].includes(resposta.status)) descricao = 'A sessão expirou. Volte a entrar no Portal.';
        if (resposta.status === 403) descricao = 'Não tem acesso a esta aula.';
        throw Object.assign(new Error(descricao), {status:resposta.status});
    }
    return json.data;
}

export function iniciarSalaAula(agenda, agora, instanteActual = () => new Date()) {
    const dialogo = agenda.querySelector('[data-sala-aula]');
    if (!dialogo) return null;
    const campo = nome => dialogo.querySelector('[data-sala-' + nome + ']');
    const form = nome => dialogo.querySelector('[data-sala-form="' + nome + '"]');
    const data = new Intl.DateTimeFormat('pt-PT', {timeZone:agenda.dataset.zona, dateStyle:'short', timeStyle:'short'});
    const hora = new Intl.DateTimeFormat('pt-PT', {timeZone:agenda.dataset.zona, timeStyle:'short'});
    const formatar = valor => data.format(new Date(valor));
    const conversa = campo('mensagens');
    const entrada = form('mensagem').elements.texto;
    const perfil = agenda.dataset.perfil;
    const abrirSumario = iniciarSumario(agenda, pedido);
    const resumo = campo('sumario');
    let actual;

    function aba(nome) {
        dialogo.dataset.aba = nome;
        for (const tab of dialogo.querySelectorAll('[data-sala-aba]')) {
            tab.setAttribute('aria-pressed', String(tab.dataset.salaAba === nome));
        }
    }

    function limpar() {
        if (!actual) return;
        actual.vida.abort();
        clearTimeout(actual.relogio);
        actual = null;
        dialogo.removeAttribute('data-preparacao');
        campo('corpo').hidden = true;
        campo('aviso').hidden = true;
        campo('retorno').textContent = '';
        campo('legenda').textContent = '';
        if (resumo) resumo.hidden = true;
        for (const nome of ['mensagens','canais','materiais','instrucoes','contexto','assunto']) campo(nome).replaceChildren();
        for (const f of dialogo.querySelectorAll('form')) f.reset();
        if (campo('nova')) campo('nova').open = false;
        bloquear(false);
    }

    function aviso(erro) {
        const negado = [401,403,419].includes(erro.status);
        if (negado) {
            limpar();
            campo('estado').textContent = 'Indisponível';
        }
        campo('erro').textContent = erro.message;
        campo('repetir').hidden = negado;
        campo('aviso').hidden = false;
    }

    function apresentarMensagens(sala, novas, repor = false) {
        const seguir = repor || conversa.scrollHeight - conversa.clientHeight - conversa.scrollTop < 50;
        if (repor) conversa.replaceChildren();
        const fragmento = document.createDocumentFragment();
        for (const mensagem of novas) {
            if (canal(mensagem) !== sala.canal) continue;
            const item = document.createElement('article');
            if (mensagem.propria) item.className = 'sala-propria';
            const autor = mensagem.propria ? 'Eu' : mensagem.autor;
            item.append(elemento('strong', autor + (mensagem.perfil === 'professor' ? ' · Docente' : '')),
                elemento('p', mensagem.texto), elemento('small', formatar(mensagem.criado_em)));
            fragmento.append(item);
        }
        if (fragmento.childElementCount) {
            conversa.querySelector(':scope > p')?.remove();
            conversa.append(fragmento);
        }
        if (!conversa.childElementCount) conversa.append(elemento('p', 'Ainda não há mensagens nesta conversa.'));
        if (seguir) conversa.scrollTop = conversa.scrollHeight;
    }

    function mudarCanal(sala, id) {
        if (sala.aGravar) return;
        sala.rascunhos.set(sala.canal, entrada.value);
        sala.canal = id;
        entrada.value = sala.rascunhos.get(id) || '';
        form('material')?.reset();
        aba('conversa');
        apresentarCanais(sala);
        apresentarMensagens(sala, sala.mensagens, true);
        if (sala.dados.aberta) entrada.focus();
        else conversa.focus();
    }

    function accoesMaterial(sala, item, linha) {
        const modelo = campo('remocao');
        if (!modelo || item.pode_remover !== true) return;
        const opcoes = modelo.content.cloneNode(true);
        const remover = opcoes.querySelector('button');
        const confirmar = opcoes.querySelector('form');
        const cancelar = confirmar.querySelector('button[type=button]');
        remover.setAttribute('aria-label', 'Remover ' + item.nome);
        confirmar.elements.material_id.value = item.id;
        const pergunta = 'Remover «' + item.nome + '» desta aula?';
        confirmar.querySelector('p').textContent = pergunta;
        confirmar.setAttribute('aria-label', pergunta);
        function expandir(aberto) {
            remover.setAttribute('aria-expanded', String(aberto));
            confirmar.hidden = !aberto;
            (aberto ? cancelar : remover).focus();
        }
        remover.addEventListener('click', () => expandir(confirmar.hidden));
        cancelar.addEventListener('click', () => expandir(false));
        linha.append(opcoes);
    }

    function apresentarCanais(sala) {
        const {tarefas, materiais} = sala.dados;
        const tarefa = tarefas.find(t => String(t.id) === sala.canal);
        campo('total').textContent = tarefas.length;
        campo('assunto').textContent = tarefa?.titulo || 'Conversa geral';
        campo('instrucoes').textContent = tarefa?.texto || '';
        campo('geral').hidden = !tarefa;
        const canais = campo('canais');
        canais.replaceChildren();
        for (const t of [{id:'', titulo:'Conversa geral'}, ...tarefas]) {
            const id = String(t.id);
            const botao = elemento('button', t.titulo);
            botao.type = 'button';
            botao.setAttribute('aria-pressed', String(sala.canal === id));
            botao.addEventListener('click', () => mudarCanal(sala, id));
            canais.append(botao);
        }
        if (!tarefas.length) canais.append(elemento('p', 'Ainda não foram publicadas tarefas.'));
        campo('contexto').textContent = sala.dados.preparacao
            ? 'Os estudantes terão acesso aos ficheiros quando a aula começar.'
            : tarefa ? 'Da tarefa «' + tarefa.titulo + '»' : 'Da conversa geral';
        const lista = campo('materiais');
        lista.replaceChildren();
        for (const item of materiais.filter(m => canal(m) === sala.canal)) {
            const linha = document.createElement('div');
            linha.className = 'sala-material';
            const link = elemento('button', item.nome);
            link.type = 'button';
            link.className = 'sala-descarregar';
            const envio = item.pode_remover && item.criado_em ? ' · ' + formatar(item.criado_em) : '';
            link.append(elemento('small', 'Descarregar · ' + Math.ceil(item.tamanho / 1024) + ' KB' + envio));
            link.addEventListener('click', () => descarregar(sala, item, link));
            linha.append(link);
            if (podeGravar(sala.dados, 'material')) accoesMaterial(sala, item, linha);
            lista.append(linha);
        }
        if (!lista.childElementCount) lista.append(elemento('p', sala.dados.preparacao
            ? 'Ainda não há materiais para esta aula.' : 'Sem ficheiros nesta conversa.'));
    }

    async function descarregar(sala, item, botao) {
        const fim = iniciarCarregamento();
        botao.disabled = true;
        try {
            const blob = await pedido(dialogo.dataset.descarregar, sala.vida.signal, {evento_id:sala.id, material_id:item.id});
            if (sala !== actual) return;
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = item.nome;
            link.click();
            setTimeout(() => URL.revokeObjectURL(link.href), 30000);
        } catch (erro) {
            if (sala === actual) aviso(erro);
        } finally {
            botao.disabled = false;
            fim();
        }
    }

    function apresentar(sala, dados) {
        const primeira = !sala.dados;
        sala.dados = dados;
        campo('corpo').hidden = false;
        campo('titulo').textContent = dados.disciplina || dados.titulo;
        campo('legenda').textContent = [dados.turma, dados.sala && 'Sala ' + dados.sala,
            formatar(dados.inicio) + ' – ' + hora.format(new Date(dados.fim))].filter(Boolean).join(' · ');
        const preparar = dados.preparacao === true;
        dialogo.toggleAttribute('data-preparacao', preparar);
        if (preparar && primeira) aba('recursos');
        campo('estado').textContent = preparar ? 'Preparação' : dados.aberta ? 'A decorrer' : 'Histórico';
        campo('historico').hidden = preparar || dados.aberta;
        if (resumo) {
            resumo.hidden = preparar || dados.aberta;
            resumo.dataset.evento = sala.id;
            resumo.textContent = acaoSumario(dados.estado_sumario || 'Pendente');
        }
        form('mensagem').hidden = !dados.aberta;
        if (campo('nova')) campo('nova').hidden = !dados.aberta;
        if (form('material')) {
            form('material').hidden = !podeGravar(dados, 'material');
            form('material').querySelector('[type=submit]').textContent = preparar ? 'Guardar material' : 'Partilhar ficheiro';
        }
        const versao = JSON.stringify([preparar, dados.aberta, dados.tarefas, dados.materiais]);
        if (sala.versao !== versao) apresentarCanais(sala);
        sala.versao = versao;
        const {novas, cursor} = mensagensNovas(dados.mensagens, sala.cursor);
        sala.mensagens.push(...novas);
        sala.cursor = cursor;
        apresentarMensagens(sala, novas, primeira);
        if (sala.nova && dados.tarefas.some(t => String(t.id) === sala.nova)) {
            mudarCanal(sala, sala.nova);
            sala.nova = null;
        }
    }

    // Uma única consulta de cada vez. O cursor também permite recuperar todas
    // as mensagens se a ligação cair ou a aba ficar em segundo plano.
    async function actualizar(sala, manual = false) {
        if (!sala || sala !== actual) return;
        if (sala.aLer) { sala.pendente = true; return; }
        clearTimeout(sala.relogio);
        sala.aLer = true;
        const fim = manual ? iniciarCarregamento() : null;
        let atraso = 5000;
        try {
            const dados = await pedido(dialogo.dataset.consultar, sala.vida.signal, {evento_id:sala.id, apos_id:sala.cursor});
            // Uma leitura iniciada antes de uma gravação pode ainda incluir o material removido.
            if (sala !== actual || sala.pendente) return;
            if (manual || sala.falhou) campo('aviso').hidden = true;
            sala.falhou = false;
            apresentar(sala, dados);
            if (dados.mais) atraso = 1100;
            else if (dados.preparacao) {
                // Voltar a consultar à hora de início. Só a resposta do servidor abre a conversa.
                const falta = Date.parse(dados.inicio) - instanteActual().getTime();
                atraso = Math.max(5000, Math.min(falta, 3600000));
            } else if (!dados.aberta) atraso = 0;
        } catch (erro) {
            if (sala !== actual) return;
            aviso(erro);
            sala.falhou = true;
            atraso = erro.status === 409 ? 0 : erro.status === 429 ? 30000 : 12000;
            if (!sala.dados) campo('estado').textContent = 'Indisponível';
        } finally {
            fim?.();
            sala.aLer = false;
            if (sala === actual && !document.hidden && (sala.pendente || atraso)) {
                sala.relogio = setTimeout(() => actualizar(sala), sala.pendente ? 0 : atraso);
                sala.pendente = false;
            }
        }
    }

    function bloquear(valor) {
        for (const el of dialogo.querySelectorAll('form :is(input,textarea,button),nav button,.sala-remover,[data-sala-geral]')) el.disabled = valor;
    }

    async function gravar(sala, formulario) {
        const operacao = formulario.dataset.salaForm;
        if (!podeGravar(sala?.dados, operacao, formulario.elements.material_id?.value) || sala.aGravar) return;
        const conteudo = new FormData(formulario);
        if (operacao === 'material') {
            const ficheiro = conteudo.get('ficheiro');
            if (!/\.(pdf|docx)$/i.test(ficheiro.name) || !ficheiro.size || ficheiro.size > 10 * 1024 * 1024) {
                aviso(new Error('Seleccione um PDF ou DOCX até 10 MB.'));
                return;
            }
        } else if (operacao !== 'remover' && !conteudo.get(operacao === 'tarefa' ? 'titulo' : 'texto')?.trim()) {
            aviso(new Error('Escreva o texto antes de enviar.'));
            return;
        }
        const dados = {evento_id:sala.id};
        if (sala.canal && ['mensagem','material'].includes(operacao)) dados.tarefa_id = sala.canal;
        sala.aGravar = true;
        bloquear(true);
        campo('aviso').hidden = true;
        campo('retorno').textContent = operacao === 'remover' ? 'A remover…' : 'A enviar…';
        const fim = iniciarCarregamento();
        try {
            const resposta = await pedido(dialogo.dataset[operacao], sala.vida.signal, dados, conteudo, agenda.dataset.csrf);
            if (sala !== actual) return;
            formulario.reset();
            if (operacao === 'tarefa') {
                sala.nova = String(resposta.id);
                campo('nova').open = false;
            } else if (operacao === 'remover') {
                sala.dados.materiais = sala.dados.materiais.filter(m => String(m.id) !== String(resposta.id));
                apresentarCanais(sala);
            }
            campo('retorno').textContent = {
                tarefa:'Tarefa publicada.',
                material:sala.dados.preparacao ? 'Material guardado para esta aula.' : 'Material partilhado.',
                remover:'Material removido desta aula.',
                mensagem:'Mensagem enviada.',
            }[operacao];
        } catch (erro) {
            if (sala !== actual) return;
            campo('retorno').textContent = '';
            if ((!erro.status || erro.status >= 500) && ['material','remover'].includes(operacao)) {
                const accao = operacao === 'material' ? 'o envio' : 'a remoção';
                aviso(new Error('Não foi possível confirmar ' + accao + '. Verifique a lista de materiais antes de tentar novamente.'));
            } else {
                aviso(erro);
            }
        } finally {
            fim();
            if (sala === actual) {
                sala.aGravar = false;
                bloquear(false);
                if (operacao === 'mensagem') entrada.focus();
                actualizar(sala);
            }
        }
    }

    function accao(evento) {
        const instante = agora();
        if (!idAula(evento, instante, perfil)) return null;
        if (new Date(evento.start) > instante) return 'Preparar aula';
        return evento.end && new Date(evento.end) <= instante ? 'Consultar aula' : 'Entrar na aula';
    }

    function abrir(evento) {
        const id = idAula(evento, agora(), perfil);
        if (!id) return false;
        return abrirSala(id, evento.title);
    }

    function abrirSala(id, titulo) {
        limpar();
        actual = {id, vida:new AbortController(), cursor:0, mensagens:[], canal:'', rascunhos:new Map()};
        campo('titulo').textContent = titulo;
        campo('estado').textContent = 'A carregar…';
        aba('conversa');
        dialogo.showModal();
        actualizar(actual, true);
        return true;
    }

    function botao(elemento, evento) {
        const texto = accao(evento);
        if (!texto) return;
        const entrar = document.createElement('button');
        entrar.className = 'sala-botao';
        entrar.type = 'button';
        entrar.textContent = texto;
        entrar.setAttribute('aria-label', texto + ' de ' + (evento.disciplina || evento.title));
        entrar.setAttribute('aria-haspopup', 'dialog');
        entrar.addEventListener('click', () => abrir(evento));
        elemento.append(entrar);
    }

    resumo?.addEventListener('click', () => {
        if (actual?.dados && !resumo.hidden) abrirSumario(actual.id, campo('titulo').textContent, campo('legenda').textContent);
    });
    campo('fechar').addEventListener('click', () => dialogo.close());
    campo('repetir').addEventListener('click', () => actualizar(actual, true));
    campo('geral').addEventListener('click', () => mudarCanal(actual, ''));
    for (const tab of dialogo.querySelectorAll('[data-sala-aba]')) tab.addEventListener('click', () => aba(tab.dataset.salaAba));
    const ficheiro = form('material')?.elements.ficheiro;
    if (ficheiro) {
        ficheiro.addEventListener('change', () => {
            campo('limpar').hidden = !ficheiro.files.length;
            campo('retorno').textContent = '';
        });
        ficheiro.form.addEventListener('reset', () => { campo('limpar').hidden = true; });
        campo('limpar').addEventListener('click', () => {
            campo('aviso').hidden = true;
            ficheiro.focus();
        });
    }
    dialogo.addEventListener('submit', e => {
        e.preventDefault();
        gravar(actual, e.target);
    });
    entrada.addEventListener('keydown', e => {
        if (e.key === 'Enter' && !e.isComposing && !e.shiftKey && !e.repeat) {
            e.preventDefault();
            form('mensagem').requestSubmit();
        }
    });
    dialogo.addEventListener('close', () => { if (!dialogo.open) limpar(); });
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) clearTimeout(actual?.relogio);
        else actualizar(actual);
    });
    window.addEventListener('pagehide', () => { if (dialogo.open) dialogo.close(); limpar(); });
    // O histórico já foi limitado pelo relógio e pelas permissões do servidor.
    for (const botao of agenda.querySelectorAll('[data-abrir-aula]')) {
        botao.addEventListener('click', () => abrirSala(botao.dataset.abrirAula, botao.getAttribute('aria-label')));
    }
    return {abrir, botao, accao};
}
