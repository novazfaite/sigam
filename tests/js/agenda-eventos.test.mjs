import assert from 'node:assert/strict';
import { test } from 'node:test';
import { normalizar, criarNormalizadorAgenda, incluirEventosLocais, pedidosAgenda, eventosVisiveis, avisoAgenda } from '../../resources/js/agenda-eventos.js';

const hora = x => x || null;

test('o docente distingue a turma pelo código, com o nome como alternativa', () => {
    const ev = {title:'Física', start:'2027-02-03T08:00:00Z', tipo:'Aula', turma:'Turma A', codigo_turma:' 00123 '};
    assert.equal(normalizar(ev,hora,'professor').title,'Aula · Turma 00123 · Física');
    assert.equal(normalizar({...ev,codigo_turma:null},hora,'professor').title,'Aula · Turma A · Física');
    assert.equal(normalizar({...ev,codigo_turma:'',turma:'LEC-1'},hora,'professor').title,'Aula · Turma LEC-1 · Física');
    assert.equal(normalizar(ev,hora,'estudante').title,'Aula · Física');
    assert.equal(normalizar({...ev,tipo:'Exame'},hora,'professor').title,'Exame · Turma 00123 · Física');
});
const base = { title:'Álgebra aplicada', start:'2026-12-22T10:00:00Z', end:'2026-12-22T11:00:00Z' };

test('a cor identifica a disciplina e a turma, mesmo noutra semana, sala ou ordem de leitura', () => {
    const lista = criarNormalizadorAgenda(hora, 'professor');
    const aula = {...base, tipo:'Aula', id:'agenda-1', disciplina:'Álgebra', codigo_turma:'00123', frequencia:'1º', sala:'112'};
    const dados = [aula, {...aula, codigo_turma:'123'}, {...aula, disciplina:'Física'}, {...aula, frequencia:'2º'}];
    const eventos = lista(dados);
    const cores = eventos.map(e => e.color);
    assert.equal(new Set(cores).size, 4);
    assert.deepEqual(criarNormalizadorAgenda(hora, 'professor')([...dados].reverse()).map(e => e.color), [...cores].reverse());
    const [outra] = lista([{...aula, id:'agenda-9', start:'2027-01-04T08:00:00Z', end:'2027-01-04T08:45:00Z',
        disciplina:'  álGEBRA '.normalize('NFD'), sala:'116', title:'Outra ocorrência'}]);
    assert.equal(outra.backgroundColor, cores[0]);
    assert.equal(outra.borderColor, cores[0]);
    assert.equal(outra.textColor, '#fff');
    assert.equal(aula.color, undefined);
});

test('sem código, usa a turma e o título disponíveis e preserva as outras actividades', () => {
    const lista = criarNormalizadorAgenda(hora, 'estudante');
    const aula = {...base, tipo:'Aula', turma:'LEC 1'};
    const dados = [aula, {...aula, turma:'LEC 2'}, {...aula, title:'Física'}, {...aula, turma:'lec  1'}];
    const [a,b,c,d] = lista(dados);
    assert.equal(new Set([a.color,b.color,c.color]).size, 3);
    assert.equal(a.color, d.color);
    const outros = [{...base, tipo:'Teste'}, {...base, tipo:'Exame'}, {...base, tipo:'Aniversário'},
        {...base, tipo:'Pessoal', color:'#135790'}];
    assert.deepEqual(lista([null, ...outros]), outros.map(e => normalizar(e,hora,'estudante')));
});

test('as cores continuam distintas quando se esgota a paleta inicial', () => {
    const aulas = Array.from({length:40}, (_, i) => ({...base, tipo:'Aula', codigo_turma:String(i)}));
    const eventos = criarNormalizadorAgenda(hora,'professor')(aulas);
    assert.equal(new Set(eventos.map(e => e.color)).size, aulas.length);
});

test('distingue aula, teste e exame nos títulos usados no calendário, detalhe e marcadores', () => {
    for (const [tipo, title] of [['Aula','Álgebra aplicada'],['Teste','Cálculo integral'],['Exame','Cálculo integral']]) {
        assert.equal(normalizar({...base,tipo,title}, hora).title, tipo + ' · ' + title);
    }
    const titulo = 'Lançamento de notas de exame · Turma 1';
    assert.equal(normalizar({...base,tipo:'Autorização',title:titulo},hora).title, 'Autorização · '+titulo);
    assert.equal(normalizar({...base,title:'Exame de exemplo'},hora).title, 'Actividade · Exame de exemplo');
});

test('concilia a mesma actividade de dia inteiro e preserva os eventos locais ainda por publicar', () => {
    const local = normalizar({...base,id:'portal-1',allDay:true},hora);
    assert.equal(local.start, '2026-12-22');
    assert.equal(local.end, '2026-12-23');
    const publicado = {...local,title:'Actividade · Nome corrigido'};
    const apenasLocal = {...local,id:'portal-2'};
    assert.deepEqual(incluirEventosLocais([local,apenasLocal], [publicado]), [apenasLocal,publicado]);
    assert.deepEqual(incluirEventosLocais([local], []), [local]);
});

test('a semana e os 90 dias do painel usam uma única resposta com os filtros seleccionados', async () => {
    const chamadas = [];
    const consultar = async (...args) => { chamadas.push(args); return { eventos:[base], indicadores:{disciplinas:1} }; };
    const pedidos = pedidosAgenda(consultar, '2026-12-22', '2026-12-21', '2026-12-28', {periodo:'Diurno'});
    assert.equal(pedidos.resumo, pedidos.eventos);
    assert.equal((await pedidos.resumo).indicadores.disciplinas, 1);
    assert.deepEqual((await pedidos.eventos).eventos, [base]);
    assert.deepEqual(chamadas, [['2026-12-21', '2027-03-22', true, {periodo:'Diurno'}]]);
});

test('respeita os 95 dias da API e mantém os 90 dias do resumo em todas as vistas', () => {
    for (const [inicio, fim, total] of [
        ['2026-12-17','2026-12-24',1], ['2026-12-16','2026-12-23',2],
        ['2026-11-30','2027-01-11',2], ['2027-03-21','2027-03-23',2],
        ['2027-02-01','2027-02-08',1],
    ]) {
        const chamadas = [];
        const consulta = (...args) => chamadas.push(args);
        pedidosAgenda(consulta,'2026-12-22',inicio,fim,{});
        assert.equal(chamadas.length,total);
        assert.equal(chamadas[0][1], '2027-03-22');
        assert.ok(chamadas[0][0] >= '2026-12-17' && chamadas[0][0] <= '2026-12-22');
        if (total === 2) assert.deepEqual(chamadas[1], [inicio,fim,false]);
    }
});

test('a falha só do histórico mantém o resumo e uma nova tentativa pede apenas o intervalo visível', async () => {
    const falha = 'A Agenda Académica demorou demasiado a responder.';
    const chamadas = [];
    const consulta = async (...args) => {
        chamadas.push(args);
        if (chamadas.length === 2) throw new Error(falha);
        return {eventos:[base], indicadores:args[2] ? {disciplinas:1} : null};
    };
    const args = [consulta,'2026-12-22','2026-11-01','2026-12-01'];
    const p = pedidosAgenda(...args, {});
    await assert.rejects(p.eventos, {message:falha});
    assert.equal((await p.resumo).indicadores.disciplinas, 1);
    assert.equal(avisoAgenda('',falha),'Calendário — '+falha);
    const nova = pedidosAgenda(...args, null);
    assert.equal(nova.resumo, undefined);
    assert.deepEqual((await nova.eventos).eventos, [base]);
    assert.deepEqual(chamadas[2], ['2026-11-01','2026-12-01',false]);
    assert.equal(avisoAgenda('',''),'');
    assert.equal(avisoAgenda(falha, falha), falha);
    assert.equal(avisoAgenda(falha, ''), 'Resumo e indicadores — '+falha);
});

test('as legendas traduzidas respeitam a identidade, cor e código da turma', () => {
    const normalizarLista = criarNormalizadorAgenda(hora, 'professor');
    const original = {title:'Controlo Automático I', disciplina:'Controlo Automático I', codigo_turma:'00123',
        tipo:'Aula', start:'2027-02-03T08:00:00Z'};
    const [pt, en] = normalizarLista([original, {...original, legendas:{
        tipo:'Lesson', rotuloTurma:'Class', title:'Automatic Control I', disciplina:'Automatic Control I'
    }}]);
    assert.equal(en.title, 'Lesson · Class 00123 · Automatic Control I');
    assert.equal(en.tipo, 'Aula');
    assert.equal(en.disciplina, pt.disciplina);
    assert.equal(en.color, pt.color);
});

test('se o resumo expirar, tenta só a semana visível, sem filtros nem indicadores', async () => {
    const chamadas = [];
    const erro = Object.assign(new Error('timeout'), {tempoEsgotado:true});
    const consultar = async (...args) => {
        chamadas.push(args);
        if (args[2]) throw erro;
        return {eventos:[base]};
    };
    const pedidos = pedidosAgenda(consultar, '2026-12-31', '2026-12-28', '2027-01-04', {curso:'LEC'});
    const visiveis = eventosVisiveis(pedidos, () => true);
    await assert.rejects(pedidos.resumo, erro);
    assert.deepEqual((await visiveis).eventos, [base]);
    assert.equal(chamadas.length, 2);
    assert.deepEqual(chamadas[1], ['2026-12-28', '2027-01-04', false]);
});

test('a recuperação é limitada e não repete recusas de acesso, vistas antigas ou pedidos simples', async () => {
    for (const [expirou, actual, filtros, esperadas] of [
        [false,true,{},1], [true,false,{},1], [true,true,null,1], [true,true,{},2],
    ]) {
        let chamadas = 0;
        const erro = Object.assign(new Error('erro'), {tempoEsgotado:expirou});
        const pedidos = pedidosAgenda(async () => { chamadas++; throw erro; },
            '2026-12-31', '2026-12-28', '2027-01-04', filtros);
        await assert.rejects(eventosVisiveis(pedidos, () => actual), erro);
        assert.equal(chamadas, esperadas);
    }
});
