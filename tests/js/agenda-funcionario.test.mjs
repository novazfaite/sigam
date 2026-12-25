import {test} from 'node:test';
import assert from 'node:assert/strict';
import {agruparCarga, dadosCarga, opcoesPara, iniciarPainelFuncionario} from '../../resources/js/agenda-funcionario.js';

const a = {turma_id:'a'.repeat(64),turma:'A',frequencia:'2º Ano',curso:'Engenharia',disciplina:'Redes',
    ano_academico:2026,periodo:'Diurno',edicao:'01',minutos_previstos:600,minutos_realizados:60,minutos_agendados:300};
const b = {...a,turma_id:'b'.repeat(64),periodo:'Nocturno',edicao:'02',frequencia:'2',
    minutos_previstos:'120',minutos_realizados:'120',minutos_agendados:120};
const c = {...a,turma_id:'c'.repeat(64),curso:'Gestão',ano_academico:2025};

test('opções em cascata preservam zeros e distinguem anos, períodos e turmas homónimas', () => {
    const opcoes = [a,b,c,a];
    assert.deepEqual(opcoesPara(opcoes,'ano_academico',{}).map(([v])=>v), ['2026','2025']);
    assert.deepEqual(opcoesPara(opcoes,'periodo',{ano_academico:'2025'}), [['Diurno','Diurno']]);
    assert.deepEqual(opcoesPara(opcoes,'curso',{ano_academico:'2026'}), [['Engenharia','Engenharia']]);
    assert.deepEqual(opcoesPara(opcoes,'edicao',{periodo:'Diurno'}), [['01','01']]);
    const turmas = opcoesPara([...opcoes,{...a,turma_id:'inválido'}],'turma_id',{ano_academico:'2026'});
    assert.equal(turmas.length,2);
    assert.equal(turmas.find(([v])=>v===a.turma_id)[1], 'A · 2º Ano · Engenharia · 2026 · Diurno · Ed. 01');
    assert.equal(opcoesPara(opcoes,'turma_id',{edicao:'02'})[0][0],b.turma_id);
});

test('execução é a razão entre totais e só inclui aulas confirmadas', () => {
    const [curso] = agruparCarga([a,b],'curso');
    assert.deepEqual(curso,{nome:'Engenharia',previstas:720,confirmadas:180,restantes:540,agendadas:420,percentagem:25});
    assert.equal(agruparCarga([a,b,c],'turma').length,3);
    assert.equal(agruparCarga([a,b,c],'disciplina').length,2);
    assert.equal(dadosCarga({...a,minutos_realizados:0}).percentagem,0);
    assert.equal(dadosCarga({...a,minutos_previstos:0}),null);
    assert.equal(dadosCarga({...a,minutos_realizados:null}),null);
});

test('a carga curricular sem horário nunca produz uma percentagem de execução', () => {
    const l = {...a,minutos_previstos:null,minutos_realizados:null,minutos_agendados:null,minutos_curriculares:'7200'};
    const linhas = [l,{...l,disciplina:'Física',minutos_curriculares:150}];
    assert.deepEqual(agruparCarga(linhas,'curso'),[]);
    assert.deepEqual(agruparCarga(linhas,'curso',true),[{nome:'Engenharia',curriculares:7350}]);
    assert.equal(agruparCarga(linhas,'disciplina',true).length,2);
});

test('o painel apaga valores anteriores, respeita acessos e permite trocar e limpar filtros', t => {
    // Simula só os elementos da vista, sem navegador, rede ou dados da instituição.
    const anterior = {document:globalThis.document,Option:globalThis.Option};
    t.after(() => {
        for (const [chave,valor] of Object.entries(anterior)) {
            if (valor === undefined) delete globalThis[chave];
            else globalThis[chave] = valor;
        }
    });
    class Elemento {
        constructor(texto = '',valor = '') {
            this.textContent = texto;
            this.value = valor;
            this.filhos = [];
            this.style = {setProperty() {}};
            this.classList = {toggle() {}};
            this.ouvintes = {};
        }
        get selectedOptions() { return this.filhos.filter(o => o.value === this.value); }
        get conteudo() { return this.textContent + this.filhos.map(n => n.conteudo).join(' '); }
        addEventListener(k,fn) { this.ouvintes[k] = fn; }
        setAttribute() {}
        removeAttribute() {}
        replaceChildren(...itens) { this.textContent = ''; this.value = ''; this.filhos = itens; }
        add(item) { this.filhos.push(item); }
        append(...itens) { this.filhos.push(...itens); }
    }
    globalThis.document = {createElement:()=>new Elemento()};
    globalThis.Option = Elemento;
    const elementos = {};
    const obter = chave => elementos[chave] ??= new Elemento();
    const raiz = {querySelector:q=>obter(q.slice(6,-1))};
    obter('filtros-funcionario').querySelector = q => obter(q.split('"')[1]);
    obter('agrupar-carga').value = 'curso';
    let pedidos = 0;
    const painel = iniciarPainelFuncionario(raiz,()=>++pedidos,()=>null,null);
    const resposta = {permissoes:{academico:true,financeiro:true},opcoes:[a,b,c],carga:[a],
        minutos_previstos:600,minutos_realizados:60,minutos_agendados:300,propinas_pagas:700,aprovadas:3,reprovadas:1};
    painel.actualizar(resposta);
    assert.match(obter('execucao').conteudo,/10%/);
    assert.match(obter('financeiro').conteudo,/700,00 MZN/);
    obter('turma_id').value = b.turma_id;
    obter('ano_academico').value = '2025';
    obter('ano_academico').ouvintes.change();
    assert.deepEqual(painel.seleccao(),{ano_academico:'2025'});
    assert.equal(obter('turma_id').filhos.length,2);
    obter('limpar-filtros').ouvintes.click();
    assert.deepEqual(painel.seleccao(),{});
    assert.equal(pedidos,2);
    painel.iniciarConsulta();
    assert.equal(obter('financeiro').conteudo,'');
    painel.actualizar({...resposta,permissoes:{academico:false,financeiro:true}});
    assert.equal(obter('area-academica').hidden,true);
    assert.equal(obter('execucao').conteudo,'');
    assert.equal(obter('area-financeira').hidden,false);
    painel.actualizar({...resposta,permissoes:{academico:true,financeiro:false},
        minutos_previstos:null,carga:[{...a,minutos_previstos:null,minutos_curriculares:600}]});
    assert.match(obter('execucao').conteudo,/plano curricular indica 10 h/);
    assert.doesNotMatch(obter('detalhe-carga').conteudo,/%/);
    assert.equal(obter('area-financeira').hidden,true);
    assert.equal(obter('financeiro').conteudo,'');
    painel.actualizar({permissoes:{academico:false,financeiro:false}});
    assert.equal(obter('painel-funcionario').hidden,true);
    assert.equal(obter('curso').filhos.length,1);
    painel.actualizar({painel_desactualizado:true});
    assert.equal(obter('painel-funcionario').hidden,true);
    assert.match(obter('ambito').conteudo,/actualize a API/);
});
