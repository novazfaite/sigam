<?php

namespace App\Http\Controllers;

use App\Support\AgendaEndpoint;
use App\Support\PerfilAgenda;
use App\Support\SessaoPortal;
use Illuminate\Http\Client\Response as ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

final class PerfilArquivosController extends Controller
{
    private const CABECALHOS = [
        'Cache-Control' => 'private, no-store, max-age=0',
        'X-Content-Type-Options' => 'nosniff',
        'Cross-Origin-Resource-Policy' => 'same-origin',
    ];

    private function identidade(Request $request): array
    {
        $email = trim((string) $request->session()->get('user.email'));
        abort_if($email === '', 401);
        abort_unless(SessaoPortal::propria($request->session()), 403);

        return ['email' => $email, 'perfil' => PerfilAgenda::actual($request)];
    }

    private function enviar(string $metodo, array $dados, ?string $binario = null, ?string $mime = null): ?ApiResponse
    {
        $base = AgendaEndpoint::url(config('services.agenda.url'));
        $token = (string) config('services.agenda.token');
        if (!$base || trim($token) === '') {
            return null;
        }
        try {
            $cliente = Http::withToken($token)->withoutRedirecting()->connectTimeout(5)->timeout(40)
                ->accept($metodo === 'foto' ? 'image/jpeg, image/png' : 'application/json');
            if ($binario !== null) {
                // O nome original, o caminho local e os campos de identidade do browser não seguem para a API.
                $nome = match ($mime) {
                    'image/jpeg' => 'foto.jpg',
                    'image/png' => 'foto.png',
                    'application/pdf' => 'documento.pdf',
                };
                $cliente->attach('ficheiro', $binario, $nome, ['Content-Type' => $mime]);
            }

            return $cliente->post($base.'/perfil/arquivos/'.$metodo, $dados);
        } catch (Throwable) {
            return null;
        }
    }

    private function falha(?ApiResponse $resposta): JsonResponse
    {
        [$estado, $texto] = match ($resposta?->status()) {
            403 => [403, 'Não tem autorização para esta operação.'],
            409 => [409, 'Esta entrega já foi registada ou a inscrição foi alterada. Actualize a lista.'],
            413 => [413, 'O ficheiro excede o tamanho permitido pelo servidor.'],
            422 => [422, 'O ficheiro ou o requisito indicado não é válido. Verifique a selecção.'],
            default => [503, 'Os ficheiros do perfil estão indisponíveis. Verifique a instalação do módulo na API.'],
        };

        return response()->json(['message' => $texto], $estado, self::CABECALHOS);
    }

    public function estado(Request $request): JsonResponse
    {
        $identidade = $this->identidade($request);
        $resposta = $this->enviar('estado', $identidade);
        if (!$resposta?->successful() || $resposta->json('status') !== true || !is_array($resposta->json('data'))) {
            return $this->falha($resposta);
        }
        $dados = $resposta->json('data');
        $documentos = [];
        $estudante = $identidade['perfil'] === 'estudante';
        if ($estudante) {
            foreach ($dados['documentos'] ?? [] as $item) {
                if (!is_string($item['id'] ?? null) || !preg_match('/\A[a-f0-9]{64}\z/', $item['id'])
                    || !is_string($item['nome'] ?? null) || !isset($item['entregue'])) {
                    return $this->falha(null);
                }
                $documentos[] = [
                    'id' => $item['id'], 'nome' => $item['nome'], 'entregue' => (bool) $item['entregue'],
                ];
            }
        }

        return response()->json(['status' => true, 'data' => [
            'pode_foto' => (bool) ($dados['pode_foto'] ?? false),
            'tem_foto' => (bool) ($dados['tem_foto'] ?? false),
            'legados_sem_classificacao' => $estudante && !empty($dados['legados_sem_classificacao']),
            'documentos' => $documentos,
        ]], 200, self::CABECALHOS);
    }

    public function foto(Request $request): Response|JsonResponse
    {
        $resposta = $this->enviar('foto', $this->identidade($request));
        if ($resposta?->status() === 404) {
            return response('', 404, self::CABECALHOS);
        }
        if (!$resposta?->ok()) {
            return $this->falha($resposta);
        }
        $bytes = $resposta->body();
        $tipo = (@getimagesizefromstring($bytes))['mime'] ?? null;
        if (!in_array($tipo, ['image/jpeg', 'image/png'], true)) {
            return $this->falha(null);
        }

        return response($bytes, 200, self::CABECALHOS + ['Content-Type' => $tipo]);
    }

    public function guardar(Request $request): JsonResponse
    {
        $dados = $this->identidade($request);
        $documento = $request->input('tipo') === 'documento';
        abort_if($documento && $dados['perfil'] !== 'estudante', 403);
        $request->validate([
            'email' => 'prohibited', 'perfil' => 'prohibited',
            'tipo' => 'required|in:foto,documento',
            'ficheiro' => $documento ? 'required|file|max:10240|mimetypes:application/pdf|extensions:pdf'
                : 'required|file|max:5120|mimetypes:image/jpeg,image/png|extensions:jpg,jpeg,png|dimensions:max_width=4096,max_height=4096',
            'documento_id' => $documento ? ['required','string','regex:/\A[a-f0-9]{64}\z/'] : 'prohibited',
        ]);
        $ficheiro = $request->file('ficheiro');
        $bytes = $ficheiro->get();
        if ($documento) {
            if (!str_starts_with($bytes, '%PDF-') || !str_contains(substr($bytes, -2048), '%%EOF')) {
                throw ValidationException::withMessages(['ficheiro' => 'Seleccione um PDF válido e completo.']);
            }
            $dados['documento_id'] = $request->input('documento_id');
        }
        $dados['tipo'] = $request->input('tipo');
        $resposta = $this->enviar('guardar', $dados, $bytes, $ficheiro->getMimeType());
        if (!$resposta?->successful() || $resposta->json('status') !== true) {
            return $this->falha($resposta);
        }

        return response()->json(['status' => true], 200, self::CABECALHOS);
    }
}
