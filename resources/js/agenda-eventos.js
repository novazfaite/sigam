import { t } from './agenda-idioma.js';

export const diaIso = data => data.toISOString().slice(0, 10);

export function diasDepois(inicio, dias) {
    const data = new Date(inicio);
    data.setUTCDate(data.getUTCDate() + dias);
    return diaIso(data);
}

export function normalizar(evento, horaLocal, perfil = '') {
    if (!evento || !evento.title || !evento.start) return null;
    const start = horaLocal(evento.start);
    const end = horaLocal(evento.end);
    if (!start) return null;
    const allDay = evento.allDay === true || /^\d{4}-\d{2}-\d{2}$/.test(start);
    const tipo = String(evento.tipo || '').trim() || 'Actividade';
    const tipoVisivel = evento.legendas?.tipo || t(tipo);
    const titulo = String(evento.legendas?.title || evento.title).trim();
    const jaIdentificado = titulo.toLocaleLowerCase().startsWith(tipo.toLocaleLowerCase() + ' ');
    const cores = { Teste:'#855014', Exame:'#673985' };
    const cor = cores[tipo];
    const inicio = allDay ? start.slice(0,10) : start;
    const fim = allDay ? (end && end.slice(0,10) > inicio ? end.slice(0,10) : diasDepois(inicio,1)) : end;
    const turma = perfil === 'professor' && ['Aula','Teste','Exame'].includes(tipo)
        ? String(evento.codigo_turma ?? '').trim() || String(evento.turma ?? '').trim() : '';
    const grupo = evento.legendas?.rotuloTurma || t('Turma');
    const referencia = turma && /^turma\b/i.test(turma) ? turma.replace(/^turma\b/i, grupo)
        : turma ? grupo + ' ' + turma : '';
    const assunto = jaIdentificado ? tipoVisivel + titulo.slice(tipo.length) : tipoVisivel + ' · ' + titulo;
    const title = referencia ? [tipoVisivel, referencia, jaIdentificado ? titulo.slice(tipo.length).replace(/^[\s·-]+/, '') : titulo]
        .filter(Boolean).join(' · ') : assunto;
    return { ...evento, ...(cor ? {color:cor, textColor:'#fff'} : {}), tipo, title,
        id: evento.id == null ? undefined : String(evento.id), start:inicio, end:fim, allDay };
}

// Tons com contraste para texto branco nos dois temas.
const paletaAulas = [
    '#2967cf', '#c44b14', '#00816a', '#9050c4', '#c53271', '#00799d',
    '#906900', '#577916', '#6256ca', '#bd4242', '#1975ad', '#9d5087',
];

function chaveAula(evento) {
    // O código de turma pode repetir-se em anos de frequência diferentes.
    const limpar = valor => String(valor ?? '').normalize().trim().replace(/\s+/g, ' ').toUpperCase();
    return JSON.stringify([
        limpar(evento.disciplina) || limpar(evento.title),
        limpar(evento.codigo_turma) || limpar(evento.turma),
        limpar(evento.curso), limpar(evento.frequencia), limpar(evento.periodo),
    ]);
}

export function criarNormalizadorAgenda(horaLocal, perfil) {
    // A mesma agenda mantém as cores quando se muda de semana ou de vista.
    const cores = new Map();
    return dados => {
        const eventos = dados.map(e => normalizar(e, horaLocal, perfil)).filter(Boolean);
        const aulas = eventos.filter(e => e.tipo === 'Aula').map(e => [e, chaveAula(e)]);
        const novas = new Set(aulas.map(([, chave]) => chave).filter(chave => !cores.has(chave)));
        for (const chave of [...novas].sort()) {
            const i = cores.size;
            // Depois da paleta inicial, distribuir os tons pelo círculo cromático.
            cores.set(chave, paletaAulas[i] ?? 'hsl(' + (i * 137.508 % 360).toFixed(2) + ', 68%, 28%)');
        }
        for (const [evento, chave] of aulas) {
            const cor = cores.get(chave);
            Object.assign(evento, { color:cor, backgroundColor:cor, borderColor:cor, textColor:'#fff' });
        }
        return eventos;
    };
}

export function incluirEventosLocais(locais, oficiais) {
    const publicados = new Set(oficiais.filter(e => e.id).map(e => e.id));
    return [...locais.filter(e => !publicados.has(e.id)), ...oficiais];
}

// O resumo precisa de 90 dias a partir de hoje. A API aceita até 95 dias
// e os filtros de funcionário aplicam-se exclusivamente aos indicadores.
export function pedidosAgenda(consultar, hoje, inicio, fim, filtros) {
    if (filtros === null) return { eventos: consultar(inicio, fim, false) };
    const fimResumo = diasDepois(hoje, 90);
    const partilhar = inicio >= diasDepois(hoje, -5) && fim <= fimResumo;
    const resumo = consultar(partilhar && inicio < hoje ? inicio : hoje, fimResumo, true, filtros);
    return partilhar
        ? { resumo, eventos: resumo, periodoVisivel: () => consultar(inicio, fim, false) }
        : { resumo, eventos: consultar(inicio, fim, false) };
}

// Se os 90 dias com indicadores excederem o prazo, pedir apenas a vista
// actual uma vez. O resumo continua com o seu próprio aviso e botão.
export async function eventosVisiveis(pedidos, actual) {
    try {
        return await pedidos.eventos;
    } catch (erro) {
        if (!pedidos.periodoVisivel || !erro.tempoEsgotado || !actual()) throw erro;
        return pedidos.periodoVisivel();
    }
}

export function avisoAgenda(resumo, eventos) {
    if (resumo && resumo === eventos) return resumo;
    return [resumo && t('Resumo e indicadores') + ' — ' + resumo, eventos && t('Calendário') + ' — ' + eventos].filter(Boolean).join(' ');
}
