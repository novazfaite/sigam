<?php

namespace Tests\Feature;

use App\Support\SessaoPortal;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class AtendimentoTest extends TestCase
{
    private const API = 'https://agenda.example.test/api/agenda/atendimento/';
    private const ROTA = '/estudante/atendimento/';
    private const CHAVE = '5def61b2-bb2d-4eba-b258-95e2fa770231';
    private const PDF = "%PDF-1.7\nficheiro fictício\n%%EOF";

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null, 'session.driver' => 'array', 'logging.default' => 'null',
            'services.agenda.url' => 'https://agenda.example.test/api', 'services.agenda.token' => 'teste-assistente',
            'app.key' => 'base64:'.base64_encode(str_repeat('z', 32)),
        ]);
        Http::preventStrayRequests();
        $this->withoutVite();
    }

    private function entrar(string $perfil = 'estudante', bool $representacao = false): void
    {
        $this->startSession();
        $dados = ['usuario' => [['email' => 'teste@example.test', 'Admin' => 0]]];
        if ($perfil !== 'funcionario') {
            $dados[$perfil] = [['nome' => 'Teste']];
        }
        SessaoPortal::iniciar(app('session.store'), $dados, [], $representacao);
    }

    private function item(string $tipo): array
    {
        return [
            'id' => 19, 'numero' => 'DT-19', 'assunto' => 'Confirmação do teste',
            'categoria' => 'Requerimento geral', 'tipo' => $tipo, 'estado' => 'Aprovado · aguarda pagamento',
            'sector' => 'Registo Académico', 'criado_em' => '2026-12-10T10:00:00+02:00',
            'actualizado_em' => '2026-12-14T14:00:00+02:00', 'versao' => 3, 'pedido_academico' => $tipo === 'Documento',
            'nome_anexo' => 'prova.pdf', 'pode_responder' => $tipo === 'Documento', 'pode_reabrir' => $tipo === 'Ticket',
        ];
    }

    public function test_identidade_do_titular_e_assistente_por_perfil(): void
    {
        $this->get(self::ROTA.'documentos')->assertRedirect(route('login'));
        foreach (['estudante', 'professor', 'funcionario'] as $perfil) {
            $this->entrar($perfil, true);
            $rota = "/$perfil/atendimento/suporte";
            $this->get($rota)->assertForbidden();
            $this->post($rota.'/criar')->assertForbidden();
            $this->get($rota.'/19/anexo')->assertForbidden();
            $this->view('layouts.app')->assertDontSee('>Atendimento</h2>', false)->assertDontSee($rota);
            $this->view('partials.assistente')->assertSee('Assistente SIGA')->assertDontSee('data-as-ticket', false);
        }
        Http::assertNothingSent();
    }

    public function test_contacto_apenas_para_o_titular_sem_enviar_a_conversa(): void
    {
        Http::fake([self::API.'contacto' => Http::response(['status' => true, 'data' => [
            'email_assistencia' => 'apoio+geral@example.test', 'interno' => 'reservado',
        ]])]);
        foreach (['estudante', 'professor', 'funcionario'] as $perfil) {
            $rota = "/$perfil/atendimento/suporte/contacto";
            $this->entrar($perfil, true);
            $this->view('partials.assistente')->assertDontSee('data-as-contacto', false);
            $this->get($rota)->assertForbidden();
            $this->entrar($perfil);
            $this->view('partials.assistente')->assertSee('data-as-contacto="'.$rota.'"', false)
                ->assertDontSee('apoio+geral@example.test');
            $this->get($rota.'?pergunta=privada&email=intruso@example.test')->assertOk()
                ->assertExactJson(['email_assistencia' => 'apoio+geral@example.test']);
            Http::assertSent(fn (Request $r) => $r->url() === self::API.'contacto'
                && $r->data() === ['email' => 'teste@example.test', 'perfil' => $perfil, 'tipo' => 'Ticket']);
        }
        Http::assertSentCount(3);
    }

    public function test_contacto_indisponivel_ou_invalido_nao_expoe_dados_nem_impede_o_ticket(): void
    {
        $this->entrar();
        $respostas = Http::sequence();
        foreach ([null, '', 'a@b.com?cc=c@d.test', "a@example.test\r\nBcc: outro@example.test", 'a%0A@example.test'] as $valor) {
            $respostas->push(['status' => true, 'data' => ['email_assistencia' => $valor]]);
        }
        Http::fake([self::API.'contacto' => $respostas->push(['message' => 'erro interno'], 503)]);
        $this->get(self::ROTA.'documentos/contacto')->assertNotFound();
        for ($i = 0; $i < 5; $i++) {
            $this->get(self::ROTA.'suporte/contacto')->assertOk()->assertExactJson(['email_assistencia' => null]);
        }
        $this->get(self::ROTA.'suporte/contacto')->assertStatus(503)->assertExactJson(['email_assistencia' => null]);
        $this->get(self::ROTA.'suporte/novo')->assertOk()->assertSee('Enviar ticket');
    }

    public function test_nao_pode_trocar_por_um_perfil_ausente_ou_usar_documentos_com_outro_perfil(): void
    {
        foreach (['professor', 'funcionario', 'estudante'] as $perfil) {
            $this->entrar($perfil);
            foreach (['professor', 'funcionario', 'estudante'] as $destino) {
                $rota = "/$destino/atendimento/";
                if ($destino !== $perfil) {
                    $this->get($rota.'suporte')->assertForbidden();
                    $this->post($rota.'suporte/criar', ['perfil' => $perfil])->assertForbidden();
                    $this->post($rota.'suporte/19/reabrir')->assertForbidden();
                    $this->get($rota.'suporte/19/anexo')->assertForbidden();
                }
                if ($perfil !== 'estudante' || $destino !== 'estudante') {
                    $this->get($rota.'documentos')->assertForbidden();
                    $this->post($rota.'documentos/criar')->assertForbidden();
                    $this->get($rota.'documentos/19/anexo')->assertForbidden();
                }
            }
        }
        Http::assertNothingSent();
    }

    public function test_docente_e_funcionario_abrem_tickets_e_acompanham_o_proprio_historico(): void
    {
        $item = $this->item('Ticket');
        $aberto = array_replace($item, ['estado' => 'Aguardando requerente', 'pode_responder' => true, 'pode_reabrir' => false]);
        $detalhe = Http::sequence();
        foreach (['professor', 'funcionario'] as $perfil) {
            $detalhe->push(['status' => true, 'data' => ['item' => $aberto, 'historico' => []]])
                ->push(['status' => true, 'data' => ['item' => $item, 'historico' => []]]);
        }
        Http::fake([
            self::API.'listar' => Http::response(['status' => true, 'data' => ['itens' => [$item]]]),
            self::API.'detalhe' => $detalhe,
            self::API.'anexo' => Http::response(['status' => true, 'data' => [
                'mime' => 'application/pdf', 'nome' => 'prova.pdf', 'ficheiro_base64' => base64_encode(self::PDF),
            ]]),
            self::API.'*' => Http::response(['status' => true, 'data' => ['item' => $item]]),
        ]);
        foreach (['professor' => 'Docente', 'funcionario' => 'Funcionário'] as $perfil => $nome) {
            $this->entrar($perfil);
            $rota = "/$perfil/atendimento/suporte";
            $this->get($rota)->assertOk()->assertSee('>Atendimento</h2>', false)->assertSee('>Suporte</span>', false)
                ->assertSee($rota.'/novo')->assertSee($rota.'/19')->assertSee('Perfil de suporte · '.$nome)
                ->assertDontSee(self::ROTA)->assertDontSee('ficha de estudante')->assertSee('data-as-ticket', false);
            $this->post($rota.'/novo', ['pergunta' => 'Dúvida sobre o contrato', 'sector' => 'Recursos Humanos'])
                ->assertOk()->assertSee('Dúvida sobre o contrato')->assertSee('value="Recursos Humanos" selected', false)
                ->assertSee($rota.'/criar')->assertDontSee('ficha de estudante');
            $dados = ['assunto' => 'Contrato', 'categoria' => 'Recursos humanos', 'mensagem' => 'Questão sobre o contrato',
                'chave' => self::CHAVE, 'tipo' => 'Documento', 'email' => 'outro@example.test', 'perfil' => 'estudante'];
            $this->postJson($rota.'/criar', $dados)->assertUnprocessable()->assertJsonValidationErrors('sector');
            $this->post($rota.'/criar', $dados + ['sector' => 'Recursos Humanos'])->assertRedirect($rota.'/19');
            $this->get($rota.'/19')->assertOk()->assertSee('Enviar resposta')->assertSee($rota.'/19/responder')
                ->assertSee($rota.'/19/anexo')->assertDontSee('Consultar situação financeira');
            $this->get($rota.'/19/anexo')->assertDownload('prova.pdf')->assertContent(self::PDF);
            $this->post($rota.'/19/responder', ['versao' => 3, 'mensagem' => 'Resposta'])->assertRedirect($rota.'/19');
            $this->get($rota.'/19')->assertOk()->assertSee($rota.'/19/reabrir');
            $this->post($rota.'/19/reabrir', ['versao' => 4, 'mensagem' => 'Nova questão'])->assertRedirect($rota.'/19');
            foreach (['listar', 'criar', 'detalhe', 'anexo', 'responder', 'reabrir'] as $accao) {
                Http::assertSent(fn (Request $r) => $r->url() === self::API.$accao && $r['perfil'] === $perfil
                    && $r['tipo'] === 'Ticket' && $r['email'] === 'teste@example.test');
            }
        }
        Http::assertSentCount(14);
    }

    public function test_suporte_em_duas_abas_preserva_o_perfil_de_cada_uma(): void
    {
        $this->startSession();
        SessaoPortal::iniciar(app('session.store'), [
            'usuario' => [['email' => 'teste@example.test', 'FuncStamp' => 'teste']],
            'estudante' => [['nome' => 'Teste']], 'professor' => [['nome' => 'Teste']],
        ], []);
        Http::fake([self::API.'listar' => Http::response(['status' => true, 'data' => ['itens' => []]])]);
        foreach (['professor', 'funcionario', 'estudante'] as $perfil) {
            $rota = "/$perfil/atendimento/suporte";
            $this->get($rota.'?vista_agenda=estudante')->assertOk()->assertSee('Os meus tickets como')
                ->assertSee('/professor/atendimento/suporte')->assertSee('/funcionario/atendimento/suporte')
                ->assertSee(self::ROTA.'suporte')->assertSee('data-perfil="'.$perfil.'"', false)
                ->assertSee('action="'.url($rota.'/novo').'"', false);
            $this->get($rota.'/novo')->assertOk()->assertSee($rota.'/criar');
            Http::assertSent(fn (Request $r) => $r['perfil'] === $perfil && $r['tipo'] === 'Ticket');
        }
        Http::assertSentCount(3);
    }

    public function test_menu_do_estudante_separa_atendimento_e_destaca_a_area_actual(): void
    {
        $this->entrar();
        Http::fake([self::API.'listar' => Http::response(['status' => true, 'data' => ['itens' => []]])]);
        foreach (['documentos' => 'Documentos e pedidos', 'suporte' => 'Suporte'] as $area => $nome) {
            $pagina = $this->get(self::ROTA.$area)->assertOk()->assertSeeInOrder([
                '>Secretaria</h2>', '>Pedidos</span>', '>Respostas</span>', '>Atendimento</h2>',
                'href="'.route('atendimento.lista', ['estudante', 'documentos']).'"', '>Documentos e pedidos</span>',
                'href="'.route('atendimento.lista', ['estudante', 'suporte']).'"', '>Suporte</span>',
            ], false);
            preg_match_all('/aria-label="([^"]+)"\s+aria-current="page"/', $pagina->getContent(), $activos);
            $this->assertSame([$nome], $activos[1]);
        }
    }

    public function test_atalhos_da_secretaria_apenas_na_sessao_do_titular(): void
    {
        foreach ([false, true] as $representacao) {
            $this->entrar('estudante', $representacao);
            foreach (['pedido' => 'pedidos', 'resposta' => 'respostas'] as $vista => $dados) {
                $pagina = $this->view($vista, [$dados => []])->assertSee('>Secretaria</h2>', false);
                if ($representacao) {
                    $pagina->assertDontSee(self::ROTA);
                } else {
                    $pagina->assertSee('Acompanhar os meus pedidos e documentos');
                }
            }
        }
        Http::assertNothingSent();
    }

    public function test_ajuda_directa_cobre_todas_as_paginas_interactivas(): void
    {
        $this->entrar('professor');
        $this->view('partials.assistente')
            ->assertSee('aria-label="Ajuda deste formulário"', false)
            ->assertSee('<span aria-hidden="true">?</span>', false)
            ->assertSee('Abrir automaticamente neste formulário')
            ->assertDontSee('Activar neste formulário')
            ->assertSee('data-as-ticket', false)->assertSee('/professor/atendimento/suporte/novo');
        foreach (\Illuminate\Support\Facades\File::allFiles(resource_path('views')) as $pagina) {
            $blade = file_get_contents($pagina->getPathname());
            if (str_contains($blade, '@vite(') && str_contains($blade, '</body>')) {
                $this->assertStringContainsString("@include('partials.assistente')", $blade, $pagina->getRelativePathname());
            }
        }
        Http::assertNothingSent();
    }

    public function test_lista_percurso_e_respostas_usam_o_mesmo_idioma_sem_traduzir_o_texto_livre(): void
    {
        $this->entrar();
        config(['constants.URL_BASE' => 'https://legacy.example.test/api/']);
        $disciplina = 'OPERAÇÕES MILITARES CONTEMPORÂNEAS';
        $item = ['categoria' => 'Pedido académico', 'assunto' => 'Exame Especial · '.$disciplina,
            'sector' => 'Secretaria'] + $this->item('Documento');
        $outro = ['assunto' => 'Exame de Recorrência', 'id' => 20, 'numero' => 'DT-20'] + $item;
        $passo = ['sector' => 'Secretaria', 'data' => $item['criado_em']];
        $historico = [
            ['id' => 1, 'autor' => 'Estudante', 'estado' => 'Submetido', 'mensagem' => $item['assunto']] + $passo,
            ['id' => 2, 'autor' => 'SIGA', 'estado' => $item['estado'], 'mensagem' => $item['estado']] + $passo,
            ['id' => 3, 'autor' => 'Secretaria', 'estado' => 'Recebido', 'mensagem' => 'Texto livre <b>Teste</b>'] + $passo,
        ];
        Http::fake([
            self::API.'listar' => Http::response(['status' => true, 'data' => ['itens' => [$item, $outro]]]),
            self::API.'detalhe' => Http::response(['status' => true, 'data' => compact('item', 'historico')]),
            'https://legacy.example.test/api/respostas' => Http::response(['status' => true, 'data' => [
                ['descricao' => 'Exame Especial', 'disciplina' => $disciplina, 'estado' => 'Aprovado'],
            ]]),
        ]);
        foreach ([
            'en' => ['Academic request', 'Special exam', 'Contemporary Military Operations', 'Resit exam',
                'Approved · awaiting payment', 'Document history', 'Student', 'of'],
            'es' => ['Solicitud académica', 'Examen especial', 'Operaciones militares contemporáneas', 'Examen de recuperación',
                'Aprobado · pendiente de pago', 'Historial del documento', 'Estudiante', 'de'],
            'fr' => ['Demande académique', 'Examen spécial', 'Opérations militaires contemporaines', 'Examen de rattrapage',
                'Approuvé · en attente de paiement', 'Parcours du document', 'Étudiant', 'sur'],
            'pt' => ['Pedido académico', 'Exame Especial', $disciplina, 'Exame de Recorrência',
                $item['estado'], 'Percurso do documento', 'Estudante', 'de'],
        ] as $lang => [$categoria, $servico, $cadeira, $recorrencia, $estado, $percurso, $autor, $de]) {
            $this->from(self::ROTA.'documentos')->get('/lang/'.$lang)->assertSessionHas('locale', $lang);
            $titulo = $servico.' · '.$cadeira;
            $this->get(self::ROTA.'documentos')->assertOk()->assertSeeText('DT-19 · '.$categoria)
                ->assertSeeText($titulo)->assertSeeText($recorrencia)->assertSeeText($estado)
                ->assertSee('data-idioma="'.$lang.'"', false)->assertSee('data-de="'.$de.'"', false)
                ->assertSee('value="'.$item['estado'].'"', false);
            $detalhe = $this->get(self::ROTA.'documentos/19')->assertOk()->assertViewHas('item', $item)
                ->assertSeeText($percurso)->assertSeeText($autor.' · ')->assertSeeText($titulo)
                ->assertSee('<p>'.e($titulo).'</p>', false)->assertSee('<p>'.e($estado).'</p>', false)
                ->assertSee('Texto livre <b>Teste</b>')->assertDontSee('<b>Teste</b>', false);
            if ($lang === 'en') {
                $detalhe->assertSeeText('Refresh')->assertSeeText('Current status')->assertSeeText('Department in charge')
                    ->assertSeeText('Submitted on')->assertSeeText('Last updated')->assertSeeText('View financial situation')
                    ->assertSeeText('Check the payment reference and fee before paying.')->assertDontSeeText('Pedido académico')
                    ->assertDontSeeText($disciplina)->assertDontSeeText('Percurso do documento');
            }
            $this->get('/estudante/respostas')->assertOk()->assertSeeText($servico)->assertSeeText($cadeira)
                ->assertSee('href="'.route('pedidos').'"', false);
        }
        Http::assertSentCount(12);
    }

    public function test_textos_automaticos_preservam_datas_salas_e_textos_dos_utilizadores(): void
    {
        app()->setLocale('en');
        $item = ['assunto' => 'Exame Especial', 'pedido_academico' => false] + $this->item('Ticket');
        $this->assertSame('Exame Especial', \App\Support\TextoAtendimento::assunto($item));
        $passo = ['autor' => 'Estudante', 'sector' => 'Secretaria', 'estado' => 'Submetido', 'mensagem' => 'Exame Especial'];
        $this->assertSame('Exame Especial', \App\Support\TextoAtendimento::mensagem($item, $passo));
        $automatico = ['autor' => 'SIGA', 'estado' => 'Marcado',
            'mensagem' => 'Prova marcada para 19/02/2027 às 08:15 · Sala B-001'] + $passo;
        $this->assertSame('Assessment scheduled for 19/02/2027 at 08:15 · Room B-001',
            \App\Support\TextoAtendimento::mensagem($this->item('Documento'), $automatico));
        $recebido = ['autor' => 'Tesouraria', 'sector' => 'Tesouraria', 'estado' => 'Recebido',
            'mensagem' => 'Recebido em Tesouraria.'];
        $this->assertSame('Received by Finance office.', \App\Support\TextoAtendimento::mensagem($item, $recebido));
    }

    public function test_documento_aparece_com_sector_historico_anexo_e_financas(): void
    {
        $this->entrar();
        $item = $this->item('Documento');
        $passo = ['id' => 1, 'autor' => 'Secretaria', 'sector' => 'Secretaria', 'data' => $item['criado_em'],
            'estado' => 'Recebido', 'mensagem' => '<b>Conteúdo</b>', 'interno' => 'Reservado'];
        Http::fake([
            self::API.'listar' => Http::response(['status' => true, 'data' => ['itens' => [$item]]]),
            self::API.'detalhe' => Http::response(['status' => true, 'data' => ['item' => $item, 'historico' => [$passo]]]),
            self::API.'anexo' => Http::response(['status' => true, 'data' => [
                'mime' => 'application/pdf', 'nome' => 'prova.pdf', 'ficheiro_base64' => base64_encode(self::PDF),
            ]]),
        ]);
        $this->get(self::ROTA.'documentos?email=outra@example.test')->assertOk()->assertSee('DT-19')
            ->assertSee('Registo Académico')->assertSee('data-as-ticket', false)->assertDontSee('teste-assistente');
        $this->get(self::ROTA.'documentos/19')->assertOk()->assertSee('Recebido')->assertSee('<b>Conteúdo</b>')
            ->assertDontSee('<b>Conteúdo</b>', false)->assertDontSee('Reservado')
            ->assertSee('Consultar situação financeira')->assertSee('Enviar resposta');
        $this->get(self::ROTA.'documentos/19/anexo')->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('prova.pdf')->assertContent(self::PDF);
        Http::assertSent(fn (Request $r) => $r['tipo'] === 'Documento' && $r['perfil'] === 'estudante'
            && $r['email'] === 'teste@example.test' && $r->hasHeader('Authorization', 'Bearer teste-assistente'));
    }

    public function test_ticket_exige_sector_preserva_revisao_e_reabre(): void
    {
        $this->entrar();
        $item = $this->item('Ticket');
        Http::fake([
            self::API.'criar' => Http::response(['status' => true, 'data' => ['item' => $item]]),
            self::API.'detalhe' => Http::response(['status' => true, 'data' => ['item' => $item, 'historico' => []]]),
            self::API.'reabrir' => Http::response(['status' => true, 'data' => ['item' => $item]]),
        ]);
        $rota = self::ROTA.'suporte/';
        $this->post($rota.'novo', ['pergunta' => 'Ajuda com a taxa', 'sector' => 'Tesouraria'])
            ->assertOk()->assertSee('Ajuda com a taxa')->assertSee('value="Tesouraria" selected', false)
            ->assertSee('Suporte geral')->assertSee('Recursos Humanos');
        $dados = ['chave' => self::CHAVE, 'assunto' => 'Prestação', 'categoria' => 'Pagamentos', 'mensagem' => 'Pedido de ajuda'];
        $this->postJson($rota.'criar', $dados)->assertUnprocessable()->assertJsonValidationErrors('sector');
        $this->postJson($rota.'criar', $dados + ['sector' => 'Incerto'])->assertUnprocessable();
        Http::assertNothingSent();
        $this->post($rota.'criar', $dados + ['sector' => 'Tesouraria', 'email' => 'outro@example.test', 'tipo' => 'Documento'])
            ->assertRedirect($rota.'19');
        $this->get($rota.'19')->assertOk()->assertSee('Reabrir ticket')->assertDontSee('Enviar resposta');
        $this->post($rota.'19/reabrir', ['versao' => '3', 'mensagem' => 'Persiste'])->assertRedirect($rota.'19');
        Http::assertSent(fn (Request $r) => $r->url() === self::API.'criar' && $r['tipo'] === 'Ticket'
            && $r['email'] === 'teste@example.test' && $r['sector'] === 'Tesouraria' && $r['chave'] === self::CHAVE);
        Http::assertSent(fn (Request $r) => $r->url() === self::API.'reabrir' && $r['versao'] === 3 && $r['id'] === 19);
    }

    public function test_pdf_validado_e_documento_segue_para_secretaria(): void
    {
        $this->entrar();
        Http::fake([self::API.'criar' => Http::response(['status' => true, 'data' => ['item' => $this->item('Documento')]])]);
        $dados = ['chave' => self::CHAVE, 'assunto' => 'Inscrição', 'categoria' => 'Entrega de documento', 'mensagem' => 'Em anexo', 'sector' => 'Tesouraria'];
        $rota = self::ROTA.'documentos/criar';
        $this->post($rota, $dados + ['ficheiro' => UploadedFile::fake()->createWithContent('prova.pdf', 'HTML')])->assertSessionHasErrors('ficheiro');
        Http::assertNothingSent();
        $this->post($rota, $dados + ['ficheiro' => UploadedFile::fake()->createWithContent('prova.pdf', self::PDF)])
            ->assertRedirect(self::ROTA.'documentos/19');
        Http::assertSent(fn (Request $r) => $r->hasFile('ficheiro', self::PDF, 'prova.pdf')
            && !str_contains($r->body(), 'Tesouraria'));
    }

    public function test_conflitos_e_respostas_de_outro_tipo_nao_expoem_dados(): void
    {
        $this->entrar();
        Http::fake([
            self::API.'responder' => Http::response(['message' => 'interno'], 409),
            self::API.'listar' => Http::response(['status' => true, 'data' => ['itens' => [$this->item('Documento')]]]),
        ]);
        $this->post(self::ROTA.'documentos/19/responder', ['versao' => 2, 'mensagem' => 'Olá'])->assertSessionHasErrors('atendimento');
        $this->get(self::ROTA.'suporte')->assertOk()->assertDontSee('DT-19')->assertDontSee('interno')->assertSee('Não foi possível confirmar');
    }
}
