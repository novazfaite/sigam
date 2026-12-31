export const idiomaAgenda = (globalThis.document?.documentElement?.lang || 'pt').split(/[-_]/)[0];

// O Portal só envia o catálogo do idioma activo. Os textos desconhecidos
// e os valores dos utilizadores permanecem intactos.
export function t(texto, valores) {
    const catalogo = globalThis.sigaTextosAgenda;
    const formato = catalogo && Object.hasOwn(catalogo, texto) ? catalogo[texto] : texto;
    if (!valores || typeof formato !== 'string') return formato;
    return formato.replace(/:([a-zA-Z_]\w*)/g, (marca, chave) =>
        Object.hasOwn(valores, chave) ? String(valores[chave]) : marca);
}
