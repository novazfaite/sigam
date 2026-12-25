import assert from 'node:assert/strict';
import { test } from 'node:test';
import { prepararAnuncios } from '../../resources/js/agenda-anuncios.js';

const agora = '2026-12-24T09:00:00+02:00';
const horaLocal = valor => valor.slice(0,19) + 'Z';
const aviso = { id:'anuncio-6', titulo:'Biblioteca', texto:'Horário especial', inicio:agora, fim:'2026-12-26T00:00:00+02:00' };

test('a faixa só apresenta anúncios em vigor e o calendário conserva os anteriores', () => {
    const anterior = {...aviso, id:'anuncio-5', inicio:'2026-12-22T08:00:00+02:00', fim:agora};
    const futuro = {...aviso, id:'anuncio-7', inicio:'2026-12-25T09:00:00+02:00'};
    const {avisos, eventos} = prepararAnuncios({agora, anuncios:[aviso, anterior, futuro]}, horaLocal);
    assert.deepEqual(avisos.map(a => a.id), ['anuncio-6']);
    assert.deepEqual(eventos.map(a => a.id), ['anuncio-6','anuncio-5']);
    assert.equal(eventos[0].end, '2026-12-26');
    assert.equal(eventos[1].end, '2026-12-25');
    assert.equal(eventos[0].allDay, true);
    assert.match(eventos[0].description,/Horário especial/);
});

test('a retirada limpa a faixa e uma resposta inválida permite repetir a consulta', () => {
    assert.deepEqual(prepararAnuncios({agora, anuncios:[]}, horaLocal), {avisos:[], eventos:[]});
    assert.throws(() => prepararAnuncios({agora}, horaLocal));
});
