<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class GoogleAgendaLigacoes
{
    public function __construct(
        private readonly GoogleAgendaOAuth $oauth,
        private readonly GoogleAgendaPessoal $leitor,
        private readonly GoogleAgendaEventos $exportador,
        private readonly SubscricoesAgenda $subscricoes
    ) {}

    // O disco local é privado. Nunca se guardam aqui os eventos pessoais.
    private function pasta(): string
    {
        return 'private/agenda-google/'.$this->subscricoes->titular('', 'instalacao').'/';
    }

    public function titular(string $email, string $perfil, string $conta): string
    {
        return hash_hmac('sha256', $this->subscricoes->titular($email, $perfil)."\0".$conta, (string) config('app.key'));
    }

    private function caminho(string $titular): string
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $titular)) {
            throw new RuntimeException('Identificação inválida.');
        }

        return $this->pasta().$titular;
    }

    private function ler(string $titular): ?array
    {
        $texto = Storage::disk('local')->get($this->caminho($titular));
        if ($texto === null) {
            return null;
        }
        $dados = json_decode(Crypt::decryptString($texto), true, 8, JSON_THROW_ON_ERROR);
        if (($dados['titular'] ?? null) !== $titular ||
            !hash_equals($titular, $this->titular($dados['email'], $dados['perfil'], $dados['conta']))) {
            throw new RuntimeException('Ligação inválida.');
        }

        return $dados;
    }

    private function guardar(array $dados): void
    {
        $cifrado = Crypt::encryptString(json_encode($dados, JSON_THROW_ON_ERROR));
        if (!Storage::disk('local')->put($this->caminho($dados['titular']), $cifrado, 'private')) {
            throw new RuntimeException('Não foi possível guardar a ligação.');
        }
    }

    private function exclusivo(string $titular, callable $operacao): mixed
    {
        return Cache::store('file')->lock('agenda-google-'.$titular, 600)->block(4, $operacao);
    }

    public function associar(string $email, string $perfil, string $conta, array $tokens): void
    {
        $titular = $this->titular($email, $perfil, $conta);
        $this->exclusivo($titular, function () use ($email, $perfil, $conta, $titular, $tokens) {
            $anterior = $this->ler($titular);
            $sub = hash('sha256', $tokens['sub']);
            $mesmaConta = ($anterior['sub'] ?? null) === $sub;
            if (isset($anterior['credenciais']) && !$mesmaConta) {
                throw new RuntimeException('Desligue primeiro a conta anterior.');
            }
            $this->guardar(compact('email', 'perfil', 'conta', 'titular', 'sub') + [
                'calendario' => $mesmaConta ? $anterior['calendario'] : null,
                'credenciais' => [
                    'refresh_token' => $tokens['refresh_token'],
                    'access_token' => $tokens['access_token'],
                    'expires_at' => $tokens['expires_at'],
                ],
            ]);
        });
    }

    public function desligar(string $titular): void
    {
        $this->exclusivo($titular, function () use ($titular) {
            $dados = $this->ler($titular);
            if ($dados) {
                // Conservar apenas a referência para não duplicar o calendário ao voltar a ligar.
                // Revogar o projecto inteiro no Google também interromperia o login e outros perfis.
                unset($dados['credenciais'], $dados['ultima'], $dados['falha']);
                $this->guardar($dados);
            }
        });
    }

    public function estado(string $titular): array
    {
        $dados = $this->ler($titular);

        return [
            'ligada' => isset($dados['credenciais']),
            'ultima' => $dados['ultima'] ?? null,
            'falha' => $dados['falha'] ?? false,
        ];
    }

    private function acesso(array &$dados): string
    {
        if (!isset($dados['credenciais'])) {
            throw new RuntimeException('Sem autorização.', 403);
        }
        $tokens = $dados['credenciais'];
        if ($tokens['expires_at'] <= now()->getTimestamp() + 90) {
            $renovados = $this->oauth->renovar($tokens['refresh_token']);
            $dados['credenciais'] = $renovados + $tokens;
            $this->guardar($dados);
        }

        return $dados['credenciais']['access_token'];
    }

    public function pessoais(string $titular, string $inicio, string $fim): array
    {
        $dados = $this->ler($titular);
        if (!isset($dados['credenciais'])) {
            return [];
        }
        // Uma leitura normal não precisa de esperar pela publicação institucional em curso.
        $token = $dados['credenciais']['access_token'];
        if ($dados['credenciais']['expires_at'] <= now()->getTimestamp() + 90) {
            $token = $this->exclusivo($titular, function () use ($titular) {
                $actual = $this->ler($titular) ?? [];

                return $this->acesso($actual);
            });
        }
        $eventos = $this->leitor->consultar($token, $titular, $inicio, $fim);
        $actual = $this->ler($titular);

        return isset($actual['credenciais']) && $dados['sub'] === $actual['sub'] ? $eventos : [];
    }

    public function publicar(string $titular, bool $forcar = false): array
    {
        return $this->exclusivo($titular, function () use ($titular, $forcar) {
            $dados = $this->ler($titular);
            if (!isset($dados['credenciais']) || (!$forcar && ($dados['ultima'] ?? 0) > now()->getTimestamp() - 840)) {
                return [];
            }
            try {
                $token = $this->acesso($dados);
                $resultado = $this->exportador->sincronizar(
                    $token, $dados['email'], $dados['perfil'], $titular, $dados['calendario'],
                    function (string $id) use (&$dados) {
                        $dados['calendario'] = $id;
                        $this->guardar($dados);
                    }
                );
                $dados['ultima'] = now()->getTimestamp();
                $dados['falha'] = false;
                $this->guardar($dados);

                return $resultado;
            } catch (Throwable) {
                $dados['falha'] = true;
                $this->guardar($dados);
                throw new RuntimeException('Não foi possível actualizar o calendário institucional.');
            }
        });
    }

    public function publicarPendentes(): int
    {
        $falhas = 0;
        foreach (Storage::disk('local')->files($this->pasta()) as $ficheiro) {
            try {
                $this->publicar(basename($ficheiro));
            } catch (Throwable) {
                // Isolar contas e nunca escrever identificadores nem conteúdos no registo.
                ++$falhas;
            }
        }

        return $falhas;
    }
}
