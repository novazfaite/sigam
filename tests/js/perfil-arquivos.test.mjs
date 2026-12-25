import {test} from 'node:test';
import assert from 'node:assert/strict';
import {iniciarPerfis} from '../../resources/js/perfil-arquivos.js';
const resposta = (status, data) => ({
    status, ok:status>=200 && status<300,
    async json() {
        if (data === undefined) throw new Error('Resposta privada do servidor');
        return {status:true, data};
    },
});
const ficha = {pode_foto:true,tem_foto:false,documentos:[]};

async function perfil(respostas, titular = true) {
    const campos = {};
    function campo(nome) {
        return campos[nome] ??= {
            addEventListener(evento,fn) { this[evento]=fn; },
            querySelector:campo, querySelectorAll:()=>[], replaceChildren(){},
            classList:{toggle(){}}, setAttribute(){}, getAttribute(){},
        };
    }
    const documento = {
        querySelectorAll: s=> titular && s==='[data-retrato]' ? [campo('raiz')] : [],
        querySelector:campo,
    };
    campo('raiz').dataset = {estado:'/estado',guardar:'/guardar'};
    campo('[data-prever]').getContext = ()=>({clearRect(){},drawImage(){}});
    campo('[data-prever]').toBlob = callback=>callback(new Blob(['foto']));
    const form = campo('[data-form-foto]');
    form.elements = {ficheiro:campo('ficheiro'),_token:{value:'teste'},zoom:{value:100},x:{value:50},y:{value:50}};
    form.reset = ()=>{};
    const pedidos = [];
    const fetch = async (url,opcoes)=>{
        pedidos.push([url,opcoes.method || 'GET']);
        const item = respostas.shift();
        if (item instanceof Error) throw item;
        return item;
    };
    iniciarPerfis({
        document:documento,fetch,FormData:class { append(){} },
        createImageBitmap:async ()=>({width:200,height:300}),
    });
    await new Promise(resolve=>setImmediate(resolve));
    return {
        pedidos,botao:campo('[data-escolher-foto]'),foto:campo('[data-aviso-foto]'),
        docs:campo('[data-aviso-doc]'),repetir:campo('[data-repetir-foto]'),
        async enviarFoto(){
            form.elements.ficheiro.files=[{type:'image/jpeg',size:125}];
            await form.elements.ficheiro.change();
            await form.submit({preventDefault(){}});
        },
    };
}

test('consulta distingue sessão, autorização e serviço indisponível, mesmo sem JSON',async ()=>{
    for (const [codigo,motivo] of [[401,/sessão expirou/],[419,/sessão expirou/],[403,/acesso .* recusado/],[503,/serviço .* indisponível/]]) {
        const p=await perfil([resposta(codigo),resposta(200,ficha)]);
        assert.ok(p.botao.disabled);
        assert.match(p.foto.textContent,motivo);
        assert.equal(p.docs.textContent,p.foto.textContent);
        assert.equal(p.repetir.hidden,false);
        await p.repetir.click();
        assert.equal(p.botao.disabled,false);
        assert.equal(p.repetir.hidden,true);
        assert.equal(p.foto.textContent,'');
        assert.match(p.docs.textContent,/Sem requisitos/);
    }
});

test('falhas da rede e respostas inválidas não expõem detalhes nem acusam o titular',async ()=>{
    for (const erro of [new Error('segredo'), resposta(200), resposta(200,{}), resposta(422), resposta(500,{message:'segredo'})]) {
        const p=await perfil([erro]);
        assert.match(p.foto.textContent,/Não foi possível consultar/);
        assert.match(p.docs.textContent,/Não foi possível verificar/);
        assert.doesNotMatch(p.foto.textContent+p.docs.textContent,/segredo|privada|titular|sessão/i);
        assert.ok(p.botao.disabled);
        assert.equal(p.repetir.hidden,false);
    }
});

test('envio usa o mesmo tratamento seguro para erros do servidor',async ()=>{
    for (const [codigo,motivo] of [[403,/acesso .* recusado/],[413,/tamanho/],[422,/formato/],[503,/serviço .* indisponível/]]) {
        const p=await perfil([resposta(200,ficha),resposta(codigo)]);
        await p.enviarFoto();
        assert.deepEqual(p.pedidos,[['/estado','GET'],['/guardar','POST']]);
        assert.match(p.foto.textContent,motivo);
    }
});

test('sem controlo autorizado não consulta a API e a ficha sem fotografia autorizada não activa o botão',async ()=>{
    assert.deepEqual((await perfil([],false)).pedidos,[]);
    const p=await perfil([resposta(200,{...ficha,pode_foto:false})]);
    assert.ok(p.botao.disabled);
    assert.match(p.foto.textContent,/Não há ficha associada/);
});
