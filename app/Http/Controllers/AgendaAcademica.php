<?php

namespace App\Http\Controllers;

use App\Support\AgendaEndpoint;
use App\Support\IndicadoresEstudante;
use App\Support\PerfilAgenda;
use App\Support\SessaoPortal;
use App\Support\TextoAcademico;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AgendaAcademica extends Controller
{
    private const FILTROS_FUNCIONARIO = [
        'ano_academico' => ['sometimes', 'nullable', 'integer', 'between:1900,9999'],
        'periodo' => ['sometimes', 'nullable', 'string', 'max:100'],
        'curso' => ['sometimes', 'nullable', 'string', 'max:250'],
        'edicao' => ['sometimes', 'nullable', 'string', 'max:100'],
        'turma_id' => ['sometimes', 'nullable', 'string', 'regex:/\A[0-9a-fA-F]{64}\z/'],
    ];

    private const CAMPOS_TURMA = ['ano_academico', 'periodo', 'curso', 'edicao', 'turma_id', 'turma', 'frequencia'];
    private const CAMPOS_CARGA = ['minutos_previstos', 'minutos_realizados', 'minutos_agendados', 'percentagem_carga'];

    public function anuncios(Request $request): JsonResponse
    {
        $datas = $request->validate([
            'inicio' => ['required', 'date_format:Y-m-d'],
            'fim' => ['required', 'date_format:Y-m-d', 'after:inicio'],
        ]);
        if ($request->date('inicio')->diffInDays($request->date('fim')) > 95) {
            return response()->json(['message' => __('Seleccione um intervalo até 95 dias.')], 422);
        }

        return $this->enviar($request, 'anuncios', $datas);
    }

    public function paginaDisponibilidade(Request $request)
    {
        $sessao = $request->session();
        if (!$sessao->has('user')) {
            return redirect()->route('login');
        }
        abort_unless(isset(PerfilAgenda::aulas($sessao)['professor']), 403);

        return response()->view('agenda.disponibilidade', [
            'perfilAgenda' => 'professor',
            'titular' => SessaoPortal::propria($sessao),
            'representacao' => $sessao->get('agenda_representacao') === true,
        ])->header('Cache-Control', 'private, no-store');
    }

    private function autorizarDocente(Request $request, bool $escrita): void
    {
        $sessao = $request->session();
        // Só a representação iniciada pelo login «Entrar como» permite prestar apoio.
        $consulta = !$escrita && $sessao->get('agenda_representacao') === true;
        abort_unless(PerfilAgenda::actual($request) === 'professor'
            && ($consulta || SessaoPortal::propria($sessao)), 403);
    }

    public function trocas(Request $request): JsonResponse
    {
        $leitura = !$request->isMethod('POST');
        $this->autorizarDocente($request, !$leitura);
        $dados = $request->validate([
            'accao' => ['required', 'string', $leitura ? 'in:consulta,aulas,opcoes' : 'in:pedir,aceitar,recusar,cancelar'],
            'aula_id' => ['required_if:accao,opcoes,pedir', 'missing_unless:accao,opcoes,pedir', 'integer', 'min:1'],
            'outra_id' => ['required_if:accao,pedir', 'missing_unless:accao,pedir', 'integer', 'min:1', 'different:aula_id'],
            'pedido_id' => ['required_if:accao,aceitar,recusar,cancelar', 'missing_unless:accao,aceitar,recusar,cancelar', 'integer', 'min:1'],
        ]);

        return $this->enviar($request, 'trocas', $dados);
    }

    public function consulta(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'inicio' => ['required', 'date_format:Y-m-d'],
            'fim' => ['required', 'date_format:Y-m-d', 'after:inicio'],
            'incluir_indicadores' => ['sometimes', 'boolean'],
            'apenas_privacidade' => ['sometimes', 'boolean'],
            'apenas_disponibilidade' => ['sometimes', 'boolean'],
        ] + self::FILTROS_FUNCIONARIO);
        $dados = array_filter($dados, static fn ($valor) => $valor !== null);
        if (isset($dados['ano_academico'])) {
            $dados['ano_academico'] = (int) $dados['ano_academico'];
        }
        if ($request->date('inicio')->diffInDays($request->date('fim')) > 95) {
            return response()->json(['message' => __('Seleccione um intervalo até 95 dias.')], 422);
        }
        if ($request->boolean('apenas_disponibilidade')) {
            $this->autorizarDocente($request, false);
            $dados = [
                'inicio' => $dados['inicio'], 'fim' => $dados['fim'],
                'apenas_disponibilidade' => true, 'incluir_indicadores' => false, 'incluir_aniversarios' => false,
            ];
        } elseif ($request->boolean('apenas_privacidade')) {
            abort_unless(SessaoPortal::propria($request->session()), 403);
            $dados = [
                'inicio' => $dados['inicio'], 'fim' => $dados['fim'],
                'apenas_privacidade' => true, 'incluir_indicadores' => false, 'incluir_aniversarios' => false,
            ];
        } elseif (!SessaoPortal::propria($request->session())) {
            $dados['incluir_aniversarios'] = false;
        }

        return $this->enviar($request, 'consulta', $dados);
    }

    public function disponibilidade(Request $request): JsonResponse
    {
        $this->autorizarDocente($request, true);
        $troca = $request->hasAny(['origem_id', 'destino_id']);
        $dados = $request->validate($troca ? [
            'origem_id' => ['required', 'integer', 'min:1'],
            'destino_id' => ['required', 'integer', 'min:1', 'different:origem_id'],
            'faixa_id' => ['missing'], 'disponivel' => ['missing'],
        ] : [
            'faixa_id' => ['required', 'integer', 'min:1'],
            'disponivel' => ['required', 'boolean'],
        ]);
        return $this->enviar($request, 'disponibilidade', $dados);
    }

    public function privacidade(Request $request): JsonResponse
    {
        abort_unless(SessaoPortal::propria($request->session()), 403);
        $dados = $request->validate(['partilhar_aniversario' => ['required', 'boolean']]);
        return $this->enviar($request, 'privacidade', $dados);
    }

    private function enviar(Request $request, string $operacao, array $dados): JsonResponse
    {
        $sessao = $request->session();
        $email = trim((string) $sessao->get('user.email'));
        if ($email === '') {
            return response()->json(['message' => __('A sessão expirou. Volte a entrar.')], 401);
        }
        $perfil = PerfilAgenda::actual($request);
        if ($perfil !== 'funcionario' && array_intersect_key($dados, self::FILTROS_FUNCIONARIO)) {
            return response()->json(['message' => __('Os filtros institucionais são exclusivos do perfil de funcionário.')], 422);
        }
        $url = AgendaEndpoint::url(config('services.agenda.url'));
        $token = (string) config('services.agenda.token');
        if ($url === null) {
            return response()->json(['message' => __('O endereço da API da Agenda é inválido ou está em falta. Peça ao administrador que verifique AGENDA_API_URL no Portal.')], 503);
        }
        if (trim($token) === '') {
            return response()->json(['message' => __('Falta a credencial da Agenda no Portal. Peça ao administrador que configure AGENDA_API_TOKEN no Portal.')], 503);
        }
        $leitura = in_array($operacao, ['consulta', 'anuncios'], true)
            || ($operacao === 'trocas' && $request->isMethod('GET'));
        $inicio = microtime(true);
        $cliente = Http::acceptJson()->asJson()->withToken($token)
            ->withoutRedirecting()
            ->connectTimeout($leitura ? AgendaEndpoint::LIGACAO_SEGUNDOS : 5)
            ->timeout($leitura ? AgendaEndpoint::CONSULTA_SEGUNDOS : 20);
        if ($leitura) {
            // Só repetir uma falha rápida de transporte. Uma consulta lenta pode
            // ainda estar a executar no IIS, e as gravações nunca se repetem.
            $cliente->retry(2, 250, static fn ($erro) => $erro instanceof ConnectionException
                && microtime(true) - $inicio < AgendaEndpoint::LIGACAO_SEGUNDOS + 1
                && in_array(self::erroTransporte($erro), [6, 7, 18, 28, 52, 55, 56, 92], true), throw: false);
        }
        try {
            $resposta = $cliente->post($url.'/agenda/'.$operacao, $dados + ['email' => $email, 'perfil' => $perfil]);
        } catch (ConnectionException $e) {
            $codigo = self::erroTransporte($e);
            Log::warning('Agenda: falha de ligação à API.', [
                'operacao' => $operacao,
                'curl' => $codigo,
                'duracao_ms' => (int) round((microtime(true) - $inicio) * 1000),
            ]);
            if ($leitura && $codigo === 28) {
                return $this->tempoEsgotado();
            }
            return response()->json(['message' => __('Não foi possível contactar a Agenda Académica.')], 503);
        }
        if (!$resposta->successful() || $resposta->json('status') !== true) {
            $codigo = $resposta->status();
            if ($leitura && $codigo === 504) {
                return $this->tempoEsgotado();
            }
            if ($operacao === 'trocas' && in_array($codigo, [404, 405, 409, 503], true)) {
                $mensagem = match ($codigo) {
                    409 => 'O pedido ou o horário mudou. Actualize a lista e confirme se as duas aulas continuam compatíveis.',
                    503 => 'Não foi possível consultar as trocas. Verifique a instalação e o acesso da API ao procedimento de trocas de aulas.',
                    default => 'A API desta instituição ainda não disponibiliza as trocas de aulas.',
                };
                return response()->json(['message' => __($mensagem)], $codigo === 409 ? 409 : 503);
            }
            if ($codigo === 404 && $operacao === 'consulta') {
                return response()->json(['message' => __('A consulta da Agenda não foi encontrada no endereço configurado. Peça ao administrador que verifique o endereço da API e a instalação das rotas da Agenda.')], 502);
            }
            if ($codigo === 503 && $resposta->json('status') === false && $resposta->json('message') === 'A agenda ainda não está configurada.') {
                return response()->json(['message' => __('Falta a credencial da Agenda no servidor da API. Peça ao administrador que configure AGENDA_API_TOKEN nesse servidor.')], 503);
            }
            if ($codigo === 503 && $resposta->json('message') === 'Não foi possível validar a base da instituição para a Agenda Académica.') {
                $mensagem = match ($resposta->header('X-Agenda-Diagnostico')) {
                    'configuracao' => 'A configuração da ligação da Agenda está incompleta ou inválida. Peça ao administrador que a verifique na API.',
                    'ligacao' => 'A API não conseguiu consultar o SQL Server. Peça ao administrador que verifique a ligação da API.',
                    'base-divergente' => 'A API abriu uma base de dados diferente da prevista para esta instituição. Peça ao administrador que verifique a ligação da API.',
                    'procedimento' => 'A API não conseguiu executar a validação da instituição. Peça ao administrador que verifique o procedimento SQL e as permissões da conta da API.',
                    'instituicao' => 'A base da Agenda precisa de ter exactamente uma instituição registada. Peça ao administrador que verifique o registo institucional.',
                    default => 'A API não conseguiu validar a base de dados da instituição para a Agenda Académica.',
                };
                return response()->json(['message' => __($mensagem)], 503);
            }
            [$estado, $mensagem] = match ($codigo) {
                401 => [502, 'A API recusou a autenticação do Portal. Peça ao administrador que verifique se AGENDA_API_TOKEN coincide no Portal e na API.'],
                403 => [403, 'A operação não está autorizada para este perfil.'],
                409 => [409, 'A disponibilidade foi encerrada ou a faixa mudou. Actualize o calendário.'],
                422 => [422, 'Os dados submetidos não são válidos para este horário.'],
                503 => [503, 'A API da Agenda está indisponível. Tente novamente mais tarde.'],
                default => [502, 'Não foi possível concluir o pedido à Agenda Académica.'],
            };
            return response()->json(['message' => __($mensagem)], $estado);
        }
        $conteudo = $resposta->json('data');
        if ($operacao === 'anuncios') {
            if (!is_array($conteudo['anuncios'] ?? null) || !is_string($conteudo['agora'] ?? null)) {
                return response()->json(['message' => __('Não foi possível consultar os anúncios.')], 502);
            }
            return response()->json(['data' => [
                'agora' => $conteudo['agora'],
                'anuncios' => $this->linhasPermitidas($conteudo['anuncios'], ['id', 'titulo', 'texto', 'inicio', 'fim']),
            ]])->header('Cache-Control', 'private, no-store');
        }
        if ($operacao === 'consulta' && !empty($dados['apenas_disponibilidade'])) {
            if (!is_array($conteudo['periodos'] ?? null) || !is_string($conteudo['agora'] ?? null)) {
                return response()->json(['message' => __('A API da Agenda não devolveu os períodos de disponibilidade. Verifique a versão instalada.')], 502);
            }
            // As versões anteriores da API incluem eventos e indicadores nesta resposta.
            return response()->json(['data' => ['agora' => $conteudo['agora'], 'periodos' => $conteudo['periodos']]])
                ->header('Cache-Control', 'private, no-store');
        }
        if ($leitura && !empty($dados['apenas_privacidade'])) {
            if (($conteudo['aniversarios_restritos'] ?? false) !== true) {
                return response()->json(['message' => __('A preferência de aniversário ficará disponível após a actualização da API da Agenda.')], 503);
            }
            return response()->json(['data' => ['partilhar_aniversario' => $conteudo['partilhar_aniversario'] ?? true]])
                ->header('Cache-Control', 'private, no-store');
        }
        // Uma API antiga pode misturar perfis. Não entregar esses nomes ao navegador.
        if ($leitura && is_array($conteudo) && (($conteudo['aniversarios_restritos'] ?? false) !== true
            || !SessaoPortal::propria($sessao))) {
            if (isset($conteudo['eventos']) && is_array($conteudo['eventos'])) {
                $conteudo['eventos'] = array_values(array_filter($conteudo['eventos'],
                    static fn ($evento) => !self::aniversario($evento)));
            }
            foreach (['actual', 'proximo'] as $campo) {
                if (self::aniversario($conteudo[$campo] ?? null)) {
                    $conteudo[$campo] = null;
                }
            }
            if (!SessaoPortal::propria($sessao)) {
                unset($conteudo['partilhar_aniversario']);
            }
        }
        if ($leitura && is_array($conteudo) && ($perfil !== 'professor' || !SessaoPortal::propria($sessao))) {
            unset($conteudo['periodos']);
        }
        if ($operacao === 'consulta' && $perfil === 'funcionario' && is_array($conteudo)) {
            $conteudo['indicadores'] = $request->boolean('incluir_indicadores', true)
                ? $this->indicadoresFuncionario($conteudo['indicadores'] ?? null)
                : null;
        }
        if ($operacao === 'consulta' && $perfil === 'estudante' && $request->boolean('incluir_indicadores', true)
            && is_array($conteudo['indicadores'] ?? null)) {
            $conteudo['indicadores'] += IndicadoresEstudante::consultar($url, $email);
        }

        if ($operacao === 'consulta' && is_array($conteudo) && in_array(app()->getLocale(), ['en', 'es', 'fr'], true)) {
            // As legendas só usam campos já autorizados. Os filtros e os
            // agrupamentos mantêm a chave e a designação originais da API.
            foreach (['turmas_docente', 'opcoes', 'carga'] as $grupo) {
                foreach (($conteudo['indicadores'][$grupo] ?? []) as $i => $linha) {
                    if (!is_array($linha)) {
                        continue;
                    }
                    foreach (['disciplina', 'curso', 'periodo'] as $campo) {
                        if (is_string($linha[$campo] ?? null)) {
                            $texto = TextoAcademico::campo($linha, $campo);
                            if ($texto !== $linha[$campo]) {
                                $conteudo['indicadores'][$grupo][$i]['legendas'][$campo] = $texto;
                            }
                        }
                    }
                }
            }
            if (is_array($conteudo['eventos'] ?? null)) {
                $conteudo['eventos'] = array_map([TextoAcademico::class, 'evento'], $conteudo['eventos']);
            }
            foreach (['actual', 'proximo'] as $campo) {
                if (isset($conteudo[$campo])) {
                    $conteudo[$campo] = TextoAcademico::evento($conteudo[$campo]);
                }
            }
        }

        return response()->json(['data' => $conteudo])->header('Cache-Control', 'private, no-store');
    }

    private function tempoEsgotado(): JsonResponse
    {
        return response()->json([
            'codigo' => 'tempo_esgotado',
            'message' => __('A Agenda Académica demorou demasiado a responder.'),
        ], 503);
    }

    private static function aniversario(mixed $evento): bool
    {
        return is_array($evento) && preg_match('/^(anivers[aá]rio|birthday)\b/iu', trim((string) ($evento['tipo'] ?? ''))) === 1;
    }

    private static function erroTransporte(ConnectionException $erro): ?int
    {
        $causa = $erro->getPrevious();
        if ($causa instanceof \GuzzleHttp\Exception\ConnectException) {
            $codigo = $causa->getHandlerContext()['errno'] ?? null;
            if (is_int($codigo)) {
                return $codigo;
            }
        }
        return preg_match('/\bcURL error (\d+)\b/', $erro->getMessage(), $m) ? (int) $m[1] : null;
    }

    private function indicadoresFuncionario(mixed $dados): array
    {
        // Versões anteriores do IIS ignoram os filtros e não declaram os acessos.
        // O calendário continua disponível sem apresentar totais institucionais.
        $permissoes = $dados['permissoes'] ?? null;
        if (!is_bool($permissoes['academico'] ?? null) || !is_bool($permissoes['financeiro'] ?? null)) {
            return ['painel_desactualizado' => true];
        }

        $academico = $permissoes['academico'];
        $financeiro = $permissoes['financeiro'];
        $painel = ['permissoes' => compact('academico', 'financeiro'), 'opcoes' => [], 'ambito' => null];
        if (!$academico && !$financeiro) {
            return $painel;
        }

        $painel['ambito'] = is_string($dados['ambito'] ?? null) ? $dados['ambito'] : null;
        $painel['opcoes'] = $this->linhasPermitidas($dados['opcoes'] ?? null, self::CAMPOS_TURMA);
        $campos = [];
        if ($academico) {
            $campos = ['disciplinas', 'aprovadas', 'reprovadas', 'resultados_em', 'turmas', ...self::CAMPOS_CARGA];
            $painel['carga'] = $this->linhasPermitidas($dados['carga'] ?? null, [
                ...self::CAMPOS_TURMA, 'disciplina', 'minutos_curriculares', ...self::CAMPOS_CARGA,
            ]);
        }
        if ($financeiro) {
            $campos = [...$campos, 'propinas_a_pagar', 'propinas_pagas', 'bolsa',
                'documentos_mistos_a_pagar', 'documentos_mistos_pagos'];
        }

        return $painel + $this->camposPermitidos($dados, $campos);
    }

    private function linhasPermitidas(mixed $linhas, array $campos): array
    {
        $resultado = [];
        if (is_array($linhas)) {
            foreach ($linhas as $linha) {
                if (is_array($linha) && ($valores = $this->camposPermitidos($linha, $campos))) {
                    $resultado[] = $valores;
                }
            }
        }
        return $resultado;
    }

    private function camposPermitidos(array $valores, array $campos): array
    {
        return array_filter(array_intersect_key($valores, array_flip($campos)),
            static fn ($valor) => $valor === null || is_scalar($valor));
    }
}
