<?php

namespace App\Http\Controllers;

use App\Support\CalendarioAgenda;
use App\Support\GoogleAgendaLigacoes;
use App\Support\GoogleAgendaOAuth;
use App\Support\PerfilAgenda;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

final class GoogleAgendaController extends Controller
{
    private const CABECALHOS = [
        'Cache-Control' => 'private, no-store, max-age=0',
        'Referrer-Policy' => 'no-referrer',
        'X-Content-Type-Options' => 'nosniff',
    ];

    public function __construct(
        private readonly GoogleAgendaLigacoes $ligacoes,
        private readonly GoogleAgendaOAuth $oauth
    ) {}

    private function identidade(Request $request, ?string $perfil = null): array
    {
        $sessao = $request->session();
        $email = trim((string) $sessao->get('user.email'));
        abort_if($email === '', 401);
        abort_unless(PerfilAgenda::podeSincronizar($sessao), 403);
        $perfil ??= PerfilAgenda::actual($request);
        abort_unless(isset(PerfilAgenda::disponiveis($sessao)[$perfil]), 403);
        $conta = $sessao->get('agenda_titular');

        return [$email, $perfil, $conta, $this->ligacoes->titular($email, $perfil, $conta)];
    }

    private function configurado(Request $request): bool
    {
        return $this->oauth->configurado() && rtrim((string) config('app.url'), '/') === $request->root();
    }

    public function estado(Request $request): JsonResponse
    {
        [, , , $titular] = $this->identidade($request);
        try {
            return response()->json(['configurado' => $this->configurado($request)] + $this->ligacoes->estado($titular), 200, self::CABECALHOS);
        } catch (Throwable) {
            return $this->erro();
        }
    }

    public function ligar(Request $request, CalendarioAgenda $agenda): RedirectResponse
    {
        [$email, $perfil, , $titular] = $this->identidade($request);
        try {
            if (!$this->configurado($request)) {
                return $this->voltar($perfil, 'configuracao');
            }
            $agenda->confirmarPerfil($email, $perfil);
            $destino = $this->oauth->autorizar($request, $titular, $perfil);
            $request->session()->put('agenda_google_perfil', $perfil);

            return redirect()->away($destino, 303, self::CABECALHOS);
        } catch (Throwable) {
            return $this->voltar($perfil, 'indisponivel');
        }
    }

    public function callback(Request $request): RedirectResponse
    {
        $perfil = $request->session()->get('agenda_google_perfil');
        if (!is_string($perfil) || !PerfilAgenda::podeSincronizar($request->session())) {
            return redirect()->route('login', [], 303, self::CABECALHOS);
        }
        [$email, , $conta, $titular] = $this->identidade($request, $perfil);
        try {
            if (!$this->configurado($request)) {
                return $this->voltar($perfil, 'configuracao');
            }
            $tokens = $this->oauth->concluir($request, $titular, $perfil);
            $request->session()->forget('agenda_google_perfil');
            $this->ligacoes->associar($email, $perfil, $conta, $tokens);

            return $this->voltar($perfil, 'sucesso');
        } catch (Throwable) {
            return $this->voltar($perfil, 'recusado');
        }
    }

    private function voltar(string $perfil, string $resultado): RedirectResponse
    {
        return redirect()->route('home', ['vista_agenda' => $perfil], 303, self::CABECALHOS)
            ->with('agenda_google_resultado', $resultado);
    }

    public function eventos(Request $request): JsonResponse
    {
        [, , , $titular] = $this->identidade($request);
        $datas = $request->validate([
            'inicio' => 'required|date_format:Y-m-d',
            'fim' => 'required|date_format:Y-m-d|after:inicio',
        ]);
        try {
            $eventos = $this->ligacoes->pessoais($titular, $datas['inicio'], $datas['fim']);

            return response()->json(compact('eventos'), 200, self::CABECALHOS);
        } catch (\InvalidArgumentException) {
            return response()->json(['message' => 'Intervalo inválido.'], 422, self::CABECALHOS);
        } catch (Throwable) {
            return $this->erro();
        }
    }

    public function sincronizar(Request $request): JsonResponse
    {
        [, , , $titular] = $this->identidade($request);
        try {
            if (!$this->ligacoes->estado($titular)['ligada']) {
                return response()->json(['ligada' => false], 409, self::CABECALHOS);
            }
            $resultado = $this->ligacoes->publicar($titular, $request->boolean('manual'));

            return response()->json($this->ligacoes->estado($titular) + $resultado, 200, self::CABECALHOS);
        } catch (Throwable) {
            return $this->erro();
        }
    }

    public function desligar(Request $request): JsonResponse
    {
        [, , , $titular] = $this->identidade($request);
        $request->session()->forget('agenda_google_perfil');
        try {
            $this->ligacoes->desligar($titular);

            return response()->json(['ligada' => false, 'configurado' => $this->configurado($request)], 200, self::CABECALHOS);
        } catch (Throwable) {
            return $this->erro();
        }
    }

    private function erro(): JsonResponse
    {
        return response()->json(['message' => 'Não foi possível comunicar com o Google Calendar.'], 503, self::CABECALHOS);
    }
}
