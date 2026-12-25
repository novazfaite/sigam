import {comCarregamento, iniciarCarregamento} from './carregamento.js';

export function iniciarPerfis(ambiente = globalThis) {
    ambiente.document.querySelectorAll('[data-retrato]').forEach(raiz => iniciarPerfil(raiz, ambiente));
}

// Os ficheiros só saem do navegador depois de o titular confirmar o envio.
function iniciarPerfil(raiz, {document, fetch, FormData, Image, createImageBitmap}) {
    const campo = nome => raiz.querySelector('[data-'+nome+']');
    const docs = document.querySelector('[data-documentos]');
    const lista = docs?.querySelector('[data-doc-lista]');
    const total = docs?.querySelector('[data-doc-total]');
    const avisoDocs = docs?.querySelector('[data-aviso-doc]');
    const aviso = campo('aviso-foto');
    const form = campo('form-foto');
    const escolher = campo('escolher-foto');
    const imagem = campo('foto-actual');
    const previa = campo('prever');
    const iniciais = campo('inicial');
    const avatar = document.querySelector('.siga-avatar');
    const alternativa = avatar?.textContent;
    const controlos = campo('enquadrar');
    const ficheiro = form.elements.ficheiro;
    const cabecalhos = {Accept:'application/json'};
    let origem, actual, tentativa = 0;
    const entregas = new Map();
    function informar(alvo, texto, falha = false) {
        if (!alvo) return;
        alvo.textContent = texto;
        alvo.classList.toggle('siga-erro-ficheiro',falha);
    }
    function bloquear(formulario, sim) {
        formulario.setAttribute('aria-busy',String(sim));
        for (const b of formulario.querySelectorAll('button,input')) b.disabled = sim;
    }
    function motivoFalha(estado, padrao, consulta = false) {
        // O servidor pode devolver HTML ou diagnósticos internos. Só mostramos mensagens locais.
        if (consulta && [409,413,422].includes(estado)) return padrao;
        return ({
            401:'A sessão expirou. Volte a entrar no portal.',
            403:'O acesso aos ficheiros foi recusado. Verifique a conta e o perfil seleccionados.',
            409:'A entrega já existe ou a inscrição mudou. Actualize a página.',
            413:'O servidor não aceita ficheiros deste tamanho.',
            419:'A sessão expirou. Actualize a página e volte a entrar.',
            422:'O ficheiro não é válido. Confirme o formato, o tamanho e a integridade.',
            429:'Foram feitos demasiados pedidos. Aguarde um momento e tente novamente.',
            503:'O serviço de ficheiros do perfil está indisponível. Tente novamente. Se o problema persistir, contacte a Secretaria.',
            504:'O serviço de ficheiros demorou a responder. Tente novamente.',
        })[estado] || padrao;
    }
    async function lerResposta(resposta) {
        if (!resposta.ok) throw Object.assign(new Error(), {estado:resposta.status});
        const json = await resposta.json();
        if (json?.status !== true) throw new Error();
        return json.data;
    }
    const enviar = comCarregamento(async dados => {
        const resposta = await fetch(raiz.dataset.guardar,{
            method:'POST', body:dados, headers:cabecalhos, cache:'no-store', mode:'same-origin',
        });
        await lerResposta(resposta);
    });
    let fimImagem;
    function concluirImagem() {
        fimImagem?.();
        fimImagem = null;
    }
    imagem.addEventListener('load', concluirImagem);
    function actualizarImagem(url) {
        concluirImagem();
        fimImagem = iniciarCarregamento();
        actual = url;
        imagem.src = url;
        imagem.hidden = !!origem;
        iniciais.hidden = true;
        escolher.querySelector('span').textContent = 'Alterar fotografia';
        if (avatar) {
            const mini = new Image();
            mini.alt = '';
            mini.src = url;
            avatar.replaceChildren(mini);
        }
    }
    function cancelar() {
        tentativa++;
        origem?.close?.();
        origem = null;
        previa.hidden = controlos.hidden = true;
        previa.getContext('2d').clearRect(0,0,previa.width,previa.height);
        form.reset();
        imagem.hidden = !actual;
        iniciais.hidden = !!actual;
        informar(aviso,'');
    }
    function desenhar() {
        if (!origem) return;
        const ctx = previa.getContext('2d');
        const w = previa.width, h = previa.height;
        const escala = Math.max(w/origem.width,h/origem.height)*form.elements.zoom.value/100;
        const largura = origem.width*escala, altura = origem.height*escala;
        const x = (w-largura)*form.elements.x.value/100;
        const y = (h-altura)*form.elements.y.value/100;
        ctx.fillStyle = '#fff';
        ctx.fillRect(0,0,w,h);
        ctx.drawImage(origem,x,y,largura,altura);
    }
    escolher.addEventListener('click',()=>ficheiro.click());
    campo('cancelar-foto').addEventListener('click', cancelar);
    controlos.addEventListener('input',desenhar);
    ficheiro.addEventListener('change',async () => {
        const foto = ficheiro.files[0];
        if (!foto) return;
        cancelar();
        const numero = tentativa;
        if (!['image/jpeg','image/png'].includes(foto.type) || foto.size > 5*1024*1024) {
            informar(aviso,'Escolha uma imagem JPG ou PNG até 5 MB.',true);
            return;
        }
        try {
            const bitmap = await createImageBitmap(foto,{imageOrientation:'from-image'});
            if (numero !== tentativa) { bitmap.close(); return; }
            if (bitmap.width > 4096 || bitmap.height > 4096) {
                bitmap.close();
                informar(aviso,'Use uma fotografia com até 4096 píxeis em cada dimensão.',true);
                return;
            }
            origem = bitmap;
            imagem.hidden = iniciais.hidden = true;
            previa.hidden = controlos.hidden = false;
            desenhar();
            informar(aviso,'Confirme o enquadramento para o cartão antes de guardar.');
        } catch {
            informar(aviso,'Não foi possível abrir a imagem. Escolha outro JPG ou PNG.',true);
        }
    });
    form.addEventListener('submit', async evento => {
        evento.preventDefault();
        if (!origem || form.getAttribute('aria-busy') === 'true') return;
        const dados = new FormData();
        dados.append('_token', form.elements._token.value);
        dados.append('tipo','foto');
        informar(aviso,'A guardar a fotografia…');
        bloquear(form,true);
        try {
            const jpg = await new Promise(resolve=>previa.toBlob(resolve,'image/jpeg',.94));
            if (!jpg) throw new Error();
            dados.append('ficheiro',jpg,'foto.jpg');
            await enviar(dados);
            cancelar();
            actualizarImagem(raiz.dataset.foto+'&v='+Date.now());
            informar(aviso,'Fotografia guardada.');
        } catch (e) {
            informar(aviso,motivoFalha(e?.estado,'Não foi possível guardar a fotografia. Tente novamente.'),true);
        } finally {
            bloquear(form,false);
        }
    });
    imagem.addEventListener('error',()=>{
        concluirImagem();
        actual = null;
        if (avatar) avatar.textContent = alternativa;
        imagem.hidden = true;
        iniciais.hidden = !!origem;
        informar(aviso,'Não foi possível mostrar a fotografia.',true);
        campo('repetir-foto').hidden = false;
    });
    function contador() {
        const numero = [...entregas.values()].filter(Boolean).length;
        total.hidden = !entregas.size;
        total.textContent = numero+' de '+entregas.size+' entregues';
        total.classList.toggle('siga-completo',numero === entregas.size);
    }
    function adicionarDocumento(doc) {
        const bloco = docs.querySelector('template').content.firstElementChild.cloneNode(true);
        const envio = bloco.querySelector('form');
        const input = envio.elements.ficheiro;
        const escolha = envio.querySelector('[data-escolher-pdf]');
        const confirmar = envio.querySelector('[type=submit]');
        const seleccao = bloco.querySelector('.siga-doc-seleccao');
        const situacao = bloco.querySelector('[data-situacao]');
        const resultado = bloco.querySelector('[role=status]');
        bloco.querySelector('h3').textContent = doc.nome;
        entregas.set(doc.id,doc.entregue);
        function recebido() {
            bloco.classList.add('siga-doc-recebido');
            situacao.textContent = 'Entregue';
            entregas.set(doc.id,true);
            envio.remove();
            seleccao.remove();
            contador();
        }
        lista.append(bloco);
        if (doc.entregue) { recebido(); return; }
        situacao.textContent = 'Por entregar';
        envio.elements.documento_id.value = doc.id;
        input.setAttribute('aria-label',doc.nome);
        escolha.setAttribute('aria-label','Escolher PDF para '+doc.nome);
        confirmar.setAttribute('aria-label','Enviar PDF de '+doc.nome);
        escolha.addEventListener('click',()=>input.click());
        function retirar() {
            input.value = '';
            seleccao.hidden = confirmar.hidden = true;
            seleccao.querySelector('span').textContent = '';
            informar(resultado,'');
        }
        seleccao.querySelector('button').addEventListener('click',retirar);
        input.addEventListener('change',()=>{
            const pdf = input.files[0];
            if (!pdf) { retirar(); return; }
            if (!/\.pdf$/i.test(pdf.name) || (pdf.type && pdf.type !== 'application/pdf') || !pdf.size || pdf.size>10*1024*1024) {
                retirar();
                informar(resultado,'Seleccione um PDF válido até 10 MB.',true);
                return;
            }
            informar(resultado,'');
            seleccao.querySelector('span').textContent = pdf.name+' · '+Math.ceil(pdf.size/1024)+' KB';
            seleccao.hidden = confirmar.hidden = false;
        });
        envio.addEventListener('submit',async evento => {
            evento.preventDefault();
            if (!input.files.length || envio.getAttribute('aria-busy') === 'true') return;
            const dados = new FormData(envio);
            bloquear(envio,true);
            seleccao.querySelector('button').disabled = true;
            informar(resultado,'A enviar o PDF…');
            try {
                await enviar(dados);
                recebido();
                informar(resultado,'Documento recebido. A entrega não substitui a validação pela Secretaria.');
            } catch (e) {
                if (e?.estado === 409) retirar();
                informar(resultado,motivoFalha(e?.estado,'O envio não foi concluído. Tente novamente.'),true);
            } finally {
                bloquear(envio,false);
                seleccao.querySelector('button').disabled = false;
            }
        });
    }
    const consultar = comCarregamento(async () => {
        campo('repetir-foto').hidden = true;
        escolher.disabled = true;
        informar(aviso,'A consultar a ficha…');
        informar(avisoDocs,'A verificar as entregas…');
        try {
            const resposta = await fetch(raiz.dataset.estado,{headers:cabecalhos,cache:'no-store',mode:'same-origin'});
            const dados = await lerResposta(resposta);
            if (typeof dados?.pode_foto !== 'boolean' || (docs && !Array.isArray(dados.documentos))) throw new Error();
            escolher.disabled = !dados.pode_foto;
            informar(aviso,escolher.disabled ? 'Não há ficha associada a este perfil para guardar uma fotografia.' : '');
            if (dados.tem_foto) actualizarImagem(raiz.dataset.foto);
            if (docs) {
                entregas.clear();
                lista.replaceChildren();
                docs.querySelector('[data-legados]').hidden = !dados.legados_sem_classificacao;
                dados.documentos.forEach(adicionarDocumento);
                contador();
                informar(avisoDocs,entregas.size ? '' : 'Sem requisitos de inscrição disponíveis para esta ficha.');
            }
        } catch (e) {
            escolher.disabled = true;
            informar(aviso,motivoFalha(e?.estado,'Não foi possível consultar os ficheiros do perfil. Tente novamente.',true),true);
            informar(avisoDocs,motivoFalha(e?.estado,'Não foi possível verificar os documentos exigidos. Tente novamente.',true),true);
            campo('repetir-foto').hidden = false;
        }
    });
    campo('repetir-foto').addEventListener('click',consultar);
    consultar();
}

