<?php

namespace Tests\Feature;

use App\Support\SessaoPortal;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class SalaAulaTest extends TestCase
{
    private const API = 'https://agenda.example.test/api/agenda/sala';
    private const PDF = "%PDF-1.5\nexemplo\n%%EOF";

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null, 'session.driver' => 'array', 'logging.default' => 'null',
            'services.agenda.url' => 'https://agenda.example.test/api', 'services.agenda.token' => 'token-sala-ficticio',
            'app.key' => 'base64:'.base64_encode(str_repeat('z', 32)),
        ]);
        Http::preventStrayRequests();
        $this->withoutVite();
    }

    private function entrar(string $perfil = 'estudante', bool $representacao = false): void
    {
        $this->startSession();
        $dados = ['usuario' => [['email' => 'conta@example.test','Admin' => 0]]];
        if ($perfil !== 'funcionario') {
            $dados[$perfil] = [['nome' => 'Conta de teste']];
        }
        SessaoPortal::iniciar(app('session.store'), $dados, [], $representacao);
    }

    public function test_portal_apresenta_sala_apenas_aos_participantes_e_publicacao_ao_docente(): void
    {
        foreach (['professor','estudante','funcionario'] as $perfil) {
            foreach ([true,false] as $representacao) {
                $this->entrar($perfil, $representacao);
                request()->setLaravelSession(app('session.store'));
                $view = $this->view('agenda.calendario', ['events' => [], 'perfilAgenda' => $perfil, 'perfisAgenda' => [$perfil => 'Teste']]);
                if ($representacao || $perfil === 'funcionario') {
                    $view->assertDontSee('data-sala-aula', false);
                } else {
                    $view->assertSee('data-sala-aula', false)->assertSee('data-sala-form="mensagem"', false)
                        ->assertSee('agenda/sala?vista_agenda='.$perfil, false)->assertDontSee('token-sala-ficticio');
                    if ($perfil === 'professor') {
                        $view->assertSee('data-sala-form="material"', false)->assertSee('data-sala-form="tarefa"', false)
                            ->assertSee('data-sala-remocao', false)->assertSee('agenda/sala/remover?vista_agenda=professor', false)
                            ->assertSee('Seleccione uma aula futura')->assertSee('data-sala-sumario', false)
                            ->assertSee('data-sumario-form', false)->assertSee('agenda/sala/sumario?vista_agenda=professor', false);
                    } else {
                        $view->assertDontSee('data-sala-form="material"', false)->assertDontSee('data-sala-form="tarefa"', false)
                            ->assertDontSee('data-sala-remocao', false)->assertDontSee('agenda/sala/remover', false)
                            ->assertDontSee('Seleccione uma aula futura')->assertDontSee('data-sumario-form', false)
                            ->assertDontSee('agenda/sala/sumario', false);
                    }
                }
            }
        }
    }

    public function test_sumario_so_aceita_o_docente_titular_e_exige_dados_coerentes(): void
    {
        $rota = '/agenda/sala/sumario';
        $dados = ['evento_id'=>5,'versao'=>0,'situacao'=>'Dada','minutos'=>45,'sumario'=>'As funções.'];
        $this->getJson($rota.'?evento_id=5')->assertUnauthorized();
        $this->postJson($rota, $dados)->assertUnauthorized();
        foreach ([['professor',true],['estudante',false],['funcionario',false]] as [$perfil,$representacao]) {
            $this->entrar($perfil, $representacao);
            $this->getJson($rota.'?evento_id=5&vista_agenda=professor')->assertForbidden();
            $this->postJson($rota, $dados)->assertForbidden();
        }
        $this->entrar('professor');
        foreach ([['evento_id'=>0],['versao'=>null],['versao'=>-1],['situacao'=>'Confirmado'],
            ['sumario'=>' '],['sumario'=>str_repeat('a',4001)],['minutos'=>0],['situacao'=>'Parcial'],
            ['situacao'=>'Parcial','justificacao'=>'Teste','minutos'=>0],
            ['situacao'=>'NaoDada','minutos'=>0],['situacao'=>'NaoDada','justificacao'=>'Teste']] as $alteracao) {
            $this->postJson($rota, $alteracao + $dados)->assertUnprocessable();
        }
        Http::assertNothingSent();
    }

    public function test_consulta_corrige_e_reenvia_sumario_sem_poder_confirmar_ou_trocar_de_aula(): void
    {
        $rota = '/agenda/sala/sumario';
        $aula = ['evento_id'=>5,'duracao'=>45,'versao'=>2,'situacao'=>'Parcial','minutos'=>35,
            'sumario'=>'As funções.','justificacao'=>'Avaria','observacao'=>'Indique o exercício.'];
        Http::fake([self::API.'/sumario' => Http::sequence()
            ->push(['status'=>true,'data'=>['estado'=>'Devolvido','pode_submeter'=>true,'privado'=>'interno'] + $aula])
            ->push(['status'=>true,'data'=>['estado'=>'Submetido','pode_submeter'=>false,'versao'=>3] + $aula])
            ->push(['status'=>false,'message'=>'interno'],409)
            ->push(['status'=>true,'data'=>['evento_id'=>9,'estado'=>'Confirmado','pode_submeter'=>false] + $aula])
            ->push(['status'=>true,'data'=>['estado'=>'Confirmado','pode_submeter'=>true] + $aula])]);
        $this->entrar('professor');
        $this->getJson($rota.'?evento_id=5&acao=Submeter')->assertOk()->assertDontSee('interno')
            ->assertHeader('Cache-Control','no-store, private')->assertJsonPath('data.pode_submeter',true)
            ->assertJsonPath('data.observacao','Indique o exercício.');
        Http::assertSent(fn(Request $r) => $r->method()==='POST' && $r['acao']==='Consultar');
        $post = ['versao'=>'2','minutos'=>'35','sumario'=>'As funções. Exercício 1.','email'=>'outra',
            'perfil'=>'estudante','acao'=>'Confirmar','estado'=>'Confirmado'] + $aula;
        $this->postJson($rota,$post)->assertOk()->assertJsonPath('data.estado','Submetido')
            ->assertJsonPath('data.versao',3)->assertJsonPath('data.pode_submeter',false);
        Http::assertSent(fn(Request $r) => $r->url()===self::API.'/sumario' && $r['acao']==='Submeter'
            && $r['email']==='conta@example.test' && $r['perfil']==='professor' && $r['versao']===2
            && $r['minutos']===35 && $r['sumario']===$post['sumario'] && !isset($r['estado'],$r['observacao'],$r['duracao']));
        $this->postJson($rota,$post)->assertConflict()->assertDontSee('interno');
        $this->getJson($rota.'?evento_id=5')->assertStatus(503);
        $this->getJson($rota.'?evento_id=5')->assertOk()->assertJsonPath('data.pode_submeter',false);
    }

    public function test_nao_dada_exige_justificacao_e_envia_zero_minutos_sem_sumario(): void
    {
        $aula = ['evento_id'=>5,'situacao'=>'NaoDada','minutos'=>0,'justificacao'=>'Interrupção da energia.'];
        Http::fake([self::API.'/sumario'=>Http::response(['status'=>true,
            'data'=>['estado'=>'Submetido','pode_submeter'=>false,'duracao'=>45,'versao'=>1] + $aula])]);
        $this->entrar('professor');
        $this->postJson('/agenda/sala/sumario', ['versao'=>0] + $aula)->assertOk();
        Http::assertSent(fn(Request $r)=> $r['situacao']==='NaoDada' && $r['minutos']===0
            && $r['justificacao']===$aula['justificacao'] && empty($r['sumario']));
    }

    public function test_historico_indica_sumarios_devolvidos_so_ao_docente(): void
    {
        $aula = ['evento_id'=>5,'disciplina'=>'Álgebra','turma'=>'T1','sala'=>'A1','estado'=>'Previsto',
            'inicio'=>'2026-02-14T08:30:00Z','fim'=>'2026-02-14T09:10:00Z','mensagens'=>0,'tarefas'=>0,'materiais'=>0];
        Http::fake([self::API.'/historico'=>Http::response(['status'=>true,'data'=>['mais'=>false,'aulas'=>[
            ['estado_sumario'=>'Devolvido'] + $aula,
            ['evento_id'=>6,'estado_sumario'=>'Confirmado','situacao'=>'NaoDada'] + $aula,
        ]]])]);
        $this->entrar('professor');
        $this->get('/agenda/historico')->assertOk()->assertSee('Corrigir sumário')->assertSee('Ver sumário')
            ->assertSee('data-abrir-sumario="5"',false)->assertSee('Devolvido para correcção')->assertSee('Não dada');
        $this->entrar('estudante');
        $this->get('/agenda/historico')->assertOk()->assertDontSee('Devolvido')->assertDontSee('data-abrir-sumario',false)
            ->assertDontSee('data-sumario-form',false)->assertSee('Não dada');
    }

    public function test_preparacao_apenas_com_permissao_da_api_para_o_docente_da_aula(): void
    {
        $aula = ['evento_id'=>5, 'aberta'=>false, 'tarefas'=>[], 'mensagens'=>[], 'materiais'=>[]];
        Http::fake([self::API => Http::sequence()
            ->push(['status'=>true, 'data'=>$aula + ['preparacao'=>true]])
            ->push(['status'=>true, 'data'=>$aula])
            ->push(['status'=>true, 'data'=>$aula + ['preparacao'=>true]])]);
        $this->entrar('professor');
        $this->getJson('/agenda/sala?evento_id=5')->assertOk()
            ->assertJsonPath('data.preparacao',true)->assertJsonPath('data.aberta',false);
        $this->getJson('/agenda/sala?evento_id=5&preparacao=1')->assertOk()->assertJsonPath('data.preparacao',false);
        $this->entrar();
        $this->getJson('/agenda/sala?evento_id=5')->assertOk()->assertJsonPath('data.preparacao',false);
    }

    public function test_remocao_so_e_apresentada_ao_docente_autorizado_e_na_janela_de_escrita(): void
    {
        $aula = ['evento_id'=>5, 'tarefas'=>[], 'mensagens'=>[], 'materiais'=>[
            ['id'=>7, 'pode_remover'=>true, 'UsuarioStamp'=>'interno'], ['id'=>8, 'pode_remover'=>false], ['id'=>9],
        ]];
        Http::fake([self::API => Http::sequence()
            ->push(['status'=>true, 'data'=>$aula + ['aberta'=>false,'preparacao'=>true]])
            ->push(['status'=>true, 'data'=>$aula + ['aberta'=>true]])
            ->push(['status'=>true, 'data'=>$aula + ['aberta'=>false]])
            ->push(['status'=>true, 'data'=>$aula + ['aberta'=>true]])]);
        $this->entrar('professor');
        foreach ([true,true,false,false] as $i => $pode) {
            if ($i === 3) {
                $this->entrar('estudante');
            }
            $this->getJson('/agenda/sala?evento_id=5')->assertOk()->assertDontSee('interno')
                ->assertJsonPath('data.materiais.0.pode_remover', $pode)
                ->assertJsonPath('data.materiais.1.pode_remover', false)
                ->assertJsonPath('data.materiais.2.pode_remover', false);
        }
    }

    public function test_remover_valida_identidade_aula_material_e_confirmacao_da_api(): void
    {
        $rota = '/agenda/sala/remover';
        $dados = ['evento_id'=>5, 'material_id'=>7];
        Http::fake([self::API.'/remover' => Http::sequence()
            ->push(['status'=>true,'data'=>['id'=>7]])
            ->push(['status'=>false],404)->push(['status'=>false],409)
            ->push(['status'=>true,'data'=>['id'=>99]])]);
        $this->postJson($rota, $dados)->assertUnauthorized();
        foreach ([['estudante',false],['professor',true],['funcionario',false]] as [$perfil,$representacao]) {
            $this->entrar($perfil,$representacao);
            $this->postJson($rota, $dados)->assertForbidden();
        }
        $this->entrar('professor');
        $this->getJson($rota.'?evento_id=5&material_id=7')->assertStatus(405);
        $this->postJson($rota, ['evento_id'=>5])->assertUnprocessable();
        $this->postJson($rota, ['evento_id'=>0, 'material_id'=>7])->assertUnprocessable();
        Http::assertNothingSent();
        $this->postJson($rota, $dados + ['email'=>'outro','perfil'=>'estudante','tarefa_id'=>12])
            ->assertOk()->assertExactJson(['data'=>['id'=>7]]);
        Http::assertSent(fn(Request $r) => $r->method()==='POST' && $r->url()===self::API.'/remover'
            && $r['perfil']==='professor' && $r['email']==='conta@example.test'
            && $r['evento_id']===5 && $r['material_id']===7 && !isset($r['tarefa_id']));
        $this->postJson($rota, $dados)->assertNotFound();
        $this->postJson($rota, $dados)->assertConflict();
        $this->postJson($rota, $dados)->assertStatus(503);
    }

    public function test_bloqueia_visitante_representacao_funcionario_e_troca_de_perfil(): void
    {
        $this->getJson('/agenda/sala?evento_id=5')->assertUnauthorized();
        $this->entrar('professor', true);
        $this->getJson('/agenda/sala?evento_id=5')->assertForbidden();
        $this->postJson('/agenda/sala/mensagem', ['evento_id'=>5,'texto'=>'A'])->assertForbidden();
        $this->postJson('/agenda/sala/tarefa', ['evento_id'=>5,'titulo'=>'A'])->assertForbidden();
        $this->getJson('/agenda/sala/descarregar?evento_id=5&material_id=2')->assertForbidden();
        $this->entrar('funcionario');
        $this->getJson('/agenda/sala?evento_id=5')->assertForbidden();
        $this->entrar();
        $this->getJson('/agenda/sala?evento_id=5&vista_agenda=professor')->assertForbidden();
        $this->postJson('/agenda/sala/tarefa', ['evento_id'=>5,'titulo'=>'A'])->assertForbidden();
        $this->postJson('/agenda/sala/material', ['evento_id'=>5])->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_sala_usa_identidade_da_sessao_e_nao_expoe_dados_internos(): void
    {
        $this->entrar();
        Http::fake([self::API => Http::response(['status'=>true, 'data'=>[
            'evento_id'=>5,'aberta'=>false,'mais'=>true,'docente_stamp'=>'interno','tarefas'=>[],'materiais'=>[],
            'mensagens'=>[['id'=>29,'autor'=>'Professora','texto'=>'Exemplo','email'=>'interno','tarefa_id'=>3]],
        ]])]);
        $this->getJson('/agenda/sala?evento_id=5&apos_id=28&email=outra&perfil=professor')
            ->assertOk()->assertJsonPath('data.aberta', false)->assertJsonPath('data.mensagens.0.tarefa_id',3)
            ->assertJsonPath('data.mais',true)->assertDontSee('interno')->assertDontSee('token-sala')
            ->assertHeader('Cache-Control','no-store, private');
        Http::assertSent(fn(Request $r) => $r->hasHeader('Authorization','Bearer token-sala-ficticio')
            && $r->method()==='POST' && $r['email']==='conta@example.test' && $r['perfil']==='estudante'
            && $r['evento_id']==5 && $r['apos_id']==28);
    }

    public function test_nao_mistura_aulas_e_preserva_controlo_de_acesso_da_api(): void
    {
        $this->entrar();
        Http::fake([self::API.'*' => Http::sequence()
            ->push(['status'=>true,'data'=>['evento_id'=>6,'titulo'=>'outra aula','aberta'=>true,'tarefas'=>[],'mensagens'=>[],'materiais'=>[]]])
            ->push(['status'=>false,'message'=>'interno'],403)
            ->push(['status'=>false,'message'=>'interno'],409)
            ->push(['status'=>false,'message'=>'interno'],404)]);
        $this->getJson('/agenda/sala?evento_id=5')->assertStatus(503)->assertDontSee('outra aula');
        $this->getJson('/agenda/sala?evento_id=5')->assertForbidden()->assertDontSee('interno');
        $this->postJson('/agenda/sala/mensagem',['evento_id'=>5,'texto'=>'Dúvida'])->assertConflict()->assertDontSee('interno');
        $this->getJson('/agenda/sala/descarregar?evento_id=5&material_id=99')->assertNotFound()->assertDontSee('interno');
    }

    public function test_discussao_geral_e_por_tarefa_docente_e_estudante(): void
    {
        Http::fake([self::API.'*' => Http::response(['status'=>true, 'data'=>['id'=>3]])]);
        $this->entrar('professor');
        $this->postJson('/agenda/sala/tarefa',['evento_id'=>5,'titulo'=>'Leitura','texto'=>'Indique os verbos.'])->assertOk()->assertJsonPath('data.id',3);
        $this->postJson('/agenda/sala/mensagem',['evento_id'=>5,'texto'=>'Começamos.'])->assertOk();
        $this->entrar();
        $this->postJson('/agenda/sala/mensagem',['evento_id'=>5,'tarefa_id'=>3,'texto'=>'Dúvida','autor'=>'outra'])->assertOk();
        Http::assertSent(fn(Request $r) => $r->url()===self::API.'/tarefa' && $r['perfil']==='professor' && $r['titulo']==='Leitura');
        Http::assertSent(fn(Request $r) => $r->url()===self::API.'/mensagem' && $r['perfil']==='professor' && !isset($r['tarefa_id']));
        Http::assertSent(fn(Request $r) => $r->url()===self::API.'/mensagem' && $r['perfil']==='estudante' && $r['tarefa_id']===3 && !isset($r['autor']));
        $this->postJson('/agenda/sala/mensagem',['evento_id'=>5,'tarefa_id'=>0,'texto'=>str_repeat('a',2001)])->assertUnprocessable();
        Http::assertSentCount(3);
    }

    public function test_material_multipart_apenas_do_docente_e_descarga_protegida(): void
    {
        Http::fake([
            self::API.'/material'=>Http::response(['status'=>true,'data'=>['id'=>9]]),
            self::API.'/descarregar'=>Http::response(['status'=>true,'data'=>[
                'nome'=>'Álgebra.pdf','mime'=>'application/pdf','ficheiro_base64'=>base64_encode(self::PDF),
            ]]),
        ]);
        $this->entrar('professor');
        $this->post('/agenda/sala/material',['evento_id'=>'5','tarefa_id'=>'2',
            'ficheiro'=>UploadedFile::fake()->createWithContent('Álgebra.pdf',self::PDF)],['Accept'=>'application/json'])
            ->assertOk()->assertJsonPath('data.id',9);
        Http::assertSent(fn(Request $r)=> $r->isMultipart() && str_contains($r->body(),self::PDF)
            && str_contains($r->body(),'Álgebra.pdf') && str_contains($r->body(),'name="tarefa_id"'));
        $this->entrar();
        $this->getJson('/agenda/sala/descarregar?evento_id=5&material_id=9')
            ->assertOk()->assertHeader('Content-Type','application/pdf')->assertHeader('X-Content-Type-Options','nosniff')
            ->assertContent(self::PDF);
    }

    public function test_rejeita_conteudo_invalido_tamanho_excessivo_e_nomes_perigosos(): void
    {
        $this->entrar('professor');
        foreach ([UploadedFile::fake()->createWithContent('falso.pdf','ficheiro'),
            UploadedFile::fake()->createWithContent('falso.docx',self::PDF),
            UploadedFile::fake()->createWithContent('ficheiro.php',self::PDF),
            UploadedFile::fake()->create('grande.pdf',10241)] as $ficheiro) {
            $this->post('/agenda/sala/material',['evento_id'=>'5','ficheiro'=>$ficheiro],['Accept'=>'application/json'])->assertUnprocessable();
        }
        Http::assertNothingSent();
        Http::fake([self::API.'/descarregar'=>Http::response(['status'=>true,'data'=>[
            'nome'=>'../ficheiro.pdf','mime'=>'application/pdf','ficheiro_base64'=>base64_encode(self::PDF),
        ]])]);
        $this->getJson('/agenda/sala/descarregar?evento_id=5&material_id=9')->assertStatus(503);
    }
}
