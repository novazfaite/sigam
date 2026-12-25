// Um só indicador por página, mesmo com pedidos sobrepostos ou cancelados.
export function criarCarregamento(apresentar, atraso = 150) {
    const pendentes = new Set();
    let relogio;
    function limpar() {
        clearTimeout(relogio);
        pendentes.clear();
        apresentar(false);
    }
    function iniciar() {
        const terminar = () => {
            if (pendentes.delete(terminar) && !pendentes.size) limpar();
        };
        if (!pendentes.size) relogio = setTimeout(() => apresentar(true), atraso);
        pendentes.add(terminar);
        return terminar;
    }
    return {iniciar, limpar};
}

export function instalarCarregamento(janela, documento, indicador) {
    // Um dialog modal fica acima dos elementos da página, mesmo com z-index elevado.
    function posicionar() {
        const destino = documento.querySelector('dialog[open]') || documento.body;
        if (destino !== indicador.parentElement) destino.append(indicador);
    }
    const gestor = criarCarregamento(activo => {
        if (activo) posicionar();
        indicador.hidden = !activo;
    });
    documento.addEventListener('close', posicionar, true);
    if (documento.readyState !== 'complete') {
        janela.addEventListener('load', gestor.iniciar(), {once:true});
    }
    let fimNavegacao, limite;
    function terminarNavegacao() {
        clearTimeout(limite);
        fimNavegacao?.();
        fimNavegacao = null;
    }
    function navegar() {
        if (!fimNavegacao) fimNavegacao = gestor.iniciar();
        clearTimeout(limite);
        // Uma transferência ou uma navegação interrompida pode não abandonar a página.
        limite = setTimeout(terminarNavegacao, 45000);
    }
    function repor() {
        terminarNavegacao();
        gestor.limpar();
    }
    janela.addEventListener('pagehide', repor);
    janela.addEventListener('pageshow', e => { if (e.persisted) repor(); });
    janela.navigation?.addEventListener('navigateerror', terminarNavegacao);
    janela.addEventListener('keydown', e => { if (e.key === 'Escape') terminarNavegacao(); });

    janela.addEventListener('click', e => {
        if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.altKey || e.shiftKey) return;
        const a = e.target.closest?.('a[href]');
        if (!a || a.hasAttribute('download') || a.matches('.receipt-link,[data-sem-indicador]')
            || (a.target && a.target !== '_self') || !/^https?:$/.test(a.protocol)) return;
        if (a.href.includes('#') && a.href.split('#')[0] === janela.location.href.split('#')[0]) return;
        navegar();
    });
    janela.addEventListener('submit', e => {
        const form = e.target;
        const alvo = e.submitter?.getAttribute('formtarget') ?? form.target;
        const metodo = e.submitter?.getAttribute('formmethod') ?? form.method;
        if (e.defaultPrevented || (alvo && alvo !== '_self') || metodo === 'dialog' || form.hasAttribute('data-sem-indicador')) return;
        navegar();
    });
    // Os formulários antigos de perfil e turma usam jQuery, incluindo a troca de frequência.
    if (janela.jQuery) {
        janela.jQuery(documento).on('ajaxSend.siga', (_, xhr) => xhr.always(gestor.iniciar()));
    }
    janela.navigation?.addEventListener('navigate', e => {
        if (e.navigationType === 'reload') navegar();
    });
    return gestor.iniciar;
}

const pagina = globalThis.document?.querySelector?.('[data-carregamento]');
export const iniciarCarregamento = pagina
    ? instalarCarregamento(window, document, pagina)
    : () => () => {};

export function comCarregamento(operacao) {
    return async (...args) => {
        const terminar = iniciarCarregamento();
        try { return await operacao(...args); }
        finally { terminar(); }
    };
}
