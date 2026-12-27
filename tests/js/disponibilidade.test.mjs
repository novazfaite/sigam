import test from 'node:test';
import assert from 'node:assert/strict';
import { iniciarDisponibilidades, janelaDeResposta, resumoRegra } from '../../resources/js/agenda-disponibilidade.js';

test('o resumo continua a funcionar sem painel de disponibilidade nos outros perfis', () => {
    const preparar = iniciarDisponibilidades({ querySelector: () => null });
    preparar()([]);
});

test('disponibilidade inclui a abertura e exclui a hora de fecho de Maputo', () => {
    const periodo = {abre:'2027-02-11T10:00:00+02:00',fecha:'2027-02-11T12:00:00+02:00'};
    const inicio = Date.parse('2027-02-11T08:00:00Z');
    assert.equal(janelaDeResposta(periodo, inicio - 1), 'agendada');
    assert.equal(janelaDeResposta(periodo, inicio), 'aberta');
    assert.equal(janelaDeResposta(periodo, inicio + 7200000), 'encerrada');
    assert.equal(janelaDeResposta({}, inicio), 'encerrada');
});

test('a atribuição do docente mostra turma, disciplina, intervalo semanal e carga', () => {
    const base = { turma:'T1', disciplina:'Literatura', minutos: 150, minimo: 1 };
    assert.equal(resumoRegra({...base, codigo_turma:'00109260', maximo:3}), '00109260 · T1 · Literatura · 1 a 3 aulas por semana · 2 h 30 min');
    assert.equal(resumoRegra({...base, maximo:3}), 'T1 · Literatura · 1 a 3 aulas por semana · 2 h 30 min');
    assert.equal(resumoRegra({...base, maximo:1, minutos:60}), 'T1 · Literatura · 1 aula por semana · 1 h');
});
