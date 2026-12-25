import {test} from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {runInNewContext} from 'node:vm';

const fonte = readFileSync(new URL('../../resources/views/partials/tema-inicial.blade.php', import.meta.url), 'utf8')
    .match(/<script>([\s\S]+)<\/script>/)[1];

function pagina(inicial, escuro, bloqueado = false) {
    const opcoes = ['claro','escuro','sistema'].map(value => ({value,matches:() => true}));
    const eventos = {};
    const registar = (nome, acao) => { eventos[nome] = acao; };
    const grupo = {hidden:true,addEventListener:(_,acao)=>{ eventos.escolher = acao; }};
    const sistema = {matches:escuro,addEventListener:registar};
    const raiz = {dataset:{}, classList:{toggle:(classe,estado)=>{ raiz[classe]=estado; }}};
    const document = {
        addEventListener:registar, documentElement:raiz,
        querySelectorAll: s => s === '[data-tema-opcao]' ? opcoes : [grupo],
    };
    const window = {matchMedia:()=>sistema, addEventListener:registar};
    let valor = inicial;
    const localStorage = {
        getItem(){ if (bloqueado) throw new Error(); return valor; },
        setItem(k,v){ if (bloqueado) throw new Error(); assert.equal(k,'siga.tema'); valor=v; },
    };
    runInNewContext(fonte,{document,window,localStorage});
    const primeiroTema = raiz.dataset.tema;
    eventos.DOMContentLoaded();
    assert.equal(grupo.hidden,false);
    return {
        primeiroTema, raiz, eventos, valor:()=>valor, seleccionada:()=>opcoes.filter(o=>o.checked).map(o=>o.value),
        mudarSistema(modo){ sistema.matches = modo; eventos.change(); },
        escolher(value){ const alvo=opcoes.find(o=>o.value===value); alvo.checked=true; eventos.escolher({target:alvo}); },
    };
}

test('aplica Sistema antes da primeira pintura e acompanha alterações do dispositivo',()=>{
    const t=pagina(null,true);
    assert.equal(t.primeiroTema,'escuro');
    assert.ok(t.raiz.dark);
    t.mudarSistema(false);
    assert.equal(t.raiz.dataset.tema,'claro');
    assert.deepEqual(t.seleccionada(),['sistema']);
});

test('respeita escolha manual, nova página, outras abas e impressão',()=>{
    const t=pagina('claro',true);
    assert.equal(t.primeiroTema,'claro');
    t.escolher('escuro');
    t.mudarSistema(false);
    assert.equal(t.valor(),'escuro');
    assert.equal(pagina(t.valor(),false).primeiroTema,'escuro');
    t.eventos.beforeprint();
    assert.equal(t.raiz.dark,false);
    t.eventos.afterprint();
    assert.equal(t.raiz.dark,true);
    t.eventos.storage({key:'siga.tema',newValue:'sistema'});
    assert.deepEqual(t.seleccionada(),['sistema']);
    assert.equal(t.raiz.dark,false);
});

test('preferência inválida ou armazenamento bloqueado não impede a escolha',()=>{
    assert.deepEqual(pagina('erro',true).seleccionada(),['sistema']);
    const t=pagina(null,false,true);
    t.escolher('escuro');
    assert.equal(t.raiz.dark,true);
    t.escolher('sistema');
    assert.equal(t.raiz.dark,false);
});
