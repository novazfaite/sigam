<?php

namespace App\Http\Controllers\Concerns;

use App\Classes\Tools;
use App\Services\Notas\ClienteNotasApiException;
use App\Services\Notas\ProfessorNotasWebService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Throwable;

/**
 * Integração isolada para não obrigar a reescrever o Professor.php inteiro.
 * Os nomes destes métodos são diferentes dos métodos antigos; as rotas passam
 * a apontar para estes métodos e conservam os mesmos URLs e nomes.
 */
trait ProfessorNotasUnificadas
{
    
    
    public function turma_professor_unificado(
        $disciplina,
        $turma,
        $anoac,
        $edicao,
        $frequencia,
        $periodo,
        $dli_id
    ) {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }

        try {
            $contexto = [
                'disciplina' => Tools::aesDesencriptar($disciplina),
                'turma' => Tools::aesDesencriptar($turma),
                'anoacademico' => Tools::aesDesencriptar($anoac),
                'edicao' => Tools::aesDesencriptar($edicao),
                'frequencia' => str_replace(
                    ' Ano',
                    '',
                    Tools::aesDesencriptar($frequencia)
                ),
                'periodo' => Tools::aesDesencriptar($periodo),
                'dli_id' => Tools::aesDesencriptar($dli_id),
            ];

            $this->garantirAtribuicaoDoProfessor($contexto['dli_id']);

            foreach ($contexto as $chave => $valor) {
                session()->put($chave, $valor);
            }

            $pauta = app(ProfessorNotasWebService::class)->carregar(
                'FREQUENCIA',
                $contexto,
                request()->query('componente')
            );

            $this->actualizarContextoAcademicoDaSessao($pauta);
            $title = '';
            $locale = app()->getLocale();

            return view(
                'notaFrequenciaP',
                compact('pauta', 'title', 'locale')
            );
        } catch (Throwable $erro) {
            report($erro);

            return redirect()->route('disciplina_a_licionar')
                ->with('error', [
                    'title' => 'Notas de frequência',
                    'message' => $this->mensagemSeguraNotas($erro),
                ]);
        }
    }

    public function exame_frequencia_unificado()
    {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }

        try {
            $contexto = $this->contextoNotasDaSessao();
            $this->garantirAtribuicaoDoProfessor($contexto['dli_id']);
            $pauta = app(ProfessorNotasWebService::class)->carregar(
                'EXAME',
                $contexto,
                request()->query('componente')
            );

            $this->actualizarContextoAcademicoDaSessao($pauta);
            $title = '';
            $locale = app()->getLocale();

            return view(
                'exameFrequenciaP',
                compact('pauta', 'title', 'locale')
            );
        } catch (Throwable $erro) {
            report($erro);

            return redirect()->route('disciplina_a_licionar')
                ->with('error', [
                    'title' => 'Notas de exame',
                    'message' => $this->mensagemSeguraNotas($erro),
                ]);
        }
    }

    public function frequencia_submit_unificado(Request $request)
    {
        return $this->guardarNotasDoProfessor(
            $request,
            'FREQUENCIA'
        );
    }

    public function exame_submit_unificado(Request $request)
    {
        return $this->guardarNotasDoProfessor(
            $request,
            'EXAME'
        );
    }

    private function guardarNotasDoProfessor(
        Request $request,
        string $tipo
    ) {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }

        $codigo = strtoupper(trim((string)
            $request->input('codigo_componente')));
        $itens = $request->input('notas', []);

        if ($codigo === '' || !is_array($itens)) {
            return redirect()->back()->with('error', [
                'title' => 'Parâmetros',
                'message' => 'O pedido de lançamento está incompleto.',
            ]);
        }

        try {
            $contexto = $this->contextoNotasDaSessao();
            $this->garantirAtribuicaoDoProfessor($contexto['dli_id']);
            $resultado = app(ProfessorNotasWebService::class)->guardar(
                $tipo,
                $contexto,
                $codigo,
                $itens,
                (string) (session('user')['email'] ?? 'PORTAL')
            );

            $total = (int) ($resultado['alteradas'] ?? 0);
            $mensagem = $total === 0
                ? 'Nenhuma alteração foi detectada.'
                : $total . ($total === 1
                    ? ' nota foi guardada com sucesso.'
                    : ' notas foram guardadas com sucesso.');

            return redirect()->back()->with('success', [
                'title' => 'Notas',
                'message' => $mensagem,
            ]);
        } catch (ClienteNotasApiException $erro) {
            report($erro);

            return redirect()->back()
                ->withInput()
                ->with('error', [
                    'title' => $erro->eConflito()
                        ? 'Pauta desactualizada'
                        : 'Não foi possível guardar',
                    'message' => $erro->getMessage(),
                ]);
        } catch (InvalidArgumentException $erro) {
            return redirect()->back()
                ->withInput()
                ->with('error', [
                    'title' => 'Validação',
                    'message' => $erro->getMessage(),
                ]);
        } catch (Throwable $erro) {
            report($erro);

            return redirect()->back()
                ->withInput()
                ->with('error', [
                    'title' => 'Erro',
                    'message' =>
                        'Não foi possível guardar as notas neste momento.',
                ]);
        }
    }

    private function contextoNotasDaSessao(): array
    {
        $contexto = [
            'dli_id' => session('dli_id'),
            'disciplina' => session('disciplina'),
            'turma' => session('turma'),
            'anoacademico' => session('anoacademico'),
            'edicao' => session('edicao'),
            'frequencia' => session('frequencia'),
            'periodo' => session('periodo'),
        ];

        if (trim((string) $contexto['dli_id']) === '') {
            throw new InvalidArgumentException(
                'Seleccione primeiro a disciplina e a turma.'
            );
        }

        return $contexto;
    }

    private function actualizarContextoAcademicoDaSessao(array $pauta): void
    {
        $curso = $pauta['curso'] ?? [];

        if (!empty($curso['nome'])) {
            session(['curso' => $curso['nome']]);
        }

        if (!empty($curso['grau'])) {
            session(['grau' => $curso['grau']]);
        }
    }

    /**
     * O token estático autentica a aplicação, não identifica o docente.
     * Por isso o dli_id da URL/sessão também é confirmado contra a lista de
     * atribuições do professor autenticado antes de consultar ou gravar notas.
     */
    private function garantirAtribuicaoDoProfessor(string $dliId): void
    {
        $email = trim((string) (session('user')['email'] ?? ''));

        if ($email === '' || trim($dliId) === '') {
            throw new InvalidArgumentException(
                'Não foi possível validar o docente e a sua atribuição.'
            );
        }

        $resposta = Http::acceptJson()->post(
            config('constants.URL_BASE') . 'disciplina_a_licionar',
            ['email' => Tools::aesEncriptar($email)]
        );

        if (!$resposta->successful()) {
            throw new InvalidArgumentException(
                'Não foi possível confirmar a atribuição do docente.'
            );
        }

        $atribuicoes = $resposta->json('data', []);
        $pertence = collect(is_array($atribuicoes) ? $atribuicoes : [])
            ->contains(function ($item) use ($dliId) {
                return is_array($item) &&
                    hash_equals(
                        trim((string) ($item['dli_id'] ?? '')),
                        trim($dliId)
                    );
            });

        if (!$pertence) {
            throw new InvalidArgumentException(
                'Esta disciplina não está atribuída ao docente autenticado.'
            );
        }
    }

    private function mensagemSeguraNotas(Throwable $erro): string
    {
        if ($erro instanceof ClienteNotasApiException ||
            $erro instanceof InvalidArgumentException) {
            return $erro->getMessage();
        }

        return 'Não foi possível carregar a pauta neste momento.';
    }
}
