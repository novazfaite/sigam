import { t, idiomaAgenda } from './agenda-idioma.js';
import { diaIso, diasDepois } from './agenda-eventos.js';
import { iniciarCarregamento } from './carregamento.js';

// A vigência é um intervalo de tempo. No calendário os avisos ficam na linha
// de dia inteiro, para não encobrirem as horas das aulas.
export function prepararAnuncios(dados, horaLocal) {
    const agora = Date.parse(dados.agora);
    if (!Number.isFinite(agora) || !Array.isArray(dados.anuncios)) throw new Error(t('Resposta de anúncios inválida.'));
    const avisos = [];
    const eventos = [];
    const data = new Intl.DateTimeFormat(idiomaAgenda === 'pt' ? 'pt-PT' : idiomaAgenda, {dateStyle:'short', timeStyle:'short', timeZone:'UTC'});
    for (const a of dados.anuncios) {
        const inicio = Date.parse(a.inicio);
        const fim = Date.parse(a.fim);
        if (!a.titulo || !a.texto || !(inicio <= agora && fim > inicio)) continue;
        const de = horaLocal(a.inicio);
        const ate = horaLocal(a.fim);
        const limite = data.format(new Date(ate));
        if (agora < fim) avisos.push({...a, limite});
        eventos.push({
            id:a.id, tipo:'Anúncio', title:t('Anúncio') + ' · ' + a.titulo, allDay:true,
            start:de.slice(0,10), end:diasDepois(new Date(Date.parse(ate) - 1), 1),
            description:data.format(new Date(de)) + ' – ' + limite + ' · ' + a.texto,
        });
    }
    return { avisos, eventos };
}

export function iniciarAnuncios(agenda, calendario, horaLocal) {
    const painel = agenda.querySelector('[data-anuncios]');
    if (!painel) return;
    const lista = painel.querySelector('[data-avisos]');
    const falha = painel.querySelector('[data-falha-anuncios]');
    let actual, proxima, assinatura, manual = false;
    function mostrar(avisos, eventos) {
        const detalhe = agenda.querySelector('[data-detalhe]');
        if (detalhe?.dataset.anuncioId && !eventos.some(e => e.id === detalhe.dataset.anuncioId)) {
            detalhe.hidden = true;
            delete detalhe.dataset.anuncioId;
            detalhe.querySelector('h2').textContent = '';
            detalhe.querySelector('p').textContent = '';
        }
        falha.hidden = true;
        painel.hidden = !avisos.length;
        const nova = JSON.stringify(avisos);
        if (nova === assinatura) return;
        assinatura = nova;
        const estado = new Map(Array.from(lista.children, item => [item.dataset.id, item.open]));
        lista.replaceChildren();
        for (const [i, aviso] of avisos.entries()) {
            const item = document.createElement('details');
            item.dataset.id = aviso.id;
            item.open = estado.get(aviso.id) ?? (i === 0);
            const titulo = document.createElement('summary');
            titulo.textContent = aviso.titulo;
            const prazo = document.createElement('small');
            prazo.textContent = t('Até :data', {data: aviso.limite});
            titulo.append(prazo);
            const texto = document.createElement('p');
            texto.textContent = aviso.texto;
            item.append(titulo, texto);
            lista.append(item);
        }
    }

    // A actualização periódica dispensa os gráficos, as notas e o calendário pessoal.
    const fonte = calendario.addEventSource({
        id:'anuncios', color:'#805311', textColor:'#fff',
        events:async periodo => {
            clearTimeout(proxima);
            actual?.abort();
            const leitor = actual = new AbortController();
            const destino = new URL(painel.dataset.anuncios, window.location.origin);
            destino.searchParams.set('inicio', diaIso(periodo.start));
            destino.searchParams.set('fim', diaIso(periodo.end));
            const terminar = assinatura == null || manual ? iniciarCarregamento() : null;
            manual = false;
            try {
                const resposta = await fetch(destino, {
                    headers:{Accept:'application/json'}, cache:'no-store', redirect:'error', signal:leitor.signal,
                });
                if (!resposta.ok) throw new Error(t('Não foi possível consultar os anúncios.'));
                const {avisos, eventos} = prepararAnuncios((await resposta.json()).data, horaLocal);
                if (actual !== leitor) return [];
                mostrar(avisos, eventos);
                return eventos;
            } catch {
                if (actual === leitor) {
                    mostrar([], []);
                    painel.hidden = falha.hidden = false;
                }
                return [];
            } finally {
                terminar?.();
                if (actual === leitor && !document.hidden) proxima = setTimeout(() => fonte.refetch(), 60000);
            }
        },
    });
    falha.querySelector('button').addEventListener('click', () => {
        manual = true;
        fonte.refetch();
    });
    document.addEventListener('visibilitychange', () => {
        clearTimeout(proxima);
        if (!document.hidden) fonte.refetch();
    });
}
