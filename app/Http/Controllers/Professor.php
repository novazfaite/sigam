<?php

namespace App\Http\Controllers;

use App\Classes\PDF;
use App\Support\AgendaEndpoint;
use Illuminate\Http\Client\ConnectionException;
use App\Classes\Tools;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Http;
use PHPMailer\PHPMailer\PHPMailer;
use PhpParser\Node\Stmt\TryCatch;
use Throwable;
use App\Http\Controllers\Concerns\ProfessorNotasUnificadas;

class Professor extends Controller
{
    use ProfessorNotasUnificadas;
    public function disciplina_a_licionar()
    {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }

        $email = trim((string) session('user.email', ''));
        if (empty(session('professor')) || $email === '') {
            return redirect()->route('home')->with('error', [
                'title' => 'Acesso Negado!',
                'message' => 'Não tem permissão para visualizar as disciplinas deste perfil.',
            ]);
        }

        $resposta = Http::acceptJson()->post(config('constants.URL_BASE').'disciplina_a_licionar', [
            'email' => Tools::aesEncriptar($email),
        ]);
        $linhas = $resposta->json('data');
        // A API legada também usa HTTP 400 quando o docente não tem atribuições.
        $semDados = $resposta->status() === 400 && $linhas === []
            && $resposta->json('message') === 'Sem dados para exibir!';
        if (!$semDados && (!$resposta->successful() || !is_array($linhas) || $resposta->json('status') === false)) {
            return redirect()->route('internal_error_server_e')->with('internalErrorServer', [
                'status' => $resposta->status(),
                'title' => 'Erro',
                'message' => $resposta->json('message') ?: 'Não foi possível obter as disciplinas.',
            ]);
        }

        // A pesquisa e a paginação são locais. A grelha só deve receber atribuições activas.
        $disciplinas = [];
        $professor = trim((string) session('user.ProfessorStamp', ''));
        foreach ($linhas as $linha) {
            if (!is_array($linha) || !is_scalar($linha['dli_id'] ?? null) || trim((string) $linha['dli_id']) === '') {
                continue;
            }
            $activo = $linha['Activo'] ?? null;
            if (is_string($activo)) {
                $activo = strtolower(trim($activo));
            }
            if (!in_array($activo, ['activo', 'ativo', '1', 1, true], true)) {
                continue;
            }
            // Algumas versões da API incluem o identificador do docente na resposta.
            if (isset($linha['ProfessorStamp']) && $professor !== ''
                && trim((string) $linha['ProfessorStamp']) !== $professor) {
                continue;
            }
            $linha['Activo'] = 'Activo';
            $disciplinas[] = $linha;
        }

        // Cruzar pela atribuição, nunca pelo nome da turma ou pela posição na lista.
        $codigosIndisponiveis = false;
        if ($disciplinas) {
            $codigos = $this->codigosDasTurmas($email);
            foreach ($disciplinas as $i => $linha) {
                $id = strtoupper(trim((string) $linha['dli_id']));
                $codigo = $codigos[$id] ?? self::codigoDaAtribuicao($linha);
                $disciplinas[$i]['codigo_turma'] = $codigo;
                if ($codigo === '' && $codigos === null) {
                    $codigosIndisponiveis = true;
                }
            }
        }
        $title = '';
        $locale = App::getLocale();

        return view('disiplinaalicionar', compact('title', 'locale', 'disciplinas', 'codigosIndisponiveis'));
    }

    private static function codigoDaAtribuicao(array $linha): string
    {
        // As versões da API de notas usam nomes diferentes para o mesmo campo.
        foreach ($linha as $campo => $valor) {
            $nome = strtolower(str_replace(['_', ' '], '', (string) $campo));
            if (!in_array($nome, ['codigoturma', 'turcodigo', 'turmacodigo', 'codturma'], true)
                || (!is_string($valor) && !is_int($valor))) {
                continue;
            }
            $codigo = trim((string) $valor);
            if ($codigo !== '' && stripos($codigo, 'System.Data.DataRowView') === false) {
                return $codigo;
            }
        }
        return '';
    }

    private function codigosDasTurmas(string $email): ?array
    {
        $url = AgendaEndpoint::url(config('services.agenda.url'));
        $token = (string) config('services.agenda.token');
        if (!$url || trim($token) === '') {
            return null;
        }
        try {
            $resposta = Http::acceptJson()->asJson()->withToken($token)->withoutRedirecting()
                ->connectTimeout(AgendaEndpoint::LIGACAO_SEGUNDOS)->timeout(15)->post($url.'/agenda/codigos-turmas', [
                    'email' => $email, 'perfil' => 'professor',
                ]);
        } catch (ConnectionException) {
            // Não registar o e-mail, o token ou a resposta da instituição.
            logger()->warning('Agenda: falha de ligação ao consultar os códigos de turma.');
            return null;
        }
        $linhas = $resposta->json('data');
        if (!$resposta->successful() || $resposta->json('status') !== true || !is_array($linhas)) {
            logger()->warning('Agenda: códigos de turma indisponíveis.', ['http' => $resposta->status()]);
            return null;
        }
        $codigos = [];
        foreach ($linhas as $linha) {
            if (!is_array($linha)) {
                continue;
            }
            $linha = array_change_key_case($linha);
            if (!is_scalar($linha['dli_id'] ?? null)) {
                continue;
            }
            $id = strtoupper(trim((string) $linha['dli_id']));
            $codigo = self::codigoDaAtribuicao($linha);
            if ($id !== '' && $codigo !== '') {
                $codigos[$id] = isset($codigos[$id]) && $codigos[$id] !== $codigo ? '' : $codigo;
            }
        }
        return $codigos;
    }


    public function internal_error_server_e()
    {
        return view('erroServidor');
    }


    public function exame_frequencia_p()
    {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }

        $title = '';
        $locale = App::getLocale();

        $turma = session('turma');
        $frequencia = session('frequencia');
        $edicao = session('edicao');
        $anoac = session('anoacademico');
        $periodo = session('periodo');
        $disciplina = session('disciplina');


        $response = Http::post(
            config('constants.URL_BASE').'get_curso_grau_from_turma',
            [
                'turma' => $turma,
            ]
        );
       
        if ($response->successful()) {
            $successData = $response->json();

            $curso = $successData['data'][0]['curso'];
            session(['curso' =>  $curso]);
            $grau = $successData['data'][0]['grau'];
            session(['grau' => $grau]);
        }
        $response = Http::post(
            config('constants.URL_BASE').'frequencia_professor',
            [
                'email' => Tools::aesEncriptar(session('user')['email']),
                'frequencia' => $frequencia,
                'edicao' => $edicao,
                'turma' => $turma,
                'curso' => $curso,
                'anoacademico' => $anoac,
                'grau' => $grau,
                'periodo' => $periodo,
                'disciplina' => $disciplina,
            ]
        );
        
        if ($response->successful()) {
            $successData = $response->json();
            $data = $successData;
        } else {
            dd($response->json());
        }
         //dd($successData);
        return view('exameFrequenciaP', compact('title', 'locale', 'data'));
    }

    public function turma_professor($disciplina, $turma, $anoac, $edicao, $frequencia, $periodo, $dli_id)
    {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }

        $title = '';
        $locale = App::getLocale();
        $turma = Tools::aesDesencriptar($turma);
        $anoac = Tools::aesDesencriptar($anoac);
        $edicao = Tools::aesDesencriptar($edicao);
        $periodo = Tools::aesDesencriptar($periodo);
        $dli_id = Tools::aesDesencriptar($dli_id);
        $disciplina = Tools::aesDesencriptar($disciplina);
        $frequencia = str_replace(' Ano', '', Tools::aesDesencriptar($frequencia));
        session()->put('disciplina', $disciplina);
        session()->put('frequencia', $frequencia);
        session()->put('turma', $turma);
        session()->put('anoacademico', $anoac);
        session()->put('edicao', $edicao);
        session()->put('periodo', $periodo);
        session()->put('dli_id', $dli_id);



        $response = Http::post(
            config('constants.URL_BASE').'get_curso_grau_from_turma',
            [
                'turma' => $turma,
            ]
        );
        

        if ($response->successful()) {
            $successData = $response->json();


            $curso = $successData['data'][0]['curso'];
            session(['curso' =>  $curso]);
            $grau = $successData['data'][0]['grau'];
            session(['grau' => $grau]);
        }
        $response = Http::post(
            config('constants.URL_BASE').'frequencia_professor',
            [
                'email' => Tools::aesEncriptar(session('user')['email']),
                'frequencia' => $frequencia,
                'edicao' => $edicao,
                'turma' => $turma,
                'curso' => $curso,
                'anoacademico' => $anoac,
                'grau' => $grau,
                'periodo' => $periodo,
                'disciplina' => $disciplina,
            ]
        );
       //dd($response->json());
        if ($response->successful()) {
            $successData = $response->json();
            $data = $successData;
            //dd($data);
        } else {

            return redirect()->route('home')->with('error', [
                'title' => 'Acesso Negado!',
                'message' => 'Sem dados a mostrar!',
            ]);
        }
        return view('notaFrequenciaP', compact('data', 'title', 'locale'));
    }
    public function imprimir_pauta_pdf()
    {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }


        $title = '';
        $locale = App::getLocale();



        $disciplina = session('disciplina');
        $frequencia = session('frequencia');
        $turma = session('turma');
        $anoac = session('anoacademico');
        $edicao = session('edicao');
        $periodo = session('periodo');
        $dli_id = session('dli_id');



        $response = Http::post(
            config('constants.URL_BASE').'get_curso_grau_from_turma',
            [
                'turma' => $turma,
            ]
        );

        if ($response->successful()) {
            $successData = $response->json();


            $curso = $successData['data'][0]['curso'];
            session(['curso' =>  $curso]);
            $grau = $successData['data'][0]['grau'];
            session(['grau' => $grau]);
        }
        $response = Http::post(
            config('constants.URL_BASE').'frequencia_professor',
            [
                'email' => Tools::aesEncriptar(session('user')['email']),
                'frequencia' => $frequencia,
                'edicao' => $edicao,
                'turma' => $turma,
                'curso' => $curso,
                'anoacademico' => $anoac,
                'grau' => $grau,
                'periodo' => $periodo,
                'disciplina' => $disciplina,
            ]
        );
        if ($response->successful()) {
            $successData = $response->json();
            $data = $successData;
        } else {
            return redirect()->route('home')->with('error', [
                'title' => 'Parametros',
                'message' => 'Sem dados para mostrar!',
            ]);
        }
        $numRow = 0;
        $p1 = 0;
        $p2 = 0;
        $p3 = 0;
        $p4 = 0;
        $ptfr = 0;
        $ptfi = 0;
        $media = 0;
        $pen = 0;
        $per = 0;
        $pes = 0;
        $prec = 0;
        $pnf = 0;
        $aa = true;
        foreach ($data['data']['formulas'] as $p) {
            if (str_contains($p['descricao'], 'Teste - 1')) {
                $p1 = $p['peso'];
            }
            if (str_contains($p['descricao'], 'Teste - 2')) {
                $p2 = $p['peso'];
            }
            if (str_contains($p['descricao'], 'Teste - 3') || $p['descricao'] == 'Trabalho - 1') {
                $p3 = $p['peso'];
            }
            if (str_contains($p['descricao'], 'Teste - 4')) {
                $p4 = $p['peso'];
            }
            if ($p['descricao'] == 'T. Frequência') {
                $ptfr = $p['peso'];
            }
            if ($p['descricao'] == 'T. Recorrência') {
                $prec = $p['peso'];
            }
            if ($p['descricao'] == 'T. Final') {
                $ptfi = $p['peso'];
            }
            if ($p['descricao'] == 'Exame Normal') {
                $pen = $p['peso'];
            }
            if ($p['descricao'] == 'Exame de Recorrência') {
                $per = $p['peso'];
            }
            if ($p['descricao'] == 'Exame Especial') {
                $pes = $p['peso'];
            }
            if ($p['descricao'] == 'Nota de Frequencia') {
                $pnf = $p['peso'];
            }
        }
        $pg = 1;
        $pdf = new PDF('A4', 'l', 'utf-8');

        $y = 220;

        $mediafrequencia = 0;
        $pdf->set_template(config('constants.PDF_PATH') . 'MODELO_PAUTA.pdf');
        //preparar opcoes do pdf


        $test1 = 0;
        $test2 = 0;
        $test3 = 0;
        $test4 = 0;
        $tfrequenci = 0;
        $tfina = 0;
        $trecorrenci = 0;
        $exam = 0;
        $recorrenci = 0;
        $especia = 0;
        $recor = false;







        $pdf->set_tipo_letra_familia('Times New Roman');
        $pdf->set_letra_tamanho('12px');
        $pdf->set_tipo_letra('bold');
        $pdf->posicao_dimensao(50, 150, 1010, 20);
        $pdf->escrever(strtoupper('DISCIPLINA: ' . $data['data']['alunos'][0]['disciplina'] . ' - ' . $data['data']['alunos'][0]['frequencia'] . ' ano'));
        $pdf->posicao_dimensao(50, 175, 640, 20);
        $pdf->escrever(strtoupper($data['data']['alunos'][0]['Curso']) . ' (' . $data['data']['alunos'][0]['Código'] . ')');
        $pdf->posicao_dimensao(695, 175, 365, 20);
        $pdf->set_alinhamento('right');
        $pdf->escrever(strtoupper('DOCENTE: ' . session('professor')[0]['grauabreviatura'] . ' ' . strtoupper(session('professor')[0]['nome'])));

        $x = 25;
        $pdf->set_letra_tamanho('12px');
        $pdf->set_tipo_letra('regular');


        $pdf->set_alinhamento('center');
        $pdf->posicao_dimensao($x, $y - 20, 100, 20);
        $pdf->escrever('CÓDIGO');

        $xx = 320;
        $dd = 0;
        $xx -= 50;
        $dd = -50;

        $pdf->posicao_dimensao($x - 25, $y - 20, 100 + $xx, 20);
        $pdf->escrever('NOME COMPLETO');
        $yyy = 120;
        foreach ($data['data']['formulas'] as $k) {
            if ($k['grau'] == $data['data']['alunos'][0]['grau'] && !str_contains($k['descricao'], 'Exame') && !str_contains($k['descricao'], 'Nota')) {
                $pdf->posicao_dimensao($x + $yyy, $y - 20, 350 + $xx, 20);
                $pdf->escrever($k['descricao']);
                $yyy = $yyy + 110;
            }
        }
        $pdf->posicao_dimensao($x + $yyy, $y - 20, 350 + $xx, 20);
        $pdf->escrever('Media Final');
        $yyy = $yyy + 120;
        $pdf->posicao_dimensao($x + $yyy, $y - 20, 350 + $xx, 20);
        $pdf->escrever('Resultado');
        $yyy = $yyy + 120;
        $pdf->posicao_dimensao($x + $yyy, $y - 20, 350 + $xx, 20);
        $pdf->escrever('Obs');

        $altura = 20;
        $teste1 = '';
        $teste2 = '';
        $teste3 = '';
        $trabalho1 = '';
        $tfrequencia = '';
        $tfinal = '';
        $trecorrencia = '';
        foreach ($data['data']['alunos'] as $a) {
            if (!$aa) {
                $pdf->set_cor_fundo('rgb(195, 201, 208)');
                $aa = true;
            } else {
                $pdf->set_cor_fundo('rgb(255, 255, 255)');
                $aa = false;
            }
            /********************************************************************************************************************************************/
            foreach ($data['data']['testes'] as $teste) {
                if ($a['peStamp'] != $teste['PeStamp']) {
                    continue;
                }
                if (str_contains($teste['Descricao'], 'Teste - 1')) {
                    if (!empty($teste['tes_valor']))
                        $teste1 = $test1 = $teste['tes_valor'];
                    elseif ($a['Status'] == 0)
                        $teste1 = 'f)';
                    else
                        $teste1 = 'd)';
                    // c) Faltou ao exame                d)Sem elementos de avaliação       f) Anulou Matrícura         h) Falecido 
                }
                if (str_contains($teste['Descricao'], 'Teste - 2')) {
                    if (!empty($teste['tes_valor'])) {
                        # code...
                        $teste2 = $test2 = $teste['tes_valor'];
                    } elseif ($a['Status'] == 0)
                        $teste2 = 'f)';
                    else
                        $teste2 = 'd)';
                }
                if (
                    str_contains($teste['Descricao'], 'Trabalho - 1') ||
                    str_contains($teste['Descricao'], 'Teste - 3')
                ) {
                    if (!empty($teste['tes_valor'])) {

                        $teste3 = $test3 = $teste['tes_valor'];
                    } elseif ($a['Status'] == 0)
                        $teste3 = 'f)';
                    else
                        $teste3 = 'd)';
                }

                if (str_contains($teste['Descricao'], 'T. Frequência')) {
                    if (!empty($teste['tes_valor'])) {
                        $tfrequencia = $tfrequenci = $teste['tes_valor'];
                        $forcarreprovar = false;
                        if (number_format($tfrequenci, 2) < 9.5) {
                            $forcarreprovar = true;
                        }
                    } elseif ($a['Status'] == 0)
                        $tfrequencia = 'f)';
                    else
                        $tfrequencia = 'd)';
                }
                if (str_contains($teste['Descricao'], 'T. Final')) {
                    if (!empty($teste['tes_valor'])) {
                        $tfinal = $tfina = $teste['tes_valor'];
                        $recor = false;
                        if (number_format($teste['tes_valor'], 2) < 9.5) {
                            $recor = true;
                        }
                    } elseif ($a['Status'] == 0)
                        $tfinal = 'f)';
                    else
                        $tfinal = 'd)';
                }

                if (str_contains($teste['Descricao'], 'T. Recorrência')) {
                    if (!empty($teste['tes_valor'])) {
                        $trecorrencia = $trecorrenci = $teste['tes_valor'];
                    } elseif ($a['Status'] == 0)
                        $trecorrencia = 'f)';
                    else
                        $trecorrencia = 'd)';
                }

                if (str_contains($teste['Descricao'], 'Teste - 4') && !empty($teste['tes_valor'])) {
                    $teste4 = $test4 = $teste['tes_valor'];
                }
                if (!empty($teste['Exame'])) {
                    $exame = $exam = $teste['Exame'];
                }
                if (!empty($teste['Recorrencia'])) {
                    $recorrencia = $recorrenci = $teste['Recorrencia'];
                }
                if (!empty($teste['Especial'])) {
                    $respecial = $especia = $teste['Especial'];
                }
                $media =
                    $test1 * $p1 +
                    $test2 * $p2 +
                    $test3 * $p3 +
                    $tfrequenci * $ptfr +
                    $tfina * $ptfi +
                    $trecorrenci * $prec +
                    $test4 * $p4;

                if ($recor) {
                    $media = $media - $tfina * $ptfi;
                }
                $resultado = '';
                $obs = '';
                if (strtoupper(session('grau')) == 'MESTRADO') {
                    $resultado = $media > 9.5 ? 'Aprovado' : 'Reprovado';
                    $media=round($media);
                } else {
                    $resultado = 'Exluído';
                    if ($media > 13.4) {
                        $resultado = 'Dispensado';
                    } elseif ($media > 9.4) {
                        $resultado = 'Admitido';
                    }
                }
            }
            $mediafinal = 0;

            $mediafinal = round($media * $pnf + $exam * $pen, 2);

            if ($exam < 9.5 && !empty($recorrencia)) {
                $mediafinal = round($media * $pnf + $recorrenci * $per, 2);
            } elseif ($recorrenci < 9.5 && !empty($especial)) {
                $mediafinal = round($media * $pnf + $especia * $pes, 2);
            }
            /********************************************************************************************************************************************/


            $pdf->posicao_dimensao($x, $y + $altura, 100, 20 + $altura);
            $pdf->set_alinhamento('center');
            $pdf->escrever(strtoupper($a['Nº Estudante']));
            $pdf->posicao_dimensao($x + 100, $y + $altura, $xx, 20);
            $pdf->set_alinhamento('left');
            $pdf->escrever(strtoupper($a['nome']));

            //$yyy=10;
            $pdf->set_alinhamento('center');
            foreach ($data['data']['formulas'] as $k) {
                if ($k['grau'] == $data['data']['alunos'][0]['grau'] && !str_contains($k['descricao'], 'Exame') && !str_contains($k['descricao'], 'Nota')) {
                    if (str_contains($k['descricao'], 'Teste - 1')) {
                        $pdf->posicao_dimensao($x + 95 + $xx, $y + $altura,  125, 20);
                        $pdf->escrever($teste1);
                    }
                    if (str_contains($k['descricao'], 'Teste - 2')) {
                        $pdf->posicao_dimensao($x + $xx + 220, $y + $altura, 100, 20);
                        $pdf->escrever($teste2);
                    }
                    if (str_contains($k['descricao'], 'Trabalho - 1') || str_contains($k['descricao'], 'Teste - 3')) {
                        //dd($teste3);
                        $pdf->posicao_dimensao($x + $xx + 318, $y + $altura, 125, 20);
                        $pdf->escrever($teste3);
                    }

                    //dd($data['data']['formulas']);
                    if (str_contains($k['descricao'], 'T. Frequência')) {
                        $pdf->posicao_dimensao($x + 95 + $xx, $y + $altura,  125, 20);
                        $pdf->escrever($tfrequencia);
                    }
                    if (str_contains($k['descricao'], 'T. Final')) {
                        $pdf->posicao_dimensao($x + $xx + 220, $y + $altura, 100, 20);
                        $pdf->escrever($tfinal);
                    }
                    if (str_contains($k['descricao'], 'T. Recorrência')) {
                        $pdf->posicao_dimensao($x + $xx + 318, $y + $altura, 125, 20);
                        $pdf->escrever($trecorrencia);
                    }
                }
            }
            $pdf->posicao_dimensao($x + $xx + 433, $y + $altura, 125, 20);
            $pdf->set_tipo_letra('bold');
            if (round($media, 2) > 9.4) {
                $pdf->set_cor('green');
            } else
                $pdf->set_cor('red');
            $pdf->escrever(round($media, 2));
            $pdf->posicao_dimensao($x + $xx + 550, $y + $altura, 125, 20);
            $pdf->escrever($resultado);
            $pdf->posicao_dimensao($x + $xx + 670, $y + $altura, 105, 20);
            $pdf->set_tipo_letra('regular');
            $pdf->set_cor('black');
            $pdf->escrever($obs);
            $altura = $altura + 20;


            $pdf->set_cor_fundo('rgb(255, 255, 255)');
            if ($y + $altura > 680) {
                $pdf->set_cor_fundo('rgb(255, 255, 255)');

                $pdf->posicao_dimensao($x + 910, $y + $altura, 100, 20);
                $pdf->escrever('pag. ' . $pg++);
                //$altura+=100;
                $pdf->posicao_dimensao($x, $y + $altura, 1010, 20);
                $pdf->escrever('c) Faltou ao exame      d)Sem elementos de avaliação    f) Anulou Matrícura     h) Falecido ');
                $pdf->posicao_dimensao($x, 750, 1010, 20);
                $pdf->escrever(config('constants.ABREVIATURA').' - ' . now() . ' - ' . session('professor')[0]['grauabreviatura'] . ' ' . strtoupper(session('professor')[0]['nome']));

                $pdf->nova_pagina();
                $altura = 20;
                $pdf->set_alinhamento('letf');
                $pdf->set_tipo_letra('bold');
                //$x, $y - 20, 100, 20
                $pdf->posicao_dimensao($x, 60, 1010, 20);
                $pdf->escrever(strtoupper('DISCIPLINA: ' . $data['data']['alunos'][0]['disciplina'] . ' - ' . $data['data']['alunos'][0]['frequencia'] . ' ano'));
                $pdf->posicao_dimensao($x, 80, 640, 20);
                $pdf->escrever(strtoupper($data['data']['alunos'][0]['Curso']) . ' (' . $data['data']['alunos'][0]['Código'] . ')');
                $pdf->posicao_dimensao(695, 80, 365, 20);
                $pdf->set_alinhamento('right');
                $pdf->escrever(strtoupper('DOCENTE: ' . session('professor')[0]['grauabreviatura'] . ' ' . strtoupper(session('professor')[0]['nome'])));
                $pdf->set_tipo_letra('regular');
                $y = 100;

                $pdf->escrever(strtoupper('DOCENTE: ' . session('professor')[0]['grauabreviatura'] . ' ' . strtoupper(session('professor')[0]['nome'])));
            } else {
                $pdf->set_cor_fundo('rgb(255, 255, 255)');
                $pdf->posicao_dimensao($x + 910,  $y + $altura, 100, 20);
                $pdf->escrever('Pag. ' . $pg);
                $pdf->posicao_dimensao($x, 750, 1030, 20);
                $pdf->escrever(config('constants.ABREVIATURA').' - ' . now() . ' - ' . session('professor')[0]['grauabreviatura'] . ' ' . strtoupper(session('professor')[0]['nome']));
                $pdf->posicao_dimensao($x, $y + $altura, 1010, 20);
                $pdf->escrever('c) Faltou ao exame      d)Sem elementos de avaliação    f) Anulou Matrícura     h) Falecido ');
            }
        }

        $pdf->set_alinhamento('center');
        $altura += 60;
        $pdf->set_letra_tamanho('12px');
        $pdf->set_tipo_letra('bold');
        $pdf->posicao_dimensao($x - 40, $y + $altura,  $y + $altura, 60);
        $pdf->escrever(strtoupper('O DOCENTE'));
        $pdf->posicao_dimensao($x + 500, $y + $altura, 500, 60);
        $pdf->escrever('O CHEFE DO DEPARTAMENTO');
        $altura += 60;
        $pdf->posicao_dimensao($x, $y + $altura, 500, 60);
        $pdf->escrever(session('professor')[0]['grauabreviatura'] . ' ' . strtoupper(session('professor')[0]['nome']));

        $posto = '';
        $nome = 'N/A';
        foreach ($data['data']['assinantes'] as $key) {
            if (strtoupper($key['Cargo']) == 'CHEFE DO DEPARTAMENTO') {
                $posto = $key['posto'];
                $nome = $key['nomecompleto'];
            }
        }

        $pdf->posicao_dimensao($x + 510, $y + $altura, 500, 60);
        $pdf->escrever(strtoupper($nome));
        $pdf->posicao_dimensao($x + 510, $y + $altura + 20, 500, 20);
        $pdf->escrever(strtoupper(!empty($posto) ? '( ' . $posto . ' )' : ''));

        $altura += 20;
        $pdf->posicao_dimensao($x, $y + $altura, 500, 60);
        $pdf->escrever('DATA:_____/______/_____');
        if (!empty($posto)) {
            $altura += 20;
        }
        $pdf->posicao_dimensao($x + 510, $y + $altura, 500, 60);
        $pdf->escrever('DATA:_____/______/_____');

        $permissoes = [
            'copy',
            'print',
            'modify',
            'annot-forms',
            // 'fill-form',
            'extract',
            'assemble',
            //  'print-highre'
        ];
        $pdf->set_permissoes($permissoes, '');
        //$email = new EnviarEmail();
        ///======================================================================================================================
        $pdf->apresentar_pdf();

        ///======================================================================================================================
        $pdf->apresentar_pdf();
        Tools::log('INFO', 'Imprimiu pauta de ' . $disciplina[0]->dis_nome,  session('email'));
    }
    public function imprimir_pauta_exame_pdf()
    {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }


        $title = '';
        $locale = App::getLocale();



        $disciplina = session('disciplina');
        $frequencia = session('frequencia');
        $turma = session('turma');
        $anoac = session('anoacademico');
        $edicao = session('edicao');
        $periodo = session('periodo');
        $dli_id = session('dli_id');



        $response = Http::post(
            config('constants.URL_BASE').'get_curso_grau_from_turma',
            [
                'turma' => $turma,
            ]
        );

        if ($response->successful()) {
            $successData = $response->json();


            $curso = $successData['data'][0]['curso'];
            session(['curso' =>  $curso]);
            $grau = $successData['data'][0]['grau'];
            session(['grau' => $grau]);
        }
        $response = Http::post(
            config('constants.URL_BASE').'frequencia_professor',
            [
                'email' => Tools::aesEncriptar(session('user')['email']),
                'frequencia' => $frequencia,
                'edicao' => $edicao,
                'turma' => $turma,
                'curso' => $curso,
                'anoacademico' => $anoac,
                'grau' => $grau,
                'periodo' => $periodo,
                'disciplina' => $disciplina,
            ]
        );
        if ($response->successful()) {
            $successData = $response->json();
            $data = $successData;
        } else {
            return redirect()->route('home')->with('error', [
                'title' => 'Parametros',
                'message' => 'Sem dados para mostrar!',
            ]);
        }
        $numRow = 0;
        $p1 = 0;
        $p2 = 0;
        $p3 = 0;
        $p4 = 0;
        $ptfr = 0;
        $ptfi = 0;
        $media = 0;
        $pen = 0;
        $per = 0;
        $pes = 0;
        $prec = 0;
        $pnf = 0;
        $aa = true;
        foreach ($data['data']['formulas'] as $p) {
            if (str_contains($p['descricao'], 'Teste - 1')) {
                $p1 = $p['peso'];
            }
            if (str_contains($p['descricao'], 'Teste - 2')) {
                $p2 = $p['peso'];
            }
            if (str_contains($p['descricao'], 'Teste - 3') || $p['descricao'] == 'Trabalho - 1') {
                $p3 = $p['peso'];
            }
            if (str_contains($p['descricao'], 'Teste - 4')) {
                $p4 = $p['peso'];
            }
            if ($p['descricao'] == 'T. Frequência') {
                $ptfr = $p['peso'];
            }
            if ($p['descricao'] == 'T. Recorrência') {
                $prec = $p['peso'];
            }
            if ($p['descricao'] == 'T. Final') {
                $ptfi = $p['peso'];
            }
            if ($p['descricao'] == 'Exame Normal') {
                $pen = $p['peso'];
            }
            if ($p['descricao'] == 'Exame de Recorrência') {
                $per = $p['peso'];
            }
            if ($p['descricao'] == 'Exame Especial') {
                $pes = $p['peso'];
            }
            if ($p['descricao'] == 'Nota de Frequencia') {
                $pnf = $p['peso'];
            }
        }
        $pg = 1;
        $pdf = new PDF('A4', 'l', 'utf-8');

        $y = 220;

        $mediafrequencia = 0;
        $pdf->set_template(config('constants.PDF_PATH') . 'MODELO_PAUTA.pdf');
        $pdf->set_tipo_letra_familia('Times New Roman');
        $pdf->set_letra_tamanho('12px');
        $pdf->set_tipo_letra('bold');
        $pdf->posicao_dimensao(50, 150, 1010, 20);
        $pdf->escrever(strtoupper('DISCIPLINA: ' . $data['data']['alunos'][0]['disciplina'] . ' - ' . $data['data']['alunos'][0]['frequencia'] . ' ano'));
        $pdf->posicao_dimensao(50, 175, 640, 20);
        $pdf->escrever(strtoupper($data['data']['alunos'][0]['Curso']) . ' (' . $data['data']['alunos'][0]['Código'] . ')');
        $pdf->posicao_dimensao(695, 175, 365, 20);
        $pdf->set_alinhamento('right');
        $pdf->escrever(strtoupper('DOCENTE: ' . session('professor')[0]['grauabreviatura'] . ' ' . strtoupper(session('professor')[0]['nome'])));

        $x = 25;
        $pdf->set_letra_tamanho('12px');
        $pdf->set_tipo_letra('regular');


        $pdf->set_alinhamento('center');
        $pdf->posicao_dimensao($x, $y - 20, 100, 20);
        $pdf->escrever('CÓDIGO');

        $xx = 320;
        $xx -= 50;

        $pdf->set_alinhamento('left');
        $yyy = 400;
        $pdf->posicao_dimensao($x + 100, $y - 20, $yyy, 20);
        $pdf->escrever('NOME COMPLETO');
        $pdf->posicao_dimensao($x + 120 + $xx, $y - 20, 100, 20);
        $pdf->escrever('Frequência');
        $yyy += 80;
        $pdf->posicao_dimensao($x + 220 + $xx, $y - 20, 100, 20);
        $pdf->escrever('Exame');
        $yyy += 80;
        $pdf->posicao_dimensao($x + 320 + $xx, $y - 20, 100, 20);
        $pdf->escrever('Recorrência');
        $yyy += 80;
        $pdf->posicao_dimensao($x + 420 + $xx, $y - 20, 100, 20);
        $pdf->escrever('Especial');
        $yyy += 80;
        $pdf->posicao_dimensao($x + 520 + $xx, $y - 20, 100, 20);
        $pdf->escrever('Media Final');
        $yyy = $yyy + 80;
        $pdf->posicao_dimensao($x + 668 + $xx, $y - 20, 400, 20);
        $pdf->escrever('Resultado');


        $altura = 20;

        //dd($data['data']['alunos']);
        foreach ($data['data']['alunos'] as $a) {
            $test1 = 0;
            $test2 = 0;
            $test3 = 0;
            $test4 = 0;
            $tfrequenci = 0;
            $tfina = 0;
            $trecorrenci = 0;
            $exam = 0;
            $recorrenci = 0;
            $especia = 0;
            $ex = false;
            $re = false;
            $es = false;
            if (!$aa) {
                $pdf->set_cor_fundo('rgb(195, 201, 208)');
                $aa = true;
            } else {
                $pdf->set_cor_fundo('rgb(255, 255, 255)');
                $aa = false;
            }
            /********************************************************************************************************************************************/
            //dd($data['data']['alunos']);
            foreach ($data['data']['testes'] as $teste) {
                if ($a['peStamp'] != $teste['PeStamp']) {
                    continue;
                }
                if (str_contains($teste['Descricao'], 'Teste - 1')) {
                    if (!empty($teste['tes_valor']))
                        $test1 = $teste['tes_valor'];
                }
                if (str_contains($teste['Descricao'], 'Teste - 2')) {
                    if (!empty($teste['tes_valor'])) {
                        $test2 = $teste['tes_valor'];
                    }
                }
                if (
                    str_contains($teste['Descricao'], 'Trabalho - 1') ||
                    str_contains($teste['Descricao'], 'Teste - 3')
                ) {
                    if (!empty($teste['tes_valor'])) {
                        $test3 = $teste['tes_valor'];
                    }
                }



                if (str_contains($teste['Descricao'], 'Teste - 4') && !empty($teste['tes_valor'])) {
                    $test4 = $teste['tes_valor'];
                }
                foreach ($data['data']['exames'] as $e) {
                    if ($e['disciplinaestudantestamp'] != $teste['DisciplinaEstudanteStamp']) {
                        continue;
                    }
                    if (!empty($teste['Exame'])) {
                        $exame = $exam = $e['Exame'];
                        $ex = true;
                    } elseif ($a['Status'] == 0)
                        $exame = 'f)';
                    else
                        $exame = 'd)';
                    if (!empty($e['Recorrencia'])) {

                        $recorrencia = $recorrenci = $e['Recorrencia'];
                        $re = true;
                    } elseif ($a['Status'] == 0)
                        $recorrencia = 'f)';
                    else
                        $recorrencia = 'd)';
                    if (!empty($teste['Especial'])) {
                        $especial = $especia = $e['Especial'];
                        $es = true;
                    } elseif ($a['Status'] == 0)
                        $especial = 'f)';
                    else
                        $especial = 'd)';
                }
                $media =
                    round($test1 * $p1 +
                        $test2 * $p2 +
                        $test3 * $p3 +
                        $tfrequenci * $ptfr +
                        $tfina * $ptfi +
                        $trecorrenci * $prec +
                        $test4 * $p4, 2);

                $resultado = '';
            }
            if ($media >= 13.5 || $media < 9.5) {
                continue;
            }
            $mediafinal = 0;
            if (round($media, 2) >= 13.5 || round($media, 2) < 9.5) {
                $mediafinal = round($media);
            } else {

                $mediafinal = round($media * $pnf + ($ex ? $exam * $pen : 0));

                if ($re) {

                    $mediafinal = round($media * $pnf + $recorrenci * $per);
                }
                if ($es) {
                    $mediafinal = round($media * $pnf + $especia * $pes);
                }
            }

            $resultado = (round($mediafinal, 2) >= 9.5 || round($media, 2) >= 13.5) ? 'Aprovado' : 'Repeovado';
            /********************************************************************************************************************************************/


            $pdf->posicao_dimensao($x, $y + $altura, 100, 20 + $altura);
            $pdf->set_alinhamento('center');
            $pdf->escrever(strtoupper($a['Nº Estudante']));
            $pdf->posicao_dimensao($x + 100, $y + $altura, $xx, 20);
            $pdf->set_alinhamento('left');
            $pdf->escrever(strtoupper($a['nome']));

            $pdf->set_alinhamento('center');
            //$yyy=10;
            $pdf->posicao_dimensao($x + 100 + $xx, $y + $altura,  100, 20);
            $pdf->escrever($media);
            $pdf->posicao_dimensao($x + 200 + $xx, $y + $altura,  100, 20);

            if ($ex) {
                $pdf->escrever($exame);
            } elseif ($a['Status'] == 0)
                $pdf->escrever('f)');
            else
                $pdf->escrever('d)');

            $pdf->posicao_dimensao($x + 300 + $xx, $y + $altura,  100, 20);

            if ($re) {
                $pdf->escrever($recorrencia);
            } elseif ($a['Status'] == 0)
                $pdf->escrever('f)');
            else
                $pdf->escrever('d)');

            $pdf->posicao_dimensao($x + 400 + $xx, $y + $altura,  100, 20);

            if ($es) {
                $pdf->escrever($especial);
            } elseif ($a['Status'] == 0)
                $pdf->escrever('f)');
            else
                $pdf->escrever('d)');


            $pdf->posicao_dimensao($x + $xx + 500, $y + $altura, 125, 20);
            $pdf->set_tipo_letra('bold');
            if (round($mediafinal, 2) > 9.4 || round($media) >= 13.5) {
                $pdf->set_cor('green');
            } else
                $pdf->set_cor('red');
            $pdf->escrever(round($mediafinal, 2));
            $pdf->posicao_dimensao($x + $xx + 600, $y + $altura, 185, 20);
            $pdf->escrever($resultado);
            $pdf->posicao_dimensao($x + $xx + 650, $y + $altura, 125, 20);
            $pdf->set_tipo_letra('regular');
            $pdf->set_cor('black');

            $altura = $altura + 20;


            $pdf->set_cor_fundo('rgb(255, 255, 255)');
            if ($y + $altura > 680) {
                $pdf->set_cor_fundo('rgb(255, 255, 255)');

                $pdf->posicao_dimensao($x + 910, $y + $altura, 100, 20);
                $pdf->escrever('pag. ' . $pg++);
                //$altura+=100;
                $pdf->posicao_dimensao($x, $y + $altura, 1010, 20);
                $pdf->escrever('c) Faltou ao exame      d)Sem elementos de avaliação    f) Anulou Matrícura     h) Falecido ');
                $pdf->posicao_dimensao($x, 750, 1010, 20);
                $pdf->escrever(config('constants.ABREVIATURA').' - ' . now() . ' - ' . session('professor')[0]['grauabreviatura'] . ' ' . strtoupper(session('professor')[0]['nome']));

                $pdf->nova_pagina();
                $altura = 20;
                $pdf->set_alinhamento('letf');
                $pdf->set_tipo_letra('bold');
                //$x, $y - 20, 100, 20
                $pdf->posicao_dimensao($x, 60, 1010, 20);
                $pdf->escrever(strtoupper('DISCIPLINA: ' . $data['data']['alunos'][0]['disciplina'] . ' - ' . $data['data']['alunos'][0]['frequencia'] . ' ano'));
                $pdf->posicao_dimensao($x, 80, 640, 20);
                $pdf->escrever(strtoupper($data['data']['alunos'][0]['Curso']) . ' (' . $data['data']['alunos'][0]['Código'] . ')');
                $pdf->posicao_dimensao(695, 80, 365, 20);
                $pdf->set_alinhamento('right');
                $pdf->escrever(strtoupper('DOCENTE: ' . session('professor')[0]['grauabreviatura'] . ' ' . strtoupper(session('professor')[0]['nome'])));
                $pdf->set_tipo_letra('regular');
                $y = 100;

                $pdf->escrever(strtoupper('DOCENTE: ' . session('professor')[0]['grauabreviatura'] . ' ' . strtoupper(session('professor')[0]['nome'])));
            } else {
                $pdf->set_cor_fundo('rgb(255, 255, 255)');
                $pdf->posicao_dimensao($x + 910,  $y + $altura, 100, 20);
                $pdf->escrever('Pag. ' . $pg);
                $pdf->posicao_dimensao($x, 750, 1030, 20);
                $pdf->escrever(config('constants.ABREVIATURA').' - ' . now() . ' - ' . session('professor')[0]['grauabreviatura'] . ' ' . strtoupper(session('professor')[0]['nome']));
                $pdf->posicao_dimensao($x, $y + $altura, 1010, 20);
                $pdf->escrever('c) Faltou ao exame      d)Sem elementos de avaliação    f) Anulou Matrícura     h) Falecido ');
            }
        }

        $pdf->set_alinhamento('center');
        $altura += 60;
        $pdf->set_letra_tamanho('12px');
        $pdf->set_tipo_letra('bold');
        $pdf->posicao_dimensao($x - 40, $y + $altura,  $y + $altura, 60);
        $pdf->escrever(strtoupper('O DOCENTE'));
        $pdf->posicao_dimensao($x + 500, $y + $altura, 500, 60);
        $pdf->escrever('O CHEFE DO DEPARTAMENTO');
        $altura += 60;
        $pdf->posicao_dimensao($x, $y + $altura, 500, 60);
        $pdf->escrever(session('professor')[0]['grauabreviatura'] . ' ' . strtoupper(session('professor')[0]['nome']));

        $posto = '';
        $nome = 'N/A';
        foreach ($data['data']['assinantes'] as $key) {
            if (strtoupper($key['Cargo']) == 'CHEFE DO DEPARTAMENTO') {
                $posto = $key['posto'];
                $nome = $key['nomecompleto'];
            }
        }

        $pdf->posicao_dimensao($x + 510, $y + $altura, 500, 60);
        $pdf->escrever(strtoupper($nome));
        $pdf->posicao_dimensao($x + 510, $y + $altura + 20, 500, 20);
        $pdf->escrever(strtoupper(!empty($posto) ? '( ' . $posto . ' )' : ''));

        $altura += 20;
        $pdf->posicao_dimensao($x, $y + $altura, 500, 60);
        $pdf->escrever('DATA:_____/______/_____');
        if (!empty($posto)) {
            $altura += 20;
        }
        $pdf->posicao_dimensao($x + 510, $y + $altura, 500, 60);
        $pdf->escrever('DATA:_____/______/_____');

        $permissoes = [
            'copy',
            'print',
            'modify',
            'annot-forms',
            // 'fill-form',
            'extract',
            'assemble',
            //  'print-highre'
        ];
        $pdf->set_permissoes($permissoes, '');
        //$email = new EnviarEmail();
        ///======================================================================================================================
        $pdf->apresentar_pdf();

        ///======================================================================================================================
        $pdf->apresentar_pdf();
        Tools::log('INFO', 'Imprimiu pauta de ' . $disciplina[0]->dis_nome,  session('email'));
    }
    public function exame_submit(Request $request)
    {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }
      
        foreach ($request->post() as $name => $val) {
            
            if (!empty($val) && $name != "_token" && $name != 'tabela-frequencia_length' && !str_contains($name, 'disciplinaestudante') && !str_contains($name, 'resultado')) {

                if (is_numeric($val) && floor($val)) {
                    if ($val >= 0 || $val <= 20) {
                        continue;
                    } else {
                        return redirect()->back()->with('error', [
                            'title' => 'Parametros',
                            'message' => 'O valor deve estar no intervalo de 0-20!',
                        ]);
                        return;
                    }
                } else {
                    continue;
                    //return;
                }
            }
            
        }
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }

        //dd($request->post());
        $title = '';
        $locale = App::getLocale();

        

        $disciplina = session('disciplina');
        $frequencia = session('frequencia');
        $turma = session('turma');
        $anoac = session('anoacademico');
        $edicao = session('edicao');
        $periodo = session('periodo');
        $response = Http::post(
            config('constants.URL_BASE').'get_curso_grau_from_turma',
            [
                'turma' => $turma,
            ]
        );

        if ($response->successful()) {
            $successData = $response->json();


            $curso = $successData['data'][0]['curso'];
            session(['curso' =>  $curso]);
            $grau = $successData['data'][0]['grau'];
            session(['grau' => $grau]);
        }
        
        $response = Http::post(
            config('constants.URL_BASE').'exame_submit',
            [
                'email' => Tools::aesEncriptar(session('user')['email']),
                'frequencia' => $frequencia,
                'edicao' => $edicao,
                'turma' => $turma,
                //'curso' => $curso,
                'anoacademico' => $anoac,
                //'grau' => $grau,
                'periodo' => $periodo,
                'disciplina' => $disciplina,
                'data' => $request->post()
            ]
        );

        //dd($response->json()); 
        if ($response->successful()) {
            $successData = $response->json();

            return redirect()->route('exame_frequencia_p')->with('success', [
                'title' => 'Parabens',
                'message' => $successData['message'],
            ]);
        } else {
            return redirect()->back()->with('error', [
                'title' => 'Lamentamos',
                'message' => 'Erro interno do Servidor!',
            ]);
        }
    }
    public function frequencia_submit(Request $request)
    {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }
   
        foreach ($request->post() as $name => $val) {
            if (!empty($val) && $name != "_token" && $name != 'tabela-frequencia_length' && !str_contains($name, 'disciplinaestudante') && !str_contains($name, 'resultado')) {

                if (is_numeric($val) && floor($val)) {
                    if ($val >= 0 || $val <= 20) {
                        continue;
                    } else {
                        return redirect()->back()->with('error', [
                            'title' => 'Parametros',
                            'message' => 'O valor deve estar no intervalo de 0-20!',
                        ]);
                        return;
                    }
                } else {
                    continue;
                  /*   return redirect()->back()->with('error', [
                        'title' => 'Parametros',
                        'message' => 'O valor deve ser um número decimal!',
                    ]);
                    return; */
                }
            }
        }
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }


        $title = '';
        $locale = App::getLocale();



        $disciplina = session('disciplina');
        $frequencia = session('frequencia');
        $turma = session('turma');
        $anoac = session('anoacademico');
        $edicao = session('edicao');
        $periodo = session('periodo');
        $response = Http::post(
            config('constants.URL_BASE').'get_curso_grau_from_turma',
            [
                'turma' => $turma,
            ]
        );

        if ($response->successful()) {
            $successData = $response->json();


            $curso = $successData['data'][0]['curso'];
            session(['curso' =>  $curso]);
            $grau = $successData['data'][0]['grau'];
            session(['grau' => $grau]);
        }
        $response = Http::post(
            config('constants.URL_BASE').'frequencia_submit',
            [
                'email' => Tools::aesEncriptar(session('user')['email']),
                'frequencia' => $frequencia,
                'edicao' => $edicao,
                'turma' => $turma,
                //'curso' => $curso,
                'anoacademico' => $anoac,
                //'grau' => $grau,
                'periodo' => $periodo,
                'disciplina' => $disciplina,
                'data' => $request->post()
            ]
        );

        //dd($response->json()); 
        if ($response->successful()) {
            $successData = $response->json();

            return redirect()->back()->with('success', [
                'title' => 'Parabens',
                'message' => $successData['message'],
            ]);
        } else {
            return redirect()->back()->with('error', [
                'title' => 'Lamentamos',
                'message' => 'Erro interno do Servidor!',
            ]);
        }
    }
}
