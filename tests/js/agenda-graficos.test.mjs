import { t } from '../../resources/js/agenda-idioma.js';
import {test} from 'node:test';
import assert from 'node:assert/strict';
import {resumoDisciplinas,linhasEstudante,chaveTurma,linhasAcademicas,linhasFinanceiras,escalaMedidas} from '../../resources/js/agenda-graficos.js';

const a = {turma_id:'T1',turma:'A',curso:'Gestão',ano_academico:2026,edicao:1,periodo:'Diurno',frequencia:'2.º ano',disciplinas:2,aprovadas:16,reprovadas:0,minutos_previstos:'720',minutos_realizados:'360',percentagem_carga:50};
const b = {...a,turma_id:'T2',periodo:'Nocturno',aprovadas:null,reprovadas:null,minutos_realizados:null,percentagem_carga:null};
const i = {turmas_docente:[a,b],disciplinas:2,aprovadas:16,reprovadas:0};

test('identifica turmas homónimas, devolve decisões por aluno e disciplina e preserva nulos e zeros',()=>{
    const linhas = linhasAcademicas(i,true,'resultados','');
    assert.equal(linhas.length,2);
    assert.notEqual(chaveTurma(a),chaveTurma(b));
    assert.match(linhas[1].contexto,/Nocturno/);
    assert.deepEqual(linhas[0].medidas.map(m=>m.valor),[16,0]);
    assert.deepEqual(linhas[1].medidas.map(m=>m.valor),[null,null]);
    assert.equal(linhasAcademicas(i,false,'resultados','').length,1);
});
test('converte minutos em horas e usa a percentagem recebida da API',()=>{
    const [linha]=linhasAcademicas(i,true,'carga',chaveTurma(a));
    assert.deepEqual(linha.medidas.map(m=>[m.valor,m.unidade]),[[12,'h'],[6,'h']]);
    assert.equal(linha.percentagem,'50% da carga realizada');
    assert.deepEqual(escalaMedidas([linha]),{min:0,max:12,amplitude:12});
    assert.equal(linhasAcademicas(i,true,'carga',chaveTurma(b))[0].percentagem,'');
});
test('protege as finanças dos estudantes no perfil docente e separa documentos mistos, saldo e propinas',()=>{
    const financeiro = {propinas_pagas:'75.20',propinas_a_pagar:0,bolsa:'-10.50',documentos_mistos_pagos:125,documentos_mistos_a_pagar:0};
    assert.deepEqual(linhasFinanceiras(financeiro,true),[]);
    assert.deepEqual(linhasFinanceiras({},false),[]);
    const grupos=linhasFinanceiras(financeiro,false);
    assert.deepEqual(grupos[0].medidas.map(m=>m.valor),[75.2,0,-10.5,125]);
    assert.deepEqual(escalaMedidas(grupos),{min:-10.5,max:125,amplitude:135.5});
});

test('estudante vê plano e inscrições antes da primeira publicação, sem inferir aprovações',()=>{
    const [grupo]=linhasEstudante({disciplinas_plano:12,disciplinas:8,aprovadas:null,reprovadas:null,turmas_docente:[]});
    assert.deepEqual(grupo.medidas.map(m=>[m.nome,m.valor]),[
        ['Plano curricular',12],['Associadas a turmas',8],['Aprovadas',null],['Reprovadas',null],
    ]);
    assert.deepEqual(linhasEstudante({disciplinas:1,aprovadas:0,reprovadas:1})[0].medidas.map(m=>m.valor),[null,1,0,1]);
});
test('os movimentos gerais incluem adições de fundos sem alterar as propinas nem o saldo',()=>{
    const dados={propinas_pagas:20,propinas_a_pagar:0,bolsa:10,movimentos_pagos:30,movimentos_por_pagar:0};
    const grupos=linhasFinanceiras(dados,false);
    assert.deepEqual(grupos[0].medidas.map(m=>m.valor),[20,0,10]);
    assert.equal(grupos[1].nome,'Todos os movimentos');
    assert.deepEqual(grupos[1].medidas.map(m=>m.valor),[30,0]);
    assert.deepEqual(linhasFinanceiras(dados,true),[]);
});

test('o título do estudante mostra o plano sem confundir ausência de turma com plano vazio',()=>{
    const dados = {disciplinas_plano:50,disciplinas:0};
    assert.equal(resumoDisciplinas(dados,true),'50 disciplinas no plano curricular');
    assert.equal(resumoDisciplinas(dados,false),'0 disciplinas no total');
    assert.equal(resumoDisciplinas({disciplinas:6},true),'Total do plano curricular indisponível');
    assert.equal(resumoDisciplinas({disciplinas_plano:1},true),'1 disciplina no plano curricular');
});

test('se a consulta de movimentos falhar, os valores da Agenda continuam disponíveis',()=>{
    const dados = {propinas_pagas:100,propinas_a_pagar:0,bolsa:20};
    const [rubricas, movimentos] = linhasFinanceiras(dados,false,true);
    assert.deepEqual(rubricas.medidas.map(m=>m.valor),[100,0,20]);
    assert.match(movimentos.contexto,/temporariamente indisponível/);
    assert.deepEqual(movimentos.medidas.map(m=>m.valor),[null,null]);
    assert.equal(linhasFinanceiras(dados,false,false).length,1);
});

test('as legendas e os números mudam de apresentação sem alterar a chave da turma', () => {
    globalThis.sigaTextosAgenda = {
        'Edição :numero':'Intake :numero', ':numero disciplinas':':numero subjects',
        ':total no plano curricular':':total in the curriculum', 'Aprovações':'Passes',
    };
    try {
        const turma = {...a, legendas:{curso:'Management',periodo:'Daytime'}};
        assert.equal(chaveTurma(turma), chaveTurma(a));
        const [linha] = linhasAcademicas({turmas_docente:[turma]}, true, 'resultados', '');
        assert.match(linha.contexto, /Management · 2026 · Intake 1 · Daytime/);
        assert.equal(linha.medidas[0].nome, 'Passes');
        assert.equal(linha.medidas[0].valor, 16);
        assert.equal(resumoDisciplinas({disciplinas_plano:3},true), '3 subjects in the curriculum');
        assert.equal(t('Texto livre :nome'), 'Texto livre :nome');
        assert.equal(t('constructor'), 'constructor');
    } finally {
        delete globalThis.sigaTextosAgenda;
    }
});
