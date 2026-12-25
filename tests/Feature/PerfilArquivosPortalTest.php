<?php

namespace Tests\Feature;

use App\Support\SessaoPortal;
use Illuminate\Http\Client\Request as Pedido;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PerfilArquivosPortalTest extends TestCase
{
    private const PORTAL = '/perfil/arquivos/';
    private const API = 'https://siga.example.test/api/perfil/arquivos/';
    private const EMAIL = 'titular@example.test';
    private const ID = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';
    private const CREDENCIAL = 'token-ficticio-interno';
    private const ESTADO = [
        'tem_foto' => true,
        'pode_foto' => true,
        'legados_sem_classificacao' => true,
        'documentos' => [
            ['id' => self::ID, 'nome' => 'Certificado', 'entregue' => false],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'session.driver' => 'array',
            'cache.default' => 'array',
            'services.agenda.url' => 'https://siga.example.test/api',
            'constants.URL_BASE' => 'https://siga.example.test/api/',
            'services.agenda.token' => self::CREDENCIAL,
        ]);
        Http::preventStrayRequests();
    }

    private function entrar(bool $representacao = false, bool $misto = true): void
    {
        $this->startSession();
        $dados = [
            'usuario' => [['nome' => 'Pessoa Fictícia', 'email' => self::EMAIL, 'UsuarioStamp' => 'titular-ficticio', 'Admin' => 0]],
            'estudante' => [['PeStamp' => 'estudante-ficticio']],
        ];
        if ($misto) {
            $dados['usuario'][0]['FuncStamp'] = 'funcionario-ficticio';
            $dados['professor'] = [['ProfessorStamp' => 'professor-ficticio']];
        }
        SessaoPortal::iniciar(app('session.store'), $dados, [], $representacao);
    }

    public function test_acoes_da_ficha_e_tema_nos_tres_perfis_do_titular(): void
    {
        $this->withoutVite();
        $this->entrar();
        foreach (['estudante','professor','funcionario'] as $perfil) {
            $pagina = $this->get('/perfil?vista_agenda='.$perfil)->assertOk()
                ->assertSee('vista_agenda='.$perfil.'#google-calendar', false)
                ->assertSee('data-escolher-foto', false)->assertSee('data-form-foto', false)
                ->assertSee('data-tema-selector hidden', false)->assertSeeText('Claro')->assertSeeText('Escuro')->assertSeeText('Sistema')
                ->assertDontSee('Está no modo «Entrar como»')->assertDontSee('/perfil/iniciar-sessao', false);
            if ($perfil === 'estudante') {
                $pagina->assertSee('data-escolher-pdf', false)->assertSeeText('Enviar PDF');
            } else {
                $pagina->assertDontSee('data-escolher-pdf', false)->assertDontSee('data-documentos', false);
            }
        }
        Http::assertNothingSent();
    }

    public function test_ficha_representada_explica_como_anexar_sem_oferecer_envio(): void
    {
        $this->withoutVite();
        $this->entrar(representacao: true);
        foreach (['estudante','professor','funcionario'] as $perfil) {
            $this->get('/perfil?vista_agenda='.$perfil)->assertOk()
                ->assertSee('vista_agenda='.$perfil.'#google-calendar', false)
                ->assertSeeText('Entrar com a minha conta')->assertSeeText('Está no modo «Entrar como»')
                ->assertSee('/perfil/iniciar-sessao?vista_agenda='.$perfil, false)
                ->assertSee('id="entrar-titular"', false)->assertDontSee('data-escolher-foto', false)
                ->assertDontSee('data-form-foto', false)->assertDontSee('data-escolher-pdf', false)
                ->assertDontSee('data-retrato', false)->assertDontSee('perfil/arquivos/guardar', false);
        }
        Http::assertNothingSent();
    }

    public function test_termina_a_representacao_e_abre_os_anexos_da_conta_que_realmente_entrou(): void
    {
        $this->withoutVite();
        $this->entrar(representacao: true);
        $this->withSession(['url.intended' => 'https://fora.example.test', 'curso' => 'dados anteriores']);
        $this->get('/perfil')->assertOk()->assertSeeText('Entrar para anexar documentos')
            ->assertSee('form="entrar-titular"', false)->assertDontSee('data-doc-lista', false);
        $antes = session()->getId();
        $csrf = session()->token();
        $this->post('/perfil/iniciar-sessao?vista_agenda=estudante', ['email'=>self::EMAIL, 'next'=>'https://fora.example.test'])
            ->assertRedirect('/login')->assertSessionMissing('user')->assertSessionMissing('curso')
            ->assertSessionMissing('estudante')->assertSessionMissing('professor')
            ->assertSessionMissing('agenda_representacao')->assertSessionMissing('agenda_titular')
            ->assertSessionMissing('url.intended')->assertSessionHas('perfil_retorno', 'estudante');
        $this->assertNotSame($antes, session()->getId());
        $this->assertNotSame($csrf, session()->token());
        $this->get('/login')->assertOk()->assertSeeText('Entrar na minha conta')
            ->assertDontSee(self::EMAIL)->assertDontSee('Pessoa Fictícia');
        $this->getJson($this->url('estado'))->assertUnauthorized();
        Http::assertNothingSent();

        $email = 'outra-conta@example.test';
        Http::fake([
            'siga.example.test/api/get_edicaoprecadastro' => Http::response(['message' => []]),
            'siga.example.test/api/login_submit' => Http::sequence()
                ->push(['message' => 'invalid login', 'status' => false])
                ->push(['message' => 'successfull login', 'status' => true, 'data' => [
                    'usuario' => [['email'=>$email, 'nome'=>'Novo titular', 'UsuarioStamp'=>'novo', 'Admin'=>0]],
                    'estudante' => [['PeStamp'=>'aluno-novo']],
                ]]),
            self::API.'estado' => Http::response(['status'=>true, 'data'=>self::ESTADO]),
            self::API.'guardar' => Http::response(['status'=>true]),
        ]);
        $this->from('/login')->post('/login_submit', ['email'=>$email, 'password'=>'errada'])
            ->assertRedirect('/login')->assertSessionMissing('user')->assertSessionHas('perfil_retorno', 'estudante');
        $this->guardar($this->documento())->assertUnauthorized();
        $this->post('/login_submit', ['email'=>$email, 'password'=>'ficticia'])
            ->assertRedirect('/perfil?vista_agenda=estudante')->assertSessionMissing('perfil_retorno')
            ->assertSessionHas('user.email', $email)->assertSessionHas('agenda_representacao', false);
        $this->get('/perfil?vista_agenda=estudante')->assertOk()->assertSeeText('Novo titular')
            ->assertSee('data-escolher-foto', false)->assertSee('data-escolher-pdf', false)
            ->assertDontSee('entrar-titular', false)->assertDontSee(self::EMAIL);
        $this->getJson($this->url('estado'))->assertOk()->assertJsonPath('data.pode_foto', true)
            ->assertJsonPath('data.documentos.0.entregue', false);
        $this->guardar(['tipo'=>'foto', 'ficheiro'=>UploadedFile::fake()->image('foto.jpg', 60, 80)])->assertOk();
        $this->guardar($this->documento())->assertOk();
        Http::assertSentCount(7);
        foreach (Http::recorded() as [$pedido]) {
            if (!str_starts_with($pedido->url(), self::API)) {
                continue;
            }
            $dados = $pedido->isMultipart() ? array_column($pedido->data(), 'contents', 'name') : $pedido->data();
            $this->assertSame($email, $dados['email']);
            $this->assertSame('estudante', $dados['perfil']);
        }
    }

    public function test_representacao_recusa_anexos_mesmo_com_marca_antiga_de_titular_e_admin(): void
    {
        $this->entrar();
        $this->withSession(['agenda_representacao'=>true, 'user.Admin'=>1]);
        $this->getJson($this->url('estado'))->assertForbidden();
        $this->getJson($this->url('foto'))->assertForbidden();
        $this->guardar($this->documento())->assertForbidden();
        $this->guardar(['tipo'=>'foto', 'ficheiro'=>UploadedFile::fake()->image('foto.png')], 'professor')
            ->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_atalho_valida_perfil_e_nao_termina_uma_sessao_propria(): void
    {
        $this->entrar(representacao: true, misto: false);
        $this->get('/perfil/iniciar-sessao')->assertStatus(405);
        $this->post('/perfil/iniciar-sessao?vista_agenda=professor')->assertForbidden()
            ->assertSessionHas('agenda_representacao', true);
        $this->entrar();
        $this->post('/perfil/iniciar-sessao')->assertRedirect('/perfil')->assertSessionHas('agenda_titular')
            ->assertSessionMissing('perfil_retorno');
        Http::assertNothingSent();
    }

    private function url(string $operacao, string $perfil = 'estudante'): string
    {
        return self::PORTAL.$operacao.'?vista_agenda='.$perfil;
    }

    private function guardar(array $campos, string $perfil = 'estudante'): TestResponse
    {
        return $this->post($this->url('guardar', $perfil), $campos, ['Accept' => 'application/json']);
    }

    private function documento(): array
    {
        $pdf = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n"
            ."2 0 obj\n<< /Type /Pages /Count 0 /Kids [] >>\nendobj\n";
        $pdf .= "xref\n0 3\n0000000000 65535 f \n0000000009 00000 n \n"
            .sprintf('%010d 00000 n ', strpos($pdf, '2 0 obj'))."\ntrailer\n<< /Size 3 /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";

        return ['tipo' => 'documento', 'documento_id' => self::ID,
            'ficheiro' => UploadedFile::fake()->createWithContent('certificado.pdf', $pdf)];
    }

    private function verificarPedido(Pedido $pedido, string $operacao, string $perfil): array
    {
        $this->assertSame(self::API.$operacao, $pedido->url());
        $this->assertSame('POST', $pedido->method());
        $this->assertTrue($pedido->hasHeader('Authorization', 'Bearer '.self::CREDENCIAL));
        $dados = $pedido->isMultipart() ? array_column($pedido->data(), 'contents', 'name') : $pedido->data();
        $this->assertSame(self::EMAIL, $dados['email']);
        $this->assertSame($perfil, $dados['perfil']);
        $this->assertArrayNotHasKey('path', $dados);

        return $dados;
    }

    public function test_as_tres_operacoes_exigem_sessao_do_titular_e_recusam_entrar_como(): void
    {
        Http::fake();
        foreach ([401, 403] as $codigo) {
            if ($codigo === 403) {
                $this->entrar(representacao: true);
            }
            $this->getJson($this->url('estado'))->assertStatus($codigo);
            $this->getJson($this->url('foto'))->assertStatus($codigo);
            $this->guardar($this->documento())->assertStatus($codigo);
        }
        Http::assertNothingSent();
    }

    public function test_troca_de_conta_e_perfil_sem_vinculo_nao_permitem_acesso(): void
    {
        Http::fake();
        $this->entrar(misto: false);
        $this->getJson($this->url('estado', 'funcionario'))->assertForbidden();
        $this->getJson($this->url('foto', 'professor'))->assertForbidden();
        $this->guardar(['tipo' => 'foto', 'ficheiro' => UploadedFile::fake()->image('foto.jpg')], 'professor')->assertForbidden();
        $this->withSession(['user' => ['email' => self::EMAIL, 'UsuarioStamp' => 'outra-conta']]);
        $this->getJson($this->url('estado'))->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_estado_devolve_classificacao_e_identificadores_opacos_sem_caminhos_ou_credenciais(): void
    {
        $this->entrar();
        $estado = self::ESTADO;
        $estado['path'] = 'interno/ficheiro.jpg';
        $estado['documentos'][0]['path'] = 'interno/certificado.pdf';
        Http::fake([self::API.'estado' => Http::response(['status' => true, 'data' => $estado])]);
        $resposta = $this->getJson($this->url('estado'))->assertOk();
        $resposta->assertJson(['data' => self::ESTADO])
            ->assertDontSee('interno')->assertDontSee(self::CREDENCIAL);
        Http::assertSentCount(1);
        $this->verificarPedido(Http::recorded()[0][0], 'estado', 'estudante');
    }

    public function test_estado_do_docente_e_funcionario_nao_expoe_os_documentos_da_ficha_de_estudante(): void
    {
        $this->entrar();
        Http::fake([self::API.'estado' => Http::response(['status' => true, 'data' => self::ESTADO])]);
        foreach (['professor', 'funcionario'] as $perfil) {
            $this->getJson($this->url('estado', $perfil))->assertOk()->assertJsonPath('data.documentos', [])
                ->assertJsonPath('data.legados_sem_classificacao', false)->assertDontSee(self::ID);
        }
        Http::assertSentCount(2);
    }

    public function test_foto_ausente_ou_resposta_que_nao_seja_imagem_nunca_expoe_um_caminho(): void
    {
        $this->entrar();
        Http::fake([self::API.'foto' => Http::sequence()
            ->push(['path' => 'interno/foto.jpg'], 404)
            ->push('<html>interno</html>', 200, ['Content-Type' => 'image/jpeg'])]);
        $this->getJson($this->url('foto').'&path=interno/foto.jpg')->assertNotFound()->assertDontSee('interno');
        $this->getJson($this->url('foto'))->assertStatus(503)->assertDontSee('interno');
        Http::assertSentCount(2);
        foreach (Http::recorded() as [$pedido]) {
            $this->verificarPedido($pedido, 'foto', 'estudante');
        }
    }

    public static function perfis(): array
    {
        return [['estudante', 'jpeg'], ['professor', 'png'], ['funcionario', 'jpg']];
    }

    #[DataProvider('perfis')]
    public function test_fotografia_privada_e_binaria_de_cada_perfil(string $perfil, string $extensao): void
    {
        $this->entrar();
        $imagem = UploadedFile::fake()->image('retrato.'.$extensao, 120, 160)->get();
        $mime = $extensao === 'png' ? 'image/png' : 'image/jpeg';
        Http::fake([self::API.'foto' => Http::response($imagem, 200, ['Content-Type' => $mime])]);
        $foto = $this->get($this->url('foto', $perfil))->assertOk()
            ->assertHeader('Content-Type', $mime)->assertContent($imagem);
        $this->assertTrue($foto->headers->hasCacheControlDirective('no-store'));
        Http::assertSentCount(1);
        $this->verificarPedido(Http::recorded()[0][0], 'foto', $perfil);
    }

    #[DataProvider('perfis')]
    public function test_envia_foto_multipart_sem_documento_id_por_perfil(string $perfil, string $extensao): void
    {
        $this->entrar();
        Http::fake([self::API.'guardar' => Http::response(['status' => true])]);
        $foto = UploadedFile::fake()->image('retrato.'.$extensao, 180, 240);
        $this->guardar(['tipo' => 'foto', 'ficheiro' => $foto], $perfil)->assertOk()->assertDontSee(self::CREDENCIAL);
        Http::assertSentCount(1);
        $pedido = Http::recorded()[0][0];
        $dados = $this->verificarPedido($pedido, 'guardar', $perfil);
        $this->assertSame('foto', $dados['tipo']);
        $this->assertArrayNotHasKey('documento_id', $dados);
        $this->assertTrue($pedido->hasFile('ficheiro', $foto->get(), $extensao === 'png' ? 'foto.png' : 'foto.jpg'));
    }

    public function test_somente_estudante_envia_pdf_e_a_entrega_repetida_mantem_o_conflito(): void
    {
        $this->entrar();
        Http::fake([self::API.'guardar' => Http::sequence()
            ->push(['status' => true])
            ->push(['status' => false, 'message' => 'Já entregue.', 'path' => 'interno/documento.pdf'], 409)]);
        foreach (['professor', 'funcionario'] as $perfil) {
            $this->guardar($this->documento(), $perfil)->assertForbidden();
        }
        Http::assertNothingSent();
        $pdf = $this->documento();
        $this->guardar($pdf)->assertOk();
        $this->guardar($this->documento())->assertStatus(409)->assertDontSee('interno')->assertDontSee(self::CREDENCIAL);
        Http::assertSentCount(2);
        foreach (Http::recorded() as [$pedido]) {
            $dados = $this->verificarPedido($pedido, 'guardar', 'estudante');
            $this->assertTrue($pedido->hasFile('ficheiro', $pdf['ficheiro']->get(), 'documento.pdf'));
            $this->assertSame('documento', $dados['tipo']);
            $this->assertSame(self::ID, $dados['documento_id']);
        }
    }

    public function test_recusa_identidade_do_corpo_documento_sem_id_e_identificadores_que_nao_sao_hashes(): void
    {
        $this->entrar();
        Http::fake();
        foreach (['email' => 'outra@example.test', 'perfil' => 'funcionario', 'documento_id' => self::ID] as $nome => $valor) {
            $this->guardar(['tipo' => 'foto', 'ficheiro' => UploadedFile::fake()->image('foto.jpg'), $nome => $valor])
                ->assertUnprocessable();
        }
        $documento = $this->documento();
        unset($documento['documento_id']);
        $this->guardar($documento)->assertUnprocessable();
        foreach (['../arquivo.pdf', str_repeat('c', 63), str_repeat('z', 64), strtoupper(self::ID)] as $valor) {
            $this->guardar(['documento_id' => $valor] + $this->documento())->assertUnprocessable();
        }
        Http::assertNothingSent();
    }

    public function test_rejeita_tipos_incorrectos_excesso_de_tamanho_e_dimensoes_sem_contactar_a_api(): void
    {
        $this->entrar();
        Http::fake();
        $this->guardar(['tipo' => 'foto'])->assertUnprocessable();
        $this->guardar(['tipo' => 'outro', 'ficheiro' => UploadedFile::fake()->image('foto.jpg')])->assertUnprocessable();
        foreach ([
            UploadedFile::fake()->image('foto.gif'),
            UploadedFile::fake()->image('foto.png', 4097, 16),
            UploadedFile::fake()->image('foto.jpeg', 16, 4097),
            UploadedFile::fake()->image('foto.jpg')->size(5121),
            UploadedFile::fake()->createWithContent('foto.jpg', 'não é uma imagem'),
        ] as $foto) {
            $this->guardar(['tipo' => 'foto', 'ficheiro' => $foto])->assertUnprocessable();
        }
        $this->guardar(['ficheiro' => UploadedFile::fake()->image('retrato.png')] + $this->documento())->assertUnprocessable();
        $documento = $this->documento();
        $this->guardar(['ficheiro' => UploadedFile::fake()->createWithContent('incompleto.pdf', "%PDF-1.4\n")] + $documento)
            ->assertUnprocessable();
        $documento['ficheiro']->size(10241);
        $this->guardar($documento)->assertUnprocessable();
        Http::assertNothingSent();
    }
}
