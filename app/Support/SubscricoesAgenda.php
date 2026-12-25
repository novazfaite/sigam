<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class SubscricoesAgenda
{
    // Os dois índices ficam no disco local privado. O URL nunca é gravado.
    private function pasta(): string
    {
        $instituicao = [
            config('app.url'), config('services.agenda.url'), config('services.agenda.origem_eventos_portal'),
        ];

        return 'private/agenda-calendarios/'.hash('sha256', json_encode($instituicao, JSON_THROW_ON_ERROR)).'/';
    }

    public function titular(string $email, string $perfil): string
    {
        return hash_hmac('sha256', $this->pasta().$perfil."\0".mb_strtolower(trim($email)), (string) config('app.key'));
    }

    private function indice(string $titular): string
    {
        return $this->pasta().'titulares/'.$titular;
    }

    private function ficha(string $hash): string
    {
        return $this->pasta().'tokens/'.$hash;
    }

    private function actual(string $titular): ?string
    {
        $hash = Storage::disk('local')->get($this->indice($titular));

        return is_string($hash) && preg_match('/\A[a-f0-9]{64}\z/', $hash) ? $hash : null;
    }

    public function activa(string $titular): bool
    {
        $hash = $this->actual($titular);

        return $hash !== null && Storage::disk('local')->exists($this->ficha($hash));
    }

    public function criar(string $email, string $perfil): string
    {
        $titular = $this->titular($email, $perfil);

        return Cache::store('file')->lock('assinatura-agenda-'.$titular, 15)->block(3, function () use ($email, $perfil, $titular) {
            $disco = Storage::disk('local');
            $anterior = $this->actual($titular);
            $token = bin2hex(random_bytes(32));
            $hash = hash('sha256', $token);
            $ficha = Crypt::encryptString(json_encode(compact('email', 'perfil', 'hash', 'titular'), JSON_THROW_ON_ERROR));
            if (!$disco->put($this->ficha($hash), $ficha, 'private')) {
                throw new RuntimeException('Não foi possível guardar a subscrição.');
            }
            if (!$disco->put($this->indice($titular), $hash, 'private')) {
                $disco->delete($this->ficha($hash));
                throw new RuntimeException('Não foi possível activar a subscrição.');
            }
            if ($anterior !== null) {
                $disco->delete($this->ficha($anterior));
            }

            return $token;
        });
    }

    public function revogar(string $titular): void
    {
        Cache::store('file')->lock('assinatura-agenda-'.$titular, 15)->block(3, function () use ($titular) {
            $disco = Storage::disk('local');
            $hash = $this->actual($titular);
            // Só o hash no índice do titular dá acesso. Uma ficha órfã não autoriza a leitura.
            if ($hash !== null) {
                if (!$disco->delete($this->indice($titular))) {
                    throw new RuntimeException('Não foi possível revogar a subscrição.');
                }
                $disco->delete($this->ficha($hash));
            }
        });
    }

    public function resolver(string $token): ?array
    {
        $hash = hash('sha256', $token);
        $ficha = Storage::disk('local')->get($this->ficha($hash));
        if ($ficha === null) {
            return null;
        }
        try {
            $dados = json_decode(Crypt::decryptString($ficha), true, 8, JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            return null;
        }
        if (!is_string($dados['email'] ?? null) || !in_array($dados['perfil'] ?? null, ['professor', 'estudante', 'funcionario'], true)
            || ($dados['hash'] ?? null) !== $hash) {
            return null;
        }
        $titular = $this->titular($dados['email'], $dados['perfil']);
        if (($dados['titular'] ?? null) !== $titular || !hash_equals($hash, $this->actual($titular) ?? '')) {
            return null;
        }

        return $dados;
    }
}
