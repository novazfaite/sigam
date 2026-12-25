<?php

namespace Tests\Feature;

use App\Support\SessaoPortal;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class HistoricoAnunciosTest extends TestCase
{
    private const API = 'https://agenda.example.test/api/agenda/';
    private const JANELA = '/agenda/anuncios?inicio=2026-12-01&fim=2027-01-02';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default'=>'sqlite', 'database.connections.sqlite.database'=>':memory:',
            'database.connections.sqlite.url'=>null, 'session.driver'=>'array', 'logging.default'=>'null',
            'services.agenda.url'=>'https://agenda.example.test/api', 'services.agenda.token'=>'ficticio',
            'services.agenda.fuso'=>'Africa/Maputo', 'app.key'=>'base64:'.base64_encode(str_repeat('t',32)),
        ]);
        Http::preventStrayRequests();
        $this->withoutVite();
    }

    private function entrar(bool $representacao = false, bool $apenasFuncionario = false): void
    {
        $this->startSession();
        $dados = ['usuario'=>[['email'=>'teste@example.test', 'nome'=>'Utilizador fictício', 'FuncStamp'=>'f1']]];
        if (!$apenasFuncionario) {
            $dados['estudante'] = $dados['professor'] = [['nome'=>'Titular']];
        }
        SessaoPortal::iniciar(app('session.store'), $dados, [], $representacao);
    }

    public function test_historico_paginado_preserva_perfil_escapa_titulo_e_nao_carrega_as_conversas(): void
    {
        $this->entrar();
        Http::fake([self::API.'sala/historico'=>Http::response(['status'=>true, 'data'=>[
            'aulas'=>[[
                'evento_id'=>123, 'disciplina'=>'Álgebra <teste>', 'turma'=>'T1', 'sala'=>'A1', 'estado'=>'Realizado',
                'inicio'=>'2026-02-14T08:30:00Z', 'fim'=>'2026-02-14T09:10:00Z',
                'mensagens'=>8, 'tarefas'=>1, 'materiais'=>2, 'interno'=>'segredo',
            ]], 'mais'=>true,
        ]])]);
        $this->get('/agenda/historico?vista_agenda=professor&pesquisa=Alg&mes=2026-02&pagina=2&perfil=funcionario&email=outra')
            ->assertOk()->assertHeader('Cache-Control','no-store, private')
            ->assertSee('Histórico de aulas')->assertSee('Álgebra <teste>')->assertDontSee('<teste>',false)
            ->assertSee('10:30')->assertSee('8 mensagens')->assertSee('1 tarefa')->assertSee('2 ficheiros')
            ->assertSee('Confirmada')->assertSee('data-abrir-aula="123"',false)
            ->assertSee('agenda/sala?vista_agenda=professor',false)
            ->assertSee('vista_agenda=professor&amp;pesquisa=Alg&amp;mes=2026-02&amp;pagina=3',false)
            ->assertSee('pagina=1')->assertDontSee('segredo');
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r->url() === self::API.'sala/historico' && $r['email'] === 'teste@example.test'
            && $r['perfil'] === 'professor' && $r['pagina'] === 2 && $r['mes'] === '2026-02' && $r['pesquisa'] === 'Alg');
    }

    public function test_historico_exige_titular_e_vinculo_docente_ou_estudante(): void
    {
        Http::fake();
        $this->get('/agenda/historico')->assertRedirect(route('login'));
        $this->entrar(true);
        $this->get('/agenda/historico')->assertOk()->assertSee('Entrar com a minha conta')
            ->assertDontSee('data-abrir-aula',false)->assertDontSee('data-sala-aula',false);
        $this->entrar(false, true);
        $this->get('/agenda/historico')->assertForbidden();
        $this->get('/agenda/historico?vista_agenda=professor')->assertForbidden();
        $this->entrar();
        $this->get('/agenda/historico?vista_agenda=funcionario')->assertForbidden();
        $this->getJson('/agenda/historico?mes=2026-14')->assertUnprocessable();
        $this->getJson('/agenda/historico?pagina=0')->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_historico_distingue_lista_vazia_de_uma_api_antiga(): void
    {
        $this->entrar();
        Http::fake([self::API.'sala/historico'=>Http::sequence()
            ->push(['status'=>true, 'data'=>['aulas'=>[], 'mais'=>false]])
            ->push(['status'=>false],404)]);
        $this->get('/agenda/historico')->assertOk()->assertSee('Ainda não há aulas terminadas');
        $this->get('/agenda/historico')->assertOk()->assertSee('ainda não está disponível na API')
            ->assertSee('Tentar novamente')->assertDontSee('Ainda não há aulas terminadas');
    }

    public function test_anuncios_do_perfil_omitem_campos_internos_e_ignoram_instrucoes_de_gestao(): void
    {
        $this->entrar();
        $agora='2026-12-04T05:00:00+02:00';
        Http::fake([self::API.'anuncios'=>Http::response(['status'=>true,'data'=>[
            'agora'=>$agora, 'anuncios'=>[[
                'id'=>'anuncio-5', 'titulo'=>'Biblioteca', 'texto'=>'Novo horário', 'inicio'=>$agora,
                'fim'=>'2026-12-05T03:00:00+02:00','PublicadoPor'=>'operador', 'audiencia'=>'interna',
            ]],
        ]])]);
        foreach (['professor','estudante','funcionario'] as $perfil) {
            $this->getJson(self::JANELA.'&vista_agenda='.$perfil.'&perfil=outro&Accao=retirar&email=outra')
                ->assertOk()->assertHeader('Cache-Control','no-store, private')
                ->assertJsonPath('data.anuncios.0.titulo','Biblioteca')
                ->assertJsonMissingPath('data.anuncios.0.audiencia')->assertJsonMissingPath('data.anuncios.0.PublicadoPor');
            Http::assertSent(fn (Request $r) => $r->url()===self::API.'anuncios' && $r['perfil']===$perfil
                && $r['email']==='teste@example.test' && !isset($r['Accao']) && count($r->data()) === 4);
        }
        Http::assertSentCount(3);
    }

    public function test_anuncios_nao_permitidos_sem_sessao_ou_janela_valida(): void
    {
        Http::fake();
        $this->getJson(self::JANELA)->assertUnauthorized();
        $this->entrar(false,true);
        $this->getJson(self::JANELA.'&vista_agenda=estudante')->assertForbidden();
        $this->getJson('/agenda/anuncios?inicio=2025-01-01&fim=2025-06-01')->assertUnprocessable();
        Http::assertNothingSent();
    }
}
