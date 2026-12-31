import {test} from 'node:test';
import assert from 'node:assert/strict';
import {ajuda, contactoAssistencia, normalizar} from '../../resources/js/atendimento.js';

test('ajuda por perfil, formulário e acentuação', () => {
    const aluno = ajuda({perfil:'estudante', contexto:'atendimento.lista', area:'documentos'});
    assert.equal(aluno.titulo, 'Documentos e pedidos');
    assert.match(aluno.responder('Onde está o meu pedido?'), /sector responsável/);
    assert.match(aluno.responder('quero fazer um TESTE'), /Secretaria → Pedidos/);
    assert.match(aluno.responder('Onde está o meu pedido?'), /Atendimento → Documentos e pedidos/);
    assert.match(aluno.responder('Como abrir um ticket?'), /Atendimento → Suporte/);
    assert.equal(aluno.sector('Já paguei a taxa'), 'Tesouraria');
    assert.equal(aluno.sector('Não vejo as notas'), 'Registo Académico');
    assert.equal(aluno.responder('Minhas questões específicas'), null);
    assert.equal(normalizar('INSCRIÇÃO'), 'inscricao');
    const professor = ajuda({perfil:'professor', contexto:'agenda.historico'});
    assert.match(professor.responder('Sumário da aula'), /confirmação do Registo/);
    assert.equal(professor.responder('minha bolsa'), null);
    const publico = ajuda({perfil:'publico',contexto:'login'});
    assert.match(publico.responder('Esqueci a senha'), /início de sessão/);
    assert.equal(publico.responder('nota'), null);
});

test('o e-mail só aparece sem resposta e não inclui a conversa nem destinatários adicionais', async t => {
    const bloco = {dataset:{asContacto:'/professor/atendimento/suporte/contacto'}};
    const link = {removeAttribute(k) { delete this[k]; }};
    const mostrar = contactoAssistencia(bloco, link);
    const chamada = t.mock.method(globalThis, 'fetch', async () => ({
        ok:true, json:async () => ({email_assistencia:'apoio+portal@example.test'}),
    }));
    await mostrar(false);
    assert.equal(chamada.mock.callCount(), 0);
    await mostrar(true);
    assert.equal(bloco.hidden, false);
    assert.equal(link.textContent, 'apoio+portal@example.test');
    assert.equal(link.href, 'mailto:apoio+portal@example.test?subject=Pedido%20de%20assist%C3%AAncia%20SIGA');
    const [url, opcoes] = chamada.mock.calls[0].arguments;
    assert.equal(url, bloco.dataset.asContacto);
    assert.equal(opcoes.body, undefined);
    assert.equal(opcoes.mode, 'same-origin');
    assert.equal(opcoes.referrerPolicy, 'no-referrer');
    for (const email of [null, '', 'a@@example.test', 'bad%0D@example.test', 'a@b.test?cc=c@d.test',
        'a@b.test\nBcc:c@d.test', '..docente@c.test', 'a@-host.test', 'x'.repeat(65)+'@c.test']) {
        chamada.mock.mockImplementation(async () => ({ok:true, json:async () => ({email_assistencia:email})}));
        await mostrar(true);
        assert.equal(bloco.hidden, true);
        assert.equal(link.href, undefined);
    }
    chamada.mock.mockImplementation(async () => { throw new Error('sem rede'); });
    await mostrar(true);
    assert.equal(bloco.hidden, true);
    let concluir;
    chamada.mock.mockImplementation(() => new Promise(resolve => { concluir = resolve; }));
    const anterior = mostrar(true);
    await mostrar(false);
    concluir({ok:true, json:async () => ({email_assistencia:'antigo@example.test'})});
    await anterior;
    assert.equal(bloco.hidden, true);
});

test('o assistente orienta docentes e funcionários e sugere a equipa sem enviar o ticket', () => {
    for (const perfil of ['professor', 'funcionario']) {
        const a = ajuda({perfil, contexto:'atendimento.lista', area:'suporte'});
        assert.equal(a.titulo, 'Suporte');
        assert.match(a.responder('Como abrir ticket?'), /Atendimento → Suporte/);
        assert.equal(a.sector('Contrato e férias'), 'Recursos Humanos');
        assert.equal(a.sector('Pagamento de um recibo'), 'Tesouraria');
        assert.equal(a.sector('Problema técnico'), 'Suporte');
    }
    assert.equal(ajuda({perfil:'professor', contexto:'home'}).sector('Sumário de aula'), 'Registo Académico');
});

test('todas as sugestões sugeridas têm resposta neste perfil', () => {
    for (const perfil of ['estudante', 'professor', 'funcionario', 'publico']) {
        for (const contexto of ['home', 'login', 'agenda.historico', 'pedidos', 'perfil', 'atendimento.lista']) {
            const assistente = ajuda({perfil, contexto, area:'suporte'});
            for (const pergunta of assistente.sugestoes) assert.ok(assistente.responder(pergunta));
        }
    }
})

test('o ponto de interrogação abre directamente, inclusive dentro de uma janela modal', async () => {
    function controlo() {
        return {
            eventos:{}, filhos:[], hidden:true,
            addEventListener(nome, accao) { this.eventos[nome] = accao; },
            append(filho) { this.filhos.push(filho); },
            focus() { this.focado = true; },
            cloneNode:controlo,
            setAttribute(nome, valor) { this[nome] = valor; },
        };
    }
    const elementos = new Map();
    const obter = nome => {
        if (nome === '[data-as-ticket]') return null;
        if (!elementos.has(nome)) elementos.set(nome, controlo());
        return elementos.get(nome);
    };
    const painel = obter('#as-painel');
    painel.showModal = () => { painel.open = true; };
    painel.close = () => { painel.open = false; painel.eventos.close(); };
    const janela = controlo();
    const ajuda = obter('.as-abrir');
    const raiz = {dataset:{perfil:'professor', contexto:'home', area:'', preferencia:'teste'}, querySelector:obter};
    globalThis.document = {
        forms:[], createElement:controlo, addEventListener() {},
        querySelectorAll(selector) {
            if (selector === '[data-assistente]') return [raiz];
            if (selector === 'dialog:not(.as-painel)') return [janela];
            if (selector === '[data-abrir-assistente]') return [ajuda, ...janela.filhos];
            return [];
        },
    };
    globalThis.localStorage = {getItem: () => '0'};
    try {
        await import('../../resources/js/atendimento.js?ajuda');
        assert.equal(obter('[data-as-automatico]').checked, false);
        assert.equal(raiz.hidden, false);
        assert.equal(janela.filhos.length, 1);
        for (const botao of [ajuda, janela.filhos[0]]) {
            assert.equal(botao.hidden, false);
            botao.eventos.click();
            assert.equal(painel.open, true);
            assert.equal(obter('[data-as-pergunta]').focado, true);
            obter('[data-as-fechar]').eventos.click();
            assert.equal(painel.open, false);
            assert.equal(botao.focado, true);
        }
    } finally {
        delete globalThis.document;
        delete globalThis.localStorage;
    }
});

test('os quatro idiomas têm respostas locais para as 17 áreas e mantêm os sectores originais', () => {
    const perfis = {
        estudante:['pedidos', 'nota_exame', 'financa', 'bolsa', 'turma', 'perfil', 'home', 'respostas'],
        professor:['agenda.historico', 'agenda.disponibilidade.pagina', 'turma_professor'],
        funcionario:['atendimento.lista'], publico:['login', 'preinscricao'],
    };
    const exemplos = {
        pt:['Documentos e pedidos','Onde está o meu pedido?', 'Atendimento → Documentos e pedidos', 'saldo'],
        en:['Documents and requests','Where is my request?', 'Help and requests → Documents and requests', 'payment'],
        es:['Documentos y solicitudes','¿Dónde está mi solicitud?', 'Atención al usuario → Documentos y solicitudes', 'beca'],
        fr:['Documents et demandes','Où en est ma demande ?', 'Assistance et demandes → Documents et demandes', 'paiement'],
    };
    for (const [idioma,[titulo,pergunta,orientacao,financeiro]] of Object.entries(exemplos)) {
        const aluno = ajuda({perfil:'estudante',contexto:'atendimento.detalhe',area:'documentos',idioma});
        assert.equal(aluno.titulo, titulo);
        assert.ok(aluno.responder(pergunta).includes(orientacao));
        assert.match(aluno.responder('PDF'), /4 M[B o]/);
        assert.equal(aluno.sector(pergunta), 'Secretaria');
        assert.equal(aluno.sector(financeiro), 'Tesouraria');
        assert.equal(aluno.responder('xyz???'), null);
        const perguntas = new Set();
        for (const [perfil,contextos] of Object.entries(perfis)) {
            for (const contexto of contextos) {
                const a = ajuda({perfil,contexto,area:'suporte',idioma});
                for (const p of a.sugestoes) {
                    perguntas.add(p);
                    assert.ok(a.responder(p));
                    if (idioma !== 'pt') assert.notEqual(a.responder(p), ajuda({perfil,contexto,area:'suporte'}).responder(p));
                }
            }
        }
        assert.equal(perguntas.size,17);
    }
    const equipa = ajuda({perfil:'funcionario',contexto:'atendimento.lista',area:'suporte',idioma:'en'});
    assert.equal(equipa.sector('I have a question about my contract'), 'Recursos Humanos');
    assert.equal(equipa.responder('scholarship'), null);
});

test('a lista apresenta o contador localizado e pesquisa designações visíveis ou originais', async () => {
    const elementos = {
        input: {value:''}, select: {value:''}, output: {dataset:{de:'of'}},
    };
    const filtros = {querySelector:n=>elementos[n], addEventListener(n, fn) { this[n] = fn; }};
    const linhas = [
        {textContent:'Contemporary Military Operations',dataset:{estado:'Recebido',pesquisa:'Operações Militares Contemporâneas'}},
        {textContent:'Resit exam',dataset:{estado:'Submetido',pesquisa:'Exame de Recorrência'}},
    ];
    const lista = {querySelector:s=>s==='[data-atd-filtros]' ? filtros : {},querySelectorAll:()=>linhas};
    globalThis.document = {querySelectorAll:s=>s==='[data-atd-lista]' ? [lista] : []};
    try {
        await import('../../resources/js/atendimento.js?contador');
        assert.equal(elementos.output.textContent,'2 of 2');
        for (const termo of ['operacoes','contemporary']) {
            elementos.input.value = termo;
            filtros.input();
            assert.equal(elementos.output.textContent,'1 of 2');
            assert.equal(linhas[0].hidden,false);
        }
        elementos.select.value='Submetido';
        filtros.input();
        assert.equal(elementos.output.textContent,'0 of 2');
    } finally {
        delete globalThis.document;
    }
});
