import { desenhar, linhasFinanceiras, medida, numero } from './agenda-graficos.js';

const filtros = ['ano_academico','periodo','curso','edicao','turma_id'];
const formato = new Intl.NumberFormat('pt-PT', { maximumFractionDigits: 2 });
const comparar = new Intl.Collator('pt-PT', { numeric:true, sensitivity:'base' });
const texto = v => String(v ?? '').trim();
const horas = m => formato.format(m / 60) + ' h';

function tituloTurma(o) {
    const ano = texto(o.frequencia);
    return [o.turma, /^\d+$/.test(ano) ? ano + 'º ano' : ano, o.curso, o.ano_academico,
        o.periodo, o.edicao && 'Ed. ' + o.edicao].filter(Boolean).join(' · ');
}

export function opcoesPara(catalogo, campo, seleccao) {
    const anteriores = filtros.slice(0, filtros.indexOf(campo));
    const opcoes = new Map();
    for (const linha of catalogo) {
        if (anteriores.some(k => seleccao[k] && texto(linha[k]) !== seleccao[k])) continue;
        const valor = texto(linha[campo]);
        if (!valor || (campo === 'turma_id' && (!/^[a-f0-9]{64}$/i.test(valor) || !texto(linha.turma)))) continue;
        opcoes.set(valor, campo === 'turma_id' ? tituloTurma(linha) : valor);
    }
    return [...opcoes].sort((a,b) => comparar.compare(a[1],b[1]) * (campo === 'ano_academico' ? -1 : 1));
}

export function dadosCarga(linha) {
    const previstas = numero(linha.minutos_previstos);
    const confirmadas = numero(linha.minutos_realizados);
    const agendadas = numero(linha.minutos_agendados);
    if (!(previstas > 0) || confirmadas === null || confirmadas < 0) return null;
    return { previstas, confirmadas, agendadas, restantes:Math.max(0,previstas-confirmadas),
        percentagem:100 * confirmadas / previstas };
}

export function agruparCarga(linhas, por, curricular = false) {
    const grupos = new Map();
    for (const item of linhas) {
        const carga = curricular ? null : dadosCarga(item);
        const plano = numero(item.minutos_curriculares);
        if (curricular ? !(plano > 0) : !carga) continue;
        const chave = por === 'turma' ? item.turma_id : por === 'disciplina'
            ? JSON.stringify([item.curso,item.disciplina]) : item.curso;
        const nome = por === 'turma' ? tituloTurma(item) : por === 'disciplina'
            ? [item.disciplina,item.curso].filter(Boolean).join(' · ') : item.curso;
        const grupo = grupos.get(chave) || {nome:nome || 'Sem designação', minutos_previstos:0, minutos_realizados:0, minutos_agendados:0};
        if (curricular) {
            grupos.set(chave, { nome:grupo.nome, curriculares:(grupo.curriculares || 0) + plano });
            continue;
        }
        grupo.minutos_previstos += carga.previstas;
        grupo.minutos_realizados += carga.confirmadas;
        grupo.minutos_agendados = carga.agendadas === null || grupo.minutos_agendados === null
            ? null : grupo.minutos_agendados + carga.agendadas;
        grupos.set(chave,grupo);
    }
    return [...grupos.values()].map(g => curricular ? g : {nome:g.nome,...dadosCarga(g)})
        .sort((a,b) => comparar.compare(a.nome,b.nome));
}

function el(tag, classe, valor) {
    const elemento = document.createElement(tag);
    elemento.className = classe;
    if (valor != null) elemento.textContent = valor;
    return elemento;
}

function pintarCarga(alvo, dados, curricular) {
    alvo.replaceChildren();
    const carga = dadosCarga(dados);
    if (!carga) {
        const aviso = curricular
            ? 'O plano curricular indica ' + horas(curricular) + '. Ainda não há regras de horário para calcular a execução.'
            : 'Sem carga horária definida para esta selecção.';
        alvo.append(el('p','agenda-grafico-vazio',aviso));
        return;
    }
    const total = el('div','agenda-execucao');
    const anel = el('div','agenda-anel',formato.format(carga.percentagem) + '%');
    anel.style.setProperty('--realizada',Math.min(100,carga.percentagem) + '%');
    const legenda = el('div','agenda-legenda-horas');
    legenda.append(el('strong','',horas(carga.confirmadas) + ' confirmadas de ' + horas(carga.previstas) + ' previstas'));
    const textoAgendado = carga.agendadas === null ? '' : horas(carga.agendadas) + ' agendadas · ';
    legenda.append(el('p','',textoAgendado + horas(carga.restantes) + ' por realizar'));
    total.append(anel,legenda);
    alvo.append(total);
}

function pintarDetalhe(alvo, linhas, por) {
    alvo.replaceChildren();
    const curricular = linhas.some(l => numero(l.minutos_curriculares) > 0);
    const grupos = agruparCarga(linhas,por,curricular);
    const maior = curricular ? grupos.reduce((max,g) => Math.max(max,g.curriculares),0) : 0;
    if (!grupos.length) return;
    const lista = el('div','agenda-comparacao');
    if (grupos.length > 3) {
        lista.tabIndex = 0;
        lista.setAttribute('role','region');
        lista.setAttribute('aria-label',curricular ? 'Carga curricular' : 'Execução da carga horária');
    }
    for (const g of grupos) {
        const linha = el('div','agenda-linha-carga');
        const valores = el('span','agenda-valor',curricular ? horas(g.curriculares) : horas(g.confirmadas) + ' / ' + horas(g.previstas) + ' · ' + formato.format(g.percentagem) + '%');
        const faixa = el('div','agenda-faixa');
        const barra = el('span',curricular ? 'agenda-barra agenda-cor-previstas' : 'agenda-barra agenda-cor-confirmadas');
        barra.style.width = (curricular ? 100 * g.curriculares / maior : Math.min(g.percentagem,100)) + '%';
        faixa.setAttribute('aria-hidden','true');
        faixa.append(barra);
        linha.append(el('span','',g.nome),valores,faixa);
        lista.append(linha);
    }
    alvo.append(lista);
}

export function iniciarPainelFuncionario(agenda, consultar, horaLocal, formatarData) {
    const campo = nome => agenda.querySelector('[data-' + nome + ']');
    const painel = campo('painel-funcionario'), estado = campo('ambito');
    const controlos = campo('filtros-funcionario');
    const limpar = campo('limpar-filtros'), agrupar = campo('agrupar-carga');
    const academico = campo('area-academica'), financeiro = campo('area-financeira');
    const selects = Object.fromEntries(filtros.map(k => [k,controlos.querySelector('[name="'+k+'"]')]));
    let opcoes = [], carga = [];
    const seleccao = () => Object.fromEntries(filtros.filter(k => selects[k].value).map(k => [k,selects[k].value]));
    function actualizarFiltros() {
        for (const k of filtros) {
            const select = selects[k], valor = select.value;
            const lista = opcoesPara(opcoes,k,seleccao());
            select.replaceChildren(new Option(['edicao','turma_id'].includes(k) ? 'Todas' : 'Todos',''));
            for (const [codigo,nome] of lista) select.add(new Option(nome,codigo));
            if (lista.some(([codigo]) => valor === codigo)) select.value = valor;
            select.disabled = !lista.length;
            select.title = select.selectedOptions[0]?.textContent || '';
        }
        limpar.disabled = !Object.keys(seleccao()).length;
    }

    function mensagem(texto) {
        estado.textContent = texto;
        estado.hidden = !texto;
    }

    function ocultar() {
        academico.hidden = financeiro.hidden = true;
        carga = [];
        for (const k of ['execucao','detalhe-carga','academico','financeiro','totais','publicacao']) campo(k).replaceChildren();
    }
    for (const [indice,k] of filtros.entries()) {
        selects[k].addEventListener('change', () => {
            for (const seguinte of filtros.slice(indice+1)) selects[seguinte].value = '';
            actualizarFiltros();
            consultar();
        });
    }
    limpar.addEventListener('click', () => {
        for (const select of Object.values(selects)) select.value = '';
        actualizarFiltros();
        consultar();
    });
    agrupar.addEventListener('change', () => pintarDetalhe(campo('detalhe-carga'),carga,agrupar.value));

    function actualizar(dados) {
        painel.removeAttribute('aria-busy');
        ocultar();
        const academ = dados?.permissoes?.academico === true;
        const financ = dados?.permissoes?.financeiro === true;
        if (!academ && !financ) {
            painel.hidden = true;
            opcoes = [];
            actualizarFiltros();
            mensagem(dados?.painel_desactualizado ? 'Para activar os filtros e os gráficos de funcionário, actualize a API e o SQL da Agenda.' :
                dados?.permissoes ? 'O seu perfil não tem permissão para consultar estes indicadores.' : '');
            return;
        }
        painel.hidden = false;
        const anterior = seleccao();
        opcoes = Array.isArray(dados.opcoes) ? dados.opcoes : [];
        actualizarFiltros();
        if (Object.keys(anterior).some(k => selects[k].value !== anterior[k])) {
            // Uma mudança de permissões pode ter retirado a turma seleccionada.
            consultar();
            return;
        }
        mensagem([dados.ambito,'Os filtros aplicam-se aos indicadores.'].filter(Boolean).join(' · '));
        campo('graficos').classList.toggle('agenda-uma-area',!academ || !financ);
        if (academ) {
            academico.hidden = false;
            const n = numero(dados.disciplinas), t = numero(dados.turmas);
            campo('totais').textContent = [n === null ? '' : formato.format(n) + (n === 1 ? ' disciplina' : ' disciplinas'),
                t === null ? '' : formato.format(t) + (t === 1 ? ' turma' : ' turmas')].filter(Boolean).join(' · ');
            carga = Array.isArray(dados.carga) ? dados.carga : [];
            agrupar.hidden = !carga.length;
            const curricular = carga.reduce((s,l) => s + Math.max(0,numero(l.minutos_curriculares) || 0),0);
            campo('titulo-carga').textContent = curricular ? 'Carga horária curricular' : 'Execução da carga horária';
            pintarCarga(campo('execucao'),dados,curricular);
            pintarDetalhe(campo('detalhe-carga'),carga,agrupar.value);
            const data = horaLocal(dados.resultados_em);
            const resultados = [{medidas:[medida('Aprovações',dados.aprovadas,'aprovadas'),medida('Reprovações',dados.reprovadas,'reprovadas')]}];
            desenhar(campo('academico'),resultados,'As aprovações e reprovações aguardam a primeira publicação de resultados.','Resultados por estudante e disciplina');
            campo('publicacao').textContent = data ? 'Publicação de ' + formatarData.format(new Date(data)) : '';
            campo('publicacao').hidden = !data;
        }
        if (financ) {
            financeiro.hidden = false;
            desenhar(campo('financeiro'),linhasFinanceiras(dados,false),'Sem valores disponíveis para esta selecção.','Valor por rubrica');
        }
    }
    return {
        seleccao, actualizar,
        iniciarConsulta() {
            painel.setAttribute('aria-busy','true');
            ocultar();
            mensagem('A carregar os indicadores…');
        },
    };
}
