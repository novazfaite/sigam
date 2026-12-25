// A ausência de uma escolha usa o padrão. Respeitar sempre uma recusa.
export function partilharAniversario(valor) {
    if (valor == null || [true, 1, '1'].includes(valor)) return true;
    if ([false, 0, '0'].includes(valor)) return false;
    throw new Error('Não foi possível confirmar a preferência do calendário.');
}
