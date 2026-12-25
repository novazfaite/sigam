import {test} from 'node:test';
import assert from 'node:assert/strict';
import {setTimeout as esperar} from 'node:timers/promises';
import {criarCarregamento, instalarCarregamento} from '../../resources/js/carregamento.js';
import {partilharAniversario} from '../../resources/js/agenda-privacidade.js';

test('a partilha começa activa e conserva as escolhas explícitas', () => {
    for (const valor of [null, undefined, true, 1, '1']) assert.equal(partilharAniversario(valor), true);
    for (const valor of [false, 0, '0']) assert.equal(partilharAniversario(valor), false);
    assert.throws(() => partilharAniversario('inválido'));
});

test('pedidos curtos não piscam e um pedido antigo não termina um carregamento novo', async () => {
    const estados = [];
    const g = criarCarregamento(v => estados.push(v), 0);
    g.iniciar()();
    await esperar(10);
    assert.ok(!estados.includes(true));
    const fim1 = g.iniciar(), fim2 = g.iniciar();
    await esperar(10);
    fim2();
    fim2();
    assert.equal(estados.at(-1), true);
    g.limpar();
    const fim3 = g.iniciar();
    await esperar(10);
    fim1();
    assert.equal(estados.at(-1), true);
    fim3();
    assert.equal(estados.at(-1), false);
});

function pagina() {
    const janela = new EventTarget(), documento = new EventTarget();
    const indicador = {hidden:true};
    const corpo = {append(n) { n.parentElement = this; }};
    const modal = {append(n) { n.parentElement = this; }};
    documento.body = corpo;
    documento.readyState = 'complete';
    documento.querySelector = () => modal.open ? modal : null;
    janela.location = new URL('https://portal.example.test/home');
    janela.jQuery = () => ({on: (_, f) => { janela.ajax = f; }});
    const iniciar = instalarCarregamento(janela, documento, indicador);
    return {janela, documento, indicador, corpo, modal, iniciar};
}

test('janela Google, pedidos concorrentes e erro de AJAX libertam o indicador', async () => {
    const {janela, documento, indicador, corpo, modal, iniciar} = pagina();
    modal.open = true;
    const fim = iniciar();
    let ajaxFim;
    janela.ajax({}, {always(fn) { ajaxFim = fn; }});
    await esperar(185);
    assert.equal(indicador.hidden, false);
    assert.equal(indicador.parentElement, modal);
    modal.open = false;
    documento.dispatchEvent(new Event('close'));
    assert.equal(indicador.parentElement, corpo);
    fim();
    assert.equal(indicador.hidden, false);
    ajaxFim();
    assert.equal(indicador.hidden, true);
});

test('navegação e submissão válidas mostram espera, regressar à página repõe o estado', async () => {
    const {janela, indicador} = pagina();
    const link = {target:'',protocol:'https:',href:'https://portal.example.test/home#google-calendar',
        hasAttribute: nome => nome === 'download' && link.download, matches: () => false};
    janela.closest = () => link;
    janela.hasAttribute = () => false;
    function clicar() { janela.dispatchEvent(Object.assign(new Event('click'), {button:0})); }
    function submeter(cancelado) {
        const e = new Event('submit', {cancelable:true});
        if (cancelado) e.preventDefault();
        janela.dispatchEvent(e);
    }
    clicar();
    link.href = 'https://portal.example.test/perfil';
    link.download = true;
    clicar();
    link.download = false;
    link.target = '_blank';
    clicar();
    link.target = '';
    submeter(true);
    janela.method = 'dialog';
    submeter(false);
    await esperar(180);
    assert.equal(indicador.hidden, true);
    clicar();
    await esperar(180);
    assert.equal(indicador.hidden, false);
    janela.dispatchEvent(new Event('pagehide'));
    assert.equal(indicador.hidden, true);
    janela.method = 'post';
    submeter(false);
    await esperar(180);
    assert.equal(indicador.hidden, false);
    janela.dispatchEvent(Object.assign(new Event('pageshow'), {persisted:true}));
    assert.equal(indicador.hidden, true);
});
