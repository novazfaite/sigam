<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use app\Classes\PDF;
use App\Classes\Tools;
use App\Models\Inscricao;
use App\Models\Pe;
use Exception;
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
use Illuminate\Support\Facades\Redirect;

class GoogleAuthController extends Controller
{
    // Redireciona para o Google
    public function redirectToGoogle()
    {
       
        return Socialite::driver('google')->redirect();
    }

    // Callback do Google
    public function handleGoogleCallback(Request $request)
    {
          
        try {
            $googleUser = Socialite::driver('google')->user();

            
            $email = $googleUser->getEmail();
           
            try {
                $responseEdition = Http::get(config('constants.URL_BASE') . 'get_edicaoprecadastro');
                //
                $response = Http::post(config('constants.URL_BASE') . 'login_as_submit', [
                    'emailinstitucional' => $email,
                ]);
                //dd($response->Json());
                if ($response->successful() && $responseEdition->successful()) {
                    $dataUser = $response->json();
                    $edition = $responseEdition->json();
                    if (!$dataUser['status']) {
                        return redirect()->back()->with('error', $dataUser['message']);
                    } else {
    
                        if ($request->session()->has('user')) {
                            $request->session()->flush();
                            $request->session()->regenerateToken();
                        }
                        session(['user' => $dataUser['data']['usuario'][0], 'edition' => $edition['message'],]);
                                   $forceupdate = session('user')['forceupdate'];
                        if (!empty($dataUser['data']['estudante'])) {
                            session(['estudante' => $dataUser['data']['estudante'], 'edition' => $edition['message'],]);
                                  if ($forceupdate == true) {
                            return Redirect::route('atualizar_dados_pessoais')->with('atualizar_campos', true);
                        }
                        }
                        if (!empty($dataUser['data']['professor'])) {
                            session(['professor' => $dataUser['data'][
                                
                                
                                
                                
                                
                                
                                
                                
                                
                                
                                
                                
                                'professor'], 'edition' => $edition['message'],]);
                        }
                    }
    
                    return redirect()->intended('home');
                }
    
                return redirect()->back()->with('error', [
                    'title' => 'Falha na conexão!',
                    'message' => 'Não foi possível conectar ao servidor. Por favor, tente novamente mais tarde.',
                ]);
                return redirect()->back()->with('error', 'Erro ao realizar login. Tente novamente.');
            } catch (\Exception $e) {
                return redirect()->back()->with('error', [
                    'title' => 'Erro inesperado!',
                    'message' => 'Ocorreu um erro inesperado. Por favor, tente novamente.',
                ]);
            }





            /* ********************************************************************************************** */
            /* ********************************************************************************************** */
            Auth::login($user);

            return redirect()->route('dashboard')->with('success', 'Login com Google realizado!');
        } catch (\Exception $e) {
            return redirect()->route('login')->withErrors('Erro ao autenticar com Google.');
        }
    }
}
