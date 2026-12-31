<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AtendimentoController;
use App\Http\Controllers\EMolaController;
use App\Http\Controllers\Estudante;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\Main;
use App\Http\Controllers\MpesaController;
use App\Http\Controllers\Professor;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\MovitelCallbackController;

Route::middleware([SetLocale::class])->group(function () {
    Route::prefix('{perfilAgenda}/atendimento/{area}')
        ->where(['perfilAgenda' => 'estudante|professor|funcionario', 'area' => 'documentos|suporte'])
        ->name('atendimento.')->controller(AtendimentoController::class)->group(function () {
            Route::get('/', 'listar')->name('lista');
            Route::get('contacto', 'contacto')->name('contacto');
            Route::match(['get', 'post'], 'novo', 'novo')->name('novo');
            Route::post('criar', 'criar')->name('criar');
            Route::get('{id}', 'detalhe')->whereNumber('id')->name('detalhe');
            Route::get('{id}/anexo', 'anexo')->whereNumber('id')->name('anexo');
            Route::post('{id}/{accao}', 'responder')->whereNumber('id')
                ->whereIn('accao', ['responder', 'reabrir'])->name('responder');
        });

    Route::get('/agenda/historico', [\App\Http\Controllers\SalaAulaController::class, 'historico'])->name('agenda.historico');
    Route::get('/agenda/anuncios', [\App\Http\Controllers\AgendaAcademica::class, 'anuncios'])->name('agenda.anuncios');
    Route::get('/agenda/consulta', [\App\Http\Controllers\AgendaAcademica::class, 'consulta'])->name('agenda.consulta');
    Route::get('/agenda/disponibilidade', [\App\Http\Controllers\AgendaAcademica::class, 'paginaDisponibilidade'])->name('agenda.disponibilidade.pagina');
    Route::get('/agenda/trocas', [\App\Http\Controllers\AgendaAcademica::class, 'trocas'])->name('agenda.trocas');
    Route::post('/agenda/trocas', [\App\Http\Controllers\AgendaAcademica::class, 'trocas'])->name('agenda.trocas.gravar');
    Route::post('/agenda/disponibilidade', [\App\Http\Controllers\AgendaAcademica::class, 'disponibilidade'])->name('agenda.disponibilidade');
    Route::post('/agenda/privacidade', [\App\Http\Controllers\AgendaAcademica::class, 'privacidade'])->name('agenda.privacidade');
    Route::post('/welcome', [Main::class, 'pre_inscricao_welcome_submit'])->name('welcome.submit');
    Route::get('/', [Main::class, 'login'])->name('login');
    Route::get('/login', [Main::class, 'login'])->name('login');
    Route::get('/home', [Admin::class, 'home'])->name('home');
    Route::get('/verify/{codigoCartao}', \App\Http\Controllers\VerificarCartaoController::class)
        ->where('codigoCartao', '(?i:SIGA-C[EP]).*')->name('cartoes.verificar');
    Route::get('/verify/{peurl}', [Admin::class, 'verify'])->name('verify');
    Route::get('/convite/{email}', [Main::class, 'convite'])->name('convite');
    Route::get('/downloads/{file}/{caminho?}', [Admin::class, 'download'])->name('download');
    //Route::get('/preinscricao', function () {return redirect()->away('https://inscricao.am.ac.mz');});
    Route::get('/preinscricao', [Main::class, 'pre_inscricao'])->name('preinscricao');
    Route::get('/pre_inscricao', [Main::class, 'pre_inscricao'])->name('preinscricao');
    Route::get('/pre_inscricao', [Main::class, 'pre_inscricao'])->name('pre_inscricao');
    Route::get('/apredentar_pdf', [Main::class, 'apredentar_pdf'])->name('gerar_pdf');
    Route::post('/regerar_pdf', [Main::class, 'regerar_pdf'])->name('regerar_pdf');
    Route::get('/gerar_pdf', [Main::class, 'gerar_pdf'])->name('gerar_pdf');
    Route::post('/resultados', [Main::class, 'resultados'])->name('resultados');
    Route::get('/resultado/{email}/{ref}', [Main::class, 'resultado'])->name('result');
    Route::post('/preinscricao_submit', [Main::class, 'preinscricao_submit'])->name('preinscricao_submit');
    Route::get('/preinscricao_mobile_mpesa', [Main::class, 'preinscricao_mobile_mpesa'])->name('preinscricao_mobile_mpesa');
    Route::get('/pagameto_preinscricao/{entidade}/{email}/{curso}', [Main::class, 'pagameto_preinscricao'])->name('pagameto_preinscricao');
    Route::post('/initiate-c2b', [Main::class, 'initiateC2BTransaction'])->name('preinscricao.mpesa.initiateC2B');
    Route::post('/callback/c2b', [Main::class, 'c2bCallback'])->name('preinscricao.mpesa.c2bCallback');
    Route::get('/pagamento_mpesa/{valor}/{referencia}/{email?}', [Main::class, 'pagamentoMpesa'])->name('preinscricao.pagamento.mpesa');
    //Route::get('/verify/{peurl}','Admin@verify')->name('verify');
    Route::prefix('estudante')->group(function () {
        Route::get('/minhabolsa', [Estudante::class, 'bolsa'])->name('bolsa');
        Route::get('/financa', [Estudante::class, 'financas'])->name('financa');
        Route::get('/minhaturma', [Estudante::class, 'turma'])->name('turma');
        Route::get('/respostas', [Estudante::class, 'respostas'])->name('respostas');
        Route::get('/pedidos', [Estudante::class, 'pedidos'])->name('pedidos');
        Route::post('pedido_submit', [Estudante::class, 'pedido_submit'])->name('pedido_submit');
        Route::get('/disciplinavscurso', [Estudante::class, 'disciplinaVsCurso'])->name('disciplinaVsCurso');
        Route::get('/enviar_msg/{data}', [Estudante::class, 'enviar_msg'])->name('enviar_msg');
        Route::post('/enviar_msg_submit', [Estudante::class, 'enviar_msg_submit'])->name('enviar_msg_submit');
        Route::post('/enviar_grupo', [Estudante::class, 'enviar_grupo'])->name('enviar_grupo');
        Route::get('/internal_error_server_e', [Estudante::class, 'internal_error_server_e'])->name('internal_error_server_e');
        Route::get('/nota_frequencia', [Estudante::class, 'nota_frequencia'])->name('nota_frequencia');
        Route::get('/nota_exame', [Estudante::class, 'nota_exame'])->name('nota_exame');
        Route::get('/atualizar_dados_pessoais', [Estudante::class, 'atualizar_dados_pessoais'])->name('atualizar_dados_pessoais');
        Route::post('/atualizar_dados_pessoais_submit', [Estudante::class, 'atualizar_dados_pessoais_submit'])->name('atualizar_dados_pessoais_submit');
        Route::post('/atualiza_frequencia', [Estudante::class, 'atualiza_frequencia'])->name('atualiza_frequencia');
        Route::post('combos', [Estudante::class, 'combos'])->name('combos');
        Route::get('/pagamento_mpesa/{valor}/{referencia}/{email?}', [Estudante::class, 'pagamentoMpesa'])->name('pagamento.mpesa');
        Route::post('/initiate-c2b', [Estudante::class, 'initiateC2BTransaction'])->name('mpesa.initiateC2B');
        Route::post('/callback/c2b', [Estudante::class, 'c2bCallback'])->name('mpesa.c2bCallback');
        Route::get('/consulta', [Estudante::class, 'consulta']);
        Route::get('/recibio/{ref}', [Estudante::class, 'recibio'])->name('recibio');
        
         Route::post('consultar_estado_transacao', [Estudante::class, 'consultar_estado_transacao'])->name('consultar_estado_transacao');
    });

   //Route::prefix('professor')->group(function () {
   //    Route::get('disciplina_a_licionar', [Professor::class, 'disciplina_a_licionar'])->name('disciplina_a_licionar');
   //    Route::get('/exame_frequencia_p', [Professor::class, 'exame_frequencia_p'])->name('exame_frequencia_p');
   //    Route::get('/turma_professor/{disciplina}/{turma}/{anoac}/{edicao}/{frequencia}/{periodo}/{dli_id}', [Professor::class, 'turma_professor'])->name('turma_professor');
   //    Route::get('/imprimir_pauta_pdf', [Professor::class, 'imprimir_pauta_pdf'])->name('imprimir_pauta_pdf');
   //    Route::get('/imprimir_pauta_exame_pdf', [Professor::class, 'imprimir_pauta_exame_pdf'])->name('imprimir_pauta_exame_pdf');
   //    Route::post('/frequencia_submit', [Professor::class, 'frequencia_submit'])->name('frequencia_submit');
   //    Route::post('/exame_submit', [Professor::class, 'exame_submit'])->name('exame_submit');
   //    Route::get('/verify/{peurl}', [Admin::class, 'verify'])->name('verify');
   //});
Route::prefix('professor')->group(function () {
    Route::get(
        'disciplina_a_licionar',
        [Professor::class, 'disciplina_a_licionar']
    )->name('disciplina_a_licionar');

    Route::get(
        '/exame_frequencia_p',
        [Professor::class, 'exame_frequencia_unificado']
    )->name('exame_frequencia_p');

    Route::get(
        '/turma_professor/{disciplina}/{turma}/{anoac}/{edicao}/{frequencia}/{periodo}/{dli_id}',
        [Professor::class, 'turma_professor_unificado']
    )->name('turma_professor');

    /* Impressão permanece no fluxo actual nesta etapa. */
    Route::get(
        '/imprimir_pauta_pdf',
        [Professor::class, 'imprimir_pauta_pdf']
    )->name('imprimir_pauta_pdf');

    Route::get(
        '/imprimir_pauta_exame_pdf',
        [Professor::class, 'imprimir_pauta_exame_pdf']
    )->name('imprimir_pauta_exame_pdf');

    Route::post(
        '/frequencia_submit',
        [Professor::class, 'frequencia_submit_unificado']
    )->name('frequencia_submit');

    Route::post(
        '/exame_submit',
        [Professor::class, 'exame_submit_unificado']
    )->name('exame_submit');

    Route::get(
        '/verify/{peurl}',
        [Admin::class, 'verify']
    )->name('verify');
});

    Route::get('/perfil', [Main::class, 'perfil'])->name('perfil');
    Route::post('/perfil/iniciar-sessao', [Main::class, 'iniciarSessaoPerfil'])->name('perfil.entrar');
    Route::post('/turmaxx', [Admin::class, 'turmaxx'])->name('turmaxx');
    Route::post('/fundos_bolsa', [Admin::class, 'fundos_bolsa_submit'])->name('fundos_bolsa_submit');
    Route::post('/adicionar_fundos_bolsa_submit', [Admin::class, 'adicionar_fundos_bolsa_submit'])->name('adicionar_fundos_bolsa_submit');
    Route::get('/admin/oauth2callback', [Admin::class, 'oauth2callback'])->name('oauth2callback');
    Route::get('/admin/entrar_como', [Admin::class, 'loginAs'])->name('loginAs');
    Route::post('/admin/entrar_como', [Admin::class, 'loginAs_submit'])->name('loginAs_submit');
    Route::get('/alterar_senha', [Main::class, 'alterarSenha'])->name('alterar_senha');
    Route::post('/alerar_senha', [Main::class, 'alterarSenhaSubmit'])->name('alterarSenha.submit');
    Route::get('/recuperacao_senha', [Main::class, 'recuperarSenha'])->name('recuperar_senha');
    Route::post('/login_submit', [Main::class, 'login_submit'])->name('login.submit');
    Route::post('/logout', [Main::class, 'logout'])->name('logout');
    Route::post('/recuperar_senha', [Main::class, 'recuperar_senha_submit'])->name('recuperar_senha.submit');
    Route::get('/redefinicao-senha/{email?}', [Main::class, 'redefinicao_senha_form'])->name('redefinicao_senha_form');
    Route::get('/redefinir_senha/{enemail}/{purl}', [Main::class, 'reset_password'])->name('redefinir_senha');
    Route::post('/reset_password_submit', [Main::class, 'reset_password_submit'])->name('reset_password_submit');
    Route::get('/internal_error_server_m', [Main::class, 'internal_error_server_m'])->name('internal_error_server_m');
    Route::get('/carregamento_arquivos', [Main::class, 'index']);
});

Route::any('lang/{locale}', [LanguageController::class, 'switchLang'])->name('lang.switch');


Route::get('auth/google', [GoogleAuthController::class, 'redirectToGoogle'])->name('google.login');
Route::get('auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback']);

// Movitel
Route::get('/emola-teste',[EMolaController::class,'emolaTeste'])->name('emola.teste');
Route::post('/emola/initiate-payment', [EMolaController::class, 'initiatePayment'])->name('emola.initiatePayment');
Route::get('/emola/check-transaction', [EMolaController::class, 'checkTransaction'])->name('emola.checkTransaction');
Route::post('/movitel/callback', [MovitelCallbackController::class, 'handleCallback']);
/* Route::get('auth/google/callback', function(Request $request){
    dd($request->all()); 
});*/


Route::prefix('agenda/sala')->name('agenda.sala.')->controller(\App\Http\Controllers\SalaAulaController::class)->group(function () {
    Route::get('/', 'consultar')->name('consultar');
    Route::get('sumario', 'sumario')->name('sumario');
    Route::post('sumario', 'sumario')->name('submeter');
    Route::post('mensagem', 'mensagem')->name('mensagem');
    Route::post('tarefa', 'tarefa')->name('tarefa');
    Route::post('material', 'material')->name('material');
    Route::post('remover', 'remover')->name('remover');
    Route::get('descarregar', 'descarregar')->name('descarregar');
});

Route::prefix('agenda/calendario')->name('agenda.calendario.')->controller(\App\Http\Controllers\CalendarioAgendaController::class)->group(function () {
    Route::get('subscricao', 'estado')->name('estado');
    Route::post('subscricao', 'criar')->name('criar');
    Route::post('subscricao/revogar', 'revogar')->name('revogar');
    Route::get('descarregar.ics', 'descarregar')->name('descarregar');
    Route::get('{token}.ics', 'feed')->where('token', '[a-f0-9]{64}')->withoutMiddleware('web')->name('feed');
});

Route::prefix('agenda/google')->name('agenda.google.')->controller(\App\Http\Controllers\GoogleAgendaController::class)->group(function () {
    Route::get('estado', 'estado')->name('estado');
    Route::post('ligar', 'ligar')->name('ligar');
    Route::get('callback', 'callback')->name('callback');
    Route::get('eventos', 'eventos')->name('eventos');
    Route::post('sincronizar', 'sincronizar')->name('sincronizar');
    Route::post('desligar', 'desligar')->name('desligar');
});

Route::prefix('perfil/arquivos')->name('perfil.arquivos.')->controller(\App\Http\Controllers\PerfilArquivosController::class)->group(function () {
    Route::get('estado', 'estado')->name('estado');
    Route::get('foto', 'foto')->name('foto');
    Route::post('guardar', 'guardar')->name('guardar');
});
