<?php

namespace App\Services\Notas;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ClienteNotasApiException extends RuntimeException
{
    private ?int $statusHttp;

    public function __construct(
        string $message,
        ?int $statusHttp = null,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
        $this->statusHttp = $statusHttp;
    }

    public function statusHttp(): ?int
    {
        return $this->statusHttp;
    }

    public function eConflito(): bool
    {
        return $this->statusHttp === 409;
    }
}

/**
 * Cliente servidor-a-servidor. O token nunca é enviado ao Blade/JavaScript.
 */
class ClienteNotasApi
{
    private string $urlBase;
    private string $token;

    public function __construct()
    {
        $this->urlBase = rtrim(
            trim((string) config('services.notas_api.url')),
            '/'
        );
        $this->token = trim(
            (string) config('services.notas_api.token')
        );

        if ($this->urlBase === '') {
            throw new ClienteNotasApiException(
                'NOTAS_API_URL não está configurada.'
            );
        }

        if ($this->token === '') {
            throw new ClienteNotasApiException(
                'NOTAS_API_TOKEN não está configurada.'
            );
        }
    }

    public function consultar(array $filtros): array
    {
        return $this->enviar('/notas_unificadas', $filtros);
    }

    public function lancar(array $pedido): array
    {
        return $this->enviar('/notas_lancamento', $pedido);
    }

    private function enviar(string $endpoint, array $pedido): array
    {
        try {
            $resposta = Http::acceptJson()
                ->asJson()
                ->withToken($this->token)
                ->connectTimeout(10)
                ->timeout(90)
                ->post($this->urlBase . $endpoint, $pedido);
        } catch (ConnectionException $erro) {
            throw new ClienteNotasApiException(
                'Não foi possível comunicar com a API de notas.',
                null,
                $erro
            );
        }

        $conteudo = $resposta->json();
        $mensagem = is_array($conteudo)
            ? trim((string) ($conteudo['message'] ?? ''))
            : '';

        if (!$resposta->successful() ||
            !is_array($conteudo) ||
            !($conteudo['status'] ?? false)) {
            if ($mensagem === '') {
                $mensagem = 'A API de notas não concluiu a operação.';
            }

            throw new ClienteNotasApiException(
                $mensagem,
                $resposta->status()
            );
        }

        $dados = $conteudo['data'] ?? [];
        return is_array($dados) ? $dados : [];
    }
}
