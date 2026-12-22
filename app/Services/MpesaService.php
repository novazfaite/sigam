<?php

namespace App\Services;

use Samuelbie\Mpesa\Transaction;
use Exception;

class MpesaService
{
    protected $mpesa;

    public function __construct()
    {
        $this->mpesa = new Transaction();
    }

    /**
     * Coleta (C2B) - Inicia uma transação de coleta
     *
     * @param float $amount
     * @param string $msisdn
     * @param string $reference
     * @param string $third_party_reference
     * @return object
     * @throws Exception
     */
    public function c2b(float $amount, string $msisdn, string $reference, string $third_party_reference)
    {
        try {
            return $this->mpesa->c2b($amount, $msisdn, $reference, $third_party_reference);
        } catch (Exception $e) {
            throw new Exception("Erro ao realizar a transação C2B: " . $e->getMessage());
        }
    }

    /**
     * Transferência para Cliente (B2C) - Inicia uma transferência para um cliente
     *
     * @param float $amount
     * @param string $msisdn
     * @param string $reference
     * @param string $third_party_reference
     * @return object
     * @throws Exception
     */
    public function b2c(float $amount, string $msisdn, string $reference, string $third_party_reference)
    {
        try {
            return $this->mpesa->b2c($amount, $msisdn, $reference, $third_party_reference);
        } catch (Exception $e) {
            throw new Exception("Erro ao realizar a transação B2C: " . $e->getMessage());
        }
    }

    /**
     * Consulta de Transação - Verifica o status de uma transação
     *
     * @param string $query_reference
     * @param string $third_party_reference
     * @return object
     * @throws Exception
     */
    public function query(string $query_reference, string $third_party_reference)
    {
        try {
            return $this->mpesa->query($query_reference, $third_party_reference);
        } catch (Exception $e) {
            throw new Exception("Erro ao consultar o status da transação: " . $e->getMessage());
        }
    }

    /**
     * Reverção (Reversal) - Reverte uma transação
     *
     * @param float $amount
     * @param string $transaction_id
     * @param string $third_party_reference
     * @return object
     * @throws Exception
     */
    public function reversal(float $amount, string $transaction_id, string $third_party_reference)
    {
        try {
            return $this->mpesa->reversal($amount, $transaction_id, $third_party_reference);
        } catch (Exception $e) {
            throw new Exception("Erro ao reverter a transação: " . $e->getMessage());
        }
    }
}
