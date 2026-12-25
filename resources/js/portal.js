// Interacções exclusivas do Portal autenticado.
const portal = document.querySelector('.siga-portal');
if (portal) {
    const menu = portal.querySelector('#navegacao-lateral');
    const botao = portal.querySelector('[data-menu]');
    const sombra = portal.querySelector('.siga-sombra');
    const movel = window.matchMedia('(max-width: 900px)');
    let compacto = false;
    try { compacto = localStorage.getItem('siga.menuCompacto') === '1'; } catch {}
    function apresentarMenu(aberto = false) {
        const sobreposto = movel.matches && aberto;
        portal.classList.toggle('siga-compacto', !movel.matches && compacto);
        portal.classList.toggle('siga-aberto', sobreposto);
        menu.inert = movel.matches && !aberto;
        portal.querySelector('.siga-area').inert = sobreposto;
        sombra.hidden = !sobreposto;
        botao.setAttribute('aria-expanded',String(movel.matches ? aberto : !compacto));
        if (sobreposto) menu.querySelector('[data-fechar-menu]').focus();
    }
    function fecharMenu() {
        apresentarMenu();
        botao.focus();
    }
    botao.addEventListener('click', () => {
        if (!movel.matches) {
            compacto = !compacto;
            try { localStorage.setItem('siga.menuCompacto', compacto ? '1' : '0'); } catch {}
        }
        apresentarMenu(true);
    });
    portal.querySelectorAll('[data-fechar-menu]').forEach(b => b.addEventListener('click', fecharMenu));
    movel.addEventListener('change', () => apresentarMenu());
    apresentarMenu();
    const popups = portal.querySelectorAll('.siga-pop');
    function fecharOutros(alvo) {
        for (const pop of popups) if (!pop.contains(alvo)) pop.open = false;
    }
    document.addEventListener('click', e => fecharOutros(e.target));
    document.addEventListener('focusin', e => fecharOutros(e.target));
    document.addEventListener('keydown', e => {
        if (e.key !== 'Escape') return;
        if (portal.classList.contains('siga-aberto')) fecharMenu();
        for (const pop of popups) if (pop.open) {
            pop.open = false;
            pop.querySelector('summary').focus();
        }
    });
    for (const tabela of portal.querySelectorAll('.overflow-x-auto:has(table)')) {
        tabela.tabIndex = 0;
        tabela.setAttribute('role','region');
        if (!tabela.hasAttribute('aria-label')) tabela.setAttribute('aria-label',
            portal.querySelector('main h1')?.textContent.trim() || 'Tabela');
    }
    for (const busca of portal.querySelectorAll('.datatable-input, #customSearch')) {
        if (!busca.labels?.length && !busca.hasAttribute('aria-label')) busca.setAttribute('aria-label', 'Pesquisar na tabela');
    }
}
