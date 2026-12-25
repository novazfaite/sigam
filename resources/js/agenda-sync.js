import {comCarregamento} from './carregamento.js';

function iniciarJanela(modal) {
    const agenda = modal.closest('[data-agenda]');
    // A janela informativa não contém acções nem endereços de subscrição.
    const consultar = modal.dataset.estado ? iniciarSubscricao(modal, agenda) : null;
    function abrir() {
        if (modal.open) return;
        modal.showModal();
        modal.scrollTop = 0;
        consultar?.('estado');
    }
    function abrirPeloPerfil() {
        if (window.location.hash === '#google-calendar') abrir();
    }
    agenda.querySelector('[data-abrir-sync]').addEventListener('click', abrir);
    window.addEventListener('hashchange', abrirPeloPerfil);
    modal.addEventListener('close', () => {
        if (window.location.hash === '#google-calendar') {
            window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search);
        }
    });
    abrirPeloPerfil();
}

function iniciarSubscricao(modal, agenda) {
    const campo = nome => modal.querySelector('[data-'+nome+']');
    const estado = campo('sync-estado');
    const publicar = campo('gerar');
    const revogar = campo('revogar-link');
    const endereco = modal.querySelector('input[readonly]');
    const erro = campo('sync-erro');
    const copiar = campo('copiar');
    let operacao, activa = false;

    function ocultarLigacao() {
        endereco.value = '';
        campo('sync-link').hidden = true;
        copiar.textContent = 'Copiar';
    }

    const consultar = comCarregamento(async accao => {
        const escrita = accao !== 'estado';
        const pedido = operacao = new AbortController();
        ocultarLigacao();
        erro.hidden = true;
        estado.textContent = escrita ? 'A actualizar a ligação…' : 'A consultar a subscrição…';
        publicar.disabled = revogar.disabled = true;
        try {
            const headers = {Accept:'application/json'};
            if (escrita) headers['X-CSRF-TOKEN'] = agenda.dataset.csrf;
            const resposta = await fetch(modal.dataset[accao], {
                method:escrita ? 'POST' : 'GET', headers, signal:pedido.signal, cache:'no-store', mode:'same-origin',
            });
            const dados = await resposta.json();
            if (pedido.signal.aborted) return;
            if (!resposta.ok || dados.perfil !== agenda.dataset.perfil || typeof dados.activa !== 'boolean') {
                throw new Error('Resposta inesperada');
            }
            activa = dados.activa;
            publicar.hidden = !dados.publico;
            publicar.textContent = activa ? 'Gerar nova ligação' : 'Gerar ligação privada';
            revogar.hidden = !activa;
            campo('sync-publico').hidden = !dados.publico;
            campo('sync-local').hidden = dados.publico;
            estado.textContent = activa
                ? 'Ligação activa. Para parar as actualizações, revogue a ligação.'
                : accao === 'revogar' ? 'Ligação revogada. Pode remover a agenda do Google Calendar.' : (dados.publico ? 'Gere uma ligação para receber actualizações do SIGA.' : '');
            if (dados.publico && dados.url && activa) {
                endereco.value = dados.url;
                campo('sync-link').hidden = false;
                publicar.hidden = true;
                endereco.focus();
                endereco.select();
            }
        } catch {
            if (pedido.signal.aborted) return;
            estado.textContent = '';
            erro.textContent = 'Não foi possível confirmar a subscrição. Feche esta janela e tente novamente.';
            erro.hidden = false;
            publicar.hidden = revogar.hidden = true;
        } finally {
            if (operacao === pedido) publicar.disabled = revogar.disabled = false;
        }
    });
    modal.addEventListener('close', () => {
        modal.querySelector('details').open = false;
        operacao?.abort();
        ocultarLigacao();
        ['sync-publico','sync-local','gerar','revogar-link','erro-descarga'].forEach(nome=>campo(nome).hidden = true);
    });
    publicar.addEventListener('click', () => {
        if (!activa || window.confirm('A ligação anterior deixará de funcionar. Terá de adicionar a nova ligação ao Google Calendar. Continuar?')) consultar('criar');
    });
    revogar.addEventListener('click', () => {
        if (window.confirm('Revogar esta ligação e impedir novas consultas? Os eventos já copiados podem continuar no Google Calendar.')) consultar('revogar');
    });
    copiar.addEventListener('click', async () => {
        endereco.select();
        try {
            await navigator.clipboard.writeText(endereco.value);
            copiar.textContent = 'Copiada';
        } catch {
            endereco.focus();
            endereco.select();
            estado.textContent = 'Seleccione Copiar no navegador ou use Ctrl+C para copiar a ligação.';
        }
    });
    const descarregar = campo('descarregar');
    descarregar.addEventListener('click', comCarregamento(async evento => {
        evento.preventDefault();
        if (descarregar.getAttribute('aria-busy') === 'true') return;
        const aviso = campo('erro-descarga');
        aviso.hidden = true;
        descarregar.setAttribute('aria-busy','true');
        try {
            const resposta = await fetch(descarregar.href, {cache:'no-store',mode:'same-origin',headers:{Accept:'text/calendar'}});
            if (!resposta.ok || !resposta.headers.get('Content-Type')?.startsWith('text/calendar')) throw new Error();
            const a = document.createElement('a');
            a.download = 'SIGA-'+agenda.dataset.perfil+'.ics';
            a.href = URL.createObjectURL(await resposta.blob());
            a.click();
            setTimeout(() => URL.revokeObjectURL(a.href), 30000);
        } catch {
            aviso.textContent = 'Não foi possível descarregar a Agenda. Verifique a sua sessão e tente novamente.';
            aviso.hidden = false;
        } finally {
            descarregar.removeAttribute('aria-busy');
        }
    }));
    return consultar;
}
document.querySelectorAll('[data-agenda] [data-sync]').forEach(iniciarJanela);
