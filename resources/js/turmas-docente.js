export const textoPesquisa = valor => String(valor).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase('pt').trim();
export function filtrarLinhas(linhas, termo, ano) {
    const partes = textoPesquisa(termo).split(/\s+/);
    return linhas.filter(l => (!ano || l.ano === ano) && partes.every(p => l.pesquisa.includes(p)));
}

function iniciarLista(raiz) {
    const corpo = raiz.querySelector('tbody');
    const busca = raiz.querySelector('[data-pesquisar]');
    const ano = raiz.querySelector('[data-ano]');
    const quantidade = raiz.querySelector('[data-quantidade]');
    const antes = raiz.querySelector('[data-anterior]');
    const depois = raiz.querySelector('[data-seguinte]');
    const cabecalhos = raiz.querySelectorAll('th button[data-coluna]');
    const linhas = Array.from(corpo.rows, tr => ({
        tr, ano:tr.dataset.ano,
        pesquisa:textoPesquisa(Array.from(tr.cells,celula=>celula.textContent.trim()).join(' ')),
    }));
    const rotulos = raiz.dataset;
    const comparar = new Intl.Collator(document.documentElement.lang || 'pt',{numeric:true,sensitivity:'base'});
    let pagina = 0, coluna = '', direccao = 1;
    function renderizar() {
        const resultado = filtrarLinhas(linhas,busca.value,ano.value);
        const total = resultado.length, porPagina = Number(quantidade.value);
        const inicio = pagina * porPagina;
        if (coluna) resultado.sort((a,b)=>direccao*comparar.compare(a.tr.dataset[coluna],b.tr.dataset[coluna]));
        corpo.replaceChildren(...resultado.slice(inicio,inicio+porPagina).map(l=>l.tr));
        raiz.querySelector('[data-sem-linhas]').hidden = total > 0;
        raiz.querySelector('[data-resumo-lista]').textContent = total
            ? (inicio+1)+'–'+Math.min(inicio+porPagina,total)+' '+rotulos.de+' '+total+' '+(total === 1 ? rotulos.registo : rotulos.registos)
            : rotulos.nenhum;
        antes.disabled = inicio === 0;
        depois.disabled = inicio + porPagina >= total;
        for (const b of cabecalhos) {
            b.parentElement.setAttribute('aria-sort',b.dataset.coluna === coluna ? (direccao === 1 ? 'ascending' : 'descending') : 'none');
        }
    }
    function reiniciar() { pagina = 0; renderizar(); }
    for (const b of cabecalhos) b.addEventListener('click', () => {
        direccao = b.dataset.coluna === coluna ? -direccao : 1;
        coluna = b.dataset.coluna;
        reiniciar();
    });
    busca.addEventListener('input',reiniciar);
    ano.addEventListener('change',reiniciar);
    quantidade.addEventListener('change',reiniciar);
    antes.addEventListener('click',()=>{pagina--; renderizar();});
    depois.addEventListener('click',()=>{pagina++; renderizar();});
    raiz.querySelector('[data-repor]').addEventListener('click',()=>{
        busca.value = ano.value = coluna = '';
        reiniciar();
        busca.focus();
    });
    renderizar();
}
if (typeof document !== 'undefined') document.querySelectorAll('[data-lista-docente]').forEach(iniciarLista);
