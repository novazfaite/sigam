import { t, idiomaAgenda } from './agenda-idioma.js';
import {textoPesquisa} from './turmas-docente.js';
export const localAgenda = {pt:'pt-PT', en:'en-GB', es:'es-ES', fr:'fr-FR'}[idiomaAgenda] || 'pt-PT';
const numeros = new Intl.NumberFormat(localAgenda, {maximumFractionDigits:2});
const dinheiro = new Intl.NumberFormat(localAgenda, {minimumFractionDigits:2, maximumFractionDigits:2});

export function numero(valor) {
    if (valor == null || typeof valor === 'boolean' || String(valor).trim() === '') return null;
    const n = Number(valor);
    return Number.isFinite(n) ? n : null;
}

export function medida(nome, valor, cor, unidade = '') {
    return {nome, valor:numero(valor), cor, unidade};
}

function horas(minutos) {
    const valor = numero(minutos);
    return valor === null ? null : valor / 60;
}

export function chaveTurma(t) {
    return JSON.stringify([t.turma_id, t.turma, t.curso, t.ano_academico, t.edicao, t.periodo, t.frequencia]);
}

export function anoAgenda(valor) {
    const ano = String(valor ?? '').trim().match(/^(\d+)\s*\.?[º°oª]?\s*(?:ano)?$/iu);
    if (idiomaAgenda === 'pt' || !ano) return valor;
    return ano[1] === '1' ? t('1º ano') : t(':numeroº ano', {numero:ano[1]});
}

export function contarDisciplinas(n) {
    return t(n === 1 ? ':numero disciplina' : ':numero disciplinas', {numero:numeros.format(n)});
}

function contexto(turma) {
    const nome = textoPesquisa(turma.turma ?? '');
    const curso = textoPesquisa(turma.curso ?? '');
    return [nome.startsWith(curso) ? null : turma.legendas?.curso ?? turma.curso, turma.ano_academico, turma.edicao ? t('Edição :numero', {numero:turma.edicao}) : null, turma.legendas?.periodo ?? t(turma.periodo), anoAgenda(turma.frequencia)].filter(v => v != null && v !== '').join(' · ');
}

export function linhasAcademicas(indicadores, docente, metrica, filtro) {
    const turmas = docente && Array.isArray(indicadores.turmas_docente) ? indicadores.turmas_docente : [];
    if (metrica === 'carga' && !turmas.length) return [];
    const turmasVisiveis = turmas.filter(t => !filtro || chaveTurma(t) === filtro);
    const grupos = turmas.length ? turmasVisiveis : [indicadores];
    return grupos.map(turma => {
        const nome = turmas.length ? (turma.turma || turma.turma_id || t('Turma')) : '';
        const disciplinas = numero(turma.disciplinas);
        const p = numero(turma.percentagem_carga);
        return {
            nome, contexto:turmas.length ? contexto(turma) : '',
            nota:turmas.length && disciplinas != null ? contarDisciplinas(disciplinas) : '',
            percentagem:metrica === 'carga' && p != null ? t(':valor% da carga realizada', {valor:numeros.format(p)}) : '',
            medidas:metrica === 'carga' ? [medida(t('Previstas'),horas(turma.minutos_previstos),'previstas','h'),medida(t('Confirmadas'),horas(turma.minutos_realizados),'confirmadas','h')]
                : [medida(t('Aprovações'),turma.aprovadas,'aprovadas'),medida(t('Reprovações'),turma.reprovadas,'reprovadas')],
        };
    });
}

export function resumoDisciplinas(dados, estudante) {
    const n = numero(estudante ? dados.disciplinas_plano : dados.disciplinas);
    if (n === null) return estudante ? t('Total do plano curricular indisponível') : t('Total de disciplinas indisponível');
    return t(estudante ? ':total no plano curricular' : ':total no total', {total:contarDisciplinas(n)});
}

export function linhasEstudante(i) {
    const medidas = [
        medida(t('Plano curricular'),i.disciplinas_plano,'previstas'),
        medida(t('Associadas a turmas'),i.disciplinas,'confirmadas'),
        medida(t('Aprovadas'),i.aprovadas,'aprovadas'),
        medida(t('Reprovadas'),i.reprovadas,'reprovadas'),
    ];
    return [{medidas}];
}

export function linhasFinanceiras(i, docente, estudante = false) {
    if (docente) return [];
    const itens = [medida(t('Propinas pagas'),i.propinas_pagas,'confirmadas','MZN'),medida(t('Propinas a pagar'),i.propinas_a_pagar,'reprovadas','MZN'),
        medida(t('Saldo da bolsa'),i.bolsa,'previstas','MZN')];
    for (const [chave,nome] of [['documentos_mistos_pagos',t('Matrícula e propina pagas em conjunto')],['documentos_mistos_a_pagar',t('Matrícula e propina a pagar em conjunto')]]) {
        const valor = numero(i[chave]);
        if (valor !== null && valor !== 0) itens.push(medida(nome,valor,'mistos','MZN'));
    }
    const movimentos = [medida(t('Pagos'),i.movimentos_pagos,'confirmadas','MZN'),
        medida(t('Por pagar'),i.movimentos_por_pagar,'reprovadas','MZN')];
    const grupos = itens.some(m => m.valor !== null) ? [{medidas:itens}] : [];
    const comMovimentos = movimentos.some(m => m.valor !== null);
    if (comMovimentos || (estudante && grupos.length)) {
        grupos.push({nome:t('Todos os movimentos'),medidas:movimentos,
            contexto:comMovimentos ? t('Incluem propinas e adições de fundos.') : t('O resumo dos movimentos está temporariamente indisponível.')});
    }
    return grupos;
}

export function escalaMedidas(grupos) {
    let min = 0, max = 0;
    for (const grupo of grupos) for (const m of grupo.medidas) {
        if (m.valor !== null) { min = Math.min(min,m.valor); max = Math.max(max,m.valor); }
    }
    return {min,max,amplitude:max-min || 1};
}

function elemento(tag, classe, texto) {
    const el = document.createElement(tag);
    if (classe) el.className = classe;
    if (texto != null) el.textContent = texto;
    return el;
}

function rotuloMedida(m) {
    if (m.valor === null) return t('Indisponível');
    return (m.unidade === 'MZN' ? dinheiro : numeros).format(m.valor) + (m.unidade ? ' '+m.unidade : '');
}

export function desenhar(alvo, grupos, vazio, unidade) {
    alvo.replaceChildren();
    if (!grupos.length || !grupos.some(g => g.medidas.some(m => m.valor !== null))) {
        alvo.append(elemento('p','agenda-grafico-vazio',vazio));
        return;
    }
    const escala = escalaMedidas(grupos);
    alvo.append(elemento('p','agenda-unidade',unidade));
    const lista = elemento('div','agenda-lista-grafico');
    let caracteres = 5;
    for (const grupo of grupos) for (const m of grupo.medidas) caracteres = Math.max(caracteres, rotuloMedida(m).length);
    lista.style.setProperty('--agenda-coluna-valor',(caracteres + 1)+'ch');
    if (grupos.length > 3) {
        lista.tabIndex = 0;
        lista.setAttribute('role','region');
        lista.setAttribute('aria-label',t('Comparação por turma'));
    }
    for (const grupo of grupos) {
        const secao = elemento('div','agenda-grupo');
        if (grupo.nome) {
            secao.append(elemento('h3','',grupo.nome));
            const contextoGrupo = [grupo.contexto, grupo.nota].filter(Boolean).join(' · ');
            if (contextoGrupo) secao.append(elemento('p','agenda-contexto',contextoGrupo));
        }
        const medidas = elemento('dl','agenda-medidas');
        for (const m of grupo.medidas) {
            const linha = elemento('div','agenda-medida');
            const titulo = elemento('dt','',m.nome);
            const dd = elemento('dd');
            const faixa = elemento('span','agenda-faixa');
            faixa.setAttribute('aria-hidden','true');
            if (m.valor !== null) {
                const barra = elemento('span','agenda-barra agenda-cor-'+m.cor);
                barra.style.left = 100 * (Math.min(m.valor,0) - escala.min) / escala.amplitude + '%';
                barra.style.width = 100 * Math.abs(m.valor) / escala.amplitude + '%';
                faixa.append(barra);
            }
            if (escala.min < 0) {
                const zero = elemento('span','agenda-eixo-zero');
                zero.style.left = (100 * -escala.min / escala.amplitude)+'%';
                faixa.append(zero);
            }
            dd.append(faixa,elemento('span','agenda-valor',rotuloMedida(m)));
            linha.append(titulo,dd);
            medidas.append(linha);
        }
        secao.append(medidas);
        if (grupo.percentagem) secao.append(elemento('p','agenda-percentagem',grupo.percentagem));
        lista.append(secao);
    }
    alvo.append(lista);
}

function iniciarEscolha(agenda, filtro) {
    const campo = nome => agenda.querySelector('[data-'+nome+']');
    const escolha = campo('escolha-turma');
    const resumo = escolha.querySelector('summary');
    const pesquisa = campo('procurar-turma');
    const opcoes = campo('opcoes-turma');
    function pesquisar() {
        const termos = textoPesquisa(pesquisa.value).split(/\s+/);
        for (const item of opcoes.children) item.hidden = !termos.every(t => item.dataset.texto.includes(t));
        campo('nenhuma-turma').hidden = !!opcoes.querySelector('button:not([hidden])');
    }
    function fechar() {
        escolha.open = false;
        resumo.focus();
    }
    function assinalar() {
        for (const item of opcoes.children) {
            const activo = item.value === filtro.value;
            item.setAttribute('aria-pressed',String(activo));
            if (activo) {
                campo('nome-turma').textContent = item.firstElementChild.textContent;
                campo('contexto-turma').textContent = item.lastElementChild.textContent;
            }
        }
    }
    escolha.addEventListener('toggle', () => {
        if (escolha.open) {
            pesquisa.value = '';
            pesquisar();
            pesquisa.focus({preventScroll:true});
            opcoes.scrollTop = 0;
        }
    });
    escolha.addEventListener('keydown', evento => {
        if (!escolha.open) return;
        if (evento.key === 'Escape') { evento.preventDefault(); fechar(); }
        if (!['ArrowDown','ArrowUp','Enter'].includes(evento.key)) return;
        const lista = [...opcoes.querySelectorAll('button:not([hidden])')];
        if (evento.key === 'Enter') {
            if (evento.target === pesquisa) { evento.preventDefault(); lista[0]?.click(); }
            return;
        }
        evento.preventDefault();
        const indice = lista.indexOf(evento.target);
        if (evento.key === 'ArrowDown') lista[indice+1]?.focus();
        else (lista[indice-1] || pesquisa).focus();
    });
    document.addEventListener('click', evento => { if (!escolha.contains(evento.target)) escolha.open = false; });
    escolha.addEventListener('focusout', evento => {
        if (evento.relatedTarget && !escolha.contains(evento.relatedTarget)) escolha.open = false;
    });
    pesquisa.addEventListener('input',pesquisar);
    filtro.addEventListener('change',assinalar);
    opcoes.addEventListener('click', evento => {
        const item = evento.target.closest('button');
        if (!item) return;
        filtro.value = item.value;
        filtro.dispatchEvent(new Event('change'));
        fechar();
    });
    return turmas => {
        const anterior = filtro.value;
        filtro.replaceChildren();
        opcoes.replaceChildren();
        function adicionar(valor, nome, info) {
            const botao = document.createElement('button');
            botao.type = 'button';
            botao.value = valor;
            botao.dataset.texto = textoPesquisa(nome+' '+info);
            botao.append(elemento('strong','',nome), elemento('small','',info));
            opcoes.append(botao);
            filtro.add(new Option([nome,info].filter(Boolean).join(' · '),valor));
        }
        adicionar('', t('Todas as turmas activas'), '');
        for (const turma of turmas) adicionar(chaveTurma(turma), turma.turma || turma.turma_id || t('Turma'), contexto(turma));
        if (turmas.some(t => chaveTurma(t) === anterior)) filtro.value = anterior;
        assinalar();
        pesquisar();
        campo('filtros-turmas').hidden = !turmas.length;
    };
}

export function iniciarGraficos(agenda, horaLocal, formatarData) {
    const campo = nome => agenda.querySelector('[data-'+nome+']');
    const docente = agenda.dataset.perfil === 'professor';
    const estudante = agenda.dataset.perfil === 'estudante';
    const filtro = campo('filtro-turma');
    const actualizarEscolha = docente ? iniciarEscolha(agenda, filtro) : null;
    let dados = {};

    function academico() {
        if (docente) {
            const turma = dados.turmas_docente?.find(t => chaveTurma(t) === filtro.value);
            campo('disciplinas').textContent = resumoDisciplinas(turma || dados, false);
        }
        const linhas = estudante ? linhasEstudante(dados) : linhasAcademicas(dados,docente,'resultados',filtro?.value);
        const semTurmas = docente && numero(dados.disciplinas) === 0 && !dados.turmas_docente?.length;
        desenhar(campo('academico'),linhas,semTurmas ? t('Sem turmas activas atribuídas a este docente.') : t('Sem resultados publicados para esta selecção.'),
            estudante ? t('Número de disciplinas') : t('Resultados por estudante e disciplina'));
        if (docente) {
            desenhar(campo('carga'),linhasAcademicas(dados,true,'carga',filtro.value),
                t('Sem carga horária disponível para esta selecção.'), t('Horas lectivas'));
        }
    }

    filtro?.addEventListener('change',academico);
    return function actualizar(indicadores, indisponivel = false) {
        dados = indicadores || {};
        const disciplinas = numero(dados.disciplinas);
        campo('disciplinas').textContent = resumoDisciplinas(dados, estudante);
        if (docente) {
            const turmas = Array.isArray(dados.turmas_docente) ? dados.turmas_docente : [];
            actualizarEscolha(turmas);
        }
        if (indisponivel) {
            campo('disciplinas').textContent = '';
            campo('publicacao').hidden = true;
            if (!docente) campo('bolsa').hidden = true;
            for (const nome of ['academico', docente ? 'carga' : 'financeiro']) {
                desenhar(campo(nome), [], t('Não foi possível carregar estes indicadores.'));
            }
            return;
        }
        academico();
        const data = horaLocal(dados.resultados_em);
        const pendente = disciplinas !== null && dados.aprovadas == null && dados.reprovadas == null && (!docente || disciplinas > 0);
        campo('publicacao').textContent = data ? t('Resultados publicados em :data.', {data:formatarData.format(new Date(data))}) :
            (pendente ? t('As aprovações e reprovações aguardam a primeira publicação de resultados.') : '');
        campo('publicacao').hidden = !campo('publicacao').textContent;
        if (docente) return;
        desenhar(campo('financeiro'),linhasFinanceiras(dados,false,estudante),
            t('Sem indicadores financeiros disponíveis para este perfil.'), t('Valor por rubrica'));
        campo('bolsa').textContent = dados.classificacao_bolsa ? t(dados.classificacao_bolsa) : '';
        campo('bolsa').hidden = !dados.classificacao_bolsa;
    };
}
