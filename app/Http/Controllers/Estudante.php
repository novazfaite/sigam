<?php

namespace App\Http\Controllers;

use app\Classes\PDF;
use App\Classes\Tools;
use App\Support\SessaoPortal;
use App\Models\Inscricao;
use App\Models\Pe;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPMailer\PHPMailer\PHPMailer;
use PhpParser\Node\Stmt\TryCatch;
use Samuelbie\Mpesa\Transaction;
use emagombe\Mpesa;
use Throwable;
use App\Http\Controllers\Concerns\ConsultaNotasEstudanteUnificadas;


class Estudante extends Controller
{
    use ConsultaNotasEstudanteUnificadas;
    protected $mpesaService;
    

    public function __construct(Transaction $mpesaService)
    {
        $this->mpesaService = $mpesaService;
    }

    public function pagamentoMpesa($valor, $referencia, $email = '')
    {
        $title = '';
        $locale = App::getLocale();

        $valor =  Crypt::decrypt($valor);
        $referencia =  Crypt::decrypt($referencia);
        if (!empty($email)) {
            $email = Crypt::decrypt($email);
            session()->put('email_pre', $email);
        }

        return view('pagamentos.mpesa.index', compact('title', 'locale', 'valor', 'referencia'));
    }
    
     public function consultar_estado_transacao(Request $request)
    {

        $reference = $request->referencia;
        $email = session('user')['email'] ?? null;
        $msisdn = $request->msisdn;
        $transactionId = $request->transaction_id;

        $responseData = Http::post(config('constants.URL_BASE') . 'status_transaction_mpesa', [
            'referencia' => $reference,
            'email' => $email,
            'msisdn' => $msisdn,
            'transaction_id' => $transactionId,
        ]);
        //dd($responseData->json());

        if ($responseData->successful()) {
              
            return redirect()->back()->with('success', [
                'title' => $responseData->json()['title'],
                'message' => $responseData->json()['message'],
            ]);
            
        } else {
            return redirect()->back()->with('error', [
                'title' => $responseData->json()['title'],
                'message' => $responseData->json()['message'],
            ]);
          
        }
    }
    public function initiateC2BTransaction(Request $request)
    {
        $email = '';
        if (session()->has('user')) {
            $email = session('user')['email'];
        } else {
            $email = session('email_pre');
        }

        $amount = $request->amount;
        $msisdn = $request->msisdn;
        $reference = $request->reference;
        $thirdPartyRef = config('constants.ABREVIATURA') . $reference;

        try {
            $responseData = Http::post(config('constants.URL_BASE') . 'pagamento_mobile', [
                'email' => $email,
                'referencia' => Tools::aesEncriptar($reference),
                'msisdn' => $msisdn
            ]);

           // dd($responseData->json());
            Tools::log('INFO', 'Pagamento: M-pesa_' . $reference,  $email);
            try {
                if (str_contains($responseData->Json()['title'], 'Request processed successfully') || str_contains($responseData->Json()['title'], 'Pedido processado com sucesso')) {
                    $title = $responseData->Json()['title'];
                    if (
                        str_contains($title, 'Request processed successfully') ||
                        str_contains($title, 'Pedido processado com sucesso') ||
                        str_contains($title, 'Duplicação de transação')
                    ) {
                        //$this->recibo($email, $reference, 0);
                        $title = 'Pedido processado com sucesso';
                    }
                    return redirect()->route('financa')->with('success', [
                        'title' => $title,
                        'message' => $responseData->Json()['message']
                    ]);
                    Tools::log('INFO', 'Pagamento: M-pesa_' . $response->output_TransactionID, $email);
                } else {
                    $title = $responseData->Json()['title'];
                    if (str_contains($title, 'MSISDN invalid'))
                        $title = 'Formato do número de telefone inválido';
                    if (str_contains($title, 'Transaction cancelled by customer'))
                        $title = 'Transação cancelado pelo cliente';
                    if (str_contains($title, 'Request timeout'))
                        $title = 'Excedeu o tempo limite de solicitação';
                    if (str_contains($title, 'Duplicate Transaction'))
                        $title = 'Duplicação de transação';
                    if (str_contains($title, 'Unable to handle the request due to a temporary overloading'))
                        $title = 'Não foi possível processar o pedido devido a uma sobrecarga temporária';

                    if (str_contains($title, 'Internal Error.'))
                        $title = 'Erro interno';
                    if (str_contains($title, 'User is not active'))
                        $title = 'Usuario Mpesa não activo';
                    if (str_contains($title, 'Insufficient balance'))
                        $title = 'Saldo insuficiente';
                    if (str_contains($title, 'Initiator authentication error'))
                        $title = 'PIN Mpesa Incorrecto';
                    if (str_contains($title, 'Transaction Failed'))
                        $title = 'Falha na transação';
                    if(count(session('estudante'))>0)
                    return redirect()->route('financa')->with('error', [
                        'title' => $title,
                        'message' => $responseData->Json()['message']
                    ]);
                    else
                    return redirect()->route('preinscricao')->with('error', [
                        'title' => $title,
                        'message' => $responseData->Json()['message']
                    ]);
                }
            } catch (\Throwable $th) {
                return redirect()->route('financa')->with('error', [
                    'title' => 'Erro inesperado!',
                    'message' => 'Ocorreu um erro inesperado. Por favor, tente novamente.',
                ]);
            }
            /*  } else {
                if (session()->has('user')) {
                    return redirect()->route('financa')->with('error', [
                        'title' => $response->output_ResponseCode,
                        'message' => $response->output_ResponseDesc
                    ]);
                } else {
                    return redirect()->route('preinscricao')->with('error', [
                        'title' => $response->output_ResponseCode,
                        'message' => $response->output_ResponseDesc,
                    ]);
                }
            } */

            //$this->consulta($reference, $thirdPartyRef);
        } catch (\Exception $e) {

            return response()->json([
                'status' => 'error',
                'message' => 'Erro ao iniciar a transação: ' . $e->getMessage(),
            ], 500);
        }
    }

    /* ********************************************************************************** */
    public function recibio($ref)
    {
        $this->recibo(session('user')['email'],  Crypt::decrypt($ref), 1);;
    }
    public function recibo($email, $ref, $destino = 0)
    {
        $response = Http::post(config('constants.URL_BASE') . 'master', [
            'email' => $email,
            'pagamentostamp' => $ref,
            'origem' => 'ref'
        ]);
        //dd($response->Json());
        if ($response['result'] == []) {
            return redirect()->route('preinscricao')->with('error', [
                'title' => 'Falta de parâmetros',
                'message' => 'Por favor o email e o curso prentendido deve ser informado!'
            ]);
        }

        $resultados = $response['result'];

        $pdf = new PDF('A5', 'P', 'utf-8');

        $pdf->set_template(config('constants.PDF_PATH') . 'novo_vertical.pdf');
        $y = 150;
        $x = 70;
        //preparar opcoes do pdf
        $pdf->set_tipo_letra_familia('Times New Roman');
        $pdf->set_letra_tamanho('12px');
        $logo = '';

        if (config('constants.ABREVIATURA') == 'SIGAM') {
            $logo = '<img src="../public/img/logo.png"/>';
        }
        if (config('constants.ABREVIATURA') == 'SIGATEC') {
            $logo = '<img src="../public/img/logo_inatec.png"/>';
        }
        $pdf->set_alinhamento('right');
        $pdf->set_tipo_letra('bold');
        //$pdf->set_alinhamento('center');
        $pdf->posicao_dimensao(200, 60, 320, 40);
        $pdf->escrever($logo);
        $pdf->posicao_dimensao(100, 100, 420, 50);
        $pdf->escrever(config('constants.TITULO'));
        $pdf->posicao_dimensao(200, 120, 320, 50);
        $pdf->set_tipo_letra('regular');
        $pdf->escrever(config('constants.ENDERECO'));
        $pdf->posicao_dimensao(200, 140, 320, 50);
        $pdf->escrever(config('constants.NUIT'));
        $pdf->set_alinhamento('left');

        $pdf->posicao_dimensao(50, 160, 600, 40);
        $nome = $resultados[0]['nome'] . ' ' . $resultados[0]['apelido'];
        $pdf->escrever($nome);
        $pdf->posicao_dimensao(50, 180, 450, 40);
        $pdf->escrever($resultados[0]['resBairro']);
        $pdf->posicao_dimensao(50, 200, 350, 40);
        $pdf->escrever('NUIT: ' . $resultados[0]['nuit']);

        $pdf->set_tipo_letra('bold');
        $pdf->posicao_dimensao(50, 240, 350, 40);
        $pdf->escrever('Recibo Nº:');
        $pdf->set_tipo_letra('regular');
        $pdf->posicao_dimensao(50, 260, 350, 40);
        $faturarecibo = '';
        if ($resultados[0]['pago'] == 0) {
            $faturarecibo = 'FA/' . substr($resultados[0]['ref'], 0, 7) . '/' . $resultados[0]['ano'];
            $titulo = "Envio de Factura " . $faturarecibo;
        } else {

            $faturarecibo = $resultados[0]['recibo'];
            $titulo = "Envio de Recibo " . $faturarecibo;
        }
        $pdf->escrever($faturarecibo);
        $pdf->set_alinhamento('right');
        $pdf->posicao_dimensao(200, 240, 320, 40);
        $pdf->escrever('Data do Pagamento: ' . date_format(date_create($resultados[0]['dataPagamento']), 'Y-m-d h:i:s'));
        $pdf->posicao_dimensao(200, 260, 320, 40);
        $pdf->escrever('Data da Impressão: ' . (date('Y-m-d h:i:s')));

        $pdf->set_alinhamento('left');
        $pdf->set_tipo_letra('bold');
        $pdf->set_cor_fundo('rgb(165, 190, 223)');

        $y = 300;
        $pdf->set_alinhamento('center');
        $pdf->posicao_dimensao(50, $y, 30, 20);
        $pdf->escrever('N/O');
        $pdf->set_alinhamento('left');
        $pdf->posicao_dimensao(80, $y, 450, 20);
        $pdf->escrever('Descrição');
        $pdf->set_alinhamento('center');
        $pdf->posicao_dimensao(310, $y, 85, 20);
        $pdf->escrever('Referência');

        $pdf->posicao_dimensao(395, $y, 35, 20);
        $pdf->escrever('Ano');
        $pdf->set_alinhamento('right');
        $pdf->posicao_dimensao(430, $y, 100, 20);
        $pdf->escrever('Valor');
        $pdf->set_alinhamento('center');
        $pdf->set_tipo_letra('regular');
        $pdf->posicao_dimensao(50, $y + 20, 30, 30);
        $pdf->escrever('01');
        $pdf->set_alinhamento('left');
        $pdf->posicao_dimensao(80, $y + 20, 230, 30);
        $pdf->escrever($resultados[0]['descricao']);
        $pdf->posicao_dimensao(310, $y + 20, 85, 30);
        $pdf->set_alinhamento('center');
        $pdf->escrever($resultados[0]['ref']);
        $pdf->posicao_dimensao(395, $y + 20, 35, 30);
        $pdf->escrever($resultados[0]['ano']);
        $pdf->posicao_dimensao(430, $y + 20, 100, 30);
        $pdf->set_alinhamento('right');

        $pdf->escrever(number_format($resultados[0]['valor'], 2, ',', '.') . ' MZN');

        $pdf->set_cor_fundo('white');
        $metodo = 'Entidade e Refência';
        if (str_contains($resultados[0]['mobile'], 'M-Pesa')) {
            $metodo = 'M-Pesa, Referencia: ' . str_replace('M-Pesa_', '', $resultados[0]['mobile']);
        }
        if (str_contains($resultados[0]['mobile'], 'E-Mola')) {
            $metodo = 'M-Pesa, Referencia: ' . str_replace('E-Mola_', '', $resultados[0]['mobile']);
        }
        if (str_contains($resultados[0]['mobile'], 'POS')) {
            $metodo = 'M-Pesa, Referencia: ' . str_replace('POS_', '', $resultados[0]['mobile']);
        }

        $pdf->set_alinhamento('center');
        if ($resultados[0]['pago'] == 1) {
            $pdf->posicao_dimensao(50, $y + 100, 480, 30);
            $pdf->escrever('Método de Pagamento: ' . $metodo);
        } else {
            $valor = $resultados[0]['valor'];
            $valorLimpo = str_replace('MZN', '', $valor);
            $valorLimpo = str_replace('.', '', $valorLimpo);
            $valorLimpo = str_replace('', '.', $valorLimpo);
            $valor = (int) (float) $valorLimpo;
            $referencia = Crypt::encrypt($resultados[0]['ref']);
            $valor = Crypt::encrypt($resultados[0]['valor']);
            $email = Crypt::encrypt(session('user')['email']);
            $htmlbanco = '<img src="../public/img/banco.png"/>';
            $htmlmpesa = '<img src="../public/img/M-pesa-logo.png"/>';
            $htmlemola = '<img src="../public/img/E-mola-logo.png"/>';
            $link_pagamento = config('constants.URL_BASE_Home') . 'pagamento_mpesa/' . $valor . '/' . $referencia . '/' . $email;
            $qrcode = Tools::qrcode_generete($link_pagamento);
            $pdf->posicao_dimensao(50, $y + 100, 480, 30);
            $email = session('user')['email'];
            $pdf->set_alinhamento('left');
            $pdf->posicao_dimensao(50, $y + 100, 480, 50);
            $pdf->escrever($htmlbanco);

            $pdf->posicao_dimensao(100, $y + 110, 480, 30);
            $pdf->escrever('Entidade: ' . config('constants.ENTIDADE'));
            $pdf->posicao_dimensao(100, $y + 130, 480, 30);
            $pdf->escrever('Ref.: ' . $resultados[0]['ref']);

            $pdf->posicao_dimensao(250, $y + 100, 50, 50);
            $pdf->escrever($htmlmpesa);
            $pdf->posicao_dimensao(300, $y + 100, 50, 50);
            $pdf->escrever($qrcode);
            $pdf->posicao_dimensao(400, $y + 100, 50, 50);
            $pdf->escrever($htmlemola);
            $pdf->posicao_dimensao(450, $y + 100, 50, 50);
            //$pdf->escrever($qrcode);

            $pdf->set_alinhamento('center');

            $pdf->posicao_dimensao(50, $y + 160, 480, 40);
            $pdf->escrever('Valor: ' . $resultados[0]['valor'] . ' MZN');
            $pdf->posicao_dimensao(50, $y + 180, 480, 40);
            $pdf->set_cor('red');
            $pdf->escrever('D. limite: ' . $resultados[0]['datalimite']);
        }


        $pdf->set_letra_tamanho('68px');
        $pdf->set_tipo_letra('bold');
        $pdf->posicao_dimensao(50, $y + 200, 480, 100);
        if ($resultados[0]['pago'] == 1) {
            $pdf->set_cor('green');
            $pago = "PAGO";
        } else {
            $pdf->set_cor('red');
            $pago = "POR PAGAR";
        }
        $pdf->set_tipo_letra('regular');
        $pdf->escrever($pago);
        $pdf->set_letra_tamanho('12px');
        $pdf->set_cor('black');
        $pdf->posicao_dimensao(50, $y + 300, 480, 20);
        $pdf->escrever('Obrigado por usar nossos serviços');

        $pdf->set_letra_tamanho('8px');
        $pdf->posicao_dimensao(50, $y + 470, 480, 10);
        $pdf->escrever('Documento processado por computador - ' . config('constants.ABREVIATURA') . ' - ' . session('user')['email'] . ' - ' . date('Y-m-d h:i:s'));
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
        /* date('YmdHis') */




        $ficheiro = $faturarecibo . '.pdf';
        $ficheiro = str_replace('/', '_', $ficheiro);
        if ($destino == 0) {
            $pdf->guardar_pdf($ficheiro);

            $anexo = config('constants.PDF_PATH') . '/' . $ficheiro;

            $html = "        <h3>O seu pagamento foi aprovado e o numero de é <b>$faturarecibo</b></h3>";
            $html .= "        <p>Obrigado pelo seu pagamento</p>";
            $html .= "        <hr>";
            $html .= "        <p>Detalhes:</p>";
            $html .= "        <p>Descricao: " . $resultados[0]['descricao'] . "</p>";
            $html .= "        <p>Rerência: " . $resultados[0]['ref'] . "</p>";
            $html .= "        <p style='color:rgb(40, 109, 58)'>Valor: " . number_format($resultados[0]['valor'], 2, ',', '.') . " MZN</p>";
            $html .= "        <hr><br>";

            $html .= "        <p><i><small>" . config('constants.ABREVIATURA') . "</small></i></p>";
            $this->mandar_email_arquivo($email, $html, $anexo, "$titulo");
            unlink(config('constants.PDF_PATH') . $ficheiro);
            $pdf->apresentar_pdf($ficheiro);
        } else
            $pdf->apresentar_pdf($ficheiro);
        unlink(config('constants.PDF_PATH') . $ficheiro);

    }
 function mandar_email_arquivo($email, $body, $arquivo, $assunto)
{
    try {
        if (!file_exists($arquivo)) {
            throw new \Exception("Arquivo não encontrado: {$arquivo}");
        }

        $fileBlob = base64_encode(file_get_contents($arquivo));
        $fileName = basename($arquivo);
        $mimeType = function_exists('mime_content_type')
            ? (mime_content_type($arquivo) ?: 'application/octet-stream')
            : 'application/octet-stream';

        $payload = [
            "api_key" => env("SMTP2GO_API_KEY"),
            "to"      => [$email],

            // 🔹 O que aparece no "De:"
            "sender"  => config('constants.ABREVIATURA')
                       . " <" . config('constants.EMAIL_FROM') . ">",

            // ✅ REPLY‑TO (FORMA CERTA)
            "custom_headers" => [
                [
                    "header" => "Reply-To",
                    "value"  => config('constants.CC_EMAIL'),
                ],
            ],

            "subject"   => $assunto,
            "html_body" => $body,
            "text_body" => strip_tags($body),

            "attachments" => [
                [
                    "filename" => $fileName,
                    "fileblob" => $fileBlob,
                    "mimetype" => $mimeType,
                ]
            ],
        ];

        $response = Http::timeout(30)
            ->withHeaders(["Content-Type" => "application/json"])
            ->post("https://api.smtp2go.com/v3/email/send", $payload);

        $json = $response->json();

        if (
            !$response->successful() ||
            ($json["data"]["succeeded"] ?? 0) < 1
        ) {
            session()->put('warning', 'Email inválido!');
            return redirect(route('home'));
        }

        return redirect()->route('home');

    } catch (\Throwable $e) {
        session()->put('error', 'Falha ao tentar enviar o email!');
        return redirect(route('home'));
    }
}
    /* ********************************************************************************** */

    public function consulta($ref, $thirfref)
    {
        $response = $this->mpesaService->query($ref, $thirfref);
        dd($response);
        return $response;
    }

    public function c2bCallback(Request $request)
    {
        Log::info('Resposta do callback C2B: ', $request->all());
        $responseCode = $request->input('output_ResponseCode');
        $transactionId = $request->input('output_TransactionID');
        $conversationId = $request->input('output_ConversationID');
        $thirdPartyReference = $request->input('output_ThirdPartyReference');
        $transactionStatus = $request->input('output_TransactionStatus');

        if ($responseCode == 'INS-0') {
            // Se o código de resposta for INS-0 (solicitação processada com sucesso)
            if ($transactionStatus == 'Completed') {
                // Transação completada com sucesso
                return response()->json([
                    'status' => 'success',
                    'message' => 'Pagamento confirmado com sucesso.',
                    'transaction_id' => $transactionId,
                    'conversation_id' => $conversationId,
                    'third_party_reference' => $thirdPartyReference,
                    'transaction_status' => $transactionStatus,
                ]);
            } else {
                // Se a transação não foi completada com sucesso
                return response()->json([
                    'status' => 'failed',
                    'message' => 'Transação não confirmada. Status: ' . $transactionStatus,
                    'transaction_id' => $transactionId,
                    'transaction_status' => $transactionStatus,
                ]);
            }
        } else {
            // Se o código de resposta não for INS-0, significa que houve erro ao processar a transação
            return response()->json([
                'status' => 'error',
                'message' => 'Erro ao processar a transação. Código de resposta: ' . $responseCode,
                'transaction_id' => $transactionId,
                'response_code' => $responseCode,
            ]);
        }
    }
    public function disciplinaVsCurso()
    {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }

        $title = '';
        $email = '';
        $locale = App::getLocale();
        if (session('user')) {
            $email = session('user')['email'];
            $email = Tools::aesEncriptar($email);
        }
        $responseData = Http::post(config('constants.URL_BASE') . 'discisplina_curso_estudenty', [
            'email' => $email,
        ]);
        if ($responseData->successful()) {
            $data = $responseData->json();
        }

        $disciplinaCusos = $data['data'] ?? null;

        return view('disciplinaVsCurso', compact('title', 'locale', 'disciplinaCusos'));
    }

    public function bolsa()
    {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }
        $title = '';
        $locale = App::getLocale();

        if (empty(session('estudante'))) {
            return redirect()->route('home')->with('error', [
                'title' => 'Acesso Negado!',
                'message' => ' Você não tem permissão para visualizar este perfil de usuário. Por favor, verifique se está logado com a conta correta ou entre em contato com o administrador do sistema para mais informações.
        ',
            ]);
        }

        if (session('user')) {
            $email = session('user')['email'];
            $email = Tools::aesEncriptar($email);
        }

        $curso = '';
        if (session('curso')) {
            $curso = session('curso');
        } else {
            if (session('estudante')[0]['curso']) {
                $curso = session('estudante')[0]['curso'];
                session(['curso' => $curso]);
            }
        }

        $responseData = Http::post(config('constants.URL_BASE') . 'mybolsa', [
            'email' => $email,
            'curso' => $curso,
        ]);

        if ($responseData->successful()) {
            $data = $responseData->json();
        }

        $bolsas = $data['data']['itens'] ?? null;
        $financas = $data['data']['financas'][0] ?? null;

        return view('bolsa', compact('title', 'locale', 'bolsas', 'financas'));
    }


    public function financas(Request $request)
    {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }


        $saldos = [];
        $lista_pagamentos = [];
        $email = '';
        // $year = $request->input('year');
        // $anoAcademico = '';

        if (empty(session('estudante'))) {
            return redirect()->route('home')->with('error', [
                'title' => 'Acesso Negado!',
                'message' => 'Você não tem permissão para visualizar este perfil de usuário. ' .
                    'Por favor, verifique se está logado com a conta correta ou entre em contato com o administrador do sistema para mais informações.',
            ]);
        }

        if (session()->has('user')) {
            $email = session('user')['email'];
            $email = Tools::aesEncriptar($email);
        }

        // if (empty($year)) {
        //     $year = now()->format('Y');
        // }

        // $anoAcademico = session('ano_academico', $year);
        // if (!session()->has('ano_academico')) {
        //     session(['ano_academico' => $anoAcademico]);
        // }


        
        $response = Http::post(config('constants.URL_BASE') . 'post_financa', [
            'email' => $email,
            // 'ano' => $anoAcademico
        ]);
        
        if ($response->successful()) {
            $data = $response->json();
            $saldos = $data['data']['saldos'][0];
            $lista_pagamentos = $data['data']['lista_pagamentos'];
        } else {
            dd($response->json());
        }

        $title = '';
        $locale = App::getLocale();

        $alertas = !$request->session()->has('alertas_exibidos');
        if ($alertas) {
            $request->session()->put('alertas_exibidos', true);
        }

        return view('financa', compact('title', 'locale', 'saldos', 'lista_pagamentos', 'alertas'));
    }


    public function pedidos()
    {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }

        $title = '';
        $locale = App::getLocale();


        if (empty(session('estudante'))) {
            return redirect()->route('home')->with('error', [
                'title' => 'Acesso Negado!',
                'message' => ' Você não tem permissão para visualizar este perfil de usuário. Por favor, verifique se está logado com a conta correta ou entre em contato com o administrador do sistema para mais informações.
        ',
            ]);
        }

        if (session('user')) {
            $email = session('user')['email'];
            $email = Tools::aesEncriptar($email);
        }

        $curso =  session('estudante')[0]['curso'] ?? null;
        $responseData = Http::post(config('constants.URL_BASE') . 'pedidos', [
            'curso' => $curso,
            'nivel' => session('estudante')[0]['grau']

        ]);

        if ($responseData->successful()) {
            $pedidos = $responseData->json();
        } else {
            $pedidos = [];
        }

        return view('pedido', compact('title', 'locale', 'pedidos'));
    }
  public function pedido_submit(Request $request)
{

    if (!Tools::checksession()) {
        return redirect()->route('login');
    }
    $request->validate(
        [
            'descricao' => 'required',
        ],
        [
            'descricao.required' => 'Este campo é de preechimento obrigatório!',
        ]
    );

    if (empty(session('estudante'))) {
        return redirect()->route('home')->with('error', [
            'title' => 'Acesso Negado!',
            'message' => ' Você não tem permissão para visualizar este perfil de usuário. Por favor, verifique se está logado com a conta correta ou entre em contato com o administrador do sistema para mais informações.',
        ]);
    }

    if (session('user')) {
        $email = session('user')['email'];
        $email = Tools::aesEncriptar($email);
    }
    $curso = session('estudante')[0]['curso'] ?? null;
    $frequencia =  $request->frequencia;

    // Adiciona o nome da disciplina à descrição, se houver dis_id
    $descricao = $request->descricao;
    if ($request->has('dis_id') && $request->dis_id !== null) {
        $pedidos = session('pedidos');
        if (is_array($pedidos) && isset($pedidos['disciplinas'])) {
            $disciplinaObj = collect($pedidos['disciplinas'])->firstWhere('dis_id', $request->dis_id);
            if ($disciplinaObj && isset($disciplinaObj['disciplina'])) {
                $descricao .= ' - ' . $disciplinaObj['disciplina'];
            }
        }
    }

    $data = [
        'curso' => $curso,
        'email' => $email,
        'descricao' => $descricao,
    ];

    if ($request->has('dis_id') && $request->dis_id !== null) {
        $data['dis_id'] = $request->dis_id;
    }
    if ($request->has('frequencia') && $request->frequencia !== null) {
        $data['frequencia'] = $request->frequencia;
    }
    $responseData = Http::post(config('constants.URL_BASE') . 'pedido_submit', $data);

    if ($responseData->successful()) {
        $data = $responseData->json();
        return redirect()->back()->with('success', [
            'title' => 'Requerimento submetido com sucesso!',
            'message' => 'Seu pedido de ' . $descricao . ' foi realizado com sucesso. <br>O seu pedido está sendo analisado, por favor mantenha-se informado, após a aprovação efetue o pagamento da taxa referida.',
        ]);
    } else {
        return redirect()->back()->with('error', [
            'title' => 'Erro ao Submeter o Requerimento!',
            'message' => 'Ocorreu um erro ao tentar realizar o pedido de ' . $descricao . ' . Por favor, tente novamente ou entre em contato com o suporte.',
        ]);
    }

    return redirect()->back();
}
    public function respostas()
    {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }

        $title = '';
        $locale = App::getLocale();

        if (empty(session('estudante'))) {
            return redirect()->route('home')->with('error', [
                'title' => 'Acesso Negado!',
                'message' => ' Você não tem permissão para visualizar este perfil de usuário. Por favor, verifique se está logado com a conta correta ou entre em contato com o administrador do sistema para mais informações.
        ',
            ]);
        }
        if (session('user')) {
            $email = session('user')['email'];
            $email = Tools::aesEncriptar($email);
        }

        $response = Http::post(
            config('constants.URL_BASE') . 'respostas',
            [
                'email' => $email,
            ]
        );
        if ($response->successful()) {
            $data = $response->json();
        }
        $respostas = $data['data'] ?? null;

        return view('resposta', compact('title', 'locale', 'respostas'));
    }
    public function turma()
    {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }
        if (empty(session('estudante'))) {
            return redirect()->route('home')->with('error', [
                'title' => 'Acesso Negado!',
                'message' => ' Você não tem permissão para visualizar este perfil de usuário. Por favor, verifique se está logado com a conta correta ou entre em contato com o administrador do sistema para mais informações.
            ',
            ]);
        }
        $frequencia = '';
        $anoFrequencia = '';
        $curso = '';
        if (session('aano') && session('ano_frequencia') && session('curso')) {
            $frequencia = session('aano');
            $anoFrequencia = session('ano_frequencia');
            $curso = session('curso');
        } else {
            if (session('estudante')[0]['frequencia']) {
                $frequencia = session('estudante')[0]['frequencia'] ?? null;
                $anoFrequencia = session('estudante')[0]['AnoFrequencia'] ?? null;
                $curso = session('estudante')[0]['curso'] ?? null;
                session(['aano' => $frequencia]);
                session(['ano_frequencia' => $anoFrequencia]);
                session(['curso' => $curso]);
            }
        }

        $title = '';
        $locale = App::getLocale();
        $response = Http::post(config('constants.URL_BASE') . 'get_my_class', [
            'curso' => $curso,
            'ano' => $anoFrequencia,
            'frequencia' => $frequencia

        ]);

        if ($response->successful()) {
            $responseData = $response->json();
        }

        $classes = $responseData['data'] ?? null;

        return view('turma', compact('title', 'locale', 'classes'));
    }

    public function enviar_msg($data)
    {
        if (!Tools::checksession()) {
            return redirect(route('login'));
        }

        $emailCc = session('user')['email'];
        $emailReplyto = config('constants.CC_EMAIL');
        $data = Tools::aesDesencriptar($data);
        $data = [
            'data' => $data,
            'emailCc' => $emailCc,
            'emailReplyto' => $emailReplyto
        ];

        return view('enviarEmail', compact('data'));
    }
    public function enviar_grupo(Request $request)
    {
        if (!Tools::checksession()) {
            return redirect(route('login'));
        }

        $emailCc = session('user')['email'];
        $emailReplyto = config('constants.CC_EMAIL');

        if ($request->emails == null) {
            return redirect()->back()->with('error', [
                'title' => 'Nenhum email selecionado',
                'message' => 'Por favor, selecione pelo menos um email.'
            ]);
        }
        $data = [
            'data' => $request->emails,
            'emailCc' => $emailCc,
            'emailReplyto' => $emailReplyto
        ];

        return view('enviarGrupoEmail', compact('data'));
    }

 public function enviar_msg_submit(Request $request)
{
    $request->validate(
        [
            'emailSubject' => 'required',
            'emailBody'    => 'required',
        ],
        [
            'emailSubject.required' => 'Por favor, insira o assunto.',
            'emailBody.required'    => 'Por favor, insira a mensagem.',
        ]
    );

    try {
        // Sender: "Nome <email@dominio>"
        $sender = config('constants.ABREVIATURA') . " <" . config('constants.EMAIL_FROM') . ">";

        // Reply-To: se vier do form usa, senão usa CC_EMAIL
        $replyToEmail = empty($request->emailReplyto)
            ? config('constants.CC_EMAIL')
            : $request->emailReplyto;

        // Anexos (se existirem)
        $attachments = [];
        if ($request->hasFile('emailAttachments')) {
            foreach ($request->file('emailAttachments') as $file) {
                if (!$file || !$file->isValid()) continue;

                $attachments[] = [
                    "filename" => $file->getClientOriginalName(),
                    "fileblob" => base64_encode(file_get_contents($file->getRealPath())),
                    "mimetype" => $file->getMimeType() ?: "application/octet-stream",
                ];
            }
        }

        // Destinatários
        $recipients = session()->has('email_grupo')
            ? array_values(session('email_grupo'))
            : [$request->emailRecipient];

        $enviados = 0;

        foreach ($recipients as $to) {
            $payload = [
                "api_key"   => env("SMTP2GO_API_KEY"),
                "to"        => [$to],
                "sender"    => $sender,

                // ✅ Reply-To correto (SMTP2GO API) via header
                "custom_headers" => [
                    [
                        "header" => "Reply-To",
                        "value"  => $replyToEmail,
                    ],
                ],

                "subject"   => $request->emailSubject,
                "html_body" => $request->emailBody,
                "text_body" => strip_tags($request->emailBody),
            ];

            if (!empty($attachments)) {
                $payload["attachments"] = $attachments;
            }

            $response = Http::timeout(30)
                ->withHeaders(["Content-Type" => "application/json"])
                ->post("https://api.smtp2go.com/v3/email/send", $payload);

            $json = $response->json();

            if ($response->successful() && (($json["data"]["succeeded"] ?? 0) >= 1)) {
                $enviados++;
            }
        }

        if ($enviados > 0) {
            $msg = session()->has('email_grupo')
                ? ('Seu e-mail foi enviado com sucesso! Destinatário(s): ' . $enviados)
                : 'Seu e-mail foi enviado com sucesso!';

            return redirect()->route('turma')->with('success', [
                'title'   => 'E-mail Enviado',
                'message' => $msg,
            ]);
        }

        return redirect()->route('turma')->with('error', [
            'title'   => 'Erro ao Enviar E-mail',
            'message' => 'Ocorreu um erro ao tentar enviar o e-mail. Por favor, tente novamente.',
        ]);

    } catch (\Throwable $e) {
        return redirect()->route('turma')->with('error', [
            'title'   => 'Erro ao Enviar E-mail',
            'message' => 'Ocorreu um erro ao tentar enviar o e-mail. Por favor, tente novamente.',
        ]);
    }
}

    //public function nota_frequencia()
    //{
    //    if (!Tools::checksession()) {
    //        return redirect()->route('login');
    //    }
//
    //    $title = '';
    //    $locale = App::getLocale();
//
    //    if (empty(session('estudante'))) {
    //        return redirect()->route('home')->with('error', [
    //            'title' => 'Acesso Negado!',
    //            'message' => ' Você não tem permissão para visualizar este perfil de usuário. Por favor, verifique se está logado com a conta correta ou //entre em contato com o administrador do sistema para mais informações.
    //        ',
    //        ]);
    //    }
//
    //    if (session('user')) {
    //        $email = session('user')['email'];
    //        $email = Tools::aesEncriptar($email);
    //    }
//
    //    $curso =  session('estudante')[0]['curso'] ?? null;
    //    $grau =  session('estudante')[0]['grau'] ?? null;
//
    //    $responseData = Http::post(config('constants.URL_BASE') . 'frequencia', [
    //        'email' => $email,
    //        'curso' => $curso,
    //        'grau' => $grau,
    //    ]);
//
    //    if ($responseData->successful()) {
    //        $data = $responseData->json();
    //    } else {
    //        return redirect()->back()->with('error', [
    //            'title' => 'Erro desconhecido!',
    //            'message' => 'Por favor, entre em contato com a equipe do suporte.
    //        ',
//
    //        ]);
    //    }
//
    //    return view('notaFrequencia', compact('title', 'locale', 'data'));
    //}
    
    
      public function nota_frequencia()
    {
        return $this->abrirNotaFrequenciaUnificada();
    }
    public function internal_error_server_e()
    {
        return view('erroServidor');
    }

    //public function nota_exame()
    //{
    //    if (!Tools::checksession()) {
    //        return redirect()->route('login');
    //    }
//
    //    $title = '';
    //    $locale = App::getLocale();
//
    //    if (empty(session('estudante'))) {
    //        return redirect()->route('home')->with('error', [
    //            'title' => 'Acesso Negado!',
    //            'message' => ' Você não tem permissão para visualizar este perfil de usuário. Por favor, verifique se está logado com a conta correta ou //entre em contato com o administrador do sistema para mais informações.
    //    ',
    //        ]);
    //    }
//
    //    if (session('user')) {
    //        $email = session('user')['email'];
    //        $email = Tools::aesEncriptar($email);
    //    }
//
    //    $curso =  session('estudante')[0]['curso'] ?? null;
    //    $grau =  session('estudante')[0]['grau'] ?? null;
//
    //    $responseData = Http::post(config('constants.URL_BASE') . 'frequencia', [
    //        'email' => $email,
    //        'curso' => $curso,
    //        'grau' => $grau,
//
    //    ]);
//
    //    if ($responseData->successful()) {
    //        $data = $responseData->json();
    //    } else {
    //        $errorDetails = $responseData->json();
    //        return redirect()->route('internal_error_server_e')->with('internalErrorServer', [
    //            'status' => $responseData->getStatusCode(),
    //            'title' => $responseData->getReasonPhrase(),
    //            'message' => $errorDetails['message'] ?? 'Já estamos trabalhando para resolver o problema.',
    //        ]);
    //    }
    //    return view('notaExame', compact('title', 'locale', 'data'));
    //}
    
     public function nota_exame()
    {
        return $this->abrirNotaExameUnificada();
    }

    public function atualiza_frequencia(Request $request)
    {
        if ($request->has('aano')) {
            session()->put('aano', $request->aano);
        }
    }

    public function atualizar_dados_pessoais()
    {
        $title = '';
        $locale = App::getLocale();

        if (!Tools::checksession()) {
            return redirect()->route('login');
        }

        $labels = [
            'pai' => 'Nome do Pai',
            'mae' => 'Nome da Mãe',
            'identificacao' => 'Documento de Identificação',
            'numIdentificacao' => 'Número do Documento',
            'localEmissao' => 'Local de Emissão',
            'dataEmissao' => 'Data de Emissão',
            'resProv' => 'Província Actual',
            'resDist' => 'Distrito Actual',
            'resBairro' => 'Bairro Actual',
            'grauPeremerge' => 'Grau de Parentesco',
            'conPrinc' => 'Contacto Principal',
            'conAlter' => 'Contacto Alternativo',
            'resAvenida' => 'Avenida',
            'NomePeemerge' => 'Nome do Contacto de Emergência',
        ];

        if (session('atualizar_campos')) {
            $estudante = session('estudante')[0] ?? [];
            $camposEmFalta = [];

            foreach ($labels as $campo => $label) {
                // Se o campo estiver ausente, nulo ou vazio
                if (!array_key_exists($campo, $estudante) || is_null($estudante[$campo]) || trim((string)$estudante[$campo]) === '') {
                    $camposEmFalta[$campo] = $label;
                }
            }

            session()->flash('campos_em_falta', [
                'title' => 'Atualize seus dados pessoais',
                'message' => 'Por favor, preencha os seguintes campos obrigatórios para continuar:',
                'fields' => $camposEmFalta,
            ]);
        }

        $data = Http::get(config('constants.URL_BASE') . 'master_geograph');

        if ($data->successful()) {
            $data = $data->json();
        } else {
            $errorDetails = $data->json();
            return redirect()->route('internal_error_server_e')->with('internalErrorServer', [
                'status' => $data->getStatusCode(),
                'title' => $data->getReasonPhrase(),
                'message' => $errorDetails['message'] ?? 'Já estamos trabalhando para resolver o problema.',
            ]);
        }



        return view('atualizarDadosPessoais', compact('locale', 'title', 'data'));
        //return view('atualizarDadosPessoais', compact('locale', 'title'));
    }
    
    /*public function combos(Request $request)
    {
        $title = '';
        $locale = App::getLocale();
        $html = '';
        if ($request->has('course_pdf'))
            session()->put('pagamentostamp', $request['course_pdf']);

        if ($request->has('email_pdf')) {

            session()->put('email', $request['email_pdf']);

            $data = Http::post(config('constants.URL_BASE') . 'master_geograph_post', [
                'email_pdf' => $request['email_pdf']
            ]);
            if ($data->successful()) {
                $data = $data->json();
                $html = "<option value=''>Selecione o curso</option>";

                foreach ($data['data']['cursos'] as $re) {
                    $html .= '<option value=' . $re['inscricaostamp'] . '>' . $re['curso'] . '</option>';
                }
                
                
            } else {
                $html = '<option>Não encontrados registros!</option>';
            }
        }
        if ($request->has('select_province_current_level')) {

            $data = Http::post(config('constants.URL_BASE') . 'master_geograph_post', [
                'select_province_current_level' => $request['select_province_current_level']
            ]);
            if ($data->successful()) {
                $data = $data->json();
                $html = "<option value=''>Selecione a instituição</option>";

                foreach ($data['data']['cursos'] as $re) {
                    $html .= '<option value=' . $re['instituicaoStamp'] . '>' . $re['descricao'] . '</option>';
                }
            } else {
                $html = '<option>Não encontrados registros!</option>';
            }
        }
         if ($request->has('desired_course')) {

            $data = Http::post(config('constants.URL_BASE') . 'master_geograph_post', [
                'desired_course' => $request['desired_course'],
                'edicao' => session('edicao'),
                'ano' => session('ano'),
                 'curtaduracao' => session('curtaduracao', 0),
            ]);
            if ($data->successful()) {
                $data = $data->json();
                $cursos = $data['data']['cursos'] ?? [];
                $html = "<option value=''>Selecione o período</option>";

                if (!empty($cursos)) {
                    foreach ($cursos as $re) {
                        $html .= '<option value=' . $re['EdiCursoStamp'] . '>' . $re['Periodo'] . '</option>';
                    }
                } else {
                    $html = '<option>Não encontrados registros!</option>';
                }
            } else {
                $html = '<option>Não encontrados registros!</option>';
            }
        }
        if ($request->has('id_list')) {

            $data = Http::post(config('constants.URL_BASE') . 'master_geograph_post', [
                'desired_course' => $request['id_list'],
                'edicao' => session('edicao'),
                'ano' => session('ano'),
                 'curtaduracao' => session('curtaduracao', 0),
            ]);
            $html = '<span class="font-semibold">Clique para carregar</span> ou arraste e solte
                                <ol>
                                    <li><b>1. Documento de Identificação;</b></li>
                                    <li><b>2. Certificado do nível declarado;</b></li>
                                </ol>
                        </p>';
            if ($data->successful()) {
                $data = $data->json();
                if ($data['data']['cursos'][0]['Nivel'] == 'Mestrado') {
                    $html = '<span class="font-semibold">Clique para carregar</span> ou arraste e solte
                                <ol>
                                    <li><b>1. Documento de Identificação;</b></li>
                                    <li><b>2. Certificado do nível declarado;</b></li>
                                    <li><b>3. Curriculum Vitae</b></li>
                                </ol>
                        </p>';
                }
                if ($data['data']['cursos'][0]['Curso'] == 'MESTRADO EM DEFESA E SEGURANÇA') {
                    $html = '<span class="font-semibold">Clique para carregar</span> ou arraste e solte
                                <ol>
                                    <li><b>1. Documento de Identificação;</b></li>
                                    <li><b>2. Certificado do nível declarado;</b></li>
                                    <li><b>3. Curriculum Vitae</b></li>
                                    <li><b>4. Declaração Militar</b></li>
                                </ol>
                        </p>';
                }
            }
        }
        if ($request->has('intentedLevel')) {

            $data = Http::post(config('constants.URL_BASE') . 'master_geograph_post', [
                'intentedLevel' => $request['intentedLevel'],
                'ano' => session('ano'),
                'edicao' => session('edicao'),
                'curtaduracao' => session('curtaduracao', 0),
            ]);
            if ($data->successful()) {
                $data = $data->json();
               session()->put('teste', $data);
               $cursos = $data['data']['cursos'] ?? [];
               $html = "<option value=''>Selecione o curso pretendido</option>";
               if (!empty($cursos)) {
                   foreach ($cursos as $re) {
                       $html .= '<option value="' . $re['EdiCursoStamp'] . '">' . $re['Curso'] . '</option>';
                   }
               } else {
                   $html = '<option>Não encontrados registros!</option>';
               }

            } else {
                $html = '<option>Não encontrados registros!</option>';
            }
        }
        if ($request->has('levelAcademic')) {

            $data = Http::post(config('constants.URL_BASE') . 'master_geograph_post', [
                'levelAcademic' => $request['levelAcademic'],
                'ano' => session('ano'),
                'edicao' => session('edicao'),
                'curtaduracao' => session('curtaduracao'),
            ]);
            session()->put('teste', [
                'levelAcademic' => $request['levelAcademic'],
                'ano' => session('ano'),
                'edicao' => session('edicao'),
                'curtaduracao' => session('curtaduracao'),
            ]);
            if ($data->successful()) {
                $data = $data->json();
                $niveis = $data['data']['edicaoprecadastro'] ?? [];
                $html = "<option value=''>Selecione o nível pretendido</option>";

                if (!empty($niveis)) {
                    foreach ($niveis as $re) {
                        $html .= '<option value=' . $re['BuscaStamp'] . '>' . $re['Nivel'] . '</option>';
                    }
                } else {
                    $html = '<option>Não encontrados registros!</option>';
                }
            } else {
                $html = '<option>Não encontrados registros!</option>';
            }
        }
        if ($request->has('paisstamp')) {

            $data = Http::post(config('constants.URL_BASE') . 'master_geograph_post', [
                'paisstamp' => $request->paisstamp
            ]);

            if ($data->successful()) {
                $data = $data->json();
                $html = '<option value=' . '>Selecione a provincia</option>';

                foreach ($data['data']['provinces'] as $re) {
                    $html .= '<option value="' . $re['provinciastamp'] . '">' . $re['provincia'] . '</option>';
                    //session()->put('html1',$html);
                }
            } else {
                $html = '<option>Não encontrados registros!</option>';
            }
        }
        if ($request->has('provinciastamp')) {

            $data = Http::post(config('constants.URL_BASE') . 'master_geograph_post', [
                'provinciastamp' => $request->provinciastamp
            ]);

            if ($data->successful()) {
                $data = $data->json();
                $html = '<option value=' . '>Selecione o distrito</option>';

                foreach ($data['data']['districts'] as $re) {
                    $html .= '<option value="' . $re['distritostamp'] . '">' . $re['distrito'] . '</option>';
                    //session()->put('html1',$html);
                }
            } else {
                $html = '<option>Não encontrados registros!</option>';
            }
        }
        if ($request->has('distritostamp')) {

            $data = Http::post(config('constants.URL_BASE') . 'master_geograph_post', [
                'distritostamp' => $request->distritostamp
            ]);

            if ($data->successful()) {
                $data = $data->json();
                $html = '<option value=' . '>Selecione o posto adminstrativo</option>';

                foreach ($data['data']['padmins'] as $re) {
                    $html .= '<option value="' . $re['postadmstamp'] . '">' . $re['padmin'] . '</option>';
                    //session()->put('html1',$html);
                }
            } else {
                $html = '<option>Não encontrados registros!</option>';
            }
        }
        if ($request->has('postadmstamp')) {

            $data = Http::post(config('constants.URL_BASE') . 'master_geograph_post', [
                'postadmstamp' => $request->postadmstamp
            ]);

            if ($data->successful()) {
                $data = $data->json();
                $html = '<option value=' . '>Selecione a localidade</option>';

                foreach ($data['data']['localidades'] as $re) {
                    $html .= '<option value="' . $re['localidadestamp'] . '">' . $re['localidade'] . '</option>';
                    //session()->put('html1',$html);
                }
            } else {
                $html = '<option>Não encontrados registros!</option>';
            }
        }

        return $html;
    }*/
    private function gerarOptionsDistintos(array $dados, string $campoValor,string $campoTexto, string $textoInicial): string {
    $html = "<option value=''>" . e($textoInicial) . "</option>";
    $valoresVistos = [];

    foreach ($dados as $item) {
        $valor = trim((string) ($item[$campoValor] ?? ''));
        $texto = trim((string) ($item[$campoTexto] ?? ''));

        if ($texto === '') {
            continue;
        }

        /*
         * Equivalente a:
         *
         * SELECT DISTINCT campoTexto
         *
         * strtolower permite considerar:
         * "Licenciatura" e "LICENCIATURA"
         * como o mesmo valor.
         */
        $chave = mb_strtolower($texto, 'UTF-8');

        if (isset($valoresVistos[$chave])) {
            continue;
        }

        $valoresVistos[$chave] = true;

        $html .= '<option value="' . e($valor) . '">'
            . e($texto)
            . '</option>';
    }

    return $html;
}
public function combos(Request $request)
{
    $title = '';
    $locale = App::getLocale();
    $html = '';

    if ($request->has('course_pdf')) {
        session()->put('pagamentostamp', $request->input('course_pdf'));
    }

    /*
     * CURSOS DO ESTUDANTE
     */
    if ($request->has('email_pdf')) {

        session()->put('email', $request->input('email_pdf'));

        $response = Http::post(
            config('constants.URL_BASE') . 'master_geograph_post',
            [
                'email_pdf' => $request->input('email_pdf')
            ]
        );

        if ($response->successful()) {

            $data = $response->json();
            $cursos = $data['data']['cursos'] ?? [];

            if (!empty($cursos)) {
                /*
                 * DISTINCT pelo campo curso.
                 *
                 * Quando existem vários registos com o mesmo curso,
                 * mantém o inscricaostamp do primeiro encontrado.
                 */
                $html = $this->gerarOptionsDistintos(
                    $cursos,
                    'inscricaostamp',
                    'curso',
                    'Selecione o curso'
                );
            } else {
                $html = "<option value=''>Não encontrados registos!</option>";
            }

        } else {
            $html = "<option value=''>Não encontrados registos!</option>";
        }
    }

    /*
     * INSTITUIÇÕES POR PROVÍNCIA
     */
    if ($request->has('select_province_current_level')) {

        $response = Http::post(
            config('constants.URL_BASE') . 'master_geograph_post',
            [
                'select_province_current_level' =>
                    $request->input('select_province_current_level')
            ]
        );

        if ($response->successful()) {

            $data = $response->json();
            $instituicoes = $data['data']['cursos'] ?? [];

            if (!empty($instituicoes)) {
                $html = $this->gerarOptionsDistintos(
                    $instituicoes,
                    'instituicaoStamp',
                    'descricao',
                    'Selecione a instituição'
                );
            } else {
                $html = "<option value=''>Não encontrados registos!</option>";
            }

        } else {
            $html = "<option value=''>Não encontrados registos!</option>";
        }
    }

    /*
     * PERÍODOS DO CURSO
     */
    if ($request->has('desired_course')) {

        $response = Http::post(
            config('constants.URL_BASE') . 'master_geograph_post',
            [
                'desired_course' => $request->input('desired_course'),
                'edicao' => session('edicao'),
                'ano' => session('ano'),
                'curtaduracao' => session('curtaduracao', 0),
            ]
        );

        if ($response->successful()) {

            $data = $response->json();
            $cursos = $data['data']['cursos'] ?? [];

            if (!empty($cursos)) {
                /*
                 * DISTINCT pelo campo Periodo.
                 */
                $html = $this->gerarOptionsDistintos(
                    $cursos,
                    'EdiCursoStamp',
                    'Periodo',
                    'Selecione o período'
                );
            } else {
                $html = "<option value=''>Não encontrados registos!</option>";
            }

        } else {
            $html = "<option value=''>Não encontrados registos!</option>";
        }
    }

    /*
     * DOCUMENTOS EXIGIDOS
     */
    if ($request->has('id_list')) {

        $response = Http::post(
            config('constants.URL_BASE') . 'master_geograph_post',
            [
                'desired_course' => $request->input('id_list'),
                'edicao' => session('edicao'),
                'ano' => session('ano'),
                'curtaduracao' => session('curtaduracao', 0),
            ]
        );

        $html = '
            <span class="font-semibold">
                Clique para carregar
            </span>
            ou arraste e solte

            <ol>
                <li><b>1. Documento de Identificação;</b></li>
                <li><b>2. Certificado do nível declarado;</b></li>
            </ol>
        ';

        if ($response->successful()) {

            $data = $response->json();
            $cursos = $data['data']['cursos'] ?? [];

            if (!empty($cursos)) {

                $primeiroCurso = $cursos[0];

                $nivel = trim((string) ($primeiroCurso['Nivel'] ?? ''));
                $curso = trim((string) ($primeiroCurso['Curso'] ?? ''));

                if (mb_strtolower($nivel, 'UTF-8') === 'mestrado') {
                    $html = '
                        <span class="font-semibold">
                            Clique para carregar
                        </span>
                        ou arraste e solte

                        <ol>
                            <li><b>1. Documento de Identificação;</b></li>
                            <li><b>2. Certificado do nível declarado;</b></li>
                            <li><b>3. Curriculum Vitae;</b></li>
                        </ol>
                    ';
                }

                if (
                    mb_strtoupper($curso, 'UTF-8')
                    === 'MESTRADO EM DEFESA E SEGURANÇA'
                ) {
                    $html = '
                        <span class="font-semibold">
                            Clique para carregar
                        </span>
                        ou arraste e solte

                        <ol>
                            <li><b>1. Documento de Identificação;</b></li>
                            <li><b>2. Certificado do nível declarado;</b></li>
                            <li><b>3. Curriculum Vitae;</b></li>
                            <li><b>4. Declaração Militar;</b></li>
                        </ol>
                    ';
                }
            }
        }
    }

    /*
     * CURSOS PRETENDIDOS POR NÍVEL
     */
    if ($request->has('intentedLevel')) {

        $response = Http::post(
            config('constants.URL_BASE') . 'master_geograph_post',
            [
                'intentedLevel' => $request->input('intentedLevel'),
                'ano' => session('ano'),
                'edicao' => session('edicao'),
                'curtaduracao' => session('curtaduracao', 0),
            ]
        );

        if ($response->successful()) {

            $data = $response->json();

            session()->put('teste', $data);

            $cursos = $data['data']['cursos'] ?? [];

            if (!empty($cursos)) {
                /*
                 * DISTINCT pelo campo Curso.
                 */
                $html = $this->gerarOptionsDistintos(
                    $cursos,
                    'EdiCursoStamp',
                    'Curso',
                    'Selecione o curso pretendido'
                );
            } else {
                $html = "<option value=''>Não encontrados registos!</option>";
            }

        } else {
            $html = "<option value=''>Não encontrados registos!</option>";
        }
    }

    /*
     * NÍVEIS ACADÉMICOS
     */
    if ($request->has('levelAcademic')) {

        $response = Http::post(
            config('constants.URL_BASE') . 'master_geograph_post',
            [
                'levelAcademic' => $request->input('levelAcademic'),
                'ano' => session('ano'),
                'edicao' => session('edicao'),
                'curtaduracao' => session('curtaduracao', 0),
            ]
        );

        session()->put('teste', [
            'levelAcademic' => $request->input('levelAcademic'),
            'ano' => session('ano'),
            'edicao' => session('edicao'),
            'curtaduracao' => session('curtaduracao', 0),
        ]);

        if ($response->successful()) {

            $data = $response->json();
            $niveis = $data['data']['edicaoprecadastro'] ?? [];

            if (!empty($niveis)) {
                /*
                 * DISTINCT pelo campo Nivel.
                 */
                $html = $this->gerarOptionsDistintos(
                    $niveis,
                    'BuscaStamp',
                    'Nivel',
                    'Selecione o nível pretendido'
                );
            } else {
                $html = "<option value=''>Não encontrados registos!</option>";
            }

        } else {
            $html = "<option value=''>Não encontrados registos!</option>";
        }
    }

    /*
     * PROVÍNCIAS POR PAÍS
     */
    if ($request->has('paisstamp')) {

        $response = Http::post(
            config('constants.URL_BASE') . 'master_geograph_post',
            [
                'paisstamp' => $request->input('paisstamp')
            ]
        );

        if ($response->successful()) {

            $data = $response->json();
            $provincias = $data['data']['provinces'] ?? [];

            if (!empty($provincias)) {
                $html = $this->gerarOptionsDistintos(
                    $provincias,
                    'provinciastamp',
                    'provincia',
                    'Selecione a província'
                );
            } else {
                $html = "<option value=''>Não encontrados registos!</option>";
            }

        } else {
            $html = "<option value=''>Não encontrados registos!</option>";
        }
    }

    /*
     * DISTRITOS POR PROVÍNCIA
     */
    if ($request->has('provinciastamp')) {

        $response = Http::post(
            config('constants.URL_BASE') . 'master_geograph_post',
            [
                'provinciastamp' => $request->input('provinciastamp')
            ]
        );

        if ($response->successful()) {

            $data = $response->json();
            $distritos = $data['data']['districts'] ?? [];

            if (!empty($distritos)) {
                $html = $this->gerarOptionsDistintos(
                    $distritos,
                    'distritostamp',
                    'distrito',
                    'Selecione o distrito'
                );
            } else {
                $html = "<option value=''>Não encontrados registos!</option>";
            }

        } else {
            $html = "<option value=''>Não encontrados registos!</option>";
        }
    }

    /*
     * POSTOS ADMINISTRATIVOS POR DISTRITO
     */
    if ($request->has('distritostamp')) {

        $response = Http::post(
            config('constants.URL_BASE') . 'master_geograph_post',
            [
                'distritostamp' => $request->input('distritostamp')
            ]
        );

        if ($response->successful()) {

            $data = $response->json();
            $postos = $data['data']['padmins'] ?? [];

            if (!empty($postos)) {
                $html = $this->gerarOptionsDistintos(
                    $postos,
                    'postadmstamp',
                    'padmin',
                    'Selecione o posto administrativo'
                );
            } else {
                $html = "<option value=''>Não encontrados registos!</option>";
            }

        } else {
            $html = "<option value=''>Não encontrados registos!</option>";
        }
    }

    /*
     * LOCALIDADES POR POSTO ADMINISTRATIVO
     */
    if ($request->has('postadmstamp')) {

        $response = Http::post(
            config('constants.URL_BASE') . 'master_geograph_post',
            [
                'postadmstamp' => $request->input('postadmstamp')
            ]
        );

        if ($response->successful()) {

            $data = $response->json();
            $localidades = $data['data']['localidades'] ?? [];

            if (!empty($localidades)) {
                $html = $this->gerarOptionsDistintos(
                    $localidades,
                    'localidadestamp',
                    'localidade',
                    'Selecione a localidade'
                );
            } else {
                $html = "<option value=''>Não encontrados registos!</option>";
            }

        } else {
            $html = "<option value=''>Não encontrados registos!</option>";
        }
    }

    return $html;
}
    public function atualizar_dados_pessoais_submit(Request $request)
    {
        $title = '';
        $locale = App::getLocale();
        if (!session('user')) {
            return redirect()->route('login');
        }
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }
        $data = $request->post();
        //dd($data);
        $responseData = Http::get(config('constants.URL_BASE') . 'master_geograph');
        if ($responseData->successful()) {
            $dataa = $responseData->json();
            
        } else {
            $errorDetails = $responseData->json();
            return redirect()->route('internal_error_server_e')->with('internalErrorServer', [
                'status' => $responseData->getStatusCode(),
                'title' => $responseData->getReasonPhrase(),
                'message' => $errorDetails['message'] ?? 'Já estamos trabalhando para resolver o problema.',
            ]);
        }

        foreach ($data as $key => $value) {
            if (!empty($value) && $key != "_token" && $key != 'tabela-frequencia_length') {

                if (str_contains($value, "--")) {
                    $data[$key] = str_replace("--", "", $value);
                }
                if (str_contains($key, 'provincia_nascimento')) {
                    foreach ($dataa['data']['provinces'] as $a => $val) {
                        if ($val['provinciastamp'] == $data['provincia_nascimento']) {
                            $data[$key] = $val['provincia'];
                            break;
                        }
                    }
                }
                if (str_contains($key, 'provincia_atual')) {
                    foreach ($dataa['data']['provinces'] as $a => $val) {
                        if ($val['provinciastamp'] == $data['provincia_atual']) {
                            $data[$key] = $val['provincia'];
                            break;
                        }
                    }
                }
                if (str_contains($key, 'distrito_nascimento')) {
                    foreach ($dataa['data']['districts'] as $a => $val) {
                        if ($val['distritostamp'] == $data['distrito_nascimento']) {
                            $data[$key] = $val['distrito'];
                            break;
                        }
                    }
                }
                if (str_contains($key, 'distrito_atual')) {
                    foreach ($dataa['data']['districts'] as $a => $val) {
                        if ($val['distritostamp'] == $data['distrito_atual']) {
                            $data[$key] = $val['distrito'];
                            break;
                        }
                    }
                }
                if (str_contains($key, 'posto_administrativo_nascimento')) {
                    foreach ($dataa['data']['padmins'] as $a => $val) {
                        if ($val['postadmstamp'] == $data['posto_administrativo_nascimento']) {
                            $data[$key] = $val['padmin'];
                            break;
                        }
                    }
                }
                if (str_contains($key, 'posto_administrativo_atual')) {
                    foreach ($dataa['data']['padmins'] as $a => $val) {
                        if ($val['postadmstamp'] == $data['posto_administrativo_atual']) {
                            $data[$key] = $val['padmin'];
                            break;
                        }
                    }
                }
                if (str_contains($key, 'localidade_nascimento')) {
                    foreach ($dataa['data']['localidades'] as $a => $val) {
                        if ($val['localidadestamp'] == $data['localidade_nascimento']) {
                            $data[$key] = $val['localidade'];
                            break;
                        }
                    }
                }
                if (str_contains($key, 'localidade_atual')) {
                    foreach ($dataa['data']['localidades'] as $a => $val) {
                        if ($val['localidadestamp'] == $data['localidade_atual']) {
                            $data[$key] = $val['localidade'];
                            break;
                        }
                    }
                }
            }
        }

        $response = Http::post(config('constants.URL_BASE') . 'atualizar_dados_pessoais_submit', $data);


        if ($response->successful()) {
            $result = $response->json();
            
            session(['estudante' => $result['data']]);
            $destino = SessaoPortal::regressarAoPerfil($request->session()) ?? redirect()->back();
            return $destino->with('success', [
                'title' => 'Requerimento submetido com sucesso!',
                'message' => 'Parabens! Dados actualizados com sucesso',

            ]);
        } else {
            $errorDetails = $response->json();
            return redirect()->route('internal_error_server_e')->with('internalErrorServer', [
                'status' => $response->getStatusCode(),
                'title' => $response->getReasonPhrase(),
                'message' => $errorDetails['message'] ?? 'Já estamos trabalhando para resolver o problema.',
            ]);
        }
    }
}
