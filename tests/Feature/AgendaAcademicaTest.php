<?php

namespace Tests\Feature;

use App\Support\SessaoPortal;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AgendaAcademicaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','session.driver'=>'array', 'logging.default'=>'null',
            'services.agenda.url'=>'https://agenda.example.test/api','services.agenda.token'=>'token-portal-ficticio',
            'constants.URL_BASE'=>'https://legado.example.test/api/','app.key'=>'base64:'.base64_encode(str_repeat('x',32))]);
        Http::preventStrayRequests();
    }

    private function sessao(string $perfil): array
    {
        $sessao = ['user'=>['email'=>'pessoa@example.test','nome'=>'Pessoa Fictícia','Admin'=>0]];
        if ($perfil !== 'funcionario') {
            $sessao[$perfil] = [['nome'=>'Pessoa Fictícia']];
        }
        if ($perfil === 'professor') {
            $sessao['user']['ProfessorStamp'] = 'p1';
        }
        return $sessao;
    }

    private function entrar(string $perfil, bool $representacao = false): void
    {
        $this->startSession();
        $sessao = $this->sessao($perfil);
        SessaoPortal::iniciar(app('session.store'), ['usuario' => [$sessao['user']]] + $sessao, [], $representacao);
    }

    public function test_consulta_transmite_apenas_a_identidade_da_sessao(): void
    {
        Http::fake([
            'agenda.example.test/api/agenda/consulta' => Http::response(['status'=>true,'data'=>['indicadores'=>['bolsa'=>null]]]),
            'agenda.example.test/api/discisplina_curso_estudenty' => Http::response(['status'=>false]),
            'agenda.example.test/api/post_financa' => Http::response(['status'=>false]),
        ]);
        $this->withSession($this->sessao('estudante'))
            ->getJson('/agenda/consulta?inicio=2026-12-01&fim=2027-01-01&email=outra@example.test&perfil=funcionario')
            ->assertOk()->assertJsonPath('data.indicadores.bolsa', null);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://agenda.example.test/api/agenda/consulta'
            && $r->hasHeader('Authorization','Bearer token-portal-ficticio')
            && $r['email'] === 'pessoa@example.test' && $r['perfil'] === 'estudante');
    }

    public function test_plano_inscricoes_e_movimentos_sao_separados_e_nao_expoem_registos(): void
    {
        Http::fake([
            'agenda.example.test/api/agenda/consulta' => Http::response(['status'=>true,'data'=>[
                'indicadores'=>['disciplinas'=>1,'aprovadas'=>null,'reprovadas'=>null,'turmas_docente'=>[],
                    'propinas_pagas'=>20,'propinas_a_pagar'=>0,'bolsa'=>10],
            ]]),
            'agenda.example.test/api/discisplina_curso_estudenty' => Http::response(['status'=>true,'data'=>[
                ['Curso'=>'LEC','Disciplina'=>'Álgebra'],['Curso'=>'lec','Disciplina'=>' ÁLGEBRA '],
                ['Curso'=>'LEC','Disciplina'=>'Redes'],['Curso'=>'LTI','Disciplina'=>'Álgebra'],
            ]]),
            'agenda.example.test/api/post_financa' => Http::response(['status'=>true,'data'=>[
                'saldos'=>[['debito'=>'30.00','credito'=>0,'saldo'=>10]],
                'lista_pagamentos'=>[['descricao'=>'Adição de fundos','referencia'=>'ref-privada']],
            ]]),
        ]);
        $sessao = $this->sessao('estudante') + ['professor'=>[['nome'=>'Pessoa Fictícia']]];
        $this->withSession($sessao)
            ->getJson('/agenda/consulta?inicio=2026-12-01&fim=2027-01-01&email=outra@example.test&perfil=professor')
            ->assertOk()->assertJsonPath('data.indicadores.disciplinas_plano',3)
            ->assertJsonPath('data.indicadores.disciplinas',1)->assertJsonPath('data.indicadores.aprovadas',null)
            ->assertJsonPath('data.indicadores.propinas_pagas',20)->assertJsonPath('data.indicadores.movimentos_pagos','30.00')
            ->assertJsonPath('data.indicadores.movimentos_por_pagar',0)->assertJsonPath('data.indicadores.bolsa',10)
            ->assertDontSee('ref-privada')->assertDontSee('Redes');
        Http::assertSentCount(3);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(),'/agenda/consulta') && $r['perfil'] === 'estudante');
        foreach (['post_financa','discisplina_curso_estudenty'] as $rota) {
            Http::assertSent(fn (Request $r) => str_ends_with($r->url(),'/'.$rota) && !$r->hasHeader('Authorization')
                && $r->data() === ['email'=>\App\Classes\Tools::aesEncriptar('pessoa@example.test')]);
        }
    }

    public function test_falha_parcial_nao_elimina_a_agenda_nem_inventa_zeros(): void
    {
        Http::fake([
            'agenda.example.test/api/agenda/consulta' => Http::response(['status'=>true,'data'=>[
                'indicadores'=>['disciplinas'=>7,'propinas_a_pagar'=>100], 'eventos'=>[['title'=>'Aula']],
            ]]),
            'agenda.example.test/api/discisplina_curso_estudenty' => Http::response('indisponível',503),
            'agenda.example.test/api/post_financa' => Http::response(['status'=>true,'data'=>[
                'saldos'=>[['debito'=>0,'credito'=>null]],
            ]]),
        ]);
        $this->withSession($this->sessao('estudante'))
            ->getJson('/agenda/consulta?inicio=2026-12-01&fim=2027-01-01')
            ->assertOk()->assertJsonPath('data.eventos.0.title','Aula')->assertJsonPath('data.indicadores.disciplinas',7)
            ->assertJsonPath('data.indicadores.propinas_a_pagar',100)->assertJsonPath('data.indicadores.movimentos_pagos',0)
            ->assertJsonMissingPath('data.indicadores.disciplinas_plano')->assertJsonMissingPath('data.indicadores.movimentos_por_pagar');
    }

    public function test_so_carrega_os_complementos_depois_de_autorizar_os_indicadores_do_estudante(): void
    {
        Http::fake(['agenda.example.test/api/agenda/consulta' => Http::sequence()
            ->push(['status'=>false],403)
            ->push(['status'=>true,'data'=>['indicadores'=>null]])
            ->push(['status'=>true,'data'=>['indicadores'=>['disciplinas'=>2]]])
        ]);
        $url = '/agenda/consulta?inicio=2026-12-01&fim=2027-01-01';
        $this->withSession($this->sessao('estudante') + ['professor'=>[['nome'=>'Docente']]])->getJson($url)->assertForbidden();
        $this->getJson($url.'&incluir_indicadores=0')->assertOk();
        $this->getJson($url.'&vista_agenda=professor')->assertOk()->assertJsonMissingPath('data.indicadores.disciplinas_plano');
        Http::assertSentCount(3);
    }

    public function test_consulta_recupera_de_falha_rapida_sem_repetir_erros_http(): void
    {
        Http::fake(['agenda.example.test/api/agenda/consulta' => Http::sequence()
            ->pushFailedConnection('cURL error 28: tempo de ligação esgotado')
            ->push(['status'=>true,'data'=>['eventos'=>[['title'=>'Aula']]]])
            ->push(['status'=>false],403)]);
        $url = '/agenda/consulta?inicio=2026-12-21&fim=2027-03-22';
        $this->withSession($this->sessao('professor'))->getJson($url)
            ->assertOk()->assertJsonPath('data.eventos.0.title', 'Aula');
        Http::assertSentCount(2);
        $this->getJson($url)->assertForbidden();
        Http::assertSentCount(3);
    }

    public function test_timeout_persistente_da_consulta_e_limitado_e_nao_expoe_detalhes(): void
    {
        Http::fake(['agenda.example.test/*' => Http::failedConnection('cURL error 28: diagnostico-interno')]);
        $this->withSession($this->sessao('professor'))
            ->getJson('/agenda/consulta?inicio=2026-12-21&fim=2026-12-28&incluir_indicadores=0')
            ->assertServiceUnavailable()->assertJsonPath('codigo', 'tempo_esgotado')
            ->assertJsonPath('message', 'A Agenda Académica demorou demasiado a responder.')
            ->assertDontSeeText('diagnostico-interno');
        Http::assertSentCount(2);
    }

    public function test_nao_repete_gravacoes_quando_falha_a_ligacao(): void
    {
        Http::fake(['agenda.example.test/*' => Http::failedConnection('cURL error 56: falha na recepção')]);
        $this->entrar('professor');
        $this->postJson('/agenda/disponibilidade', ['faixa_id'=>3, 'disponivel'=>true])->assertServiceUnavailable();
        $this->postJson('/agenda/privacidade', ['partilhar_aniversario'=>false])->assertServiceUnavailable();
        Http::assertSentCount(2);
    }

    public function test_sessao_e_intervalo_sao_obrigatorios(): void
    {
        Http::fake();
        $this->getJson('/agenda/consulta?inicio=2026-12-01&fim=2027-01-01')->assertUnauthorized();
        $this->withSession($this->sessao('funcionario'))->getJson('/agenda/consulta?inicio=2025-01-01&fim=2027-01-01')->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_credencial_nunca_e_transmitida_por_http_externo_ou_url_com_userinfo(): void
    {
        Http::fake();
        $this->withSession($this->sessao('professor'));
        foreach (['http://agenda.example.test/api', 'https://usuario@agenda.example.test/api',
            'https://agenda.example.test/api?rota=1', '//agenda.example.test', '/api'] as $base) {
            config(['services.agenda.url'=>$base]);
            $this->getJson('/agenda/consulta?inicio=2026-12-01&fim=2027-01-01')
                ->assertServiceUnavailable()->assertSeeText('AGENDA_API_URL');
        }
        Http::assertNothingSent();
        $this->assertSame('http://127.0.0.1:8888/api', \App\Support\AgendaEndpoint::url('http://127.0.0.1:8888/api/'));
        $this->app->detectEnvironment(fn () => 'production');
        $this->assertNull(\App\Support\AgendaEndpoint::url('http://127.0.0.1:8888/api'));
    }

    public function test_disponibilidade_so_pelo_docente_titular(): void
    {
        Http::fake(['agenda.example.test/*' => Http::response(['status'=>true, 'data'=>['periodos'=>[['id'=>6]]]])]);
        $this->entrar('professor', true);
        $this->postJson('/agenda/disponibilidade',['faixa_id'=>6,'disponivel'=>true])->assertForbidden();
        $this->getJson('/agenda/consulta?inicio=2026-12-01&fim=2027-01-01')->assertOk()->assertJsonMissingPath('data.periodos');
        $this->entrar('professor');
        $this->getJson('/agenda/consulta?inicio=2026-12-01&fim=2027-01-01')->assertOk()->assertJsonPath('data.periodos.0.id', 6);
        Http::assertSentCount(2);
    }

    public function test_recusa_disponibilidade_ao_estudante(): void
    {
        Http::fake();
        $this->withSession($this->sessao('estudante'))->postJson('/agenda/disponibilidade',['faixa_id'=>6,'disponivel'=>true])->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_respeita_periodo_encerrado_e_credencial_em_falta(): void
    {
        Http::fake(['agenda.example.test/*' => Http::response(['status'=>false],409)]);
        $this->entrar('professor');
        $this->postJson('/agenda/disponibilidade',['faixa_id'=>6,'disponivel'=>true])->assertConflict();
        config(['services.agenda.token'=>null]);
        $this->getJson('/agenda/consulta?inicio=2026-12-01&fim=2027-01-01')
            ->assertServiceUnavailable()->assertSeeText('AGENDA_API_TOKEN no Portal');
        Http::assertSentCount(1);
    }

    public function test_distingue_falhas_de_instalacao_e_credencial_da_api(): void
    {
        Http::fake(['agenda.example.test/*' => Http::sequence()
            ->push(['message' => 'diagnostico-interno'], 401)
            ->push('diagnostico-interno', 404)
            ->push(['status' => false, 'message' => 'A agenda ainda não está configurada.'], 503)
            ->push(['status' => false, 'message' => 'diagnostico-interno'], 503)
            ->push(['message' => 'diagnostico-interno'], 404)]);
        $this->entrar('professor');
        $consulta = '/agenda/consulta?inicio=2026-12-01&fim=2027-01-01';
        $this->getJson($consulta)->assertStatus(502)->assertSeeText('coincide no Portal e na API')->assertDontSeeText('diagnostico-interno');
        $this->getJson($consulta)->assertStatus(502)->assertSeeText('rotas da Agenda')->assertDontSeeText('diagnostico-interno');
        $this->getJson($consulta)->assertServiceUnavailable()->assertSeeText('AGENDA_API_TOKEN nesse servidor');
        $this->getJson($consulta)->assertServiceUnavailable()->assertDontSeeText('AGENDA_API_TOKEN')->assertDontSeeText('diagnostico-interno');
        $this->postJson('/agenda/disponibilidade', ['faixa_id' => 6, 'disponivel' => true])
            ->assertStatus(502)->assertDontSeeText('rotas da Agenda')->assertDontSeeText('diagnostico-interno');
    }

    public function test_explica_somente_causas_conhecidas_da_validacao_institucional(): void
    {
        $falha = ['message' => 'Não foi possível validar a base da instituição para a Agenda Académica.'];
        $causas = [
            'configuracao' => 'incompleta ou inválida',
            'ligacao' => 'consultar o SQL Server',
            'base-divergente' => 'base de dados diferente',
            'procedimento' => 'permissões da conta da API',
            'instituicao' => 'exactamente uma instituição',
            'valor-interno-desconhecido' => 'não conseguiu validar a base de dados',
            '' => 'não conseguiu validar a base de dados',
        ];
        $sequencia = Http::sequence();
        foreach (array_keys($causas) as $causa) {
            $sequencia->push($falha, 503, $causa === '' ? [] : ['X-Agenda-Diagnostico' => $causa]);
        }
        $sequencia->push(['message' => 'detalhe-tecnico'], 503, ['X-Agenda-Diagnostico' => 'ligacao']);
        Http::fake(['agenda.example.test/*' => $sequencia]);

        $this->withSession($this->sessao('professor'));
        $consulta = '/agenda/consulta?inicio=2026-12-01&fim=2027-01-01';
        foreach ($causas as $texto) {
            $resposta = $this->getJson($consulta)->assertServiceUnavailable();
            $this->assertStringContainsString($texto, $resposta->json('message'));
            $this->assertStringNotContainsString('valor-interno-desconhecido', $resposta->getContent());
        }
        $this->getJson($consulta)->assertServiceUnavailable()
            ->assertJsonPath('message', 'A API da Agenda está indisponível. Tente novamente mais tarde.');
    }
    public function test_funcionario_pode_revogar_partilha_no_proprio_perfil(): void
    {
        Http::fake(['agenda.example.test/*' => Http::response(['status'=>true,'data'=>['partilhar_aniversario'=>false]])]);
        $this->entrar('funcionario');
        $this->get('/perfil')->assertOk()
            ->assertSee('data-privacidade', false)->assertSee('apenas_privacidade=1', false)
            ->assertSee('name="partilhar_aniversario" aria-describedby="ambito-aniversario" checked disabled', false)
            ->assertSee('só os outros funcionários')->assertDontSee('só os outros docentes')
            ->assertSee('data-carregamento', false);
        $this->postJson('/agenda/privacidade',['partilhar_aniversario'=>false,'perfil'=>'professor'])->assertOk();
        Http::assertSent(fn (Request $r) => $r['email'] === 'pessoa@example.test' && $r['perfil'] === 'funcionario' && $r['partilhar_aniversario'] === false);
    }

    public function test_perfil_le_so_a_preferencia_da_conta_sem_carregar_eventos_nem_consultar_financas(): void
    {
        $this->entrar('estudante');
        $dados = ['aniversarios_restritos' => true, 'eventos' => [['title' => 'Privado']],
            'indicadores' => ['bolsa' => 30]];
        Http::fake(['agenda.example.test/api/agenda/consulta' => Http::sequence()
            ->push(['status' => true, 'data' => $dados])
            ->push(['status' => true, 'data' => $dados + ['partilhar_aniversario' => true]])
            ->push(['status' => true, 'data' => $dados + ['partilhar_aniversario' => false]])
            ->push(['status' => true, 'data' => ['partilhar_aniversario' => true]])]);
        $url = '/agenda/consulta?inicio=2026-12-24&fim=2026-12-25&apenas_privacidade=1&incluir_indicadores=1';
        foreach ([true, true, false] as $esperado) {
            $this->getJson($url)->assertOk()->assertExactJson(['data' => ['partilhar_aniversario' => $esperado]]);
        }
        $this->getJson($url)->assertServiceUnavailable()
            ->assertJsonPath('message', 'A preferência de aniversário ficará disponível após a actualização da API da Agenda.');
        Http::assertSentCount(4);
        Http::assertSent(fn (Request $r) => $r['apenas_privacidade'] === true && $r['incluir_indicadores'] === false
            && $r['incluir_aniversarios'] === false && $r['perfil'] === 'estudante');
    }

    public function test_so_mostra_aniversarios_de_uma_api_que_respeita_a_turma_e_o_perfil(): void
    {
        $this->entrar('estudante');
        $aniversario = ['title' => 'Aniversário de Colega', 'tipo' => 'Aniversário'];
        $dados = ['eventos' => [$aniversario, ['title' => 'Aula']], 'actual' => $aniversario, 'proximo' => $aniversario];
        Http::fake(['agenda.example.test/api/agenda/consulta' => Http::sequence()
            ->push(['status' => true, 'data' => $dados])
            ->push(['status' => true, 'data' => $dados + ['aniversarios_restritos' => true]])]);
        $url = '/agenda/consulta?inicio=2026-12-24&fim=2026-12-25&aniversarios_restritos=1';
        $this->getJson($url)->assertOk()->assertDontSee('Colega')->assertJsonPath('data.eventos.0.title', 'Aula')
            ->assertJsonPath('data.actual', null)->assertJsonPath('data.proximo', null);
        $this->getJson($url)->assertOk()->assertJsonCount(2, 'data.eventos')
            ->assertJsonPath('data.eventos.0.tipo', 'Aniversário')->assertJsonPath('data.proximo.title', 'Aniversário de Colega');
    }

    public function test_conta_mista_explicita_os_destinatarios_e_marca_a_partilha_por_omissao(): void
    {
        $this->startSession();
        SessaoPortal::iniciar(app('session.store'), [
            'usuario' => [['email' => 'conta@example.test', 'nome' => 'Conta múltipla']],
            'estudante' => [['nome' => 'Estudante fictício']], 'professor' => [['nome' => 'Docente fictício']],
        ], []);
        foreach (['estudante', 'professor'] as $perfil) {
            $this->get('/perfil?vista_agenda='.$perfil)->assertOk()
                ->assertSee('só os colegas da mesma turma e do mesmo ano de frequência no ano lectivo do aniversário')->assertSee('só os outros docentes')
                ->assertDontSee('só os outros funcionários')->assertSee('A escolha aplica-se a todos os seus perfis.')
                ->assertSee('name="partilhar_aniversario" aria-describedby="ambito-aniversario" checked disabled', false)
                ->assertSee('agenda/consulta?vista_agenda='.$perfil.'&amp;apenas_privacidade=1', false);
        }
        Http::assertNothingSent();
    }

    public function test_representacao_nao_revela_aniversarios_nem_pode_activar_a_partilha(): void
    {
        $this->entrar('professor', true);
        Http::fake(['agenda.example.test/api/agenda/consulta' => Http::response(['status' => true, 'data' => [
            'aniversarios_restritos' => true, 'partilhar_aniversario' => true,
            'eventos' => [['tipo' => 'Aniversário', 'title' => 'Reservado'], ['tipo' => 'Exame', 'title' => 'Exame']],
        ]])]);
        $this->get('/perfil')->assertOk()->assertDontSee('data-privacidade', false)->assertSeeText('Só o titular');
        $this->postJson('/agenda/privacidade', ['partilhar_aniversario' => true])->assertForbidden();
        $url = '/agenda/consulta?inicio=2026-12-24&fim=2026-12-25';
        $this->getJson($url.'&apenas_privacidade=1')->assertForbidden();
        $this->getJson($url)->assertOk()->assertJsonMissingPath('data.partilhar_aniversario')
            ->assertDontSee('Reservado')->assertJsonPath('data.eventos.0.title', 'Exame');
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r['incluir_aniversarios'] === false);
    }

    public function test_inicio_e_avisos_da_agenda_seguem_a_lingua_da_sessao(): void
    {
        Schema::create('events', function ($t) {
            $t->id();
        });
        Http::fake([
            '*get_edicaoprecadastro' => Http::response(['message' => [['Bonus' => 50, 'Fim' => now()->addDay()->toDateString()]]]),
            'agenda.example.test/api/agenda/consulta' => Http::response([], 504),
        ]);
        foreach ([
            'en' => ['Invite friends and earn bonuses!', 'Academic performance', 'Next event', 'Try again', 'The academic calendar took too long to respond.'],
            'es' => ['¡Invite a sus amigos y gane bonificaciones!', 'Rendimiento académico', 'Próximo evento', 'Volver a intentar', 'El calendario académico tardó demasiado en responder.'],
            'fr' => ['Invitez vos amis et gagnez des primes !', 'Résultats scolaires', 'Prochain événement', 'Réessayer', 'Le calendrier universitaire a mis trop de temps à répondre.'],
            'pt' => ['Convide amigos e ganhe bónus!', 'Desempenho académico', 'Próximo evento', 'Tentar novamente', 'A Agenda Académica demorou demasiado a responder.'],
        ] as $lang => [$convite, $academico, $proximo, $repetir, $erro]) {
            $this->withSession($this->sessao('estudante') + ['locale' => $lang]);
            $pagina = $this->get('/home')->assertOk()->assertSeeText($convite)->assertSeeText($academico)
                ->assertSeeText($proximo)->assertSeeText($repetir)->assertSeeText('50')->assertDontSee(':bonus');
            if ($lang === 'pt') {
                $pagina->assertDontSee('window.sigaTextosAgenda');
            } else {
                $pagina->assertSee('window.sigaTextosAgenda')->assertDontSeeText('Convide amigos e ganhe bónus!');
                $this->assertSame($repetir, __('agenda')['Tentar novamente']);
            }
            $this->getJson('/agenda/consulta?inicio=2026-12-28&fim=2027-01-04')
                ->assertServiceUnavailable()->assertJsonPath('codigo', 'tempo_esgotado')->assertJsonPath('message', $erro);
        }
        Http::assertSentCount(8);
    }

    public function test_legendas_dos_filtros_nao_mudam_as_chaves_nem_os_acessos(): void
    {
        Http::fake(['agenda.example.test/api/agenda/consulta' => Http::response(['status' => true, 'data' => [
            'indicadores' => [
                'permissoes' => ['academico' => true, 'financeiro' => false],
                'opcoes' => [['curso' => 'Mestrado', 'periodo' => 'Diurno']],
                'carga' => [['disciplina' => 'CONTROLO AUTOMÁTICO I', 'minutos_realizados' => 120]],
                'bolsa' => 2000,
            ],
        ]])]);
        $this->withSession($this->sessao('funcionario') + ['locale' => 'en'])
            ->getJson('/agenda/consulta?inicio=2026-12-28&fim=2027-01-04')
            ->assertOk()->assertJsonPath('data.indicadores.opcoes.0.curso', 'Mestrado')
            ->assertJsonPath('data.indicadores.carga.0.disciplina', 'CONTROLO AUTOMÁTICO I')
            ->assertJsonPath('data.indicadores.carga.0.legendas.disciplina', 'Automatic Control I')
            ->assertJsonPath('data.indicadores.carga.0.minutos_realizados', 120)
            ->assertJsonMissingPath('data.indicadores.bolsa');
    }

    public function test_home_do_docente_junta_eventos_existentes_e_nova_agenda(): void
    {
        Schema::create('events',function ($t) {
            $t->id(); $t->string('title'); $t->string('description'); $t->dateTime('start'); $t->dateTime('end');
        });
        DB::table('events')->insert(['title'=>'Acto geral','description'=>'Exemplo','start'=>'2026-12-21 07:00:00','end'=>'2026-12-21 08:00:00']);
        Http::fake([
            '*get_edicaoprecadastro'=>Http::response(['message'=>[]]),
            '*teacher_alert'=>Http::response(['message'=>[['descricao'=>'Aula anterior','inicio'=>'2026-12-22 07:00:00','termino'=>'2026-12-22 08:00:00']]]),
        ]);
        $this->withSession($this->sessao('professor'))->get('/home')->assertOk()->assertSee('Acto geral')->assertSee('Aula anterior')
            ->assertSee('data-agenda',false)->assertSee('data-repetir-consulta',false)->assertSee('data-mensagem-erro',false)
            ->assertSee('data-disponibilidades',false)->assertSee('data-academico',false)->assertSee('data-carga',false)
            ->assertSee('data-filtro-turma',false)->assertDontSee('data-financeiro',false)->assertDontSee('Situação financeira');
        Http::assertSentCount(2);
    }
}
