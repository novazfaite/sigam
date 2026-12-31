import { t } from './agenda-idioma.js';
import { iniciarTrocas } from './agenda-trocas.js';
import { iniciarAnuncios } from './agenda-anuncios.js';
import { iniciarDisponibilidades } from './agenda-disponibilidade.js';
import { partilharAniversario } from './agenda-privacidade.js';
import { comCarregamento } from './carregamento.js';
import { iniciarSalaAula } from './sala-aula.js';
import { iniciarGoogleAgenda } from './agenda-google.js';
import { iniciarPainelFuncionario } from './agenda-funcionario.js';
import { iniciarGraficos } from './agenda-graficos.js';
import { diaIso, diasDepois, criarNormalizadorAgenda, incluirEventosLocais, pedidosAgenda, eventosVisiveis, avisoAgenda } from './agenda-eventos.js';
import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import listPlugin from '@fullcalendar/list';
import pt from '@fullcalendar/core/locales/pt';
import enGB from '@fullcalendar/core/locales/en-gb';
import es from '@fullcalendar/core/locales/es';
import fr from '@fullcalendar/core/locales/fr';

async function consultar(url, inicio, fim, indicadores = true, filtros = {}) {
    const destino = new URL(url, window.location.origin);
    destino.searchParams.set('inicio', inicio);
    destino.searchParams.set('fim', fim);
    if (!indicadores) destino.searchParams.set('incluir_indicadores','0');
    for (const [campo, valor] of Object.entries(filtros)) destino.searchParams.set(campo, valor);
    return pedido(destino);
}

const pedido = comCarregamento(async (url, dados, csrf) => {
    const opcoes = { headers: { Accept: 'application/json' }, cache: 'no-store' };
    if (dados) {
        opcoes.method = 'POST';
        opcoes.headers['Content-Type'] = 'application/json';
        opcoes.headers['X-CSRF-TOKEN'] = csrf;
        opcoes.body = JSON.stringify(dados);
    }
    let resposta;
    try {
        resposta = await fetch(url, opcoes);
    } catch {
        throw new Error(t('A ligação à Agenda Académica falhou.'));
    }
    const conteudo = await resposta.json().catch(() => ({}));
    if (!resposta.ok || !Object.hasOwn(conteudo, 'data')) {
        const erro = new Error(conteudo.message || t('Não foi possível carregar a Agenda Académica.'));
        erro.status = resposta.status;
        erro.tempoEsgotado = conteudo.codigo === 'tempo_esgotado' || resposta.status === 504;
        throw erro;
    }
    return conteudo.data;
});

// FullCalendar usa UTC para representar o relógio da instituição. A conversão
// mantém o horário da aula mesmo se o navegador estiver noutro fuso.
function relogio(zona) {
    const formato = new Intl.DateTimeFormat('sv-SE', {
        timeZone: zona, year: 'numeric', month: '2-digit', day: '2-digit',
        hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23',
    });
    return valor => {
        if (!valor) return null;
        if (typeof valor === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(valor)) return valor;
        const instante = new Date(valor);
        return Number.isFinite(instante.getTime()) ? formato.format(instante).replace(' ', 'T') + 'Z' : null;
    };
}

const idioma = globalThis.document?.documentElement.lang || 'pt-PT';
const rotulos = globalThis.sigaAgenda || {
    turma:'Turma', curso:'Curso', sala:'Sala', ano:'Ano de frequência', periodo:'Período', semValor:'Por indicar',
    actualizar:'Actualizar', consultar:'Consultar aulas e actividades publicadas'
};
const formatarData = new Intl.DateTimeFormat(idioma, { dateStyle: 'short', timeStyle: 'short', timeZone: 'UTC' });
const formatarDia = new Intl.DateTimeFormat(idioma, {dateStyle:'short',timeZone:'UTC'});
function detalhes(evento) {
    if (evento.tipo === 'Anúncio') return evento.description;
    const dados = evento.legendas || evento;
    const hora = evento.allDay ? formatarDia.format(new Date(evento.start)) :
        formatarData.format(new Date(evento.start)) + (evento.fim_tecnico ? ' · ' + t('duração não registada') : (evento.end ? ' – ' + formatarData.format(new Date(evento.end)) : ''));
    return [hora, dados.disciplina, dados.turma, dados.curso,
        dados.frequencia ? (evento.legendas ? dados.frequencia : rotulos.ano + ' ' + dados.frequencia) : '', dados.periodo,
        evento.sala ? rotulos.sala + ' ' + evento.sala : '', dados.estado, evento.description].filter(Boolean).join(' · ');
}

// Uma só ficha fora das áreas com scroll do FullCalendar. Não intercepta o clique que abre a aula.
function dicasDeTurma() {
    const ficha = document.createElement('aside');
    ficha.id = 'agenda-dica-turma';
    ficha.className = 'agenda-dica-turma';
    ficha.setAttribute('role', 'tooltip');
    ficha.hidden = true;
    document.body.append(ficha);
    let origem;
    function fechar() {
        if (!origem) return;
        origem.removeAttribute('aria-describedby');
        origem = null;
        ficha.hidden = true;
    }
    document.addEventListener('keydown', e => { if (e.key === 'Escape') fechar(); });
    document.addEventListener('scroll', fechar, true);
    window.addEventListener('resize', fechar);
    function associar(el, evento, accao) {
        if (!['Aula', 'Teste', 'Exame'].includes(evento.tipo) || !(evento.turma || evento.codigo_turma)) return;
        const dados = evento.legendas || evento;
        const ano = String(dados.frequencia ?? '').trim();
        const linhas = [
            [rotulos.turma, dados.turma], [rotulos.curso, dados.curso],
            [rotulos.ano, /^\d+$/.test(ano) ? t(':numero.º ano', {numero:ano}) : ano],
            [rotulos.periodo, dados.periodo], [rotulos.sala, evento.sala],
        ];
        el.removeAttribute('title');
        if (!el.hasAttribute('tabindex')) el.tabIndex = 0;
        function mostrar() {
            if (origem === el) return;
            fechar();
            origem = el;
            const cabecalho = document.createElement('strong');
            cabecalho.textContent = evento.codigo_turma ? rotulos.turma + ' ' + evento.codigo_turma : t('Dados da turma');
            const dl = document.createElement('dl');
            for (const [rotulo, valor] of linhas) {
                const dt = document.createElement('dt'), dd = document.createElement('dd');
                dt.textContent = rotulo;
                dd.textContent = String(valor ?? '').trim() || rotulos.semValor;
                dl.append(dt, dd);
            }
            ficha.replaceChildren(cabecalho, dl);
            if (accao) {
                const dica = document.createElement('p');
                dica.className = 'sala-dica';
                dica.textContent = accao;
                ficha.append(dica);
            }
            ficha.hidden = false;
            el.setAttribute('aria-describedby', ficha.id);
            const alvo = el.getBoundingClientRect(), caixa = ficha.getBoundingClientRect();
            const x = alvo.left + (alvo.width - caixa.width) / 2;
            const y = alvo.bottom + 10 + caixa.height <= innerHeight ? alvo.bottom + 10 : alvo.top - caixa.height - 10;
            ficha.style.left = Math.max(8, Math.min(x, innerWidth - caixa.width - 8)) + 'px';
            ficha.style.top = Math.max(8, Math.min(y, innerHeight - caixa.height - 8)) + 'px';
        }
        el.addEventListener('mouseenter', mostrar);
        el.addEventListener('focusin', () => {
            if (el.matches(':focus-visible')) mostrar();
        });
        for (const tipo of ['mouseleave', 'focusout', 'click']) {
            el.addEventListener(tipo, () => { if (origem === el) fechar(); });
        }
    }
    return { associar, remover: el => { if (el.contains(origem ?? null)) fechar(); } };
}

function apresentarEvento(elemento, eventos, vazio, sala = null, dicas = null) {
    const textos = eventos.map(evento => evento.title + ' — ' + detalhes(evento));
    const assinatura = JSON.stringify([textos, eventos.map(e => e.id)]);
    if (elemento.dataset.conteudo === assinatura) return;
    elemento.dataset.conteudo = assinatura;
    dicas?.remover(elemento);
    elemento.replaceChildren();
    for (const [i, texto] of (textos.length ? textos : [vazio]).entries()) {
        const p = document.createElement('p');
        p.textContent = texto;
        elemento.append(p);
        if (eventos[i]) dicas?.associar(p, eventos[i]);
        if (sala && eventos[i]) sala.botao(elemento, eventos[i]);
    }
}

function iniciarPaginaDisponibilidade(pagina) {
    const horaLocal = relogio(pagina.dataset.zona);
    const estado = pagina.querySelector('[data-estado-disponibilidade]');
    const reler = pagina.querySelector('[data-reler]');
    const enviar = dados => pedido(pagina.dataset.disponibilidade, dados, pagina.dataset.csrf);
    let desvio = 0;
    const preparar = iniciarDisponibilidades(pagina, () => new Date(Date.now() + desvio),
        valor => formatarData.format(new Date(horaLocal(valor))),
        (faixa_id, disponivel) => enviar({ faixa_id, disponivel }),
        (origem_id, destino_id) => enviar({ origem_id, destino_id }));

    async function carregar() {
        if (reler.disabled) return;
        reler.disabled = true;
        const mostrar = preparar();
        mostrar([]);
        estado.textContent = t('A consultar as propostas…');
        try {
            const hoje = diaIso(new Date(horaLocal(new Date())));
            const dados = await consultar(pagina.dataset.consulta, hoje, diasDepois(hoje, 1), false, { apenas_disponibilidade: 1 });
            if (!Number.isFinite(Date.parse(dados.agora)) || !Array.isArray(dados.periodos)) {
                throw new Error(t('Não foi possível confirmar o prazo das propostas.'));
            }
            desvio = Date.parse(dados.agora) - Date.now();
            mostrar(dados.periodos);
            estado.textContent = dados.periodos.some(p => p.faixas?.length) ? '' :
                t('Não há propostas abertas ou agendadas para este docente. Confirme no Registo Académico o docente atribuído à disciplina, a abertura da recolha e o prazo.');
            reler.textContent = rotulos.actualizar;
        } catch (erro) {
            estado.textContent = erro.message;
            reler.textContent = t('Tentar novamente');
        } finally {
            reler.disabled = false;
        }
    }
    reler.addEventListener('click', carregar);
    carregar();
    iniciarTrocas(pagina, pedido);
}

function iniciarAgenda(agenda) {
    const campo = nome => agenda.querySelector('[data-' + nome + ']');
    const horaLocal = relogio(agenda.dataset.zona);
    let desvioServidor = 0;
    const instanteActual = () => new Date(Date.now() + desvioServidor);
    const agora = () => new Date(horaLocal(instanteActual()));
    const sala = iniciarSalaAula(agenda, agora, instanteActual);
    const dicas = agenda.dataset.perfil === 'professor' ? dicasDeTurma() : null;
    const normalizarLista = criarNormalizadorAgenda(horaLocal, agenda.dataset.perfil);
    const anteriores = normalizarLista(JSON.parse(campo('legado').textContent));
    const legado = anteriores.filter(e => e.origem !== 'alerta_docente');
    const alertasDocente = anteriores.filter(e => e.origem === 'alerta_docente');
    let referencia = [];
    let carregado = false;
    let erroResumo = '';
    let erroEventos = '';
    let pedidoActual = 0;
    let aCarregarResumo = false;
    let aCarregarEventos = false;
    const repetir = campo('repetir-consulta');
    function actualizarAviso() {
        const mensagem = avisoAgenda(erroResumo, erroEventos);
        campo('mensagem-erro').textContent = mensagem;
        campo('erro').hidden = !mensagem;
        repetir.disabled = aCarregarResumo || aCarregarEventos;
        repetir.textContent = repetir.disabled ? t('A actualizar…') : t('Tentar novamente');
    }
    function mostrarMarcadores() {
        const instante = agora().getTime();
        const eventos = incluirEventosLocais(legado, carregado ? referencia : alertasDocente).sort((a,b) => Date.parse(a.start) - Date.parse(b.start));
        const activos = eventos.filter(e => Date.parse(e.start) <= instante &&
            instante < (e.end ? Date.parse(e.end) : Date.parse(e.start) + (e.allDay ? 86400000 : 0)));
        const proximos = eventos.filter(e => Date.parse(e.start) > instante);
        const primeiro = proximos[0]?.start;
        apresentarEvento(campo('actual'), activos, carregado ? t('Nenhum evento a decorrer.') : '—', sala, dicas);
        apresentarEvento(campo('proximo'), proximos.filter(e => e.start === primeiro), carregado ? t('Sem evento anunciado nos próximos 90 dias.') : '—', sala, dicas);
    }
    const funcionario = agenda.dataset.perfil === 'funcionario'
        ? iniciarPainelFuncionario(agenda, () => resumo(), horaLocal, formatarData)
        : null;
    const actualizarGraficos = funcionario ? null : iniciarGraficos(agenda, horaLocal, formatarData);
    function mostrarIndicadores(valores, indisponivel = false) {
        if (funcionario) return funcionario.actualizar(valores);
        const ambitos = {
            estudante:t('O plano curricular inclui todas as disciplinas do curso. A Agenda conta em separado as que estão associadas às suas turmas.'),
            professor:t('Seleccione uma turma para comparar os resultados dos estudantes e as horas lectivas.'),
        };
        const perfil = agenda.dataset.perfil;
        const descricao = perfil === 'professor' && !valores?.turmas_docente?.length ? '' : ambitos[perfil];
        campo('ambito').textContent = valores?.ambito ? (descricao ?? valores.ambito) : '';
        campo('ambito').hidden = !campo('ambito').textContent;
        actualizarGraficos(valores, indisponivel);
    }
    const prepararFaixas = iniciarDisponibilidades(agenda, instanteActual,
        valor => formatarData.format(new Date(horaLocal(valor))),
        (id, disponivel) => pedido(agenda.dataset.disponibilidade, { faixa_id: id, disponivel }, agenda.dataset.csrf));
    let sequenciaResumo = 0;
    async function resumo(pedidoResumo) {
        const sequencia = ++sequenciaResumo;
        const mostrarFaixas = prepararFaixas();
        const hoje = diaIso(agora());
        aCarregarResumo = true;
        actualizarAviso();
        funcionario?.iniciarConsulta();
        try {
            const r = await (pedidoResumo ?? consultar(agenda.dataset.consulta, hoje, diasDepois(hoje,90), true, funcionario?.seleccao()));
            if (sequencia !== sequenciaResumo) return;
            const servidor = Date.parse(r.agora);
            if (Number.isFinite(servidor)) desvioServidor = servidor - Date.now();
            referencia = normalizarLista(r.eventos || []);
            for (const evento of normalizarLista([r.actual, r.proximo])) {
                if (!referencia.some(e => e.id === evento.id && e.start === evento.start)) referencia.push(evento);
            }
            carregado = true;
            mostrarIndicadores(r.indicadores);
            mostrarFaixas(r.periodos);
            erroResumo = '';
        } catch (erro) {
            if (sequencia !== sequenciaResumo) return;
            carregado = false;
            referencia = [];
            mostrarIndicadores({}, true);
            mostrarFaixas([]);
            erroResumo = erro.message;
        }
        if (sequencia !== sequenciaResumo) return;
        aCarregarResumo = false;
        mostrarMarcadores();
        actualizarAviso();
    }
    let incluirResumo = true;
    let ultimaLeitura = 0;
    // A publicação é institucional. Não consultar o Google nem recalcular os
    // indicadores sempre que se actualiza apenas a semana visível.
    function relerHorario() {
        if (document.hidden || aCarregarEventos || aCarregarResumo) return;
        calendario.getEventSourceById('instituicao')?.refetch();
    }
    async function eventosInstitucionais(periodo, sucesso) {
        const num = ++pedidoActual;
        const filtros = incluirResumo ? (funcionario?.seleccao() || {}) : null;
        incluirResumo = false;
        aCarregarEventos = true;
        actualizarAviso();
        try {
            const pedidos = pedidosAgenda(
                (inicio, fim, indicadores, seleccao) => consultar(agenda.dataset.consulta, inicio, fim, indicadores, seleccao),
                diaIso(agora()), diaIso(periodo.start), diaIso(periodo.end), filtros
            );
            if (pedidos.resumo) resumo(pedidos.resumo);
            const r = await eventosVisiveis(pedidos, () => num === pedidoActual);
            const publicados = normalizarLista(r.eventos || []);
            if (num === pedidoActual) {
                erroEventos = '';
                ultimaLeitura = Date.now();
                if (!pedidos.resumo && carregado) {
                    const inicio = periodo.start.getTime(), fim = periodo.end.getTime();
                    const hoje = diaIso(agora()), limite = diasDepois(hoje,90);
                    const restantes = referencia.filter(e => Date.parse(e.start) >= fim ||
                        Date.parse(e.end || e.start) < inicio);
                    const visiveis = publicados.filter(e => e.start.slice(0,10) < limite &&
                        (e.end || e.start).slice(0,10) >= hoje);
                    referencia = incluirEventosLocais(restantes, visiveis);
                    mostrarMarcadores();
                }
            }
            sucesso(incluirEventosLocais(legado, publicados));
        } catch (erro) {
            if (num === pedidoActual) erroEventos = erro.message;
            sucesso([...legado, ...alertasDocente]);
        } finally {
            if (num === pedidoActual) {
                aCarregarEventos = false;
                actualizarAviso();
            }
        }
    }
    const calendario = new Calendar(campo('calendario'), {
        plugins: [dayGridPlugin, timeGridPlugin, listPlugin],
        locales: [pt,es,fr,enGB],locale: document.documentElement.lang || 'pt',
        timeZone: 'UTC', now: agora, nowIndicator: true, firstDay: 1,
        initialView: window.innerWidth < 600 ? 'listWeek' : 'timeGridWeek',
        customButtons: { actualizarHorario: { text:rotulos.actualizar, hint:rotulos.consultar, click:relerHorario } },
        headerToolbar: { left:'prev,next today actualizarHorario',center:'title',right:'dayGridMonth,timeGridWeek,timeGridDay,listWeek' },
        height: 'clamp(30rem, 72vh, 58rem)', displayEventEnd: true, dayMaxEvents: true, eventInteractive: true,
        scrollTime: String(Math.max(0, agora().getUTCHours() - 1)).padStart(2, '0') + ':00:00',
        eventTimeFormat: {hour:'2-digit',minute:'2-digit',hour12:false},
        eventSources: [{id:'instituicao', events:eventosInstitucionais}],
        eventContent({event,view,timeText}) {
            if (view.type === 'listWeek' && event.extendedProps.tipo === 'Aula') {
                const aula = document.createElement('span');
                aula.textContent = [event.title, agenda.dataset.perfil === 'professor' ? '' : (event.extendedProps.legendas?.turma || event.extendedProps.turma),
                    event.extendedProps.sala ? rotulos.sala + ' ' + event.extendedProps.sala : ''
                ].filter(Boolean).join(' · ');
                return { domNodes:[aula] };
            }
            if (event.allDay || !['timeGridDay','timeGridWeek'].includes(view.type)) return true;
            const titulo = document.createElement('div');
            titulo.className = 'agenda-bloco-titulo';
            titulo.textContent = event.title;
            const horas = document.createElement('div');
            horas.className = 'agenda-bloco-horas';
            horas.textContent = event.extendedProps.fim_tecnico ? new Intl.DateTimeFormat(idioma, {hour:'2-digit',minute:'2-digit',timeZone:'UTC'}).format(event.start) : [timeText,
                event.extendedProps.tipo === 'Aula' && event.extendedProps.sala ? rotulos.sala + ' ' + event.extendedProps.sala : ''
            ].filter(Boolean).join(' · ');
            return {domNodes:[titulo, horas]};
        },
        eventDidMount({event,el}) {
            const descricao = event.title + ' · ' + detalhes({...event.extendedProps, start:event.start,end:event.end,allDay:event.allDay});
            const institucional = event.source?.id === 'instituicao';
            const accao = institucional && sala?.accao({...event.extendedProps, id:event.id, start:event.start, end:event.end});
            el.title = accao ? accao + ' · ' + descricao : descricao;
            el.setAttribute('aria-label', el.title);
            if (accao) el.setAttribute('aria-haspopup', 'dialog');
            if (institucional) dicas?.associar(el, event.extendedProps, accao);
        },
        eventWillUnmount({el}) { dicas?.remover(el); },
        eventClick({event}) {
            const painel = campo('detalhe');
            if (event.source?.id === 'anuncios') painel.dataset.anuncioId = event.id;
            else delete painel.dataset.anuncioId;
            if (event.source?.id === 'instituicao' && sala?.abrir({ ...event.extendedProps, id:event.id, title:event.title, start:event.start })) {
                painel.hidden = true;
                return;
            }
            painel.querySelector('h2').textContent = event.title;
            painel.querySelector('p').textContent = detalhes({...event.extendedProps, start:event.start,end:event.end,allDay:event.allDay});
            painel.hidden = false;
            painel.focus();
        },
    });
    calendario.render();
    iniciarAnuncios(agenda, calendario, horaLocal);
    iniciarGoogleAgenda(agenda, calendario, normalizarLista);
    repetir.addEventListener('click', () => {
        if (erroEventos) {
            incluirResumo = Boolean(erroResumo);
            calendario.getEventSourceById('instituicao').refetch();
        } else if (erroResumo) {
            resumo();
        }
    });
    setInterval(mostrarMarcadores, 30000);
    document.addEventListener('visibilitychange', () => {
        if (Date.now() - ultimaLeitura > 10000) relerHorario();
    });
    let ultimoResumo = Date.now();
    setInterval(() => {
        if (document.hidden || aCarregarResumo || aCarregarEventos) return;
        if (Date.now() - ultimoResumo >= 300000) {
            ultimoResumo = Date.now();
            incluirResumo = true;
            calendario.refetchEvents();
        } else {
            relerHorario();
        }
    }, 60000);
}

async function iniciarPrivacidade(form) {
    const check = form.elements.partilhar_aniversario;
    const botao = form.querySelector('[type=submit]');
    const estado = form.querySelector('[role=status]');
    let partilhaConfirmada;
    const hoje = relogio(form.dataset.zona)(new Date()).slice(0,10);
    try {
        const data = await consultar(form.dataset.consulta, hoje, diasDepois(hoje,1), false);
        partilhaConfirmada = partilharAniversario(data.partilhar_aniversario);
        estado.textContent = '';
        check.checked = partilhaConfirmada;
        check.disabled = false;
        botao.disabled = false;
    } catch (erro) {
        check.indeterminate = true;
        estado.textContent = erro.message;
        return;
    }
    form.addEventListener('submit', async e => {
        e.preventDefault();
        if (botao.disabled) return;
        check.disabled = botao.disabled = true;
        estado.textContent = t('A guardar a preferência…');
        try {
            const guardado = await pedido(form.action, {partilhar_aniversario:check.checked}, form.elements._token.value);
            if (guardado.partilhar_aniversario == null) throw new Error(t('Não foi possível confirmar a gravação.'));
            partilhaConfirmada = partilharAniversario(guardado.partilhar_aniversario);
            check.checked = partilhaConfirmada;
            estado.textContent = t('Preferência guardada.');
        } catch (erro) {
            check.checked = partilhaConfirmada;
            estado.textContent = erro.message + ' ' + t('Actualize o perfil para confirmar a preferência.');
        }
        finally { check.disabled = botao.disabled = false; }
    });
}

document.querySelectorAll('[data-pagina-disponibilidade]').forEach(iniciarPaginaDisponibilidade);
document.querySelectorAll('[data-agenda]').forEach(iniciarAgenda);
document.querySelectorAll('[data-historico-aulas]').forEach(painel => iniciarSalaAula(painel));
document.querySelectorAll('[data-privacidade]').forEach(iniciarPrivacidade);
