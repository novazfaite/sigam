<?php

namespace App\Http\Controllers;

use App\Services\MovitelService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log; // Para logging

class EMolaController extends Controller
{
    protected $movitelService;

    public function __construct(MovitelService $movitelService)
    {
        $this->movitelService = $movitelService;
    }

    public function emolaTeste()
    {
        return view('emola.teste-emola');
    }
    
    public function initiatePayment(Request $request)
    {
        // Valide os dados do request ($request->msisdn, $request->amount, etc.)
        $msisdn = $request->input('msisdn'); // Ex: '861234567'
        $amount = (float) $request->input('amount'); // Ex: 100.00
        $description = $request->input('description', 'Pagamento de Teste');

        try {
            $response = $this->movitelService->pushUssdMessage($msisdn, $description, $amount);

            // Analisar a resposta
            // $response->error (código de erro principal da Movitel, 0 = sucesso)
            // $response->description
            // $response->gwtransid (ID da Movitel)
            // $response->originalData (XML parseado da tag 'original')
            //   $response->originalData->errorCode (código detalhado, 0 = USSD enviado)
            //   $response->originalData->message
            //   $response->originalData->reqeustId (ID da requisição e-Mola, guardar para callback!)

            if ($response->error == 0 && isset($response->originalData->errorCode) && $response->originalData->errorCode == 0) {
                // Sucesso ao enviar o USSD Push
                // Guarde $response->originalData->reqeustId e o transId que você gerou
                // para reconciliar com o callback.
                Log::info('Pagamento iniciado com sucesso.', ['response' => $response]);
                return response()->json([
                    'message' => 'USSD Push enviado com sucesso. Aguarde confirmação do cliente.',
                    'movitel_response' => $response
                ]);
            } else {
                // Houve um erro
                Log::error('Falha ao iniciar pagamento.', ['response' => $response]);
                return response()->json([
                    'message' => 'Falha ao enviar USSD Push.',
                    'error_description' => $response->description ?? ($response->originalData->message ?? 'Erro desconhecido'),
                    'movitel_response' => $response
                ], 400);
            }
        } catch (\Exception $e) {
            Log::error('Exceção ao iniciar pagamento: ' . $e->getMessage());
            return response()->json(['message' => 'Erro no servidor: ' . $e->getMessage()], 500);
        }
    }

    public function checkTransaction(Request $request)
    {
        $clientTransId = $request->input('trans_id'); // O ID que você gerou e guardou
        $transType = $request->input('trans_type', 'C2B'); // Ex: C2B para pushUssdMessage

        try {
            $response = $this->movitelService->queryTransactionStatus($clientTransId, $transType);

            // Analisar a resposta
            // $response->originalData->errorCode
            // $response->originalData->message
            // $response->originalData->orgResponseCode (00=Error, 01=Success na transação original)
            // $response->originalData->orgResponseMessage

            if ($response->error == 0 && isset($response->originalData->errorCode) && $response->originalData->errorCode == 0) {
                return response()->json([
                    'message' => 'Consulta de transação bem-sucedida.',
                    'status_code' => (string) $response->originalData->orgResponseCode, // Código da transação original
                    'status_message' => (string) $response->originalData->orgResponseMessage, // Mensagem da transação original
                    'movitel_response' => $response
                ]);
            } else {
                return response()->json([
                    'message' => 'Falha ao consultar transação.',
                    'error_description' => $response->description ?? ($response->originalData->message ?? 'Erro desconhecido'),
                    'movitel_response' => $response
                ], 400);
            }
        } catch (\Exception $e) {
            Log::error('Exceção ao consultar transação: ' . $e->getMessage());
            return response()->json(['message' => 'Erro no servidor: ' . $e->getMessage()], 500);
        }
    }


}
