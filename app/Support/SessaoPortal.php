<?php

namespace App\Support;

use Illuminate\Contracts\Session\Session;
use Illuminate\Http\RedirectResponse;

final class SessaoPortal
{
    // Uma sessão "Entrar como" nunca comprova a identidade do titular.
    public static function propria(Session $sessao): bool
    {
        if ($sessao->get('agenda_representacao')) {
            return false;
        }

        $user = $sessao->get('user');
        $titular = $sessao->get('agenda_titular');

        return is_array($user) && !empty($user['email']) && is_string($titular)
            && hash_equals(self::conta($user), $titular);
    }

    public static function perfisAtendimento(Session $sessao): array
    {
        return self::propria($sessao) ? PerfilAgenda::disponiveis($sessao) : [];
    }

    // O perfil anterior é apenas uma preferência. Os vínculos vêm do novo login.
    public static function regressarAoPerfil(Session $sessao): ?RedirectResponse
    {
        $vista = $sessao->pull('perfil_retorno');
        if (!is_string($vista) || !self::propria($sessao)) {
            return null;
        }

        $perfis = PerfilAgenda::disponiveis($sessao);
        return redirect()->route('perfil', isset($perfis[$vista]) ? ['vista_agenda' => $vista] : []);
    }

    private static function conta(array $user): string
    {
        $stamp = $user['UsuarioStamp'] ?? $user['UserStamp'] ?? $user['id'] ?? '';

        return hash('sha256', mb_strtolower(trim($user['email']))."\0".(string) $stamp);
    }

    public static function iniciar(Session $sessao, array $dados, mixed $edicao, bool $representacao = false): void
    {
        $utilizador = $dados['usuario'][0] ?? null;
        if (!is_array($utilizador) || empty($utilizador['email'])) {
            throw new \UnexpectedValueException('O login não devolveu uma conta válida.');
        }

        if ($sessao->has('user')) {
            $sessao->flush();
        }
        $sessao->forget(['estudante', 'professor', 'curso']);
        $sessao->regenerate(true);
        $sessao->forget(['agenda_titular', 'agenda_google_perfil']);
        $sessao->put('agenda_representacao', $representacao);
        if (!$representacao) {
            $sessao->put('agenda_titular', self::conta($utilizador));
        }
        $sessao->put(['user' => $utilizador, 'edition' => $edicao]);
        foreach (['estudante', 'professor'] as $perfil) {
            if (!empty($dados[$perfil][0])) {
                $sessao->put($perfil, $dados[$perfil]);
            }
        }
    }
}
