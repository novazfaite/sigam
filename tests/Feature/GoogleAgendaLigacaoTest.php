<?php

namespace Tests\Feature;

use App\Support\SessaoPortal;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GoogleAgendaLigacaoTest extends TestCase
{
    private const ROTAS = '/agenda/google/';
    private const PESSOAIS = '/agenda/google/eventos?inicio=2026-12-21&fim=2026-12-28';
    private string $descricao = '';
    private bool $comAula = false;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => url('/'), 'app.key' => 'base64:'.base64_encode(str_repeat('a',32)),
            'services.google.client_id' => 'teste', 'services.google.client_secret' => 'teste',
            'services.agenda.url' => 'https://siga.example.test/api', 'services.agenda.fuso' => 'Africa/Maputo',
            'services.agenda.token' => 'ficticio', 'services.agenda.origem_eventos_portal' => 'instituicao',
            'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null, 'session.driver' => 'array',
            'cache.default' => 'array', 'cache.stores.file' => ['driver' => 'array'],
        ]);
        Storage::fake('local');
        Http::preventStrayRequests();
        Schema::create('events', function ($t) {
            $t->id(); $t->string('title'); $t->dateTime('start');
            $t->dateTime('end')->nullable(); $t->boolean('allDay')->default(false);
        });
        Http::fake(function (Request $r) {
            $path = parse_url($r->url(), PHP_URL_PATH);
            if ($path === '/api/agenda/consulta') {
                $this->assertFalse($r['incluir_indicadores']);
                $eventos = $this->comAula ? [[
                    'id' => 'aula-do-perfil', 'tipo' => 'Aula', 'title' => 'Matemática de '.$r['perfil'],
                    'start' => today('Africa/Maputo')->toDateString(), 'allDay' => true,
                ]] : [];
                return Http::response(['status'=>true,'data'=>['eventos'=>$eventos,'perfil'=>$r['perfil']]]);
            }
            if ($path === '/token') {
                return Http::response(['access_token'=>'acesso-invisivel','refresh_token'=>'renovar-invisivel',
                    'expires_in'=>3600,'scope'=>'openid https://www.googleapis.com/auth/calendar.events.owned.readonly https://www.googleapis.com/auth/calendar.app.created']);
            }
            if ($path === '/v1/userinfo') {
                return Http::response(['sub'=>'123teste']);
            }
            if (str_ends_with($path, '/primary/events')) {
                $this->assertSame('GET', $r->method());
                return Http::response(['items'=>[['id'=>'abc','summary'=>'Apenas meu','status'=>'confirmed',
                    'start'=>['date'=>'2026-12-22'],'end'=>['date'=>'2026-12-23']]]]);
            }
            if (str_ends_with($path, '/calendars')) {
                $this->descricao = $r['description'];
                return Http::response(['id'=>'secundario']);
            }
            if (str_ends_with($path, '/secundario')) {
                return Http::response(['id'=>'secundario','description'=>$this->descricao]);
            }
            if (str_ends_with($path, '/secundario/events')) {
                return Http::response(['items'=>[]]);
            }
            return Http::response([], 400);
        });
    }

    private function entrar(bool $representacao = false, string $id = 'A', ?string $perfilUnico = null): void
    {
        $this->startSession();
        $dados = ['usuario'=>[['email'=>'eu@example.test','UsuarioStamp'=>$id,'Admin'=>$perfilUnico === null]]];
        if ($perfilUnico === 'funcionario') {
            $dados['usuario'][0]['FuncStamp'] = 'func-1';
        } else {
            $dados[$perfilUnico ?? 'professor'] = [['nome'=>'Pessoa Fictícia']];
        }
        SessaoPortal::iniciar(app('session.store'), $dados, [], $representacao);
    }

    private function ligar(?string $perfilUnico = null): void
    {
        $this->entrar(perfilUnico: $perfilUnico);
        $perfil = $perfilUnico ?? 'professor';
        $r = $this->post(self::ROTAS.'ligar?vista_agenda='.$perfil)->assertStatus(303);
        $this->withCookie(config('session.cookie'), app('session.store')->getId());
        $url = $r->headers->get('Location');
        $this->assertSame('accounts.google.com', parse_url($url, PHP_URL_HOST));
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->get(self::ROTAS.'callback?state=antigo&code=x')->assertSessionHas('agenda_google_resultado','recusado');
        $this->get(self::ROTAS.'callback?state='.$query['state'].'&code=teste')
            ->assertSessionHas('agenda_google_resultado','sucesso')->assertRedirect('/home?vista_agenda='.$perfil);
    }

    public static function perfis(): array
    {
        return [['estudante', 'Estudante'], ['professor', 'Docente'], ['funcionario', 'Funcionário']];
    }

    #[DataProvider('perfis')]
    public function test_titular_pode_receber_e_enviar_eventos_e_a_representacao_nao_pode(string $perfil, string $nome): void
    {
        $this->comAula = true;
        $this->ligar($perfil);
        $vista = '?vista_agenda='.$perfil;
        $this->getJson(self::ROTAS.'estado'.$vista)->assertOk()->assertJson(['configurado'=>true,'ligada'=>true]);
        $this->getJson(self::PESSOAIS.'&vista_agenda='.$perfil)->assertOk()
            ->assertJsonPath('eventos.0.title', 'Apenas meu')->assertJsonPath('eventos.0.tipo', 'Pessoal');
        $this->postJson(self::ROTAS.'sincronizar'.$vista, ['manual'=>true])
            ->assertOk()->assertJson(['ligada'=>true, 'criados'=>1, 'actualizados'=>0, 'removidos'=>0]);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/calendars')
            && $r['summary'] === 'SIGA · '.$nome);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_contains($r->url(), '/secundario/events?')
            && $r['summary'] === 'Aula · Matemática de '.$perfil && $r['visibility'] === 'private');
        Http::assertNotSent(fn (Request $r) => str_contains($r->body(), 'Apenas meu'));
        $this->assertDatabaseCount('events', 0);

        $pedidos = Http::recorded()->count();
        $this->entrar(true, perfilUnico: $perfil);
        foreach ([false, true] as $marcadorAnterior) {
            if ($marcadorAnterior) {
                $this->entrar(perfilUnico: $perfil);
                app('session.store')->put('agenda_representacao', true);
                app('session.store')->put('agenda_google_perfil', $perfil);
            }
            $this->getJson(self::ROTAS.'estado'.$vista)->assertForbidden();
            $this->getJson(self::PESSOAIS.'&vista_agenda='.$perfil)->assertForbidden()->assertDontSee('Apenas meu');
            foreach (['ligar', 'sincronizar', 'desligar'] as $accao) {
                $this->postJson(self::ROTAS.$accao.$vista)->assertForbidden();
            }
            $this->get(self::ROTAS.'callback?code=x&state=x')->assertRedirect(route('login'));
        }
        Http::assertSentCount($pedidos);
        $this->entrar(perfilUnico: $perfil);
        $this->getJson(self::ROTAS.'estado'.$vista)->assertJsonPath('ligada', true);
    }

    public function test_leitura_privada_e_publicacao_nao_persistem_compromissos_pessoais(): void
    {
        $this->ligar();
        $this->getJson(self::ROTAS.'estado')->assertJson(['configurado'=>true,'ligada'=>true])->assertDontSee('invisivel');
        $this->getJson(self::PESSOAIS)->assertOk()->assertJsonPath('eventos.0.title', 'Apenas meu')
            ->assertJsonPath('eventos.0.tipo','Pessoal')->assertDontSee('acesso-invisivel');
        $this->postJson(self::ROTAS.'sincronizar',['manual'=>true])->assertOk()->assertJson(['ligada'=>true,'criados'=>0]);
        $this->assertNotEmpty($this->descricao);
        $this->artisan('agenda:google')->assertSuccessful();
        $this->assertDatabaseCount('events', 0);
        $disco = Storage::disk('local');
        $this->assertCount(1, $disco->allFiles());
        $ficha = $disco->get($disco->allFiles()[0]);
        foreach (['invisivel','Apenas meu','eu@example.test'] as $texto) {
            $this->assertStringNotContainsString($texto,$ficha);
        }
        $this->getJson(self::ROTAS.'eventos?inicio=2026-01-01&fim=2026-12-31')->assertUnprocessable();
        $this->getJson(self::PESSOAIS.'&vista_agenda=funcionario')->assertExactJson(['eventos'=>[]]);
        $this->getJson(self::PESSOAIS.'&vista_agenda=estudante')->assertForbidden();
        $this->postJson(self::ROTAS.'desligar')->assertOk()->assertJson(['ligada'=>false]);
        $this->getJson(self::PESSOAIS)->assertExactJson(['eventos'=>[]]);
        $this->postJson(self::ROTAS.'sincronizar')->assertConflict();
    }

    public function test_nem_o_administrador_nem_outra_conta_podem_obter_os_eventos(): void
    {
        $this->ligar();
        $this->entrar(true);
        $this->getJson(self::PESSOAIS)->assertForbidden();
        $this->postJson(self::ROTAS.'ligar')->assertForbidden();
        $this->postJson(self::ROTAS.'desligar')->assertForbidden();
        $this->postJson('/agenda/calendario/subscricao')->assertForbidden();
        $this->entrar(false,'B');
        $this->getJson(self::PESSOAIS.'&email=eu@example.test')->assertExactJson(['eventos'=>[]]);
        $this->entrar();
        config(['services.agenda.origem_eventos_portal'=>'segunda']);
        $this->getJson(self::PESSOAIS)->assertExactJson(['eventos'=>[]]);
        Http::assertNotSent(fn(Request $r) => str_contains($r->url(), 'primary/events'));
    }

    public function test_sessao_antiga_nao_prova_a_identidade_e_pedido_anonimo_e_recusado(): void
    {
        $this->getJson(self::PESSOAIS)->assertUnauthorized();
        $this->withSession(['user'=>['email'=>'eu@example.test']])->getJson(self::ROTAS.'estado')->assertForbidden();
        Http::assertNothingSent();
    }
}
