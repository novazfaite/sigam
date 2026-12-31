import assert from 'node:assert/strict';
import { test } from 'node:test';
import { canal, idAula, mensagensNovas, podeGravar } from '../../resources/js/sala-aula.js';
import { acaoSumario, limitesSumario } from '../../resources/js/sumario-aula.js';

test('a duração integral é fixa, a parcial é inferior à duração e a ausência regista zero', () => {
    assert.deepEqual(limitesSumario('Dada', 45), {min:45, max:45});
    assert.deepEqual(limitesSumario('Parcial', 45), {min:1, max:44});
    assert.deepEqual(limitesSumario('NaoDada', 45), {min:0, max:0});
});

test('só o sumário pendente ou devolvido oferece acções de escrita', () => {
    assert.equal(acaoSumario('Pendente'), 'Preencher sumário');
    assert.equal(acaoSumario('Devolvido'), 'Corrigir sumário');
    for (const estado of ['Submetido','Confirmado',undefined]) {
        assert.equal(acaoSumario(estado), 'Ver sumário');
    }
});

test('por omissão só abre aulas institucionais já iniciadas, incluindo histórico', () => {
    const agora = new Date('2026-12-22T10:00:00Z');
    const aula = {id:'agenda-123', tipo:'Aula', start:agora};
    assert.equal(idAula(aula,agora),'123');
    assert.equal(idAula({...aula,start:'2026-12-21T14:00:00Z'},agora),'123');
    for (const alteração of [{start:'2026-12-22T10:00:01Z'},{tipo:'Teste'},{id:'portal-123'},{id:'agenda-0'},
        {id:'agenda-1/2'},{id:'google-123'},{tipo:'Exame'},{start:null},{id:undefined}]) {
        assert.equal(idAula({...aula,...alteração},agora),null);
    }
});

test('a grelha permite preparar apenas aulas futuras previstas na vista de docente', () => {
    const agora = new Date('2026-12-22T10:00:00Z');
    const aula = {id:'agenda-123', tipo:'Aula', estado:'Previsto', start:'2026-12-23T10:00:00Z'};
    assert.equal(idAula(aula, agora, 'professor'), '123');
    for (const perfil of ['funcionario','estudante',undefined]) {
        assert.equal(idAula(aula, agora, perfil), null);
    }
    for (const outro of [{id:'google-123'},{id:'agenda-0'},{tipo:'Teste'},{tipo:'Exame'},
        {estado:'Anulado'},{estado:'Realizado'},{estado:undefined},{start:'invalida'}]) {
        assert.equal(idAula({...aula,...outro}, agora, 'professor'), null);
    }
    assert.equal(idAula(aula, new Date(aula.start), 'estudante'), '123');
});

test('antes do início a autorização do servidor só habilita o material', () => {
    for (const operacao of ['tarefa','material','mensagem']) {
        assert.equal(podeGravar({aberta:false, preparacao:true}, operacao), operacao === 'material');
        assert.equal(podeGravar({aberta:true, preparacao:false}, operacao), true);
        for (const sala of [null, {aberta:false}, {aberta:false, preparacao:false}, {preparacao:'false'}]) {
            assert.equal(podeGravar(sala, operacao), false);
        }
    }
});

test('só pode remover o material autorizado na aula em preparação ou a decorrer', () => {
    const materiais = [{id:7, pode_remover:true}, {id:8}, {id:9,pode_remover:'false'}];
    for (const estado of [{aberta:true},{preparacao:true}]) {
        const dados = {...estado, materiais};
        assert.equal(podeGravar(dados,'remover','7'),true);
        for (const id of [8,9,10,undefined]) assert.equal(podeGravar(dados,'remover',id),false);
    }
    assert.equal(podeGravar({aberta:false,preparacao:false,materiais},'remover',7),false);
    assert.equal(podeGravar(null,'remover',7),false);
});

test('mensagens incrementais não repetem entradas nem confundem as conversas das tarefas', () => {
    const paginas = [{id:1,tarefa_id:null},{id:2,tarefa_id:3},{id:3,tarefa_id:1},{id:4,tarefa_id:3}];
    const {novas,cursor} = mensagensNovas(paginas,1);
    assert.equal(cursor,4);
    assert.deepEqual(novas.map(canal),['3','1','3']);
    assert.equal(canal(paginas[0]),'');
    assert.deepEqual(mensagensNovas([...paginas,{id:5},{id:5}],cursor), {novas:[{id:5}],cursor:5});
});
