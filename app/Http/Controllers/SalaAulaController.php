<?php

namespace App\Http\Controllers;

use App\Support\AgendaEndpoint;
use App\Support\PerfilAgenda;
use App\Support\SessaoPortal;
use Illuminate\Http\Client\ConnectionException;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\HeaderUtils;

final class SalaAulaController extends Controller
{
    private const CABECALHOS = [
        'Cache-Control' => 'private, no-store',
        'X-Content-Type-Options' => 'nosniff',
        'Cross-Origin-Resource-Policy' => 'same-origin',
    ];

    private const TIPOS = [
        'pdf' => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    public function historico(Request $request): Response|RedirectResponse
    {
        $sessao = $request->session();
        if (!$sessao->has('user')) {
            return redirect()->route('login');
        }
        $perfilAgenda = PerfilAgenda::actual($request);
        $perfisAgenda = PerfilAgenda::aulas($sessao);
        abort_unless(isset($perfisAgenda[$perfilAgenda]), 403);
        $titular = SessaoPortal::propria($sessao);
        $filtros = array_filter($request->validate([
            'pesquisa' => ['nullable', 'string', 'max:100'],
            'mes' => ['nullable', 'date_format:Y-m', 'after_or_equal:1900-01', 'before:9999-01'],
        ]), static fn ($v) => $v !== null);
        $pagina = (int) ($request->validate(['pagina' => 'sometimes|integer|between:1,100000'])['pagina'] ?? 1);
        $aulas = [];
        $mais = false;
        $erro = null;
        if ($titular) {
            $lista = $this->enviar('/historico', [
                'email' => trim($sessao->get('user.email')), 'perfil' => $perfilAgenda, 'pagina' => $pagina,
            ] + $filtros);
            if ($lista instanceof JsonResponse) {
                $erro = $lista->getStatusCode() === 404
                    ? 'O histórico de aulas ainda não está disponível na API desta instituição.'
                    : $lista->getData(true)['message'];
            } elseif (!is_array($lista['aulas'] ?? null) || !is_bool($lista['mais'] ?? null)) {
                $erro = 'Não foi possível carregar o histórico de aulas.';
            } else {
                $mais = $lista['mais'];
                foreach ($lista['aulas'] as $aula) {
                    if (!is_array($aula) || !isset($aula['evento_id'], $aula['inicio'], $aula['fim'], $aula['disciplina'],
                        $aula['turma'], $aula['estado'], $aula['mensagens'], $aula['tarefas'], $aula['materiais'])) {
                        $erro = 'A API devolveu um registo incompleto.';
                        break;
                    }
                    try {
                        foreach (['inicio', 'fim'] as $campo) {
                            $aula[$campo] = CarbonImmutable::parse($aula[$campo])->setTimezone(config('services.agenda.fuso'));
                        }
                    } catch (\Exception) {
                        $erro = 'A API devolveu uma data de aula inválida.';
                        break;
                    }
                    $aulas[] = $aula;
                }
            }
        }

        return response()->view('agenda.historico', compact(
            'perfilAgenda', 'perfisAgenda', 'titular', 'filtros', 'pagina', 'aulas', 'mais', 'erro'
        ), 200, self::CABECALHOS);
    }

    public function consultar(Request $request): JsonResponse
    {
        $dados = $this->dados($request, ['apos_id' => 'sometimes|integer|min:0']);
        $sala = $this->enviar('', $dados);
        if ($sala instanceof JsonResponse) {
            return $sala;
        }
        if ((string) ($sala['evento_id'] ?? '') !== (string) $dados['evento_id'] || !is_bool($sala['aberta'] ?? null)) {
            return $this->falha();
        }
        $resultado = Arr::only($sala, ['evento_id', 'titulo', 'disciplina', 'turma', 'sala', 'inicio', 'fim', 'aberta', 'mais']);
        if ($dados['perfil'] === 'professor') {
            $resultado += Arr::only($sala, ['estado_sumario', 'situacao']);
        }
        $resultado['preparacao'] = $dados['perfil'] === 'professor' && !$sala['aberta']
            && ($sala['preparacao'] ?? false) === true;
        foreach ([
            'mensagens' => ['id', 'tarefa_id', 'autor', 'perfil', 'propria', 'texto', 'criado_em'],
            'tarefas' => ['id', 'titulo', 'texto', 'autor', 'criado_em'],
            'materiais' => ['id', 'tarefa_id', 'nome', 'tamanho', 'autor', 'criado_em'],
        ] as $grupo => $campos) {
            if (!is_array($sala[$grupo] ?? null)) {
                return $this->falha();
            }
            $resultado[$grupo] = [];
            foreach ($sala[$grupo] as $item) {
                if (!is_array($item) || empty($item['id'])) {
                    return $this->falha();
                }
                $visivel = Arr::only($item, $campos);
                if ($grupo === 'materiais') {
                    $visivel['pode_remover'] = $dados['perfil'] === 'professor'
                        && ($resultado['preparacao'] || $resultado['aberta'])
                        && ($item['pode_remover'] ?? false) === true;
                }
                $resultado[$grupo][] = $visivel;
            }
        }

        return response()->json(['data' => $resultado], 200, self::CABECALHOS);
    }

    public function sumario(Request $request): JsonResponse
    {
        // O Portal identifica o docente e a operação. Só o Registo Académico pode confirmar.
        $enviar = $request->isMethod('post');
        $dados = $this->dados($request, $enviar ? [
            'versao' => 'required|integer|min:0',
            'situacao' => 'required|in:Dada,Parcial,NaoDada',
            'minutos' => 'required|integer|min:0',
            'sumario' => 'required_unless:situacao,NaoDada|nullable|string|max:4000',
            'justificacao' => 'required_unless:situacao,Dada|nullable|string|max:1000',
        ] : [], true);
        if ($enviar) {
            $dados['minutos'] = (int) $dados['minutos'];
            $dados['versao'] = (int) $dados['versao'];
            if (($dados['situacao'] === 'NaoDada') !== ($dados['minutos'] === 0)) {
                throw ValidationException::withMessages(['minutos' => 'Confira a situação da aula e os minutos leccionados.']);
            }
            if ($dados['situacao'] === 'NaoDada') {
                $dados['sumario'] = null;
            }
        }
        $dados['acao'] = $enviar ? 'Submeter' : 'Consultar';
        $registo = $this->enviar('/sumario', $dados);
        if ($registo instanceof JsonResponse) {
            return $registo;
        }
        if ((string) ($registo['evento_id'] ?? '') !== (string) $dados['evento_id']
            || !in_array($registo['estado'] ?? null, ['Pendente','Submetido','Devolvido','Confirmado'], true)
            || !is_bool($registo['pode_submeter'] ?? null)
            || !is_int($registo['versao'] ?? null) || $registo['versao'] < 0
            || !is_int($registo['duracao'] ?? null) || $registo['duracao'] < 1
            || ($enviar && $registo['estado'] !== 'Submetido')) {
            return $this->falha();
        }
        $registo['pode_submeter'] = $registo['pode_submeter']
            && in_array($registo['estado'], ['Pendente','Devolvido'], true);

        return response()->json(['data' => Arr::only($registo, [
            'evento_id', 'estado', 'situacao', 'sumario', 'justificacao', 'minutos',
            'duracao', 'versao', 'observacao', 'pode_submeter',
        ])], 200, self::CABECALHOS);
    }

    public function mensagem(Request $request): JsonResponse
    {
        return $this->gravar('/mensagem', $this->dados($request, [
            'texto' => 'required|string|max:2000', 'tarefa_id' => 'sometimes|integer|min:1',
        ]));
    }

    public function tarefa(Request $request): JsonResponse
    {
        return $this->gravar('/tarefa', $this->dados($request, [
            'titulo' => 'required|string|max:160', 'texto' => 'nullable|string|max:4000',
        ], true));
    }

    public function material(Request $request): JsonResponse
    {
        $dados = $this->dados($request, [
            'tarefa_id' => 'sometimes|integer|min:1', 'ficheiro' => 'required|file|max:10240|extensions:pdf,docx',
        ], true);
        $ficheiro = $dados['ficheiro'];
        unset($dados['ficheiro']);
        $nome = $ficheiro->getClientOriginalName();
        $ext = strtolower($ficheiro->getClientOriginalExtension());
        $bytes = $ficheiro->get();
        if (!$this->valido($nome, $bytes)) {
            throw ValidationException::withMessages(['ficheiro' => 'Seleccione um PDF ou DOCX válido, até 10 MB.']);
        }

        // A API verifica também a estrutura interna do documento antes da gravação.
        return $this->gravar('/material', $dados, [$nome, $bytes, self::TIPOS[$ext]]);
    }

    public function remover(Request $request): JsonResponse
    {
        $dados = $this->dados($request, ['material_id' => 'required|integer|min:1'], true);
        return $this->gravar('/remover', $dados);
    }

    public function descarregar(Request $request): Response|JsonResponse
    {
        $dados = $this->dados($request, ['material_id' => 'required|integer|min:1']);
        $item = $this->enviar('/descarregar', $dados);
        if ($item instanceof JsonResponse) {
            return $item;
        }
        $nome = $item['nome'] ?? null;
        $bytes = is_string($item['ficheiro_base64'] ?? null) ? base64_decode($item['ficheiro_base64'], true) : false;
        if (!is_string($nome) || !$this->valido($nome, $bytes)) {
            return $this->falha();
        }
        $ext = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
        if (($item['mime'] ?? null) !== self::TIPOS[$ext]) {
            return $this->falha();
        }

        return response($bytes, 200, self::CABECALHOS + [
            'Content-Type' => self::TIPOS[$ext],
            'Content-Disposition' => HeaderUtils::makeDisposition('attachment', $nome, 'material.'.$ext),
        ]);
    }

    private function valido(string $nome, string|false $bytes): bool
    {
        if (!is_string($bytes) || strlen($bytes) > 10 * 1024 * 1024 || mb_strlen($nome) > 200
            || preg_match('~[\\\\/\x00-\x1F\x7F]~', $nome)) {
            return false;
        }
        return match (strtolower(pathinfo($nome, PATHINFO_EXTENSION))) {
            'pdf' => str_starts_with($bytes, '%PDF-') && str_contains(substr($bytes, -2048), '%%EOF'),
            'docx' => str_starts_with($bytes, "PK\x03\x04"),
            default => false,
        };
    }

    private function dados(Request $request, array $regras, bool $docente = false): array
    {
        $sessao = $request->session();
        $email = trim((string) $sessao->get('user.email'));
        abort_if($email === '', 401);
        abort_unless(SessaoPortal::propria($sessao), 403);
        $perfil = PerfilAgenda::actual($request);
        abort_unless($perfil === 'professor' || (!$docente && $perfil === 'estudante'), 403);

        return compact('email', 'perfil') + $request->validate(['evento_id' => 'required|integer|min:1'] + $regras);
    }

    private function gravar(string $rota, array $dados, ?array $material = null): JsonResponse
    {
        $item = $this->enviar($rota, $dados, $material);
        if ($item instanceof JsonResponse) {
            return $item;
        }
        if (empty($item['id']) || ($rota === '/remover' && (string) $item['id'] !== (string) $dados['material_id'])) {
            return $this->falha();
        }
        return response()->json(['data' => ['id' => $item['id']]], 200, self::CABECALHOS);
    }

    private function enviar(string $rota, array $dados, ?array $material = null): array|JsonResponse
    {
        $base = AgendaEndpoint::url(config('services.agenda.url'));
        $token = (string) config('services.agenda.token');
        if (!$base || trim($token) === '') {
            return $this->falha();
        }
        try {
            $cliente = Http::withToken($token)->acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout($material || $rota === '/descarregar' ? 45 : 15);
            if ($material) {
                [$nome, $bytes, $mime] = $material;
                $cliente->attach('ficheiro', $bytes, $nome, ['Content-Type' => $mime]);
            }
            $resposta = $cliente->post($base.'/agenda/sala'.$rota, $dados);
        } catch (ConnectionException) {
            return $this->falha();
        }
        if (!$resposta->successful() || $resposta->json('status') !== true || !is_array($resposta->json('data'))) {
            if ($rota === '/sumario' && in_array($resposta->status(), [404,409,422], true)) {
                $mensagem = match ($resposta->status()) {
                    404 => 'O sumário desta aula não está disponível.',
                    409 => 'O registo foi alterado ou já não permite o envio. Volte a consultar o sumário.',
                    422 => 'Confira a situação, os minutos, o sumário e a justificação.',
                };
                return response()->json(['message' => $mensagem], $resposta->status(), self::CABECALHOS);
            }
            return $this->falha($resposta->status());
        }
        return $resposta->json('data');
    }

    private function falha(int $estado = 503): JsonResponse
    {
        [$codigo, $mensagem] = match ($estado) {
            403 => [403, 'Não tem acesso a esta aula.'],
            404 => [404, 'A tarefa ou o material não está disponível nesta aula.'],
            409 => [409, 'A aula não está a decorrer. Consulte o horário.'],
            413 => [413, 'O ficheiro excede o limite de envio do servidor.'],
            422 => [422, 'Verifique o conteúdo enviado e a tarefa seleccionada.'],
            429 => [429, 'Aguarde um momento antes de tentar novamente.'],
            default => [503, 'Não foi possível contactar a sala de aula. Tente novamente.'],
        };
        return response()->json(['message' => $mensagem], $codigo, self::CABECALHOS);
    }
}
