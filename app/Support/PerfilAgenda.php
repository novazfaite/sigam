<?php

namespace App\Support;

use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;

final class PerfilAgenda
{
    // Uma representação ou uma sessão anterior à prova de titularidade só pode ver a ajuda.
    public static function podeSincronizar(Session $sessao): bool
    {
        return !$sessao->get('agenda_representacao') && SessaoPortal::propria($sessao);
    }

    // Uma conta pode ter mais de uma ficha. A vista pessoal abre primeiro.
    public static function disponiveis(Session $sessao): array
    {
        $perfis = [];
        if (!empty($sessao->get('estudante.0'))) {
            $perfis['estudante'] = 'Estudante';
        }
        if (!empty($sessao->get('professor.0'))) {
            $perfis['professor'] = 'Docente';
        }
        // Uma conta administrativa pode ter ficha docente sem ficha funcional.
        // A API confirma o vínculo e os direitos na instituição a cada consulta.
        $admin = in_array($sessao->get('user.Admin'), [true, 1, '1'], true);
        if (!$perfis || $admin || filled($sessao->get('user.FuncStamp'))) {
            $perfis['funcionario'] = 'Funcionário';
        }

        return $perfis;
    }

    public static function aulas(Session $sessao): array
    {
        return array_intersect_key(self::disponiveis($sessao), array_flip(['estudante', 'professor']));
    }

    public static function actual(Request $request): string
    {
        $perfis = self::disponiveis($request->session());
        // A selecção pertence à página. Duas abas podem usar perfis diferentes.
        $vista = $request->query('vista_agenda', array_key_first($perfis));
        abort_unless(is_string($vista) && isset($perfis[$vista]), 403);

        return $vista;
    }
}
