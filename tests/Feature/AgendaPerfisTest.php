<?php

namespace Tests\Feature;

use App\Support\SessaoPortal;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AgendaPerfisTest extends TestCase
{
    private const CONSULTA = '/agenda/consulta?inicio=2026-12-01&fim=2027-01-01';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'session.driver' => 'array',
            'services.agenda.url' => 'https://agenda.example.test/api',
            'services.agenda.token' => 'token-ficticio',
            'constants.URL_BASE' => 'https://portal.example.test/api/',
            'app.key' => 'base64:'.base64_encode(str_repeat('x', 32)),
        ]);
        Http::preventStrayRequests();
        $this->withoutVite();
    }

    private function sessao(string ...$perfis): array
    {
        $sessao = ['user' => ['email' => 'conta@example.test', 'nome' => 'Conta fictícia', 'Admin' => 0]];
        foreach ($perfis as $perfil) {
            if ($perfil === 'funcionario') {
                $sessao['user']['FuncStamp'] = 'f1';
            } elseif ($perfil === 'professor') {
                $sessao['user']['ProfessorStamp'] = 'p1';
                $sessao['professor'] = [['nome' => 'Docente fictício']];
            } else {
                $sessao['estudante'] = [['id' => 'e1', 'nome' => 'Estudante fictício']];
            }
        }

        return $sessao;
    }

    private function respostaLogin(string $perfil): array
    {
        $dados = $this->sessao($perfil);
        $dados['usuario'] = [array_replace($dados['user'], ['email' => $perfil.'@example.test'])];
        unset($dados['user']);

        return ['status' => true, 'message' => 'successfull login', 'data' => $dados];
    }

    private function prepararHome(): void
    {
        Schema::create('events', fn ($t) => $t->id());
        Http::fake([
            'portal.example.test/api/get_edicaoprecadastro' => Http::response(['message' => []]),
            'portal.example.test/api/teacher_alert' => Http::response(['message' => []]),
            'agenda.example.test/api/agenda/*' => fn (Request $r) => Http::response([
                'status' => true,
                'data' => ['perfil' => $r['perfil'], 'indicadores_pedidos' => (bool) ($r['incluir_indicadores'] ?? true)],
            ]),
        ]);
    }

    public function test_novo_login_substitui_a_conta_e_os_vinculos_anteriores(): void
    {
        Http::fake([
            'portal.example.test/api/get_edicaoprecadastro' => Http::response(['message' => []]),
            'portal.example.test/api/login_submit' => Http::sequence()
                ->push($this->respostaLogin('professor'))
                ->push($this->respostaLogin('estudante'))
                ->push($this->respostaLogin('funcionario')),
        ]);
        foreach (['professor', 'estudante', 'funcionario'] as $perfil) {
            $resposta = $this->post('/login_submit', ['email' => $perfil.'@example.test', 'password' => 'ficticia'])
                ->assertRedirect('/home')->assertSessionHas('user.email', $perfil.'@example.test');
            foreach (['estudante', 'professor'] as $vinculo) {
                if ($vinculo === $perfil) {
                    $resposta->assertSessionHas($vinculo.'.0.nome');
                } else {
                    $resposta->assertSessionMissing($vinculo);
                }
            }
        }
        Http::assertSentCount(6);
    }

    public function test_login_recusado_nao_atribui_vinculos_da_resposta(): void
    {
        Http::fake([
            'portal.example.test/api/get_edicaoprecadastro' => Http::response(['message' => []]),
            'portal.example.test/api/login_submit' => Http::response(array_replace(
                $this->respostaLogin('professor'), ['status' => false, 'message' => 'invalid login']
            )),
        ]);
        $this->post('/login_submit', ['email' => 'teste@example.test', 'password' => 'invalida'])
            ->assertSessionHas('error')->assertSessionMissing('user')->assertSessionMissing('professor');
    }

    public function test_entrar_como_elimina_o_contexto_de_docente(): void
    {
        Http::fake([
            'portal.example.test/api/get_edicaoprecadastro' => Http::response(['message' => []]),
            'portal.example.test/api/login_as_submit' => Http::response($this->respostaLogin('estudante')),
        ]);
        $this->withSession($this->sessao('professor') + ['curso' => 'anterior'])
            ->post('/admin/entrar_como', ['email' => 'estudante@example.test'])
            ->assertRedirect('/home')->assertSessionHas('user.email', 'estudante@example.test')
            ->assertSessionHas('estudante.0.id', 'e1')->assertSessionMissing('professor')->assertSessionMissing('curso');
    }

    public function test_google_substitui_o_estudante_pelo_docente_autenticado(): void
    {
        $identidade = (new User())->map(['email' => 'professor@example.test']);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturnSelf();
        Socialite::shouldReceive('user')->once()->andReturn($identidade);
        Http::fake([
            'portal.example.test/api/get_edicaoprecadastro' => Http::response(['message' => []]),
            'portal.example.test/api/login_as_submit' => Http::response($this->respostaLogin('professor')),
        ]);
        $this->withSession($this->sessao('estudante'))->get('/auth/google/callback')
            ->assertRedirect('/home')->assertSessionHas('user.email', 'professor@example.test')
            ->assertSessionHas('professor.0.nome')->assertSessionMissing('estudante');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/login_as_submit')
            && $r['emailinstitucional'] === 'professor@example.test');
    }

    public function test_reautenticacao_de_docente_com_google_conserva_apenas_uma_vista_autorizada(): void
    {
        $identidade = (new User())->map(['email'=>'professor@example.test']);
        Socialite::shouldReceive('driver')->twice()->with('google')->andReturnSelf();
        Socialite::shouldReceive('user')->twice()->andReturn($identidade);
        Http::fake([
            'portal.example.test/api/get_edicaoprecadastro' => Http::response(['message'=>[]]),
            'portal.example.test/api/login_as_submit' => Http::response($this->respostaLogin('professor')),
        ]);
        foreach (['professor'=>'/perfil?vista_agenda=professor', 'estudante'=>'/perfil'] as $vista=>$esperado) {
            $this->withSession($this->sessao('estudante','professor') + ['agenda_representacao'=>true])
                ->post('/perfil/iniciar-sessao?vista_agenda='.$vista)->assertRedirect('/login');
            $this->get('/auth/google/callback')->assertRedirect($esperado)
                ->assertSessionMissing('perfil_retorno')->assertSessionMissing('estudante');
            $this->get($esperado)->assertOk()->assertViewHas('perfilAgenda', 'professor')
                ->assertSee('data-escolher-foto', false)->assertDontSee('data-escolher-pdf', false);
        }
    }

    public function test_retorno_ao_perfil_respeita_a_actualizacao_obrigatoria(): void
    {
        $login = $this->respostaLogin('estudante');
        $login['data']['usuario'][0]['forceupdate'] = true;
        Http::fake([
            'portal.example.test/api/get_edicaoprecadastro' => Http::response(['message'=>[]]),
            'portal.example.test/api/login_submit' => Http::response($login),
        ]);
        $this->withSession($this->sessao('estudante'))->post('/perfil/iniciar-sessao')->assertRedirect('/login');
        $this->post('/login_submit',['email'=>'estudante@example.test','password'=>'ficticia'])
            ->assertRedirect(route('atualizar_dados_pessoais'))->assertSessionHas('atualizar_campos', true)
            ->assertSessionHas('perfil_retorno', 'estudante');
        $this->assertSame(route('perfil',['vista_agenda'=>'estudante']),
            SessaoPortal::regressarAoPerfil(app('session.store'))->getTargetUrl());
        $this->assertNull(SessaoPortal::regressarAoPerfil(app('session.store')));
    }

    public function test_conta_dupla_abre_no_estudante_e_pode_alternar_para_docente(): void
    {
        $this->prepararHome();
        $this->withSession($this->sessao('professor', 'estudante'))->get('/home')
            ->assertOk()->assertViewIs('home')->assertViewHas('perfilAgenda', 'estudante')
            ->assertSee('/home?vista_agenda=professor', false)->assertSee('/agenda/consulta?vista_agenda=estudante', false)
            ->assertSee('data-docente="0"', false)->assertSee('data-financeiro', false)
            ->assertDontSee('data-disponibilidades', false)->assertDontSee('data-filtro-turma', false);
        Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/teacher_alert'));

        $this->get('/home?vista_agenda=professor')
            ->assertOk()->assertViewIs('professor.home')->assertViewHas('perfilAgenda', 'professor')
            ->assertSee('/home?vista_agenda=estudante', false)->assertSee('/agenda/consulta?vista_agenda=professor', false)
            ->assertSee('/agenda/disponibilidade?vista_agenda=professor', false)->assertSee('data-docente="1"', false)
            ->assertSee('data-disponibilidades', false)->assertSee('data-filtro-turma', false)
            ->assertSee('data-carga', false)->assertDontSee('data-financeiro', false);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/teacher_alert') && $r['ProfessorStamp'] === 'p1');
    }

    public function test_cada_aba_mantem_o_perfil_nas_consultas_e_na_disponibilidade(): void
    {
        $this->prepararHome();
        $this->startSession();
        $conta = $this->sessao('estudante', 'professor');
        SessaoPortal::iniciar(app('session.store'), ['usuario' => [$conta['user']]] + $conta, []);
        $this->get('/home?vista_agenda=professor')->assertOk();
        $this->get('/home?vista_agenda=estudante')->assertOk();
        foreach (['professor', 'estudante', 'professor'] as $perfil) {
            $this->getJson(self::CONSULTA.'&vista_agenda='.$perfil.'&incluir_indicadores=0')
                ->assertOk()->assertJsonPath('data.perfil', $perfil)->assertJsonPath('data.indicadores_pedidos', false);
        }
        $this->getJson(self::CONSULTA)->assertOk()->assertJsonPath('data.perfil', 'estudante')
            ->assertJsonPath('data.indicadores_pedidos', true);
        $faixa = ['faixa_id' => 7, 'disponivel' => true, 'perfil' => 'professor'];
        $this->postJson('/agenda/disponibilidade?vista_agenda=estudante', $faixa)->assertForbidden();
        $this->postJson('/agenda/disponibilidade?vista_agenda=professor', $faixa)
            ->assertOk()->assertJsonPath('data.perfil', 'professor');
        Http::assertSentCount(8);
    }

    public function test_so_o_funcionario_recebe_o_painel_institucional_com_os_cinco_filtros(): void
    {
        $this->prepararHome();
        $this->withSession($this->sessao('estudante', 'professor', 'funcionario'))
            ->get('/home?vista_agenda=funcionario')->assertOk()
            ->assertSee('data-filtros-funcionario', false)
            ->assertSeeInOrder(['name="ano_academico"', 'name="periodo"', 'name="curso"', 'name="edicao"', 'name="turma_id"'], false)
            ->assertSee('data-agrupar-carga', false)
            ->assertSee('data-area-academica', false)->assertSee('data-area-financeira', false);
        foreach (['estudante', 'professor'] as $perfil) {
            $this->get('/home?vista_agenda='.$perfil)->assertOk()
                ->assertDontSee('data-painel-funcionario', false);
        }
    }

    public static function perfisUnicos(): array
    {
        return [
            'estudante' => ['estudante', 'professor'],
            'docente' => ['professor', 'funcionario'],
            'funcionário' => ['funcionario', 'estudante'],
        ];
    }

    #[DataProvider('perfisUnicos')]
    public function test_perfil_unico_nao_pode_ganhar_outro_pela_url(string $perfil, string $indevido): void
    {
        $this->prepararHome();
        $this->withSession($this->sessao($perfil))->get('/home')
            ->assertOk()->assertViewHas('perfilAgenda', $perfil)->assertDontSee('class="agenda-perfis"', false);
        $this->getJson(self::CONSULTA.'&perfil='.$indevido.'&email=falso@example.test')
            ->assertOk()->assertJsonPath('data.perfil', $perfil);
        $this->get('/home?vista_agenda='.$indevido)->assertForbidden();
        $this->getJson(self::CONSULTA.'&vista_agenda='.$indevido)->assertForbidden();
        $this->postJson('/agenda/privacidade?vista_agenda='.$indevido, ['partilhar_aniversario' => true])->assertForbidden();
        $this->postJson('/agenda/disponibilidade?vista_agenda='.$indevido, ['faixa_id' => 1, 'disponivel' => true])->assertForbidden();
        Http::assertSentCount($perfil === 'professor' ? 3 : 2);
    }

    #[DataProvider('perfisUnicos')]
    public function test_google_calendar_visivel_mas_acoes_privadas_nos_tres_perfis(string $perfil, string $indevido): void
    {
        $this->prepararHome();
        $this->startSession();
        $dados = $this->respostaLogin($perfil)['data'];
        foreach ([true, false] as $representacao) {
            SessaoPortal::iniciar(app('session.store'), $dados, [], $representacao);
            $resposta = $this->get('/home?vista_agenda='.$perfil)->assertOk()
                ->assertSee('data-abrir-sync', false)->assertSeeText('Google Calendar')
                ->assertSee('aria-controls="agenda-subscricao"', false)->assertSee('id="agenda-subscricao"', false);
            if ($representacao) {
                $resposta->assertSeeText('Só o titular pode ligar a conta Google')->assertSeeText('Entrar como')
                    ->assertSeeText('autorizar o acesso no Google')
                    ->assertDontSee('data-google', false)->assertDontSee('data-gerar', false)
                    ->assertDontSee('/agenda/google/', false)->assertDontSee('/agenda/calendario/', false)
                    ->assertDontSee('.ics', false);
            } else {
                $resposta->assertSee('data-google-ligar', false)->assertSee('data-google-actualizar', false)
                    ->assertSee('/agenda/google/ligar?vista_agenda='.$perfil, false)
                    ->assertSee('/agenda/google/eventos?vista_agenda='.$perfil, false)
                    ->assertSee('/agenda/google/sincronizar?vista_agenda='.$perfil, false)
                    ->assertSee('/agenda/calendario/descarregar.ics?vista_agenda='.$perfil, false)
                    ->assertDontSee('/agenda/google/ligar?vista_agenda='.$indevido, false)
                    ->assertDontSeeText('Só o titular pode ligar a conta Google');
            }
        }
        app('session.store')->forget('agenda_titular');
        $this->get('/home')->assertOk()->assertSeeText('Google Calendar')->assertSeeText('Termine a sessão')
            ->assertDontSee('/agenda/google/', false)->assertDontSee('/agenda/calendario/', false);
    }

    public function test_docente_administrador_pode_seleccionar_funcionario_sem_ficha_funcional(): void
    {
        $this->prepararHome();
        $sessao = $this->sessao('professor');
        foreach ([true, 1, '1'] as $admin) {
            $sessao['user']['Admin'] = $admin;
            $this->withSession($sessao)->get('/home')
                ->assertOk()->assertViewHas('perfilAgenda', 'professor')
                ->assertSee('/home?vista_agenda=funcionario', false);
            $this->get('/home?vista_agenda=funcionario')
                ->assertOk()->assertSee('data-area-financeira', false);
            $this->getJson(self::CONSULTA.'&vista_agenda=funcionario')
                ->assertOk()->assertJsonPath('data.perfil', 'funcionario')
                ->assertJsonPath('data.indicadores.painel_desactualizado', true);
        }
        // O vínculo autoriza a escolha de vista. O browser não atribui permissões.
        $sessao['user']['Admin'] = '0';
        $this->withSession($sessao)->get('/home?vista_agenda=funcionario&Admin=1')->assertForbidden();
    }

    public function test_funcionario_so_aparece_com_vinculo_numa_conta_mista(): void
    {
        $this->prepararHome();
        $this->withSession($this->sessao('estudante', 'professor'))->get('/home?vista_agenda=funcionario')->assertForbidden();
        $this->withSession($this->sessao('estudante', 'professor', 'funcionario'))->get('/home?vista_agenda=funcionario')
            ->assertOk()->assertViewHas('perfilAgenda', 'funcionario')->assertDontSee('data-disponibilidades', false);
        $this->getJson(self::CONSULTA.'&vista_agenda=funcionario')->assertOk()->assertJsonPath('data.perfil', 'funcionario');
    }
}
