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
    const titulo = String(evento.title).trim();
    const jaIdentificado = titulo.toLocaleLowerCase().startsWith(tipo.toLocaleLowerCase() + ' ');
    const cores = { Aula:'#185d71', Teste:'#855014', Exame:'#673985' };
    const cor = cores[tipo];
    const inicio = allDay ? start.slice(0,10) : start;
    const fim = allDay ? (end && end.slice(0,10) > inicio ? end.slice(0,10) : diasDepois(inicio,1)) : end;
    const turma = perfil === 'professor' && ['Aula','Teste','Exame'].includes(tipo)
        ? String(evento.codigo_turma ?? '').trim() || String(evento.turma ?? '').trim() : '';
    const referencia = turma && !/^turma\b/i.test(turma) ? 'Turma ' + turma : turma;
    const assunto = jaIdentificado ? titulo : tipo + ' · ' + titulo;
    const title = referencia ? [tipo, referencia, jaIdentificado ? titulo.slice(tipo.length).replace(/^[\s·-]+/, '') : titulo]
        .filter(Boolean).join(' · ') : assunto;
    return { ...evento, ...(cor ? {color:cor, textColor:'#fff'} : {}), tipo, title,
        id: evento.id == null ? undefined : String(evento.id), start:inicio, end:fim, allDay };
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
    return { resumo, eventos: partilhar ? resumo : consultar(inicio, fim, false) };
}

export function avisoAgenda(resumo, eventos) {
    if (resumo && resumo === eventos) return resumo;
    return [resumo && 'Resumo e indicadores — ' + resumo, eventos && 'Calendário — ' + eventos].filter(Boolean).join(' ');
}
