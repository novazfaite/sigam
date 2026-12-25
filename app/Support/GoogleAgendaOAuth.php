<?php

namespace App\Support;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use SensitiveParameter;
use Throwable;

final class GoogleAgendaOAuth
{
    private const AUTORIZACAO = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN = 'https://oauth2.googleapis.com/token';
    private const IDENTIDADE = 'https://openidconnect.googleapis.com/v1/userinfo';
    private const PERMISSOES = [
        'openid',
        'https://www.googleapis.com/auth/calendar.app.created',
        'https://www.googleapis.com/auth/calendar.events.owned.readonly',
    ];
    private const PENDENTE = 'agenda_google_oauth_pendente';
    private const INDISPONIVEL = 'Não foi possível concluir a ligação ao Google Calendar. Tente novamente.';
    private const REINICIAR = 'A autorização expirou ou não pertence a esta sessão. Inicie novamente a ligação.';

    public function configurado(): bool
    {
        return $this->retorno() !== null
            && is_string(config('services.google.client_id')) && trim(config('services.google.client_id')) !== ''
            && is_string(config('services.google.client_secret')) && trim(config('services.google.client_secret')) !== '';
    }

    // O callback do calendário é independente do login Google e do Host enviado pelo navegador.
    private function retorno(): ?string
    {
        $base = config('app.url');
        if (!is_string($base) || str_contains($base, '\\') || !filter_var($base, FILTER_VALIDATE_URL)) {
            return null;
        }
        $url = parse_url($base);
        if (empty($url['host']) || isset($url['user']) || isset($url['pass']) || isset($url['query']) || isset($url['fragment'])) {
            return null;
        }
        $host = strtolower($url['host']);
        $local = in_array($host, ['localhost', '[::1]'], true)
            || (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && str_starts_with($host, '127.'));
        $esquema = strtolower($url['scheme'] ?? '');
        if ($esquema !== 'https' && !($esquema === 'http' && $local)) {
            return null;
        }

        return rtrim($base, '/').'/agenda/google/callback';
    }

    private function vinculo(Request $request, string $titular, string $perfil): string
    {
        if (!$this->configurado()) {
            throw new RuntimeException('A ligação ao Google Calendar não está configurada.', 503);
        }
        if (!$request->hasSession() || trim($titular) === '' || !in_array($perfil, ['estudante', 'professor', 'funcionario'], true)) {
            throw new RuntimeException(self::REINICIAR, 422);
        }

        return hash('sha256', serialize([
            $request->session()->getId(), $titular, $perfil, config('services.google.client_id'), $this->retorno(),
        ]));
    }

    private static function base64Url(string $valor): string
    {
        return rtrim(strtr(base64_encode($valor), '+/', '-_'), '=');
    }

    public function autorizar(Request $request, string $titular, string $perfil): string
    {
        $vinculo = $this->vinculo($request, $titular, $perfil);
        $estado = self::base64Url(random_bytes(32));
        $verificador = self::base64Url(random_bytes(64));
        $request->session()->put(self::PENDENTE, [
            'estado' => hash('sha256', $estado),
            'verificador' => $verificador,
            'vinculo' => $vinculo,
            'expira' => now()->getTimestamp() + 600,
        ]);

        return self::AUTORIZACAO.'?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->retorno(),
            'response_type' => 'code',
            'access_type' => 'offline',
            'prompt' => 'consent select_account',
            'scope' => implode(' ', self::PERMISSOES),
            'state' => $estado,
            'code_challenge' => self::base64Url(hash('sha256', $verificador, true)),
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function concluir(Request $request, string $titular, string $perfil): array
    {
        $vinculo = $this->vinculo($request, $titular, $perfil);
        $pendente = $request->session()->get(self::PENDENTE);
        $estado = $request->query('state');
        if (!is_string($estado) || !is_array($pendente)
            || !hash_equals($pendente['estado'], hash('sha256', $estado))) {
            throw new RuntimeException(self::REINICIAR, 422);
        }

        // Uma resposta antiga não interrompe a autorização mais recente. A resposta
        // correspondente é de uso único, mesmo perante recusa ou falha de rede.
        $request->session()->forget(self::PENDENTE);
        if (!hash_equals($pendente['vinculo'], $vinculo) || now()->getTimestamp() >= $pendente['expira']) {
            throw new RuntimeException(self::REINICIAR, 422);
        }
        $codigo = $request->query('code');
        if ($request->query->has('error') || !is_string($codigo) || trim($codigo) === '') {
            throw new RuntimeException('A autorização do Google Calendar não foi concluída.', 422);
        }

        $tokens = $this->obterTokens([
            'grant_type' => 'authorization_code',
            'code' => $codigo,
            'redirect_uri' => $this->retorno(),
            'code_verifier' => $pendente['verificador'],
        ]);
        try {
            $resposta = $this->http()->withToken($tokens['access_token'])->get(self::IDENTIDADE);
        } catch (Throwable) {
            throw new RuntimeException(self::INDISPONIVEL, 503);
        }
        $sub = $resposta->ok() ? $resposta->json('sub') : null;
        if (!is_string($sub) || !preg_match('/\A[!-~]{1,255}\z/', $sub)) {
            throw new RuntimeException('Não foi possível confirmar a conta Google.', 503);
        }

        return $tokens + ['sub' => $sub];
    }

    public function renovar(#[SensitiveParameter] string $refreshToken): array
    {
        if (trim($refreshToken) === '') {
            throw new RuntimeException('Volte a autorizar o Google Calendar.', 401);
        }

        return $this->obterTokens(['grant_type' => 'refresh_token', 'refresh_token' => $refreshToken]);
    }

    private function http(): PendingRequest
    {
        return Http::acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout(15);
    }

    private function obterTokens(#[SensitiveParameter] array $dados): array
    {
        if (!$this->configurado()) {
            throw new RuntimeException('A ligação ao Google Calendar não está configurada.', 503);
        }
        $renovacao = $dados['grant_type'] === 'refresh_token';
        try {
            $resposta = $this->http()->asForm()->post(self::TOKEN, $dados + [
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
            ]);
        } catch (Throwable) {
            // Não reencaminhar excepções do cliente HTTP, que podem conter credenciais.
            throw new RuntimeException(self::INDISPONIVEL, 503);
        }
        if (!$resposta->ok()) {
            if ($resposta->json('error') === 'invalid_grant') {
                throw new RuntimeException('Volte a autorizar o Google Calendar.', $renovacao ? 401 : 422);
            }
            throw new RuntimeException(self::INDISPONIVEL, 503);
        }
        $corpo = $resposta->json();
        if (!is_array($corpo) || isset($corpo['error'])) {
            throw new RuntimeException(self::INDISPONIVEL, 503);
        }

        // A renovação pode omitir scope quando as permissões se mantêm.
        if (!$renovacao || array_key_exists('scope', $corpo)) {
            $scopes = $corpo['scope'] ?? null;
            if (!is_string($scopes) || array_diff(self::PERMISSOES, preg_split('/\s+/', trim($scopes)))) {
                throw new RuntimeException('Autorize as permissões pedidas para sincronizar o Google Calendar.', 422);
            }
        }
        $access = $corpo['access_token'] ?? null;
        $duracao = $corpo['expires_in'] ?? null;
        $tipo = $corpo['token_type'] ?? 'Bearer';
        if (!is_string($access) || !preg_match('/\A[!-~]+\z/', $access)
            || !is_string($tipo) || strcasecmp($tipo, 'Bearer') !== 0
            || !(is_int($duracao) || is_string($duracao)) || !filter_var($duracao, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => PHP_INT_MAX - now()->getTimestamp()],
            ])) {
            throw new RuntimeException(self::INDISPONIVEL, 503);
        }
        $resultado = ['access_token' => $access, 'expires_at' => now()->getTimestamp() + (int) $duracao];
        if (!$renovacao || array_key_exists('refresh_token', $corpo)) {
            $refresh = $corpo['refresh_token'] ?? null;
            if (!is_string($refresh) || !preg_match('/\A[!-~]+\z/', $refresh)) {
                throw new RuntimeException('Volte a autorizar o acesso offline ao Google Calendar.', 422);
            }
            $resultado['refresh_token'] = $refresh;
        }

        return $resultado;
    }
}
