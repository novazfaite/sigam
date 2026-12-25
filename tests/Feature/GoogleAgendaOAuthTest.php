<?php

namespace Tests\Feature;

use App\Support\GoogleAgendaOAuth;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as Pedido;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class GoogleAgendaOAuthTest extends TestCase
{
    private const TOKEN = 'https://oauth2.googleapis.com/token';
    private const IDENTIDADE = 'https://openidconnect.googleapis.com/v1/userinfo';
    private const CALLBACK = 'https://instituicao.example.test/portal/agenda/google/callback';
    private const LEITURA = 'https://www.googleapis.com/auth/calendar.events.owned.readonly';
    private const ESCRITA = 'https://www.googleapis.com/auth/calendar.app.created';
    private const SCOPES = 'openid '.self::ESCRITA.' '.self::LEITURA;
    private const CONCESSAO = [
        'access_token' => 'privado-acesso', 'token_type' => 'Bearer', 'expires_in' => 3600,
        'refresh_token' => 'privado-renovacao', 'scope' => self::SCOPES, 'id_token' => 'privado-id',
    ];

    private GoogleAgendaOAuth $oauth;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => 'https://instituicao.example.test/portal/',
            'app.key' => 'base64:'.base64_encode(str_repeat('x', 32)),
            'services.google.client_id' => 'cliente-ficticio',
            'services.google.client_secret' => 'privado-cliente',
            'services.google.redirect' => 'https://instituicao.example.test/login/google/callback',
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'session.driver' => 'array',
        ]);
        $this->freezeTime();
        Http::preventStrayRequests();
        $this->oauth = new GoogleAgendaOAuth();
    }

    private function pedido(array $query = []): Request
    {
        $pedido = Request::create('https://host-do-navegador.example.test/', 'GET', $query);
        $pedido->setLaravelSession($this->app['session']->driver('array'));

        return $pedido;
    }

    private function iniciar(): array
    {
        $url = $this->oauth->autorizar($this->pedido(), 'privado-titular', 'professor');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $url);
        $this->assertStringNotContainsString('privado-', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $query);

        return $query;
    }

    private function concluir(array $query, string $titular = 'privado-titular', string $perfil = 'professor'): array
    {
        return $this->oauth->concluir($this->pedido($query), $titular, $perfil);
    }

    private function falha(int $codigo, callable $operacao): void
    {
        try {
            $operacao();
            $this->fail('A operação devia ter sido recusada.');
        } catch (RuntimeException $erro) {
            $this->assertSame($codigo, $erro->getCode());
            $this->assertStringNotContainsString('privado-', $erro->getMessage());
            $this->assertNull($erro->getPrevious());
        }
    }

    public function test_autorizacao_offline_usa_o_callback_proprio_pkce_e_identidade_confirmada_sem_afectar_login(): void
    {
        $sessao = $this->pedido()->session();
        $sessao->put('state', 'estado-do-login');
        $parametros = $this->iniciar();
        $this->assertSame('cliente-ficticio', $parametros['client_id']);
        $this->assertSame(self::CALLBACK, $parametros['redirect_uri']);
        $this->assertSame('code', $parametros['response_type']);
        $this->assertSame('offline', $parametros['access_type']);
        $this->assertContains('consent', explode(' ', $parametros['prompt']));
        $this->assertEqualsCanonicalizing(explode(' ', self::SCOPES), explode(' ', $parametros['scope']));
        $this->assertSame('S256', $parametros['code_challenge_method']);
        $this->assertArrayNotHasKey('code_verifier', $parametros);
        $this->assertMatchesRegularExpression('/^[a-zA-Z0-9_-]{43}$/', $parametros['state']);
        $redireccoes = [];
        Http::fake(function (Pedido $pedido, array $opcoes) use (&$redireccoes) {
            $redireccoes[] = $opcoes['allow_redirects'] ?? false;
            return match ($pedido->url()) {
                self::TOKEN => Http::response(self::CONCESSAO),
                self::IDENTIDADE => Http::response(['sub' => '000123', 'email' => 'ignorar@example.test']),
            };
        });
        $callback = ['state' => $parametros['state'], 'code' => 'privado-codigo', 'sub' => 'falso'];
        $this->assertSame([
            'access_token' => 'privado-acesso', 'expires_at' => now()->getTimestamp() + 3600,
            'refresh_token' => 'privado-renovacao', 'sub' => '000123',
        ], $this->concluir($callback));
        $this->assertSame([false, false], $redireccoes);
        Http::assertSentInOrder([
            function (Pedido $pedido) use ($parametros) {
                $verificador = $pedido['code_verifier'];
                $this->assertMatchesRegularExpression('/^[a-zA-Z0-9_-]{43,128}$/', $verificador);
                $desafio = rtrim(strtr(base64_encode(hash('sha256', $verificador, true)), '+/', '-_'), '=');
                $this->assertSame($parametros['code_challenge'], $desafio);
                return $pedido->url() === self::TOKEN && $pedido->isForm() && $pedido->method() === 'POST'
                    && $pedido['redirect_uri'] === self::CALLBACK && $pedido['grant_type'] === 'authorization_code'
                    && $pedido['client_secret'] === 'privado-cliente' && $pedido['code'] === 'privado-codigo';
            },
            fn (Pedido $pedido) => $pedido->url() === self::IDENTIDADE && $pedido->method() === 'GET'
                && $pedido->hasHeader('Authorization', 'Bearer privado-acesso'),
        ]);
        $this->assertSame('estado-do-login', $sessao->get('state'));
        $this->assertStringNotContainsString('privado-', serialize($sessao->all()));
        $this->falha(422, fn () => $this->concluir($callback));
        Http::assertSentCount(2);
    }

    public function test_so_aceita_endereco_canonico_seguro_e_credenciais_configuradas(): void
    {
        foreach (['http://127.0.0.1:8074', 'http://[::1]:8000', 'http://localhost'] as $base) {
            config(['app.url' => $base]);
            $this->assertSame($base.'/agenda/google/callback', $this->iniciar()['redirect_uri']);
        }
        foreach (['http://portal.example.test', 'http://localhost.example.test', 'https://example.test/?url=x',
            'https://portal.example.test#x', 'https://senha@example.test', 'javascript:x', null] as $base) {
            config(['app.url' => $base]);
            $this->assertFalse($this->oauth->configurado());
            $this->falha(503, fn () => $this->iniciar());
        }
        config(['app.url' => 'https://instituicao.example.test', 'services.google.client_secret' => ' ']);
        $this->assertFalse($this->oauth->configurado());
        $this->falha(503, fn () => $this->oauth->renovar('privado-renovacao'));
        Http::assertNothingSent();
    }

    public function test_rejeita_estado_anterior_perfil_titular_sessao_ou_prazo_incorrectos_antes_de_contactar_o_google(): void
    {
        $anterior = $this->iniciar();
        $novo = $this->iniciar();
        $this->assertNotSame($anterior['state'], $novo['state']);
        $this->assertNotSame($anterior['code_challenge'], $novo['code_challenge']);
        $this->falha(422, fn () => $this->concluir(['state' => $anterior['state'], 'code' => 'privado-codigo']));
        $this->falha(422, fn () => $this->concluir(['state' => ['inválido']]));
        $callback = ['state' => $novo['state'], 'code' => 'privado-codigo'];
        $this->falha(422, fn () => $this->concluir($callback, 'outro-titular'));
        $this->falha(422, fn () => $this->concluir($callback));
        $callback['state'] = $this->iniciar()['state'];
        $this->falha(422, fn () => $this->concluir($callback, 'privado-titular', 'estudante'));
        $callback['state'] = $this->iniciar()['state'];
        $this->pedido()->session()->regenerate();
        $this->falha(422, fn () => $this->concluir($callback));
        $callback['state'] = $this->iniciar()['state'];
        $this->travel(10)->minutes();
        $this->falha(422, fn () => $this->concluir($callback));
        Http::assertNothingSent();
    }

    public function test_recusa_ou_codigo_ausente_consumem_o_estado(): void
    {
        foreach ([['error' => 'access_denied', 'code' => 'privado-codigo'], [], ['code' => ['invalido']]] as $dados) {
            $estado = $this->iniciar()['state'];
            $this->falha(422, fn () => $this->concluir($dados + ['state' => $estado]));
            $this->falha(422, fn () => $this->concluir(['state' => $estado, 'code' => 'privado-codigo']));
        }
        Http::assertNothingSent();
    }

    public static function concessoesInvalidas(): array
    {
        return [
            'sem leitura' => [['scope' => 'openid '.self::ESCRITA], 422],
            'sem calendário da aplicação' => [['scope' => 'openid '.self::LEITURA], 422],
            'sem identidade' => [['scope' => self::ESCRITA.' '.self::LEITURA], 422],
            'sem permissões' => [['scope' => null], 422],
            'sem renovação' => [['refresh_token' => ''], 422],
            'sem acesso' => [['access_token' => null], 503],
            'token malformado' => [['access_token' => "privado-\r\n"], 503],
            'sem validade' => [['expires_in' => 0], 503],
        ];
    }

    #[DataProvider('concessoesInvalidas')]
    public function test_nao_confia_nas_permissoes_do_navegador_ou_num_token_incompleto(array $alteracoes, int $codigo): void
    {
        Http::fake([self::TOKEN => Http::response($alteracoes + self::CONCESSAO)]);
        $estado = $this->iniciar()['state'];
        $this->falha($codigo, fn () => $this->concluir(['state' => $estado, 'code' => 'privado-codigo', 'scope' => self::SCOPES]));
        Http::assertSentCount(1);
    }

    public function test_nao_segue_redireccionamentos_nem_aceita_uma_identidade_omitida(): void
    {
        Http::fake([
            self::TOKEN => Http::sequence()->push('', 302, ['Location' => 'https://example.test/registo'])
                ->push(self::CONCESSAO)->push(self::CONCESSAO),
            self::IDENTIDADE => Http::sequence()->push('', 307, ['Location' => 'https://example.test/registo'])
                ->push(['email' => 'ignorar@example.test']),
        ]);
        foreach ([1, 3, 5] as $esperado) {
            $estado = $this->iniciar()['state'];
            $this->falha(503, fn () => $this->concluir(['state' => $estado, 'code' => 'privado-codigo']));
            Http::assertSentCount($esperado);
        }
        Http::assertNotSent(fn (Pedido $pedido) => str_starts_with($pedido->url(), 'https://example.test/'));
    }

    public function test_renovacao_aceita_rotacao_e_so_devolve_os_campos_permitidos(): void
    {
        $token = ['access_token' => 'privado-acesso', 'expires_in' => '3600', 'id_token' => 'privado-id'];
        Http::fake([self::TOKEN => Http::sequence()->push($token)->push(self::CONCESSAO)
            ->push($token + ['scope' => 'openid'])->push(['error' => 'invalid_grant', 'error_description' => 'privado-motivo'], 400)]);
        $esperado = ['access_token' => 'privado-acesso', 'expires_at' => now()->getTimestamp() + 3600];
        $this->assertSame($esperado, $this->oauth->renovar('privado-anterior'));
        $this->assertSame($esperado + ['refresh_token' => 'privado-renovacao'], $this->oauth->renovar('privado-anterior'));
        $this->falha(422, fn () => $this->oauth->renovar('privado-anterior'));
        $this->falha(401, fn () => $this->oauth->renovar('privado-anterior'));
        Http::assertSentCount(4);
        Http::assertSent(fn (Pedido $p) => $p->url() === self::TOKEN && $p->isForm() && $p['grant_type'] === 'refresh_token'
            && $p['refresh_token'] === 'privado-anterior' && $p['client_id'] === 'cliente-ficticio' && !isset($p['code']));
    }

    public function test_falha_de_rede_nao_revela_dados_do_pedido(): void
    {
        Http::fake(fn () => throw new ConnectionException('privado-renovacao'));
        $this->falha(503, fn () => $this->oauth->renovar('privado-renovacao'));
    }
}
