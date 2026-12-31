<?php

namespace App\Http\Controllers;

use App\Classes\Tools;
use App\Support\PerfilAgenda;
use App\Support\SessaoPortal;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Carbon\Carbon;
use App\Models\Event;
use Illuminate\Auth\Events\Validated;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;


class Admin extends Controller
{
    public function campanyDetails()
    {
        $response = Http::get(config('constants.URL_CAMAPANY_DETAILS'));

        if ($response->successful()) {
            $data = $response->json();
            return $data['result'][0]['Abreviatura'];
        }

        return null;
    }
    
    public function oauth2callback(Request $request){
        //dd($request->userResolver);
    }
    public function verify($peurl)
    {
        $title = '';
        $locale = App::getLocale();

        try {
            $response = Http::post(config('constants.URL_BASE') . 'verify', [
                'peurl' => $peurl,
            ]);

            if ($response->successful()) {
                $data = $response->json();
            } else {
                return redirect()->route('home');
            }

            return view('auth.verify', compact('title', 'locale', 'data'));
        } catch (\Throwable $th) {
            throw $th->getMessage();
        }
    }
    public function home(Request $request)
    {
        if (!Tools::checksession()) {
            return redirect()->intended('login');
        }

        $locale = App::getLocale();
        $perfilAgenda = PerfilAgenda::actual($request);
        $perfisAgenda = PerfilAgenda::disponiveis($request->session());
        $events = Event::all()->map(function ($event) {
            return [
                'id' => 'portal-'.$event->getKey(),
                'allDay' => (bool) $event->allDay,
                'title' => $event->title,
                'description' => $event->description,
                'start' => Carbon::parse($event->start, config('services.agenda.fuso'))->toIso8601String(),
                'end' => empty($event->end) ? null : Carbon::parse($event->end, config('services.agenda.fuso'))->toIso8601String()
            ];
        });
        
        $winBonus = false;
        $bonus = 0;
        try {
            $responseBonus = Http::connectTimeout(3)->timeout(6)->get(config('constants.URL_BASE') . 'get_edicaoprecadastro');
            $dataBonus = $responseBonus->successful() ? $responseBonus->json('message.0') : null;
            if (is_array($dataBonus) && isset($dataBonus['Bonus'], $dataBonus['Fim'])) {
                $bonus = $dataBonus['Bonus'];
                if (!now()->greaterThan(Carbon::parse($dataBonus['Fim'])) && $bonus > 0) {
                    $winBonus = true;
                }
            }
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            $winBonus = false;
        }

        if ($perfilAgenda === 'professor') {
            $data = [];
            $professor = session('user.ProfessorStamp');
            if (!empty($professor)) {
                try {
                    $resposta = Http::connectTimeout(3)->timeout(6)->post(config('constants.URL_BASE') . 'teacher_alert',
                        ['ProfessorStamp' => $professor]);
                    $data = $resposta->successful() ? $resposta->json('message', []) : [];
                } catch (\Illuminate\Http\Client\ConnectionException $e) {
                    $data = [];
                }
                if (is_array($data)) {
                    $events = $events->concat(array_map(function ($event) {
                        return [
                            'title' => __('Lançamento de notas').' · '.$event['descricao'],
                            'tipo' => 'Autorização',
                            'origem' => 'alerta_docente',
                            'start' => Carbon::parse($event['inicio'], config('services.agenda.fuso'))->toIso8601String(),
                            'end' => empty($event['termino']) ? null : Carbon::parse($event['termino'], config('services.agenda.fuso'))->toIso8601String(),
                            'description' => implode(' · ', array_filter([$event['nivel'] ?? '', $event['frequencia'] ?? '', $event['semestre'] ?? ''])),
                            'disciplina' => $event['disciplina'] ?? null,
                        ];
                    }, $data));
                }

            }
            return view('professor.home', compact('locale', 'data', 'events', 'perfilAgenda', 'perfisAgenda'));
        }
        return view('home', compact('events', 'locale', 'bonus', 'winBonus', 'perfilAgenda', 'perfisAgenda'));
    }
    public function download($file, $caminho = 'pdfs')
    {
        if ($caminho == 'pdfs') {
            return response()->download("storage/$caminho/$file");
        } else {
            return response()->download("$caminho/$file");
        }
    }
    public function eventsMaster()
    {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }
        $events = Event::all();
        $evt = response()->json($events);
        return view('event_master', compact('evt'));
    }
    public function loginAs()
    {
        if (!Tools::checksession()) {
            return redirect()->route('login');
        }
        $locale = App::getLocale();
        return view('loginAs', compact('locale'));
    }

    public function loginAs_submit(Request $request)
    {
        $email = '';
        $request->validate(
            [
                'email' => 'required|email',
            ],
            [
                'email.required' => 'Por favor, insira seu endereço de e-mail.',
                'email.email' => 'O e-mail inserido não é válido.',
            ]
        );

        if (!session('user')) {
            return redirect()->route('login');
        }

        $email = session('user')['email'];
        $emailAdmin = Tools::aesEncriptar($email);
        $emailStudent = Tools::aesEncriptar($request->email);
        try {
            $responseEdition = Http::get(config('constants.URL_BASE') . 'get_edicaoprecadastro');
            $response = Http::post(config('constants.URL_BASE') . 'login_as_submit', [
                'email' => $emailStudent,
                'emailadmin' => $emailAdmin,
            ]);


            if ($response->successful() && $responseEdition->successful()) {
                $dataUser = $response->json();
                $edition = $responseEdition->json();
                if (!$dataUser['status']) {
                    return redirect()->back()->with('error', 'Credenciais inválidas!');
                } else {

                    SessaoPortal::iniciar($request->session(), $dataUser['data'], $edition['message'], representacao: true);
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
    }
    public function fundos_bolsa_submit(Request $request)
    {
        $referencia = $request->modalInputReferencia;
        $referencia = Tools::aesEncriptar($referencia);
        $email = $request->modalEmail;
        try {
            $response = Http::post(config('constants.URL_BASE') . 'fundos_bolsa_submit', [
                'referencia' => $referencia,
                'email' => $email,
            ]);

            if ($response->successful()) {
                $responseData = $response->json();
                //dd($responseData);
                if ($responseData['status'] === false) {
                    return redirect()->back()->with('error', [
                        'title' => 'Erro no pagamento!',
                        'message' => $responseData['message']
                    ]);
                } else {
                    return redirect()->back()->with('success', [
                        'title' => 'Pagamento Bem-Sucedido!',
                        'message' => 'Seu pagamento foi processado com sucesso!',
                    ]);
                }
            } else {
                return redirect()->back()->with('error', [
                    'title' => 'Falha na conexão!',
                    'message' => 'Não foi possível conectar ao servidor. Por favor, tente novamente mais tarde.',
                ]);
            }
        } catch (\Exception $e) {
            return redirect()->back()->with('error', [
                'title' => 'Erro inesperado!',
                'message' => 'Ocorreu um erro inesperado. Por favor, tente novamente.',
            ]);
        }
    }

    public function adicionar_fundos_bolsa_submit(Request $request)
    {
        $request->validate(
            [
                'value' => 'required|numeric'
            ],
            [
                'value.required' => 'Por favor, insira um valor.',
                'value.numeric' => 'O valor inserido deve ser numérico.',
            ]
        );



        $email = session('user')['email'];
        $curso = session('estudante')[0]['curso'];
        $email = Tools::aesEncriptar($email);
        $valor = $request->value;

        $response = Http::post(config('constants.URL_BASE') . 'adicionar_fundos_bolsa_submit', [
            'email' => $email,
            'valor' => $valor,
            'curso' => $curso
        ]);
        try {
            //dd($response->json());

            if ($response->successful()) {
                $responseData = $response->json();
                return redirect()->back()->with('success', [
                    'title' => 'Fundo adicionado com sucesso!',
                    'message' => $responseData['message']
                ]);
            } else {
                return redirect()->back()->with('error', [
                    'title' => 'Falha na conexão!',
                    'message' => 'Não foi possível conectar ao servidor. Por favor, tente novamente mais tarde.',
                ]);
            }
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', [
                'title' => 'Erro inesperado!',
                'message' => 'Ocorreu um erro inesperado. Por favor, tente novamente.',
            ]);
        }
    }

    public function turmaxx(Request $request)
    {
        if ($request->has('aano')) {
            session()->put('aano', $request->aano);
        }
    }
}
