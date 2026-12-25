import assert from 'node:assert/strict';
import {test} from 'node:test';

for (const titular of [true, false]) {
    test('Google Calendar abre pelo perfil e pelo botão em sessão ' + (titular ? 'própria' : 'representada'), async t => {
        const botao = new EventTarget();
        const janela = new EventTarget();
        const modal = new EventTarget();
        const agenda = {dataset:{perfil:'professor'}, querySelector:selector => {
            assert.equal(selector, '[data-abrir-sync]');
            return botao;
        }};
        const campos = new Map();
        const estado = '/agenda/calendario/subscricao?vista_agenda=professor';
        const pedidos = [];
        modal.closest = () => agenda;
        modal.dataset = titular ? {estado} : {};
        modal.showModal = () => { assert.ok(!modal.open); modal.open = true; };
        modal.querySelector = selector => {
            assert.ok(titular, 'A ajuda deve funcionar sem controlos de sincronização');
            if (!campos.has(selector)) campos.set(selector, new EventTarget());
            return campos.get(selector);
        };
        janela.location = new URL('https://portal.example.test/home?vista_agenda=professor#google-calendar');
        janela.history = {replaceState: (_estado, _titulo, url) => { janela.location = new URL(url, janela.location); }};
        const original = {window:globalThis.window, document:globalThis.document, fetch:globalThis.fetch};
        t.after(() => Object.assign(globalThis, original));
        globalThis.window = janela;
        globalThis.document = {querySelectorAll: () => [modal]};
        globalThis.fetch = async url => {
            pedidos.push(url);
            return {ok:true,json:async () => ({perfil:'professor',activa:false,publico:false})};
        };
        await import('../../resources/js/agenda-sync.js?propria=' + titular);
        assert.equal(modal.open, true);
        assert.deepEqual(pedidos, titular ? [estado] : []);
        janela.dispatchEvent(new Event('hashchange'));
        assert.equal(pedidos.length, titular ? 1 : 0);
        modal.open = false;
        modal.dispatchEvent(new Event('close'));
        assert.equal(janela.location.href, 'https://portal.example.test/home?vista_agenda=professor');
        janela.location.hash = '#outra-seccao';
        janela.dispatchEvent(new Event('hashchange'));
        assert.equal(modal.open, false);
        janela.location.hash = '#google-calendar';
        janela.dispatchEvent(new Event('hashchange'));
        assert.equal(modal.open, true);
        modal.open = false;
        modal.dispatchEvent(new Event('close'));
        botao.dispatchEvent(new Event('click'));
        assert.equal(modal.open, true);
        assert.deepEqual(pedidos, titular ? [estado, estado, estado] : []);
    });
}
