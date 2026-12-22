<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
// Importe seu Model de Transação se tiver um
// use App\Models\Transaction;

class MovitelCallbackController extends Controller
{
    public function handleCallback(Request $request)
    {
        $payload = $request->all();
        Log::info('Movitel Callback Recebido:', $payload);

        // Payload esperado (conforme documentação, pág 13):
        // {
        //   "reqeustId": "String", (Note o typo "reqeustId" na documentação)
        //   "transId": "String",   (SEU transId)
        //   "refNo": "String",     (SEU refNo)
        //   "errorCode": "String", (Código de status da transação e-Mola, ex: 0, 11, 12...)
        //   "message": "String"
        // }

        // Valide o payload se necessário (ex: verificar se os campos existem)

        $requestId = $payload['reqeustId'] ?? null; // Cuidado com o typo
        $clientTransId = $payload['transId'] ?? null;
        $refNo = $payload['refNo'] ?? null;
        $eMolaErrorCode = $payload['errorCode'] ?? null;
        $eMolaMessage = $payload['message'] ?? null;

        // TODO: Lógica de negócio aqui
        // 1. Encontre a transação no seu banco de dados usando $clientTransId ou $requestId.
        //    (Você deve ter guardado o requestId retornado pela chamada original de pushUssdMessage)
        // 2. Atualize o status da sua transação com base em $eMolaErrorCode.
        //    Consulte a página 17 para o significado dos códigos (0, 11, 12, etc.)
        //    Ex: Se $eMolaErrorCode == '0', a transação foi aprovada pelo cliente.
        //        Se $eMolaErrorCode == '11', o cliente não digitou o PIN.

        // Exemplo:
        // $transaction = Transaction::where('emola_request_id', $requestId)
        //                         ->orWhere('client_transaction_id', $clientTransId)
        //                         ->first();
        // if ($transaction) {
        //     if ($eMolaErrorCode == '0') {
        //         $transaction->status = 'completed';
        //         // Liberar produto/serviço
        //     } else {
        //         $transaction->status = 'failed';
        //         $transaction->failure_reason = $eMolaMessage . " (Code: " . $eMolaErrorCode . ")";
        //     }
        //     $transaction->save();
        // } else {
        //     Log::warning('Callback da Movitel para transação não encontrada.', $payload);
        // }

        // Responda à Movitel que o callback foi recebido com sucesso.
        return response()->json(['ResponseCode' => '0', 'ResponseMessage' => 'Callback received']);
    }
}