import assert from 'node:assert/strict';
import { test } from 'node:test';
import { canal, idAula, mensagensNovas } from '../../resources/js/sala-aula.js';

test('só abre aulas institucionais já iniciadas, incluindo histórico', () => {
    const agora = new Date('2026-12-22T10:00:00Z');
    const aula = {id:'agenda-123', tipo:'Aula', start:agora};
    assert.equal(idAula(aula,agora),'123');
    assert.equal(idAula({...aula,start:'2026-12-21T14:00:00Z'},agora),'123');
    for (const alteração of [{start:'2026-12-22T10:00:01Z'},{tipo:'Teste'},{id:'portal-123'},{id:'agenda-0'},
        {id:'agenda-1/2'},{id:'google-123'},{tipo:'Exame'},{start:null},{id:undefined}]) {
        assert.equal(idAula({...aula,...alteração},agora),null);
    }
});

test('mensagens incrementais não repetem entradas nem confundem as conversas das tarefas', () => {
    const paginas = [{id:1,tarefa_id:null},{id:2,tarefa_id:3},{id:3,tarefa_id:1},{id:4,tarefa_id:3}];
    const {novas,cursor} = mensagensNovas(paginas,1);
    assert.equal(cursor,4);
    assert.deepEqual(novas.map(canal),['3','1','3']);
    assert.equal(canal(paginas[0]),'');
    assert.deepEqual(mensagensNovas([...paginas,{id:5},{id:5}],cursor), {novas:[{id:5}],cursor:5});
});
