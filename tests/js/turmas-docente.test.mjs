import test from 'node:test';
import assert from 'node:assert/strict';
import {filtrarLinhas,textoPesquisa} from '../../resources/js/turmas-docente.js';
import {linhasAcademicas,chaveTurma} from '../../resources/js/agenda-graficos.js';

const linhas = [
    {ano:'2026',pesquisa:textoPesquisa('Lógica de programação · Período nocturno')},
    {ano:'2025',pesquisa:textoPesquisa('Lógica de programação · Período diurno')},
    {ano:'2025',pesquisa:textoPesquisa('Cálculo integral · Período diurno')},
];
test('pesquisa sem acentos, maiúsculas ou ordem obrigatória', () => {
    assert.deepEqual(filtrarLinhas(linhas, 'nocturno LOGICA', ''), [linhas[0]]);
    assert.equal(filtrarLinhas(linhas, '  ', '').length,3);
});
test('conjuga ano da atribuição e palavras pesquisadas', () => {
    assert.deepEqual(filtrarLinhas(linhas,'programacao','2025'), [linhas[1]]);
    assert.deepEqual(filtrarLinhas(linhas,'diurno','2026'), []);
});
test('mantém as edições separadas sem repetir o curso no rótulo', () => {
    const turma = {turma_id:'A', turma:'GESTÃO-1', curso:'Gestão',ano_academico:2026,edicao:'01'};
    const outra = {...turma, edicao:'02'};
    const grupos = linhasAcademicas({turmas_docente:[turma, outra]},true,'carga',chaveTurma(outra));
    assert.equal(grupos.length,1);
    assert.equal(grupos[0].contexto,'2026 · Edição 02');
});
