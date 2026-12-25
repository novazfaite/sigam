<?php

namespace App\Http\Controllers;

use App\Support\CalendarioAgenda;
use App\Support\PerfilAgenda;
use App\Support\SubscricoesAgenda;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Throwable;

final class CalendarioAgendaController extends Controller
{
    private const CABECALHOS = [
        'Cache-Control' => 'private, no-store, max-age=0',
        'Referrer-Policy' => 'no-referrer',
        'X-Content-Type-Options' => 'nosniff',
        'X-Robots-Tag' => 'noindex, nofollow, noarchive',
    ];

    public function __construct(
        private readonly SubscricoesAgenda $subscricoes,
        private readonly CalendarioAgenda $calendario
    ) {}

    private function identidade(Request $request): array
    {
        $email = trim((string) $request->session()->get('user.email'));
        abort_if($email === '', 401, 'A sessão expirou. Volte a entrar.');
        abort_unless(PerfilAgenda::podeSincronizar($request->session()), 403);
        $perfil = PerfilAgenda::actual($request);

        return [$email, $perfil, $this->subscricoes->titular($email, $perfil)];
    }

    public function estado(Request $request): JsonResponse
    {
        [, $perfil, $titular] = $this->identidade($request);

        return $this->resposta($request, $perfil, $this->subscricoes->activa($titular));
    }

    public function criar(Request $request): JsonResponse
    {
        [$email, $perfil] = $this->identidade($request);
        try {
            // A sessão identifica o titular e a API confirma o vínculo antes da rotação.
            $this->calendario->confirmarPerfil($email, $perfil);
            $token = $this->subscricoes->criar($email, $perfil);
        } catch (Throwable) {
            return response()->json(['message' => 'Não foi possível criar a subscrição. Verifique o acesso à Agenda e tente novamente.'], 503, self::CABECALHOS);
        }

        return $this->resposta($request, $perfil, true, $token);
    }

    public function revogar(Request $request): JsonResponse
    {
        [, $perfil, $titular] = $this->identidade($request);
        try {
            $this->subscricoes->revogar($titular);
        } catch (Throwable) {
            return response()->json(['message' => 'Não foi possível revogar a subscrição. Tente novamente.'], 503, self::CABECALHOS);
        }

        return $this->resposta($request, $perfil, false);
    }

    private function resposta(Request $request, string $perfil, bool $activa, ?string $token = null): JsonResponse
    {
        // Não enviar a chave a um domínio obtido de um cabeçalho Host arbitrário.
        $base = rtrim((string) config('app.url'), '/');
        $host = strtolower((string) parse_url($base, PHP_URL_HOST));
        $local = in_array($request->getHost(), ['127.0.0.1', 'localhost', '[::1]'], true);
        if ($local) {
            $base = $request->getSchemeAndHttpHost();
        }
        $publico = !$local && $host === $request->getHost() && str_starts_with($base, 'https://')
            && str_contains($host, '.') && !str_ends_with($host, '.local')
            && (!filter_var($host, FILTER_VALIDATE_IP)
                || filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE));
        $url = $token === null ? null : $base.route('agenda.calendario.feed', ['token' => $token], false);

        return response()->json(compact('activa', 'perfil', 'url', 'publico'), 200, self::CABECALHOS);
    }

    public function descarregar(Request $request): Response
    {
        [$email, $perfil, $titular] = $this->identidade($request);

        return $this->ficheiro($email, $perfil, $titular, true);
    }

    public function feed(string $token): Response
    {
        // Este URL é uma credencial de leitura. Não usar cookies, sessão ou parâmetros de identidade.
        $identidade = $this->subscricoes->resolver($token);
        if ($identidade === null) {
            return response('', 404, self::CABECALHOS);
        }
        $limite = new RateLimiter(Cache::store('file'));
        $chave = 'agenda-ics-'.hash('sha256', $token);
        if ($limite->tooManyAttempts($chave, 20)) {
            return response('', 429, self::CABECALHOS + ['Retry-After' => $limite->availableIn($chave)]);
        }
        $limite->hit($chave, 60);

        return $this->ficheiro($identidade['email'], $identidade['perfil'], $identidade['titular'], false);
    }

    private function ficheiro(string $email, string $perfil, string $titular, bool $anexo): Response
    {
        try {
            $conteudo = $this->calendario->gerar($email, $perfil, $titular);
        } catch (Throwable) {
            // Um calendário vazio com HTTP 200 apagaria eventos no leitor externo.
            return response('Agenda temporariamente indisponível.', 503, self::CABECALHOS + ['Retry-After' => '300']);
        }

        return response($conteudo, 200, self::CABECALHOS + [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => ($anexo ? 'attachment' : 'inline').'; filename="SIGA-'.$perfil.'.ics"',
        ]);
    }
}
