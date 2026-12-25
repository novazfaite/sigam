<?php

namespace App\Http\Controllers;

use App\Classes\PDF;
use App\Classes\Tools;
use App\Support\PerfilAgenda;
use App\Support\SessaoPortal;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use PHPMailer\PHPMailer\PHPMailer;
use Samuelbie\Mpesa\Transaction;
use emagombe\Mpesa;
use App\Services\Smtp2GoService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Carbon\Carbon;

use function Laravel\Prompts\form;
use function PHPUnit\Framework\isEmpty;

class Main extends Controller
{

    public function pre_inscricao_welcome_submit(Request $request)
    {
        $validated = $request->validate([
            'curtaduracao' => 'required|in:0,1',
        ], [
            'curtaduracao.required' => 'Selecione o tipo de formação.',
            'curtaduracao.in' => 'Tipo de formação inválido.',
        ]);
        
//session()->put('curtaduracao',$validated['curtaduracao']);
session()->put([
    'curtaduracao' => $validated['curtaduracao'],
]);


//dd(session('teste'));
        // nesta redireção o pop-up não deve aparecer; em F5 volta a aparecer
        return redirect()->route('preinscricao')->with('categoria_escolhida', true);
    }
    public function preinscricao_mobile_mpesa()
    {
        $response = Http::post(config('constants.URL_BASE') . 'master', [
            'email' => session('email'),
            'pagamentostamp' => session('pagamentostamp'),
            'origem' => 'pdf'
        ]);
        if ($response['result'] == []) {
            return redirect()->route('preinscricao')->with('error', [
                'title' => 'Falta de parâmetros',
                'message' => 'Por favor o email e o curso prentendido deve ser informado!'
            ]);
        }
        $valor = $response['result'][0]['valor'];
        $valorLimpo = str_replace('MZN', '', $valor);
        $valorLimpo = str_replace('.', '', $valorLimpo);
        $valorLimpo = str_replace('', '.', $valorLimpo);
        $valor = (int) (float) $valorLimpo;
        $referencia = Crypt::encrypt($response['result'][0]['ref']);
        $valor = Crypt::encrypt($response['result'][0]['valor']);
        $email = Crypt::encrypt(session('email'));


        $title = '';
        $locale = App::getLocale();

        $valor =  Crypt::decrypt($valor);
        $referencia =  Crypt::decrypt($referencia);
        /* if (!empty($email)) {
            $email = Crypt::decrypt($email);
        } */
        //dd($email);
        return view('preinscricao.pagamentos.mpesa.index', compact('title', 'locale', 'valor', 'referencia'));
    }
    // Login
    public function login()
    {


        $title = '';
        $locale = App::getLocale();
        if (session('user')) {
            return redirect()->route('home');
        } else {
            return view('login', compact('locale', 'title'));
        }
    }

    // Logar
    public function login_submit(Request $request)
    {

        $validatedData = $request->validate(
            [
                'email' => 'required|email',
                'password' => 'required'
            ],
            [
                'email.required' => 'Por favor, insira seu endereço de e-mail.',
                'email.email' => 'O e-mail inserido não é válido.',
                'password.required' => 'A senha é obrigatória.',
            ]
        );

        $email = Tools::aesEncriptar($validatedData['email']);
        $password = $validatedData['password'];

        try {
            //dd($password);
            $responseEdition = Http::get(config('constants.URL_BASE') . 'get_edicaoprecadastro');
            $response = Http::post(config('constants.URL_BASE') . 'login_submit', [
                'email' => $email,
                'password' => $password,
            ]);
            
            
            if ($response->successful() && $responseEdition->successful()) {
               
                $dataUser = $response->json();
                $edition = $responseEdition->json();

                if (($dataUser['message']) === 'set password') {

                    $email = $dataUser['data']['email'];
                    $email = Tools::aesEncriptar($email);
                    return redirect()->route('redefinicao_senha_form', ['email' => $email]);
                }
                
                if ($dataUser['message'] !== 'successfull login') {
                    return redirect()->back()->with('error', 'Credenciais inválidas!');
                }
                SessaoPortal::iniciar($request->session(), $dataUser['data'], $edition['message']);
                if (session()->has('estudante') && session('user.forceupdate')) {
                    return Redirect::route('atualizar_dados_pessoais')->with('atualizar_campos', true);
                }

                return SessaoPortal::regressarAoPerfil($request->session()) ?? redirect()->intended('home');
            } else {
                $error = $response->json();
                if (!$error['status'] && isEmpty($error['data'])) {
                    return redirect()->back()->with('error', $error['message']);
                }
            }

            return redirect()->back()->with('error', 'Erro ao realizar login. Tente novamente.');
        } catch (\Exception $e) {
            //dd($e);
            return redirect()->back()->with('error', 'Ocorreu um erro. Por favor, tente novamente mais tarde.');
        }
    }


    // Logout
    public function logout(Request $request)
    {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }
        $request->session()->flush();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    // Recuperar senha
    public function recuperarSenha()
    {
        $locale = App::getLocale();
        return view('RecuperarSenha', compact('locale'));
    }


    // Formulário para redefinir senha
    public function redefinicao_senha_form($email)
    {
        $email = Tools::aesDesencriptar($email);
        $locale = App::getLocale();
        return view('RedefinirSenha', compact('locale', 'email'));
    }


    // Formulário de pré-inscrição
    public function pre_inscricao($ano = '', $edicao = '')
    {
        $title = "Pré-inscrição";
        $convite = session('convite') ?? null;
        $editionIsOpen = true;

        $responseCountry = Http::timeout(60)->get(config('constants.URL_BASE') . 'get_countries');
        $responseProvince = Http::get(config('constants.URL_BASE') . 'get_provinces');
        $responseInstitution = Http::get(config('constants.URL_BASE') . 'get_institutions');
        $responseEdition = Http::get(config('constants.URL_BASE') . 'get_edicaoprecadastro');
        
       if (!$responseEdition->successful()) {
            abort(500, 'Não foi possível obter os dados da pré-inscrição');
        }
        $dataEdition = $responseEdition->json('message.0');
        if (!$dataEdition) {
            abort(404, 'Nenhuma edição de pré-inscrição encontrada.');
        }
        if (now()->greaterThan(Carbon::parse($dataEdition['Fim']))) {
            $editionIsOpen = false;
        }


        session([
            'edicao' => $dataEdition['Edicao'] ?? session('edicao'),
            'ano' => $dataEdition['Ano'] ?? session('ano'),
        ]);

        // Pop-up de categoria aparece em cada refresh
        $categoriaRecemEscolhida = session()->pull('categoria_escolhida', false);
        $aposSubmitFinal = session()->has('success');

        if (!$categoriaRecemEscolhida && !$aposSubmitFinal) {
            session()->forget('curtaduracao');
        }

        $mostrarPopupCategoria = !session()->has('curtaduracao');

        if ($responseCountry->successful() && $responseProvince->successful() && $responseInstitution->successful()) {
            $country = $responseCountry->json();
            $province = $responseProvince->json();
            $institution = $responseInstitution->json();
            $data = [
                'countries' => $country,
                'institutions' => $institution,
                'edicaoprecadastro' => $responseEdition->json()['message'],
                'editionIsOpen' => $editionIsOpen,
            ];


            return view('preInscricao', compact('data', 'dataEdition', 'title', 'convite','mostrarPopupCategoria'));
        } else {
            echo "Erro";
        }
    }
    
    public function preinscricao_submit(Request $request)
    {
      foreach ($request->post() as $index => $value) {
            $_POST[$index] = str_replace("'", "", $_POST[$index]);
            $_POST[$index] = str_replace(";", "", $_POST[$index]);
        }
        $request->merge([
            'amigo' => session('amigo'),
            'curtaduracao' => session('curtaduracao'),
            'edicao' => session('edicao'),
            'ano' => session('ano')
        ]);
        
        $response = Http::post(config('constants.URL_BASE') . 'preinscricao_submit', [
            'data' => $request->post(),
           // 'curtaduracao' => session('curtaduracao'),
           //'edicao' => session('edicao'),
           //'ano' => session('ano'),
        ]);
        //
        //dd($response->json());
        if ($response->successful()) {
            $result = $response->json();
            if ($result['message'] == 'success') {
                $nomeerror = '';
                $files = $request['file'];
                $allowedfileExtension = ['pdf'];
                $files = $request['file'];
                $ordem = 0;
                foreach ($files as $file) {
                    $ordem++;
                    $extension = $file->getClientOriginalExtension();
                    $check = in_array($extension, $allowedfileExtension);
                    $name = $file->getClientOriginalName();
                    if ($check) {
                        $novonomeArquivo = uniqid();
                        $enviar_pasta =  $file->move('docPrecendidatura', $novonomeArquivo . '.' . $extension);
                        if ($enviar_pasta) {
                            $arquivoStamp = Tools::criarStamp() . $ordem;
                            $docPrecandidatoStamp = Tools::criarStamp() . $ordem;
                            $response = Http::post(config('constants.URL_BASE') . 'arquivo_submit', [
                                'arquivoStamp' => $arquivoStamp,
                                'path' => '' . $novonomeArquivo . '.' . $extension,
                                'inseriu' => $result['email'],
                                'name' => $name,
                                'docPrecandidatoStamp' => $docPrecandidatoStamp,
                                'pestamp' => $result['peStamp'],
                                'arquivoStamp' => $arquivoStamp
                            ]);
                        } else {
                            return redirect()->back()->with('error', [
                                'title' => 'Extenção!',
                                'message' => 'Não foi possível enviar os arquivos: ' . $nomeerror . ', extenção não aceite!',
                            ]);
                        }
                    } else {
                        $nomeerror .= ' ' . $name . ',';
                        return response()->json([
                            'status' => false,
                            'message' => 'Não foi possível enviar os arquivos: ' . $nomeerror . ', extenção não aceite!'
                        ], 200);
                    }
                }
            }
        } else {
            //dd($response->json());
            $errorDetails = $response->json();
            return redirect()->route('internal_error_server_e')->with('internalErrorServer', [
                'status' => $response->getStatusCode(),
                'title' => $response->getReasonPhrase(),
                'message' => $errorDetails['message'] ?? 'Já estamos trabalhando para resolver o problema.',
            ]);
        }

        session()->put('pagamentostamp', $result['pagamentoStamp']);
        session()->put('email',  $result['email']);
        $this->guardar_pdf_pre_inscricao(0);

        return redirect()->back()->with('success', [
            'title' => 'Requerimento submetido com sucesso!',
            'message' => 'Foi enviado um email com os dados da
                         candidatura, pague a taxa de candidatura e mantenha-se informado
                        nesta página! Caso não receba o email ou a refência não funcionar,
                         clique no botão PDF desta págna!',
        ]);

        //USAR ESTA ROTA PARA IMPRIMIR PDF
        ///$this->apredentar_pdf($result['email'], $result['pagamentoStamp'], 1);
    }
    public function apredentar_pdf()
    {
        $this->guardar_pdf_pre_inscricao(1);
    }
    // Formulário para alterar senha
    public function alterarSenha()
    {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }

        $locale = App::getLocale();
        return view('alterarSenha', compact('locale'));
    }

    // Submete formulário de recuperação de senha
    public function recuperar_senha_submit(Request $request)
    {

        $request->validate(
            ['email' => 'required|email'],
            [
                'email.required' => 'Por favor preencha os campo',
                'email.email' => 'Por favor certifique que inseriu um email válido'
            ]
        );
        $purl = Tools::peurl();
        $emailVerified = Http::get(config('constants.URL_BASE') . 'user_verify/' . $request->email . '/' . $purl);
        
        if ($emailVerified->successful()) {
            $response = $emailVerified->json();
            if ($response['status'] && $response['data'][0]['activo'] == true) {
                $aa = $response['data'][0]['email'];
            } else {
                return redirect()->back()->with('error', 'Não foi possível encontrar um usuário com este e-mail.');
            }
        } else {
            return redirect()->back()->with('error', 'Não possível se conectar com a API');
        }



        $email = trim($request->email);


        if ($aa) {
            $enemail = Tools::aesEncriptar($email);
            $purl = Tools::aesEncriptar($purl);
            $link = config('constants.URL_BASE_Home') . "redefinir_senha/$enemail/$purl";

            
            $html = "        <h3>Este email serve para confirmar a redefinição de senha</h3>";
            $html .= "        <p>Obrigado, estamos pronto para ajuda-lo!</p>";
            $html .= "        <p>Para definir a senha, por favor click no link abaixo, se não reconhece o pedido, por favor ignore o email e <strong>não click no botão abaixo!</strong></p>";
            $html .= "        <hr>";
            $html .= "        <a href='$link' style='display: inline-block;font-weight: 400;line-height: 1.5;color: #212529;text-align: center;text-decoration: none;vertical-align: middle;cursor: pointer;-webkit-user-select: none;-moz-user-select: none;-ms-user-select: none;user-select: none;margin-bottom: 4px;margin-top: 4px;background-color: transparent;border: 1px solid transparent;padding: 0.375rem 0.75rem;font-size: 1rem;border-radius: 0.25rem;transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;color: #fff;background-color: #198754;border-color: #198754;'>";
            $html .= "     Recuperar senha</a>";
            $html .= "        <p><i><small>" . config('app.name') . "</small></i></p>";

            $this->mandar_email($email, $html, "Recuperação de senha");

/************************************************************************************************ */
/*require base_path("vendor/autoload.php");*/

try {
    $response = Http::timeout(30)
        ->withHeaders(["Content-Type" => "application/json"])
        ->post("https://api.smtp2go.com/v3/email/send", [
            "api_key"   => env("SMTP2GO_API_KEY"),
            "to"        => [$email],

            "sender"    => config('constants.ABREVIATURA')
                         . " <" . config('constants.EMAIL_FROM') . ">",

            "custom_headers" => [
                [
                    "header" => "Reply-To",
                    "value"  => config('constants.REGISTO_ACADEMICO')
                             . " <" . config('constants.CC_EMAIL') . ">"
                ],
            ],

            "subject"   => "Recuperação de senha",
            "html_body" => $html,
            "text_body" => strip_tags($html),
        ]);

    $json = $response->json();

    if (!$response->successful() || (($json["data"]["succeeded"] ?? 0) < 1)) {
        // falhou
        // dd($json);
    } else {
        // ok
        // dd($json);
    }

} catch (\Throwable $e) {
    // dd($e->getMessage());
}

/************************************************************************************************ */




            Tools::log('INFO', 'Alterou a senha', $email);
            session()->flash('success', 'Foi enviado um email a ' . $email . ', para a confirmação!');
            return view('RecuperacaoSenhaEmailEnviado', compact('email'));
        } else {
            session()->flash('error', 'Não foi possível encontrar um usuário com este e-mail.');
        }
        return view('login');
    }


    // Submete formulário de alteração de senha
    public function alterarSenhaSubmit(Request $request)
    {

        $request->validate([
            'password' => 'required',
            'new_password' => 'required',
            'confirm_password' => 'required|same:new_password'

        ], [
            'password.required' => 'A senha é obrigatória!',
            'confirm_password.required' => 'A nova senha é obrigatória!',
            'confirm_password.required' => 'A confirmacao de senha é obrigatória!',
            'confirm_password.same' => 'A confirmação da senha não corresponde à nova senha. Por favor, tente novamente.',

        ]);

        $user = session('user');

        if (!$user) {
            return redirect()->route('login');
        }
        $email = $user['email'];
        $email = Tools::aesEncriptar($email);
        $message = '';
        $response = Http::post(config('constants.URL_BASE') . 'update_password_submit', [
            'email' => $email,
            'password' => $request->password,
            'new_password' => $request->new_password,
            'confirm_password' => $request->confirm_password,
        ]);

        if ($response->successful()) {
            $response = $response->json();

            if ($response['status'] == false) {
                $message = $response['message'];
                return redirect()->back()->with('error', $message);
            }
            return redirect()->route('home')->with('success', 'Senha alterada com sucesso');
        } else {
            return redirect()->back()->with('error', 'Erro ao alterar a senha');
        }
    }


    //Envia e-mail
   public function mandar_email($email, $corpo, $assunto)
{
    try {
        $payload = [
            "api_key" => env("SMTP2GO_API_KEY"),
            "to"      => [$email],

            // O que aparece no "De:"
            "sender"  => config('constants.ABREVIATURA')
                       . " <" . config('constants.EMAIL_FROM') . ">",

            "subject"   => $assunto,
            "html_body" => $corpo,
            "text_body" => strip_tags($corpo),

            // ✅ Reply‑To FORÇADO (SEM CONDIÇÕES)
            "custom_headers" => [
                [
                    "header" => "Reply-To",
                    "value"  => config('constants.CC_EMAIL'),
                ],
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
            return redirect()->back()->with('Email não enviado!');
        }

        session()->put('success', "Mensagem enviada para $email com sucesso!");
        return 'Email enviado com sucesso!';

    } catch (\Throwable $e) {
        session()->put('error', 'Falha ao tentar enviar o email!');
        return redirect(route('login'));
    }
}
    public function pagameto_preinscricao($entidade, $email, $curso) {}
    public function recibo($email, $resultados=[], $destino=0,  $form='preinscricao'){

        if (count($resultados) == 0) {
            return  redirect()->route('preinscricao')->with('error', 'Credenciais invalidos'); // redirect(route('pre_inscricao'));
        }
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
        if (config('constants.ABREVIATURA') == 'SIGAU') {
            $logo = '<img src="../public/img/logo_umbeluzy.png"/>';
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
        $pdf->escrever( config('constants.ENDERECO'));
        $pdf->posicao_dimensao(200, 140, 320, 50);
        $pdf->escrever(config('constants.NUIT'));
        $pdf->set_alinhamento('left');

        $pdf->posicao_dimensao(50, 160, 600, 40);
        $nome = $resultados[0]['nome'] .' '. $resultados[0]['apelido'];
        $pdf->escrever($nome);
        $pdf->posicao_dimensao(50, 180, 450, 40);
        $pdf->escrever($resultados[0]['resBairro']);
        $pdf->posicao_dimensao(50, 200, 350, 40);
        $pdf->escrever('NUIT: '.$resultados[0]['nuit']);

        $pdf->set_tipo_letra('bold');
        $pdf->posicao_dimensao(50, 240, 350, 40);
        $pdf->escrever('Recibo Nº:');
        $pdf->set_tipo_letra('regular');
        $pdf->posicao_dimensao(50, 260, 350, 40);
        $faturarecibo='';
        if ($resultados[0]['pago']==0) {
            $faturarecibo = 'FA/'.substr($resultados[0]['ref'],0,7).'/'.$resultados[0]['ano'];
            $titulo="Envio de Factura ".$faturarecibo;
        }
        else{

            $faturarecibo = $resultados[0]['recibo'];
            $titulo="Envio de Recibo ".$faturarecibo;

        }
        $pdf->escrever($faturarecibo);
        $pdf->set_alinhamento('right');
        $pdf->posicao_dimensao(200, 240, 320, 40);
        $pdf->escrever('Data do Pagamento: '.date_format(date_create($resultados[0]['dataPagamento']), 'Y-m-d h:i:s'));
        $pdf->posicao_dimensao(200, 260, 320, 40);
        $pdf->escrever('Data da Impressão: '.(date('Y-m-d h:i:s')));

        $pdf->set_alinhamento('left');
        $pdf->set_tipo_letra('bold');
        $pdf->set_cor_fundo('rgb(165, 190, 223)');

        $y=300;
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
        $pdf->posicao_dimensao(50, $y+20, 30, 30);
        $pdf->escrever('01');
        $pdf->set_alinhamento('left');
        $pdf->posicao_dimensao(80, $y+20, 230, 30);
        $pdf->escrever($resultados[0]['descricao']);
        $pdf->posicao_dimensao(310, $y+20, 85, 30);
        $pdf->set_alinhamento('center');
        $pdf->escrever($resultados[0]['ref']);
        $pdf->posicao_dimensao(395, $y+20, 35, 30);
        $pdf->escrever($resultados[0]['ano']);
        $pdf->posicao_dimensao(430, $y+20, 100, 30);
        $pdf->set_alinhamento('right');

        $pdf->escrever(number_format($resultados[0]['valor'],2,',','.').' MZN');

        $pdf->set_cor_fundo('white');
        $metodo ='Entidade e Refência';
        if (str_contains($resultados[0]['mobile'], 'M-Pesa')) {
            $metodo = 'M-Pesa, Referencia: '.str_replace('M-Pesa_', '', $resultados[0]['mobile']);
        }
        if (str_contains($resultados[0]['mobile'], 'E-Mola')) {
            $metodo = 'M-Pesa, Referencia: '.str_replace('E-Mola_', '', $resultados[0]['mobile']);
        }
        if (str_contains($resultados[0]['mobile'], 'POS')) {
            $metodo = 'M-Pesa, Referencia: '.str_replace('POS_', '', $resultados[0]['mobile']);
        }

        $pdf->set_alinhamento('center');
        $pdf->posicao_dimensao(50, $y+100, 480, 30);
        $pdf->escrever('Método de Pagamento: '.$metodo);

        $pdf->set_letra_tamanho('68px');
        $pdf->set_tipo_letra('bold');
        $pdf->posicao_dimensao(50, $y+200, 480, 100);
        if ($resultados[0]['pago']==1) {
            $pdf->set_cor('green');
            $pago="PAGO";
        }else{
            $pdf->set_cor('red');
            $pago="POR PAGAR";
        }
        $pdf->set_tipo_letra('regular');
        $pdf->escrever($pago);
        $pdf->set_letra_tamanho('12px');
        $pdf->set_cor('black');
        $pdf->posicao_dimensao(50, $y+300, 480, 20);
        $pdf->escrever('Obrigado por usar nossos serviços');

        $pdf->set_letra_tamanho('8px');
        $pdf->posicao_dimensao(50, $y+470, 480, 10);
        $pdf->escrever('Documento processado por computador - '.config('constants.ABREVIATURA').' - '.$email.' - '.date('Y-m-d h:i:s'));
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




        $ficheiro = $faturarecibo. '.pdf';
        if ($destino == 0){
            $pdf->guardar_pdf($ficheiro);

        $anexo = config('constants.PDF_PATH') . '/' . $ficheiro;

        $html = "        <h3>O seu pagamento foi aprovado e o numero de é <b>$faturarecibo</b></h3>";
        $html .= "        <p>Obrigado pelo seu pagamento</p>";
        $html .= "        <hr>";
        $html .= "        <p>Detalhes:</p>";
        $html .= "        <p>Descricao: ".$resultados[0]['descricao']."</p>";
        $html .= "        <p>Rerência: " . $resultados[0]['ref'] . "</p>";
        $html .= "        <p style='color:rgb(40, 109, 58)'>Valor: " . number_format($resultados[0]['valor'], 2, ',', '.') . " MZN</p>";
        $html .= "        <hr><br>";

        $html .= "        <p><i><small>" . config('constants.ABREVIATURA') . "</small></i></p>";
            $this->mandar_email_arquivo($email, $html, $anexo, "$titulo");
            return redirect()->route($form)->with('success', $titulo.' enviado para '.$email);
        }
        else
            $pdf->apresentar_pdf('mpdf.pdf');
        /*Mail::to($email)
            ->send(new email_confirm_inscricao(
                $resultados[0]->CursoPret,
                $resultados[0]->ref,
                number_format($resultados[0]->valor, 2, ',', '.') . ' MZN',
                date_format(date_create($resultados[0]->dataLimite), 'd-m-Y H:i:m'),
                $anexo,
                $link
            ));*/
        unlink(config('constants.PDF_PATH') . $ficheiro);

    }
    public function guardar_pdf_pre_inscricao($destino = 0)
    {
        //REVER

        $response = Http::post(config('constants.URL_BASE') . 'master', [
            'email' => session('email'),
            'pagamentostamp' => session('pagamentostamp'),
            'origem' => 'pdf'
        ]);
        if (!$response->successful() || count($response->json()['result'])==0) {
            $result = "Credenciais invalidos";
            return redirect()->route('preinscricao')->with('error', [
                'title' => 'Erro',
                'message' => $result,
            ]);
        }

        $resultados = $response->json()['result'];
    
        if ($resultados[0]['pago'] == 1)
            $this->recibo(session('email'), $resultados,1, 'preinscricao');
        else {
            if (count($resultados) == 0) {
                return  redirect()->route('preinscricao')->with('error', 'Credenciais invalidos'); // redirect(route('pre_inscricao'));
            }
            $pdf = new PDF();
            if(session('curtaduracao')==1)
                        $pdf->set_template(config('constants.PDF_PATH') . 'CURTADURACAO.pdf');
                        else
                        $pdf->set_template(config('constants.PDF_PATH') . 'trmplete_pre_instricaio.pdf');
            $y = 255;
            $x = 260;
            //preparar opcoes do pdf
            $pdf->set_tipo_letra_familia('Times New Roman');
            $pdf->set_letra_tamanho('14px');
            $logo = '';

            if (config('constants.ABREVIATURA') == 'SIGAM') {
                $logo = '<img src="../public/img/logo.png"/>';
            }
            if (config('constants.ABREVIATURA') == 'SIGATEC') {
                $logo = '<img src="../public/img/logo_inatec.png"/>';
            }
            if (config('constants.ABREVIATURA') == 'SIGAU') {
                $logo = '<img src="../public/img/logo_umbeluzy.png"/>';
            }
            $pdf->set_tipo_letra('bold');
            $pdf->set_alinhamento('center');
            $pdf->posicao_dimensao(0, 20, 800, 80);
            $pdf->escrever($logo);
            $pdf->posicao_dimensao(0, 100, 800, 80);
            $pdf->escrever(config('constants.TITULO'));
            $pdf->posicao_dimensao(0, 120, 800, 40);
            $pdf->escrever(config('constants.SUBTITULO1'));
            $pdf->set_tipo_letra('regular');
            $pdf->posicao_dimensao(0, 160, 800, 40);
            $pdf->escrever(config('constants.SUBTITULO2'));
            $pdf->set_alinhamento('left');
            $pdf->posicao_dimensao(590, 208, 465, 40);

            $numpee = $resultados[0]['Numpee'];

            $pdf->escrever($numpee);
            $pdf->set_letra_tamanho('12px');
            // $pdf->set_tipo_letra('bold');
            $pdf->posicao_dimensao($x, $y, 465, 40);
            $pdf->escrever($resultados[0]['apelido']);

            $pdf->posicao_dimensao($x, $y + 17, 465, 40);
            $pdf->escrever($resultados[0]['nome']);

            $pdf->set_tipo_letra('regular');
            $pdf->posicao_dimensao($x, $y + 34, 465, 40);
            $pdf->escrever($resultados[0]['nacionalidade']);
            $pdf->posicao_dimensao($x, $y + 55/*337*/, 465, 40);
            $pdf->escrever($resultados[0]['conPrinc']);
            $pdf->posicao_dimensao($x + 250, $y + 55, 465, 40);
            $pdf->escrever($resultados[0]['email']);

            $pdf->posicao_dimensao($x, $y + 73, 465, 40);
            $pdf->escrever(date_format(date_create($resultados[0]['nascData']), 'd-m-Y'));
            $pdf->posicao_dimensao($x + 250, $y + 73, 465, 40);
            $pdf->escrever($resultados[0]['nascProv']);
            $pdf->posicao_dimensao($x, $y + 115, 465, 40);
            $pdf->posicao_dimensao($x - 50, $y + 130, 465, 40);
            $pdf->escrever($resultados[0]['NivelAcad']);

            $pdf->posicao_dimensao($x - 50, $y + 148, 250, 20);

            $pdf->set_letra_tamanho('10px');
            $pdf->escrever($resultados[0]['Instituicao']);

            $pdf->posicao_dimensao($x + 380, $y + 150, 465, 40);
            $pdf->set_letra_tamanho('12px');
            $pdf->escrever($resultados[0]['ProvInstituicao']);
            $pdf->posicao_dimensao($x + 380, $y + 130, 465, 40);
            $pdf->escrever(date_format(date_create($resultados[0]['AnoConclusao']), 'Y'));


            $pdf->set_letra_tamanho('12px');
            $pdf->set_tipo_letra('bold');
            $pdf->set_alinhamento('center');
            $pdf->posicao_dimensao(0, $y + 220, 800, 40);
            $pdf->escrever($resultados[0]['CursoPret']);

            $valor = $resultados[0]['valor'];
            $valorLimpo = str_replace('MZN', '', $valor);
            $valorLimpo = str_replace('.', '', $valorLimpo);
            $valorLimpo = str_replace('', '.', $valorLimpo);

            $valor = (int) (float) $valorLimpo;
            $referencia = Crypt::encrypt($resultados[0]['ref']);
            $valor = Crypt::encrypt($resultados[0]['valor']);
            $email = Crypt::encrypt(session('email'));

            $htmlbanco = '<img src="../public/img/banco.png"/>';
            $htmlmpesa = '<img src="../public/img/M-pesa-logo.png"/>';
            $htmlemola = '<img src="../public/img/E-mola-logo.png"/>';
            $link_pagamento = config('constants.URL_BASE_Home') . 'pagamento_mpesa/' . $valor . '/' . $referencia . '/' . $email;
            $qrcode = Tools::qrcode_generete($link_pagamento);
            //$qrcodeemola = Tools::qrcode_generete('https://forms.gle/huaf6xwg2b57M3zZ7');
            /********************************************************** */
            $pdf->set_alinhamento('left');
            $pdf->posicao_dimensao(50, $y + 300, 465, 80);
            $pdf->escrever($htmlbanco);

            $pdf->posicao_dimensao(120, $y + 320, 465, 40);
            $pdf->escrever('Entidade: ' . config('constants.ENTIDADE'));
            $pdf->posicao_dimensao(120, $y + 345, 465, 40);
            $pdf->escrever('Ref.: ' . $resultados[0]['ref']);

            $pdf->posicao_dimensao(250, $y + 290, 465, 80);
            $pdf->escrever($htmlmpesa);
            $pdf->posicao_dimensao(330, $y + 281, 90, 90);
            $pdf->escrever($qrcode);
            $pdf->posicao_dimensao(430, $y + 290, 465, 80);
            $pdf->escrever($htmlemola);
            $pdf->posicao_dimensao(500, $y + 281, 90, 90);
            //$pdf->escrever($qrcodeemola);


            $pdf->posicao_dimensao(600, $y + 320, 150, 40);
            $pdf->set_alinhamento('center');
            $pdf->escrever('Valor: ' . $resultados[0]['valor'] . ' MZN');
            $pdf->posicao_dimensao(610, $y + 340, 150, 40);
            $pdf->set_cor('red');
            $pdf->escrever('D. limite: ' . $resultados[0]['datalimite']);
            $pdf->set_cor('black');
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
            $ficheiro = 'Inscrição_' . $resultados[0]['Numpee'] . '.pdf';
            $enemail = Tools::aesEncriptar(session('email'));
            $enref = Tools::aesEncriptar($resultados[0]['ref']);
            $link = config('constants.URL_BASE_Home') . "resultado/$enemail/$enref";
            $pdf->guardar_pdf($ficheiro);

            $anexo = config('constants.PDF_PATH') . '/' . $ficheiro;

            $html = "        <h3>Este email serve para confirmar o seu cadastro</h3>";
            $html .= "        <p>Por favor confirme os dados da candidatura no anexo!</p>";
            $html .= "        <strong>";
            $html .= "            <h2 style='color: red'>Nota:</h2>";
            $html .= "        </strong>";
            $html .= "        <p>A inscrição será finalizada após efetuar o pagamento da taxa de pre-candidatura!</p>";
            $html .= "        <p>Data limite de pagamento:<strong style='color: red'>" . date_format(date_create($resultados[0]['dataLimite']), 'd-m-Y H:i:m') . "</strong>.</p>";
            $html .= "        <hr>";
            $html .= "        <p>Dados bancários</p>";
            $html .= "        <p>Entidade: <strong>" . config('constants.ENTIDADE') . "</strong></p>";
            $html .= "        <p>Rerência: <strong>" . $resultados[0]['ref'] . "</strong></p>";
            $html .= "        <p>Taxa de inscrição: <strong>" . number_format($resultados[0]['valor'], 2, ',', '.') . " MZN</strong></p>";
            $html .= "        <hr><br>";
            $html .= "        <p>Mantenha-se informado do resultado, clicando o link abaixo</p>";
            $html .= "        <a href='$link' style='display: inline-block;font-weight: 400;line-height: 1.5;color: #212529;text-align: center;text-decoration: none;vertical-align: middle;cursor: pointer;-webkit-user-select: none;-moz-user-select: none;-ms-user-select: none;user-select: none;margin-bottom: 4px;margin-top: 4px;background-color: transparent;border: 1px solid transparent;padding: 0.375rem 0.75rem;font-size: 1rem;border-radius: 0.25rem;transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;color: #fff;background-color: #198754;border-color: #198754;'>";
            $html .= "           Resultado</a>";
            $html .= "        <p><i><small>" . config('app.name') . "</small></i></p>";

            if ($destino == 0)
                $this->mandar_email_arquivo(session('email'), $html, $anexo, "Confirmação de Inscrição");
            else
                $pdf->apresentar_pdf($ficheiro);
                
            /*Mail::to($email)
                ->send(new email_confirm_inscricao(
                    $resultados[0]->CursoPret,
                    $resultados[0]->ref,
                    number_format($resultados[0]->valor, 2, ',', '.') . ' MZN',
                    date_format(date_create($resultados[0]->dataLimite), 'd-m-Y H:i:m'),
                    $anexo,
                    $link
                ));*/
            unlink(config('constants.PDF_PATH') . $ficheiro);
        }
    }
    


function mandar_email_arquivo($email, $body, $arquivo, $assunto)
{
    try {

        if (!file_exists($arquivo)) {
            throw new \Exception("Arquivo não encontrado: {$arquivo}");
        }

        $anexoBase64 = base64_encode(file_get_contents($arquivo));
        $nomeArquivo = basename($arquivo);

        $mimeType = function_exists('mime_content_type')
            ? (mime_content_type($arquivo) ?: 'application/octet-stream')
            : 'application/octet-stream';

        $payload = [
            "api_key" => env("SMTP2GO_API_KEY"),
            "to"      => [$email],

            // 🔹 O que aparece no "De:"
            "sender"  => config('constants.ABREVIATURA')
                       . " <" . config('constants.EMAIL_FROM') . ">",

            "subject"   => $assunto,
            "html_body" => $body,
            "text_body" => strip_tags($body),

            // ✅ REPLY‑TO FORÇADO (SEM CONDIÇÃO)
            "custom_headers" => [
                [
                    "header" => "Reply-To",
                    "value"  => config('constants.CC_EMAIL'),
                ],
            ],

            "attachments" => [
                [
                    "filename" => $nomeArquivo,
                    "fileblob" => $anexoBase64,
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
            session()->put('warning', 'Email inválido ou não enviado!');
            return redirect(route('pre_inscricao'));
        }

        return true;

    } catch (\Throwable $e) {
        session()->put(
            'error',
            'A Inscrição foi feita com sucesso mas houve falha ao tentar enviar o email!'
        );
        session()->put('errordetalhes', $e->getMessage());
        return redirect(route('pre_inscricao'));
    }
}

    

    
function mandar_emails($email, $body, $assunto)
{
    try {
        $payload = [
            "api_key" => env("SMTP2GO_API_KEY"),
            "to"      => [$email],

            // O que aparece no "De:"
            "sender"  => config('constants.ABREVIATURA')
                      . " <" . config('constants.EMAIL_FROM') . ">",

            "subject"   => $assunto,
            "html_body" => $body,
            "text_body" => strip_tags($body),

            // ✅ Reply-To FORÇADO (sem condição)
            "custom_headers" => [
                [
                    "header" => "Reply-To",
                    "value"  => config('constants.CC_EMAIL'),
                ],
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
            return redirect(route('pre_inscricao'));
        }

        return true;

    } catch (\Throwable $e) {
        session()->put('error', 'Falha ao tentar enviar o email!');
        return redirect(route('pre_inscricao'));
    }
}
    public function regerar_pdf(Request $request)
    {
        //dd($request->post());
        session()->put('email', $request->post('email'));
        session()->put('pagamentostamp', $request->post('course'));
        $this->guardar_pdf_pre_inscricao(1);
    }
    public function gerar_pdf()
    {
        $this->guardar_pdf_pre_inscricao(1);
    }
    public function resultados(Request $request)
    {
        $response = Http::post(config('constants.URL_BASE') . 'master', [
            'origem' => 'resultado',
            'pagamentostamp' => $request['course'],
            'email' => $request['email1']
        ]);

        if (!$response->successful()) {
            $result = "Credenciais invalidos";
            return redirect()->route('preinscricao')->with('error', [
                'title' => 'Erro',
                'message' => $result,
            ]);
        }

        $results = $response->json()['result'];

        if ($result = $results[0]['xx'] == 'Admitido') {
            $result = $results[0]['xx'] . '. Por favor actualize a sua senha no portal e efetue o pagamento de Matrícula + 1ª prestação, para finalizar a sua candidatura. A senha inicial é 1234';
        } else {
            $result = $results[0]['xx'];
        }
        return redirect()->route('preinscricao', 'title')->with(
            'success',
            [
                'title' => 'Estado do resultado',
                'message' => $result,
            ]
        );
    }
    public function resultado($email, $ref)
    {
        $email = Tools::aesDesencriptar($email);
        if (!filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
            return redirect(route('preinscricao'));
        }

        $ref = Tools::aesDesencriptar($ref);
        if (strlen($ref) != 11) {
            return redirect(route('preinscricao'));
        }
        $response = Http::post(config('constants.URL_BASE') . 'master', [
            'origem' => 'resultados',
            'ref' => substr($ref, 0, 7),
            'email' => $email
        ]);

        if (!$response->successful()) {
            $result = "Credenciais invalidos";
            return redirect()->route('preinscricao')->with('error', [
                'title' => 'Erro',
                'message' => $result,
            ]);
        }
        $results = $response->json()['result'];
        session()->put('pagamentostamp', $results[0]['pagamentostamp']);
        session()->put('email', $email);
        if ($result = $results[0]['xx'] == 'Admitido') {
            $result = $results[0]['xx'] . '. Por favor actualize a sua senha no portal e efetue o pagamento de Matrícula + 1ª prestação, para finalizar a sua candidatura. A senha inicial é 1234';
        } else {
            $result = $results[0]['xx'];
        }
        return redirect()->route('preinscricao')->with('success', [
            'title' => 'Estado do resultado',
            'message' => $result,
        ]);
    }
    // Reseta senha
    public function reset_password($email, $purl)
    {

        //AQUI VAI DESENCRIPTRAR O EMAIL VINDO NO LINK
        $email = Tools::aesDesencriptar($email);
        $purl = Tools::aesDesencriptar($purl);
        //AQUI valido o que foi desencriptado é um email válido
        if (!filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
            return redirect(route('login'));
        }
        /*Verificar usuario */
        
        $pe = '';
        $emailVerified = Http::get(config('constants.URL_BASE') . 'user_verifed/' . $email . '/' . $purl);
        
        
        /*Verificar esta validacao*/
        if ($emailVerified->successful()) {
            $response = $emailVerified->json();

            if ($response['status'] && $response['data'][0]['activo'] == true) {
                $pe = $response['data'][0]['email'];
            } else {
                return redirect()->back()->with('error', 'Não foi possível encontrar um usuário com este e-mail.');
            }
        } else {
            return redirect()->back()->with('error', 'Não poissível se conectar com a API');
        }

        if (empty($pe)) {
            return redirect(route('login'));
        }

        session()->put('email', $email);
        session()->put('purl', $purl);
        /*SO DEPOIS DE VALIDAR TUDO PODE REDIRECIONAR PARA O FORM DE REDIFINIR SENHA */
        return view('RedefinirSenha', compact('email'));
    }


    public function resddet_password_submit(Request $request)
    {
        //dd($request);
        $email = Tools::aesDesencriptar($request['email']);
        $purl = Tools::aesDesencriptar($request['purl']);
       
        //AQUI valido o que foi desencriptado é um email válido
        if (!filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
            return redirect(route('login'));
        }


        $pe = '';
        $emailVerified = Http::get(config('constants.URL_BASE') . 'user_verifed/' . $email . '/' . $purl);


        if ($emailVerified->successful()) {
            $response = $emailVerified->json();
            if ($response['status'] && $response['data'][0]['activo'] == true) {
                $pe = $response['data'][0]['email'];
            } else {
                return redirect()->back()->with('error', 'Não foi possível encontrar um usuário com este e-mail.');
            }
        } else {
            return redirect()->back()->with('error', 'Não poissível se conectar com a API');
        }


        if (empty($pe)) {
            return redirect(route('login'));
        }

        session()->put('email', $email);
        session()->put('purl', $purl);
        $locale = App::getLocale();
        return view('RedefinirSenha', compact('locale', 'email'));
    }

    public function reset_password_submit(Request $request)
    {
        /* |regex:/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[a-zA-Z]).{8,}$/ */
        $request->validate(
            [
                'password' => 'required',
                'confirmPassword' => 'required|same:password',
            ],
            [
                'password.required' => 'A senha é obrigatória!',
                /* 'senha.regex' => 'A senha deve conter no mínimo 8 caracteres, letras maiúsculas, minúsculas, números e carácteres especiais!', */
                'confirmPassword.required' => 'A confirmação de senha é obrigatória!',
                'confirmPassword.same' => 'A confirmação de senha deve corresponder à senha!',
            ]
        );

        $email = $request->email;
        $senha = trim($request->password);
        $confirmar = trim($request->confirmPassword);
        $purl = null;
        if (str_contains($senha, "'") || str_contains($senha, '"')) {
            // session()->put('error', 'Caractreres não aceites foram adicionados');
            return redirect()->back()->with('error', 'Caractreres não aceites foram adicionados.');
        }
        if ($senha != $confirmar) {
            // session()->put('error', 'As senhas não são iguais!');
            return redirect()->back()->with('error', 'As senhas não são iguais!');
        }
        if (empty($email)) {
            $email = session('email');
        }
       
        $result = Http::post(config('constants.URL_BASE') . 'reset_password_submit', [
            'email' => $email,
            'password' => $request->password,
            'purl' => $purl
        ]);

        if ($result->successful()) {
            return view('senhaRedefinida');
        }

        Tools::log('INFO', 'Alterou a senha',  $email);
        return view('senhaRedefinida');
        /*cOLOCAR MENSAGEM DE SUCESSO */
        // return redirect()->intended('login')->with('success', 'Senha alterada com sucesso!');
    }

    public function internal_error_server_m()
    {
        return view('erroServidor');
    }
    public function turma_alt(Request $request)
    {
        if ($request->has('alt_turma')) {
            session()->put('alt_turma', $request->alt_turma);
        }
    }
    public function frequencia_alt(Request $request)
    {
        if ($request->has('alt_frequencia')) {
            session()->put('alt_frequencia', $request->alt_frequencia);
        }
    }
    public function curso_alt(Request $request)
    {
        if ($request->has('alt_curso')) {
            session()->put('alt_curso', $request->alt_curso);
        }
    }
    public function iniciarSessaoPerfil(Request $request)
    {
        $sessao = $request->session();
        if (SessaoPortal::propria($sessao)) {
            return redirect()->route('perfil');
        }

        $vista = $sessao->has('user') ? PerfilAgenda::actual($request) : '';
        $sessao->invalidate();
        $sessao->regenerateToken();
        // Não transportar o e-mail, a ficha ou um endereço de retorno da sessão anterior.
        $sessao->put('perfil_retorno', $vista);

        return redirect()->route('login');
    }

    public function perfil(Request $request)
    {
        $title = '';
        $locale = App::getLocale();
        // dd(session('user'), session('estudante'));
        // dd(session('user'),session('professor'));
        // dd(session('user'),session('funcionario'));
        if (!session()->has('user')) {
            return redirect()->route('login');
        }
        $perfisAgenda = PerfilAgenda::disponiveis($request->session());
        $perfilAgenda = PerfilAgenda::actual($request);
        return view($perfilAgenda === 'estudante' ? 'perfil' : 'agenda.perfil',
            compact('title', 'locale', 'perfilAgenda', 'perfisAgenda'));
    }

    public function index()
    {
        $title = '';
        $locale = App::getLocale();
        return view('carregamentoArquivos', compact('title', 'locale'));
    }
    public function initiateC2BTransaction(Request $request)
    {
        
        $email = session('email');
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
            if (str_contains($responseData->Json()['title'], 'Request processed successfully') || str_contains($responseData->Json()['title'], 'Pedido processado com sucesso')) {
                $title = $responseData->Json()['title'];
                if (str_contains($title, 'Request processed successfully') || str_contains($title, 'Pedido processado com sucesso'))
                    $title = 'Pedido processado com sucesso';
                   $this->guardar_pdf_pre_inscricao(0);


                return redirect()->route('preinscricao')->with('success', [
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
                return redirect()->route('preinscricao')->with('error', [
                    'title' => $title,
                    'message' => $responseData->Json()['message']
                ]);
            }
        } catch (\Throwable $th) {
            return redirect()->route('preinscricao')->with('error', [
                'title' => 'Erro inesperado!',
                'message' => 'Ocorreu um erro inesperado. Por favor, tente novamente.',
            ]);
        }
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

    public function pagamentoMpesa($valor, $referencia, $email = '')
    {

        $title = '';
        $locale = App::getLocale();

        $valor =  Crypt::decrypt($valor);
        $referencia =  Crypt::decrypt($referencia);
        if (!empty($email)) {
            $email = Crypt::decrypt($email);
        }
        return view('preinscricao.pagamentos.mpesa.index', compact('title', 'locale', 'valor', 'referencia'));
    }
    
    //convite para preinscricao
    public function convite($email)
    {
        session()->put('amigo',$email);
        return redirect(route('preinscricao'))->with('convite', $email);
    }
}
