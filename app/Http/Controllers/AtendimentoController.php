<?php

namespace App\Http\Controllers;

use App\Support\AgendaEndpoint;
use App\Support\SessaoPortal;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\HeaderUtils;

final class AtendimentoController extends Controller
{
    private const CABECALHOS = [
        'Cache-Control' => 'private, no-store',
        'X-Content-Type-Options' => 'nosniff',
        'Cross-Origin-Resource-Policy' => 'same-origin',
    ];

    private const SECTORES = ['Secretaria', 'Registo Académico', 'Recursos Humanos', 'Tesouraria', 'Suporte'];

    private const CATEGORIAS = [
        'documentos' => ['Requerimento geral', 'Entrega de documento', 'Rectificação de dados', 'Outro assunto'],
        'suporte' => ['Acesso ao portal', 'Notas e avaliações', 'Pagamentos', 'Bolsa', 'Aulas e horários', 'Pedidos e documentos', 'Outro assunto'],
    ];

    private const CATEGORIAS_EQUIPA = [
        'Acesso ao portal', 'Aulas e horários', 'Notas e avaliações', 'Pagamentos',
        'Recursos humanos', 'Pedidos e documentos', 'Problema técnico', 'Outro assunto',
    ];

    // A rota mantém o perfil de cada separador. A sessão determina quais são permitidos.
    private function contexto(Request $request): array
    {
        $perfilAgenda = $request->route('perfilAgenda');
        $area = $request->route('area');
        abort_unless(isset(SessaoPortal::perfisAtendimento($request->session())[$perfilAgenda]), 403);
        abort_unless($area === 'suporte' || $perfilAgenda === 'estudante', 403);

        return compact('perfilAgenda', 'area');
    }

    private function categorias(array $contexto): array
    {
        return $contexto['perfilAgenda'] === 'estudante'
            ? self::CATEGORIAS[$contexto['area']] : self::CATEGORIAS_EQUIPA;
    }

    private function enviar(Request $request, array $contexto, string $accao, array $dados = []): array
    {
        $tipo = $contexto['area'] === 'documentos' ? 'Documento' : 'Ticket';
        $base = AgendaEndpoint::url(config('services.agenda.url'));
        $token = trim((string) config('services.agenda.token'));
        if ($base && $token !== '') {
            $cliente = Http::withToken($token)->acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout($accao === 'contacto' ? 5 : 45);
            if (isset($dados['ficheiro'])) {
                $pdf = $dados['ficheiro'];
                unset($dados['ficheiro']);
                $nome = $pdf->getClientOriginalName();
                $conteudo = $pdf->get();
                if (!$this->pdfValido($nome, $conteudo)) {
                    throw ValidationException::withMessages(['ficheiro' => 'Seleccione um PDF válido com um nome até 120 caracteres.']);
                }
                $cliente->attach('ficheiro', $conteudo, $nome, ['Content-Type' => 'application/pdf']);
            }
            try {
                $resposta = $cliente->post($base.'/agenda/atendimento/'.$accao, [
                    'email' => trim($request->session()->get('user.email')),
                    'perfil' => $contexto['perfilAgenda'],
                    'tipo' => $tipo,
                ] + $dados);
                $data = $resposta->json('data');
                if ($resposta->successful() && $resposta->json('status') === true && is_array($data)) {
                    if ($accao === 'anexo' || $accao === 'contacto') {
                        return $data;
                    }
                    $itens = $accao === 'listar' ? ($data['itens'] ?? null) : [$data['item'] ?? null];
                    if (is_array($itens)) {
                        foreach ($itens as $item) {
                            if (!is_array($item) || ($item['tipo'] ?? null) !== $tipo || empty($item['id'])
                                || (isset($dados['id']) && (string) $item['id'] !== (string) $dados['id'])) {
                                return $this->falha();
                            }
                        }
                        if ($accao !== 'detalhe' || is_array($data['historico'] ?? null)) {
                            return $data;
                        }
                    }
                }

                return $this->falha($resposta->status());
            } catch (ConnectionException) {
                // Não repetir automaticamente uma operação cujo resultado se desconhece.
            }
        }

        return $this->falha();
    }

    private function falha(int $codigo = 503): never
    {
        $mensagem = match ($codigo) {
            403 => 'A sua conta não pode consultar este processo.',
            404 => 'O serviço ou o processo pedido não está disponível.',
            409 => 'O processo foi actualizado. Volte a abri-lo antes de responder.',
            413 => 'O ficheiro é demasiado grande. O limite é de 4 MB.',
            422 => 'Verifique os dados e o PDF antes de tentar novamente.',
            429 => 'Aguarde um pouco antes de tentar novamente.',
            default => 'Não foi possível confirmar a operação. Consulte a lista antes de repetir um envio.',
        };
        throw ValidationException::withMessages(['atendimento' => $mensagem]);
    }

    private function pdfValido(string $nome, mixed $conteudo): bool
    {
        return is_string($conteudo) && strlen($conteudo) <= 4194304 && str_starts_with($conteudo, '%PDF-')
            && preg_match('/\A[^\/\\\\:"\x00-\x1f\x7f]{1,116}\.pdf\z/iu', $nome) === 1;
    }

    public function contacto(Request $request): JsonResponse
    {
        $contexto = $this->contexto($request);
        abort_unless($contexto['area'] === 'suporte', 404);
        try {
            // A pergunta e o histórico da conversa não fazem parte desta consulta.
            $email = $this->enviar($request, $contexto, 'contacto')['email_assistencia'] ?? null;
        } catch (ValidationException) {
            return response()->json(['email_assistencia' => null], 503, self::CABECALHOS);
        }
        if (!is_string($email) || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || !preg_match('/\A[A-Za-z0-9._+-]{1,64}@(?:[a-zA-Z0-9-]{1,63}\.)+[a-zA-Z]{2,63}\z/', $email)) {
            $email = null;
        }

        return response()->json(['email_assistencia' => $email], 200, self::CABECALHOS);
    }

    public function listar(Request $request): Response|RedirectResponse
    {
        if (!$request->session()->has('user')) {
            return redirect()->route('login');
        }
        $contexto = $this->contexto($request);
        $erro = null;
        $itens = [];
        try {
            $itens = $this->enviar($request, $contexto, 'listar')['itens'];
        } catch (ValidationException $e) {
            $erro = $e->errors()['atendimento'][0];
        }

        return response()->view('atendimento.base', $contexto + ['vista' => 'lista'] + compact('erro', 'itens'), 200, self::CABECALHOS);
    }

    public function novo(Request $request): Response
    {
        $contexto = $this->contexto($request);
        $categorias = $this->categorias($contexto);
        $chave = (string) Str::uuid();
        $sectores = self::SECTORES;
        $sugerido = $request->isMethod('post') && in_array($request->input('sector'), $sectores, true)
            ? $request->input('sector') : '';
        // O assistente só prepara o texto. O utilizador revê e envia pelo formulário normal.
        $texto = $request->isMethod('post') ? ($request->validate(['pergunta' => 'nullable|string|max:700'])['pergunta'] ?? '') : '';

        return response()->view('atendimento.base', $contexto + ['vista' => 'novo'] + compact('categorias', 'chave', 'texto', 'sectores', 'sugerido'), 200, self::CABECALHOS);
    }

    public function criar(Request $request): RedirectResponse
    {
        $contexto = $this->contexto($request);
        $dados = $request->validate([
            'chave' => 'required|uuid',
            'sector' => $contexto['area'] === 'suporte'
                ? ['required', 'string', \Illuminate\Validation\Rule::in(self::SECTORES)] : 'exclude',
            'categoria' => ['required', 'string', \Illuminate\Validation\Rule::in($this->categorias($contexto))],
            'assunto' => 'required|string|max:180',
            'mensagem' => 'required|string|max:3000',
            'ficheiro' => 'nullable|file|extensions:pdf|max:4096',
        ]);
        $item = $this->enviar($request, $contexto, 'criar', $dados)['item'];

        return redirect()->route('atendimento.detalhe', $contexto + ['id' => $item['id']])
            ->with('atendimento_ok', 'Submissão registada. Guarde o número para acompanhar o processo.');
    }

    public function detalhe(Request $request): Response|RedirectResponse
    {
        $contexto = $this->contexto($request);
        try {
            $dados = $this->enviar($request, $contexto, 'detalhe', ['id' => (int) $request->route('id')]);
        } catch (ValidationException $e) {
            return redirect()->route('atendimento.lista', $contexto)->withErrors($e->errors());
        }

        return response()->view('atendimento.base', $contexto + [
            'vista' => 'detalhe',
            'item' => $dados['item'], 'historico' => $dados['historico'],
        ], 200, self::CABECALHOS);
    }

    public function responder(Request $request): RedirectResponse
    {
        $contexto = $this->contexto($request);
        $accao = $request->route('accao');
        abort_if($accao === 'reabrir' && $contexto['area'] !== 'suporte', 404);
        $dados = $request->validate(['versao' => 'required|integer|between:1,2147483647', 'mensagem' => 'required|string|max:3000']);
        $id = (int) $request->route('id');
        $this->enviar($request, $contexto, $accao, ['id' => $id, 'versao' => (int) $dados['versao'], 'mensagem' => $dados['mensagem']]);

        return redirect()->route('atendimento.detalhe', $contexto + ['id' => $id])
            ->with('atendimento_ok', $accao === 'reabrir' ? 'Ticket reaberto.' : 'Resposta enviada.');
    }

    public function anexo(Request $request): Response|RedirectResponse
    {
        $contexto = $this->contexto($request);
        $id = (int) $request->route('id');
        try {
            $anexo = $this->enviar($request, $contexto, 'anexo', ['id' => $id]);
            $bytes = base64_decode($anexo['ficheiro_base64'] ?? '', true);
            if (($anexo['mime'] ?? null) !== 'application/pdf' || !$this->pdfValido($anexo['nome'] ?? '', $bytes)) {
                $this->falha();
            }
        } catch (ValidationException $e) {
            return redirect()->route('atendimento.detalhe', $contexto + ['id' => $id])->withErrors($e->errors());
        }

        return response($bytes, 200, self::CABECALHOS + [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(
                'attachment', $anexo['nome'], str_replace('%', '_', Str::ascii($anexo['nome']))
            ),
        ]);
    }
}
