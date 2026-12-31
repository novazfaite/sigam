import { guias, textos } from './assistente-idiomas.js';

// Apenas o estado da ajuda é localmente persistido. Os campos do formulário nunca são lidos.
const guia = {
    agenda: ['Agenda académica', 'Como consultar a semana?', 'Abra Agenda académica e escolha Semana. As setas mudam a semana. Seleccione a aula para consultar os materiais disponíveis. As aulas anteriores ficam no Histórico de aulas.', /\b(agenda|horario|semana|calendario|aula|aulas|material|materiais|sala|schedule|week|timetable|calendar|class(?:es)?|lessons?|horarios|calendrier|semaine|emploi du temps|salle|clases?)\b/],
    pedido: ['Pedidos', 'Como pedir um teste ou exame?', 'Em Secretaria → Pedidos, escolha o serviço, a disciplina e, quando pedida, a frequência. Submeta uma vez. Acompanhe em Atendimento → Documentos e pedidos e, depois de aprovado, consulte a taxa em Situação financeira.', /\b(teste|exame|requerimento|recorrencia|recorrecao|extraordinario|tests?|exams?|resit|regrading|examen(?:s|es)?|pruebas?|recuperacion|revision de examen|controle|rattrapage|epreuve)\b/],
    documentos: ['Documentos e pedidos', 'Onde está o meu pedido?', 'Em Atendimento → Documentos e pedidos, pesquise pelo número ou assunto e abra o registo. O histórico mostra o sector responsável e cada mudança de estado. Se pedirem esclarecimentos, responda no próprio processo.', /\b(estado|sector|processo|pedido|pedidos|documento|documentos|secretaria|despacho|status|progress|track|requests?|documents?|department|registrar|applications?|solicitud(?:es)?|tramite|expediente|seguimiento|demandes?|dossier|statut|suivi|secretariat|avancement)\b/],
    anexo: ['Documentos e pedidos', 'Como entregar um PDF?', 'Em Atendimento → Documentos e pedidos, seleccione Entregar documento, indique a categoria e o assunto e descreva o pedido. Junte um PDF de até 4 MB e submeta à Secretaria. Para serviços do catálogo, use Pedidos.', /\b(pdf|ficheiro|anexo|anexar|entregar|submeter|attachments?|attach|upload|files?|submit|adjunt(?:ar|o)|archivo|subir|enviar|deposer|joindre|fichier|piece jointe|televerser)\b/],
    suporte: ['Suporte', 'Quando devo abrir um ticket?', 'Em Atendimento → Suporte, seleccione Abrir ticket e escolha a área responsável. Se tiver dúvidas, escolha Suporte geral. Indique o que tentou fazer, a data e a mensagem de erro. Se a situação persistir, use Reabrir ticket quando disponível.', /\b(ticket|tickets|suporte|atendimento|problema|erro|reabrir|support|help|errors?|problem|issue|reopen|soporte|reabrir|asistencia|asistencia tecnica|assistance|aide|erreur|probleme|rouvrir)\b/],
    financas: ['Situação financeira', 'Paguei e continuo com dívida', 'Confirme a referência e a prestação em Situação financeira. Se o valor já foi debitado, evite repetir o pagamento. Abra um ticket de Pagamentos com data e referência para conferência.', /\b(paguei|pagamento|pagamentos|taxa|taxas|pagar|divida|propina|prestacao|multa|recibo|financa|financeira|payment|payments|paid|pay|fees?|receipt|debt|tuition|instalments?|installments?|late fee|balance due|financial|pagos?|pague|cuota|deuda|recargo|comprobante|referencia|recibo|paiement|paye|payer|frais|recu|dette|echeance|penalite|financiere)\b/],
    bolsa: ['Minha bolsa', 'Onde vejo o saldo?', 'Em Finanças → Minha bolsa consulte os movimentos da carteira. Compare as entradas e as saídas antes de reportar uma diferença num ticket da categoria Bolsa.', /\b(bolsa|saldo|carteira|fundos|scholarship|balance|wallet|funds|beca|fondos|bourse|solde|portefeuille|fonds)\b/],
    notas: ['Avaliações', 'Onde vejo a minha nota?', 'Na Área académica abra Notas de frequência ou Notas de exame. Confira a turma e a disciplina. Se faltar uma nota já publicada, indique a disciplina e a avaliação num ticket de Notas e avaliações.', /\b(notas?|avaliacao|avaliacoes|pauta|media|frequencia|grades?|marks?|average|assessments?|calificaciones?|evaluacion|evaluaciones|promedio|notes?|evaluation|moyenne|resultats?)\b/],
    curso: ['Área académica', 'Como conferir a inscrição?', 'Na Área académica consulte Minha turma e Disciplinas do curso. Se houver divergências, indique o curso, o ano e a disciplina ao atendimento.', /\b(curso|turma|inscricao|disciplina|cadeira|disciplinas|enrolment|enrollment|registration|course|subjects?|asignaturas?|matricula|inscripcion|grupo|inscription|formation|matiere|classe|filiere)\b/],
    perfil: ['O meu perfil', 'Como actualizar os meus dados?', 'Abra O meu perfil e confirme os dados pessoais. Para corrigir dados que não pode editar, contacte a Secretaria.', /\b(perfil|dados|contacto|nome|morada|profile|personal details|name|contact|address|datos|nombre|direccion|profil|coordonnees|adresse|donnees|nom)\b/],
    senha: ['Acesso ao portal', 'Esqueci a senha', 'No início de sessão seleccione Esqueceu a senha? e indique o e-mail associado à sua conta. Consulte também o correio indesejado. Se já não tiver acesso a esse e-mail, contacte a Secretaria.', /\b(senha|email|acesso|entrar|login|password|sign in|log in|access|reset|contrasena|clave|acceso|ingresar|iniciar sesion|mot de passe|connexion|acces)\b/],
    tema: ['Preferências', 'Como mudar de tema?', 'No menu do utilizador ou no rodapé do acesso, escolha o tema claro, escuro ou do sistema. A preferência vale para este navegador.', /\b(tema|escuro|claro|cor|theme|dark|light|colour|color|oscuro|sombre|clair)\b/],
    sumario: ['Histórico de aulas', 'Como submeter o sumário?', 'Em Histórico de aulas, escolha uma aula terminada, indique a situação e os minutos leccionados. Preencha o sumário ou justifique a falta. A carga só é descontada após confirmação do Registo Académico.', /\b(sumario|carga|minutos|confirmacao|historico|summary|summaries|hours?|taught|minutes|resumen|sumario|horas|resume|heures?|cahier de textes|historique)\b/],
    material: ['Aulas', 'Posso preparar a aula antes?', 'Seleccione a aula na Agenda académica. Adicione o material da aula e confira o ficheiro. Para substituir um envio errado use a opção de remoção enquanto estiver disponível.', /\b(materiais|material|aula|anexo|ficheiro|pdf|materials?|lesson|resources?|attachment|files?|upload|clase|materiales|recursos|archivo|cours|ressources?|support de cours|fichier)\b/],
    disponibilidade: ['Disponibilidade', 'Como indicar disponibilidade?', 'Em Docência → Disponibilidade, confirme o período aberto, assinale os tempos possíveis e grave antes do fim do prazo. Se a recolha estiver trancada consulte o Registo Académico.', /\b(disponibilidade|periodo|tempo|tempos|troca|prazo|availability|available|period|slots?|swap|deadline|disponibilidad|disponible|plazo|disponibilites?|periode|creneau|echange|delai)\b/],
    docencia: ['Docência', 'Como lançar notas?', 'Em Disciplinas a leccionar, abra a turma e a avaliação. Confira a pauta e grave os resultados. Se a avaliação estiver bloqueada, confirme o prazo e as permissões com o Registo Académico.', /\b(notas?|disciplina|turma|pauta|exame|avaliacao|frequencia|grades?|marks?|subject|assessments?|class|exam|calificaciones?|asignatura|evaluacion|examen|notes?|evaluation|matiere|classe)\b/],
    admissao: ['Pré-inscrição', 'Como acompanhar uma candidatura?', 'Na pré-inscrição confira o curso e a edição, preencha os campos obrigatórios e guarde a referência emitida. Se já fez o pagamento, confirme a situação junto da Secretaria antes de repetir a operação.', /\b(admissao|candidatura|curso|inscricao|pagamento|referencia|admission|apply|application|registration|course|payment|reference|admision|solicitud|inscripcion|pago|candidature|inscription|formation|paiement)\b/],
};

const comuns = ['perfil', 'senha', 'tema'];
const porPerfil = {
    estudante: ['pedido', 'notas', 'anexo', 'documentos', 'financas', 'bolsa', 'curso', 'suporte', 'agenda', ...comuns],
    professor: ['sumario', 'material', 'disponibilidade', 'docencia', 'suporte', 'agenda', ...comuns],
    funcionario: ['agenda', 'suporte', ...comuns],
    publico: ['senha', 'admissao', 'tema'],
};
const paginas = {
    home: 'agenda', pedidos: 'pedido', respostas: 'documentos', financa: 'financas', bolsa: 'bolsa',
    turma: 'curso', disciplinaVsCurso: 'curso', nota_frequencia: 'notas', nota_exame: 'notas',
    perfil: 'perfil', atualizar_dados_pessoais: 'perfil', alterar_senha: 'senha', login: 'senha',
    'agenda.disponibilidade.pagina': 'disponibilidade', turma_professor: 'docencia',
    disciplina_a_licionar: 'docencia', exame_frequencia_p: 'docencia', preinscricao: 'admissao', pre_inscricao: 'admissao',
};

export function normalizar(texto) {
    return texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
}

export function ajuda({ perfil, contexto, area, idioma = 'pt' }) {
    const lingua = Object.hasOwn(textos, idioma) ? idioma : 'pt';
    const local = id => guias[lingua]?.[id] ?? guia[id];
    const disponiveis = porPerfil[perfil] ?? porPerfil.publico;
    const tema = contexto.startsWith('atendimento.') ? area
        : contexto === 'agenda.historico' ? (perfil === 'professor' ? 'sumario' : 'agenda')
        : paginas[contexto];
    const actual = disponiveis.includes(tema) ? tema : disponiveis[0];
    const sugestoes = [...new Set([actual, ...(actual === 'documentos' ? ['anexo', 'pedido'] : []), ...disponiveis])].slice(0, 3);
    function identificar(texto) {
        const pergunta = normalizar(texto.trim());
        return disponiveis.find(id => normalizar(local(id)[1]) === pergunta)
            ?? disponiveis.find(id => guia[id][3].test(pergunta));
    }
    return {
        textos: textos[lingua],
        titulo: local(actual)[0],
        sugestoes: sugestoes.map(id => local(id)[1]),
        sector(texto) {
            const duvida = normalizar(texto);
            if (/\b(salarios?|rh|recursos humanos|ferias|contratos?|salar(?:y|ies)|hr|human resources|holidays?|vacaciones|salaire|conges|ressources humaines|contracts?|contrat)\b/.test(duvida)) return 'Recursos Humanos';
            if (/\b(tesouraria|pagamentos?|recibo|treasury|payments?|receipts?|tesoreria|pagos?|tresorerie|paiements?)\b/.test(duvida)) return 'Tesouraria';
            if (/\b(secretaria|secretariat|registrar)\b/.test(duvida)) return 'Secretaria';
            if (/\b(ra|registo academico|academic records|registro academico|scolarite)\b/.test(duvida)) return 'Registo Académico';
            const temaActual = identificar(texto) ?? actual;
            if (['financas', 'bolsa'].includes(temaActual)) return 'Tesouraria';
            if (['agenda', 'curso', 'notas', 'sumario', 'material', 'disponibilidade', 'docencia'].includes(temaActual)) return 'Registo Académico';
            if (['documentos', 'pedido', 'perfil', 'anexo'].includes(temaActual)) return 'Secretaria';
            return 'Suporte';
        },
        responder(texto) {
            const opcao = identificar(texto);
            return opcao ? local(opcao)[2] : null;
        },
    };
}

// Apenas se a pergunta ficar sem resposta. Nunca incluir a conversa no pedido ou no mailto.
export function contactoAssistencia(bloco, link, assunto = textos.pt.assuntoEmail) {
    let versao = 0;
    return async mostrar => {
        const actual = ++versao;
        bloco.hidden = true;
        link.removeAttribute('href');
        link.textContent = '';
        if (!mostrar) return;
        try {
            const resposta = await fetch(bloco.dataset.asContacto, {
                mode:'same-origin', redirect:'error', cache:'no-store', referrerPolicy:'no-referrer',
                headers:{Accept:'application/json'},
            });
            if (!resposta.ok) return;
            const email = (await resposta.json()).email_assistencia;
            if (actual !== versao || typeof email !== 'string' || email.length > 254
                || !/^(?!\.)(?!.*\.\.)(?!.*\.@)[A-Za-z0-9._+-]{1,64}@(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)+[A-Za-z]{2,63}$/.test(email)) return;
            link.textContent = email;
            link.href = 'mailto:' + email + '?subject=' + encodeURIComponent(assunto);
            bloco.hidden = false;
        } catch {
            // O formulário de ticket continua disponível mesmo sem o contacto.
        }
    };
}

function iniciarAssistente(raiz) {
    const obter = s => raiz.querySelector(s);
    const painel = obter('#as-painel');
    const pergunta = obter('[data-as-pergunta]');
    const automatico = obter('[data-as-automatico]');
    const conversa = obter('[data-as-historico]');
    const temas = obter('[data-as-temas]');
    const ticket = obter('[data-as-ticket]');
    const contacto = ticket && obter('[data-as-contacto]');
    const dados = raiz.dataset;
    const orientacao = ajuda(dados);
    const mensagens = orientacao.textos;
    const mostrarEmail = contacto ? contactoAssistencia(contacto, obter('[data-as-email]'), mensagens.assuntoEmail) : null;
    // showModal torna o restante documento inerte. Cada janela nativa precisa
    // do seu próprio botão, sem transportar para ela os dados da conversa.
    for (const janela of document.querySelectorAll('dialog:not(.as-painel)')) {
        janela.append(obter('.as-abrir').cloneNode(true));
    }
    const botoes = document.querySelectorAll('[data-abrir-assistente]');
    const preferencias = ['siga', 'assistente', 'automatico', dados.preferencia, dados.contexto, dados.area].join('.');
    let chave = preferencias;
    let anterior;
    if (ticket) ticket.elements.sector.value = orientacao.sector('');
    function mensagem(texto, propria = false) {
        const linha = document.createElement('p');
        linha.textContent = texto;
        if (propria) linha.className = 'as-propria';
        conversa.append(linha);
        conversa.scrollTop = conversa.scrollHeight;
    }
    function enviar(texto) {
        const valor = texto.trim();
        if (!valor) return;
        pergunta.value = '';
        mensagem(valor, true);
        const resposta = orientacao.responder(valor);
        mostrarEmail?.(resposta === null);
        mensagem(resposta ?? (ticket ? mensagens.rever : mensagens.semResposta));
        if (ticket) {
            ticket.elements.sector.value = orientacao.sector(valor);
            ticket.elements.pergunta.value = orientacao.titulo + ' — ' + valor;
            ticket.classList.toggle('as-destaque', !resposta);
        }
        pergunta.focus();
    }
    const abertos = new Set();
    function abrir(botao) {
        if (painel.open) return;
        anterior = botao;
        abertos.add(chave);
        if (!conversa.childElementCount) mensagem(mensagens.saudacao);
        painel.showModal();
        botoes.forEach(b => b.setAttribute('aria-expanded', 'true'));
        pergunta.focus();
        conversa.scrollTop = conversa.scrollHeight;
    }
    function seleccionar(formulario, foco) {
        const formularios = Array.from(document.forms).filter(f => f !== ticket && f.method !== 'dialog');
        const indice = formularios.indexOf(formulario);
        chave = preferencias + (indice >= 0 ? '.f' + indice : '');
        obter('[data-as-pagina]').textContent = orientacao.titulo
            + (indice >= 0 && formularios.length > 1 ? ' · ' + mensagens.formulario + ' ' + (indice + 1) : '');
        try { automatico.checked = localStorage.getItem(chave) === '1'; } catch { automatico.checked = false; }
        if (automatico.checked && !abertos.has(chave)) abrir(foco);
    }
    painel.addEventListener('close', () => {
        botoes.forEach(b => b.setAttribute('aria-expanded', 'false'));
        anterior?.focus();
    });
    for (const opcao of orientacao.sugestoes) {
        const botao = document.createElement('button');
        botao.type = 'button';
        botao.textContent = opcao;
        botao.addEventListener('click', () => enviar(opcao));
        temas.append(botao);
    }
    for (const botao of botoes) {
        botao.hidden = false;
        botao.addEventListener('click', () => abrir(botao));
    }
    obter('[data-as-fechar]').addEventListener('click', () => painel.close());
    painel.addEventListener('keydown', e => {
        if (e.key === 'Escape') e.stopPropagation();
    });
    automatico.addEventListener('change', () => {
        try { localStorage.setItem(chave, automatico.checked ? '1' : '0'); } catch {}
    });
    pergunta.addEventListener('keydown', e => {
        if (e.key === 'Enter' && !e.isComposing) {
            e.preventDefault();
            enviar(pergunta.value);
        }
    });
    obter('[data-as-enviar]').addEventListener('click', () => enviar(pergunta.value));
    document.addEventListener('focusin', e => {
        if (painel.open || raiz.contains(e.target)) return;
        const form = e.target.closest('form');
        if (form && form.method !== 'dialog') seleccionar(form, e.target);
    });
    raiz.hidden = false;
    const primeiro = Array.from(document.forms).find(f => f !== ticket && f.method !== 'dialog'
        && !f.closest('dialog:not([open])') && f.getClientRects().length);
    seleccionar(primeiro, obter('.as-abrir'));
}

function iniciarLista(lista) {
    const filtros = lista.querySelector('[data-atd-filtros]');
    const pesquisa = filtros.querySelector('input');
    const estado = filtros.querySelector('select');
    const contador = filtros.querySelector('output');
    const linhas = Array.from(lista.querySelectorAll('[data-estado]'), alvo => [
        alvo, normalizar([alvo.textContent, alvo.dataset.pesquisa, alvo.dataset.estado].join(' ')),
    ]);
    function filtrar() {
        let quantidade = 0;
        const palavra = normalizar(pesquisa.value.trim());
        for (const [alvo, termos] of linhas) {
            alvo.hidden = (estado.value && estado.value !== alvo.dataset.estado) || !termos.includes(palavra);
            if (!alvo.hidden) quantidade++;
        }
        contador.textContent = [quantidade, contador.dataset.de || 'de', linhas.length].join(' ');
        lista.querySelector('[data-atd-vazio]').hidden = quantidade > 0;
    }
    filtros.hidden = false;
    filtros.addEventListener('input', filtrar);
    filtrar();
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-assistente]').forEach(iniciarAssistente);
    document.querySelectorAll('[data-atd-lista]').forEach(iniciarLista);
    for (const form of document.querySelectorAll('[data-atd-envio]')) {
        const botao = form.querySelector('[type="submit"]');
        form.addEventListener('submit', e => {
            if (botao.disabled) e.preventDefault();
            if (!e.defaultPrevented) botao.disabled = true;
        });
        window.addEventListener('pageshow', () => { botao.disabled = false; });
    }
}
