<?php

namespace App\Http\Controllers;

use App\Support\AgendaEndpoint;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

final class VerificarCartaoController extends Controller
{
    public function __invoke(Request $request, string $codigoCartao): Response
    {
        $limite = new RateLimiter(Cache::store('file'));
        $chave = 'verificar-ce-'.hash('sha256', (string) $request->ip());
        if ($limite->tooManyAttempts($chave, 60)) {
            return $this->pagina(429);
        }
        $limite->hit($chave, 60);
        if (!preg_match('/\ASIGA-C[EP]1-[0-9a-f]{64}\z/i', $codigoCartao)) {
            return $this->pagina(400);
        }
        $base = AgendaEndpoint::url(config('services.agenda.url'));
        $token = trim((string) config('services.agenda.token'));
        if (!$base || $token === '') {
            return $this->pagina(503);
        }
        try {
            $resposta = Http::acceptJson()->withToken($token)->withoutRedirecting()
                ->connectTimeout(4)->timeout(15)->post($base.'/cartoes/verificar', ['codigo' => strtoupper($codigoCartao)]);
        } catch (Throwable) {
            return $this->pagina(503);
        }
        if ($resposta->status() === 404 && $resposta->json('status') === false) {
            return $this->pagina(404);
        }
        $dados = $resposta->json('data');
        if (!$resposta->ok() || $resposta->json('status') !== true || !is_array($dados)
            || !in_array($dados['estado'] ?? null, ['Válido','Expirado','Revogado'], true)) {
            return $this->pagina(503);
        }
        $tipo = $dados['tipo_titular'] ?? null;
        $pessoal = str_starts_with(strtoupper($codigoCartao), 'SIGA-CP1-');
        if ($pessoal ? !in_array($tipo, ['Docente', 'Funcionário'], true) : $tipo !== 'Estudante') {
            return $this->pagina(503);
        }
        $cartao = ['estado' => $dados['estado'], 'tipo_titular' => $tipo];
        foreach (['grau', 'operador', 'contactos'] as $campo) {
            $valor = $dados[$campo] ?? '';
            if (!is_string($valor)) {
                return $this->pagina(503);
            }
            $cartao[$campo] = trim($valor);
        }
        if ($cartao['operador'] === '' || $cartao['grau'] === '') {
            return $this->pagina(503);
        }
        foreach (['numero','nome','numero_estudante','curso','instituicao'] as $campo) {
            if (!is_string($dados[$campo] ?? null) || trim($dados[$campo]) === '') {
                return $this->pagina(503);
            }
            $cartao[$campo] = trim($dados[$campo]);
        }
        foreach (['emitido_em','valido_ate','revogado_em'] as $campo) {
            if ($campo === 'revogado_em' && $cartao['estado'] !== 'Revogado') {
                if (!empty($dados[$campo])) {
                    return $this->pagina(503);
                }
                continue;
            }
            $data = $dados[$campo] ?? null;
            if (!is_string($data) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $data, $p)
                || !checkdate((int) $p[2], (int) $p[3], (int) $p[1])) {
                return $this->pagina(503);
            }
            $cartao[$campo] = $p[3].'/'.$p[2].'/'.$p[1];
        }
        $foto = $dados['fotografia'] ?? null;
        $cartao['fotografia'] = is_string($foto) && preg_match('~\Adata:image/(?:jpeg|png|bmp|gif|webp);base64,[A-Za-z0-9+/]++={0,2}\z~D', $foto) ? $foto : null;

        return $this->pagina(200, $cartao);
    }

    private function pagina(int $estado, ?array $cartao = null): Response
    {
        return response()->view('auth.cartao', compact('estado', 'cartao'), $estado, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'",
        ]);
    }
}
