import { t, idiomaAgenda } from './agenda-idioma.js';
import {comCarregamento} from './carregamento.js';
import {diaIso} from './agenda-eventos.js';

export function iniciarGoogleAgenda(agenda, calendario, normalizarLista) {
    const google = agenda.querySelector('[data-google]');
    if (!google) return;
    const modal = google.closest('dialog');
    const campo = nome => google.querySelector('[data-google-'+nome+']');
    const estado = campo('estado');
    const aviso = campo('aviso');
    const indicador = agenda.querySelector('[data-google-indicador]');
    const ligar = campo('ligar');
    const desligar = campo('desligar');
    const actualizar = campo('actualizar');
    const abrir = agenda.querySelector('[data-abrir-sync]');
    const data = new Intl.DateTimeFormat(idiomaAgenda === 'pt' ? 'pt-PT' : idiomaAgenda, {dateStyle:'short', timeStyle:'short', timeZone:agenda.dataset.zona});
    let fonte, geracao = 0, emCurso = false, ligada = false;
    let erroEntrada = false, erroSaida = false;
    function apresentarAviso() {
        const texto = erroEntrada && erroSaida ? t('Não foi possível sincronizar com o Google Calendar.') :
            erroEntrada ? t('Não foi possível ler a agenda pessoal.') :
            erroSaida ? t('O calendário no Google está por actualizar.') : '';
        aviso.hidden = !texto;
        aviso.textContent = texto ? texto + ' ' + t('Tente novamente ou renove a autorização.') : '';
        indicador.hidden = !ligada;
        indicador.textContent = texto || t('Google Calendar ligado');
        indicador.classList.toggle('siga-google-falha', !!texto);
        ligar.hidden = ligada && !texto;
        ligar.querySelector('button').textContent = ligada ? t('Renovar autorização') : t('Ligar conta Google');
    }
    const pedido = comCarregamento(async (url, corpo) => {
        const opcoes = {cache:'no-store',mode:'same-origin',headers:{Accept:'application/json'}};
        if (corpo) {
            opcoes.method = 'POST';
            opcoes.headers['Content-Type'] = 'application/json';
            opcoes.headers['X-CSRF-TOKEN'] = agenda.dataset.csrf;
            opcoes.body = JSON.stringify(corpo);
        }
        const r = await fetch(url,opcoes);
        if (!r.ok) throw new Error(t('Falha de comunicação'));
        return r.json();
    });
    function limpar() {
        geracao++;
        fonte?.remove();
        fonte = null;
        const detalhe = agenda.querySelector('[data-detalhe]');
        detalhe.hidden = true;
        detalhe.querySelector('h2').textContent = '';
        detalhe.querySelector('p').textContent = '';
    }
    function mostrarPessoais() {
        if (fonte) return;
        fonte = calendario.addEventSource({
            id:'google-pessoal',
            color:'#3f549c',
            textColor:'#fff',
            events:async (intervalo, sucesso) => {
                const numero = ++geracao;
                const url = new URL(google.dataset.eventos, window.location.origin);
                url.searchParams.set('inicio',diaIso(intervalo.start));
                url.searchParams.set('fim',diaIso(intervalo.end));
                let eventos = [];
                try {
                    const resposta = await pedido(url);
                    eventos = normalizarLista(resposta.eventos);
                    if (numero === geracao) erroEntrada = false;
                } catch {
                    if (numero === geracao) erroEntrada = true;
                }
                sucesso(numero === geracao && ligada ? eventos : []);
                if (numero === geracao) apresentarAviso();
            },
        });
    }
    function apresentar(dados) {
        ligada = dados.ligada;
        erroSaida = !!dados.falha;
        desligar.hidden = campo('ajuda').hidden = !ligada;
        actualizar.hidden = !ligada || !dados.configurado;
        apresentarAviso();
        if (!dados.configurado) {
            ligar.hidden = true;
            estado.textContent = t('A ligação Google está indisponível neste endereço. Confirme a configuração do Portal.');
        } else if (ligada) {
            estado.textContent = dados.ultima ? t('Último envio ao Google em :data.', {data: data.format(new Date(dados.ultima*1000))}) : t('Conta ligada. A preparar o primeiro envio…');
        } else {
            estado.textContent = t('A ligação requer a sua autorização no Google.');
        }
    }
    function ocupado(sim) {
        emCurso = sim;
        desligar.disabled = actualizar.disabled = ligar.querySelector('button').disabled = sim;
    }
    async function sincronizar(manual) {
        if (emCurso || !ligada) return;
        ocupado(true);
        estado.textContent = t('A sincronizar…');
        if (manual) fonte?.refetch();
        try {
            const dados = await pedido(google.dataset.sincronizar,{manual});
            apresentar({...dados,configurado:true});
        } catch {
            estado.textContent = t('O envio não foi concluído.');
            erroSaida = true;
            apresentarAviso();
        } finally {
            ocupado(false);
        }
    }
    async function verificar() {
        if (google.dataset.sessao !== 'propria') {
            estado.textContent = t('Termine a sessão e volte a entrar com a sua conta para autorizar o Google Calendar.');
            return;
        }
        try {
            const dados = await pedido(google.dataset.estado);
            apresentar(dados);
            if (ligada && dados.configurado) {
                mostrarPessoais();
                if (!dados.ultima || dados.ultima*1000 < Date.now()-900000) sincronizar(false);
            } else if (fonte) limpar();
        } catch {
            estado.textContent = t('Não foi possível confirmar a ligação. Volte a entrar com a sua conta.');
            if (fonte) limpar();
        }
    }
    actualizar.addEventListener('click', () => sincronizar(true));
    desligar.addEventListener('click', async () => {
        if (emCurso || !window.confirm(t('Desligar o Google Calendar deste perfil? O calendário já criado no Google será mantido.'))) return;
        ocupado(true);
        try {
            const dados = await pedido(google.dataset.desligar,{});
            limpar();
            erroEntrada = erroSaida = false;
            apresentar(dados);
            estado.textContent = t('Google Calendar desligado deste perfil.');
        } catch {
            estado.textContent = t('Não foi possível desligar a conta. Tente novamente.');
        } finally {
            ocupado(false);
        }
    });
    window.addEventListener('pagehide',limpar);
    window.addEventListener('pageshow',e => { if (e.persisted) verificar(); });
    setInterval(() => { if (!document.hidden && !emCurso && ligada) verificar(); }, 900000);
    verificar().then(() => {
        if (!google.dataset.resultado) return;
        if (!modal.open) abrir.click();
        if (google.dataset.resultado !== 'sucesso') {
            aviso.hidden = false;
            aviso.textContent = ({
                configuracao:t('Confirme o endereço de retorno e a configuração do Google Calendar.'),
                indisponivel:t('Não foi possível confirmar o acesso à Agenda da instituição.'),
                recusado:t('A autorização não foi concluída. Escolha a mesma conta Google ou desligue a anterior e aceite as permissões pedidas.'),
            })[google.dataset.resultado] || t('Tente ligar novamente.');
        }
    });
}
