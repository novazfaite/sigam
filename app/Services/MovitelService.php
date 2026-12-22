<?php

namespace App\Services;

use SoapClient;
use SoapFault;
use SimpleXMLElement;
use Illuminate\Support\Str; // Para gerar transId

class MovitelService
{
    protected $client;
    protected $config;

    public function __construct()
    {
        $this->config = config('movitel');
        try {
            $this->client = new SoapClient($this->config['api_url'], $this->config['options']);
        } catch (SoapFault $e) {
            // Logar o erro ou lançar uma exceção customizada
            throw new \Exception("Falha ao conectar ao serviço SOAP da Movitel: " . $e->getMessage());
        }
    }

    private function buildParams(array $paramsArray): array
    {
        $soapParams = [];
        foreach ($paramsArray as $name => $value) {
            $soapParams[] = ['name' => $name, 'value' => $value];
        }
        return $soapParams;
    }

    private function makeRequest(string $wscode, array $params = [])
    {
        $input = [
            'username' => $this->config['username'],
            'password' => $this->config['password'],
            'wscode' => $wscode,
            'param' => $this->buildParams($params)
            // 'rawData' => '' // Se fosse usar rawData
        ];

        try {
            // A chamada da função real pode variar dependendo do WSDL.
            // 'gwOperation' é o nome da operação no WSDL, conforme a documentação.
            $response = $this->client->__soapCall('gwOperation', [['Input' => $input]]);

            if (isset($response->Result)) {
                $result = $response->Result;
                // A tag 'original' pode conter XML dentro de CDATA
                if (isset($result->original) && !empty($result->original)) {
                    // Tentar carregar o XML de dentro do CDATA
                    // É importante verificar se o conteúdo de 'original' é realmente XML
                    // e não uma string simples, dependendo da resposta da API.
                    // A documentação sugere que 'original' contém XML.
                    libxml_use_internal_errors(true); // Suprime erros de XML malformado e permite tratamento
                    $originalXml = simplexml_load_string((string)$result->original);
                    if ($originalXml === false) {
                        // Se não for XML válido, trate 'original' como string ou logue o erro
                        $errors = libxml_get_errors(); // Obter erros de parsing
                        // Logar $errors
                        libxml_clear_errors();
                        // Deixar $originalData como string se não for XML
                        $result->originalData = (string)$result->original;
                    } else {
                         $result->originalData = $originalXml;
                    }
                }
                return $result;
            }
            throw new \Exception('Resposta inesperada da API Movitel.');

        } catch (SoapFault $e) {
            // Você pode querer logar $this->client->__getLastRequest() e $this->client->__getLastResponse()
            // se 'trace' => 1 estiver habilitado nas opções do SoapClient.
            Log::error('Movitel SOAP Fault: ' . $e->getMessage(), [
                'request' => $this->client->__getLastRequest(),
                'response' => $this->client->__getLastResponse(),
            ]);
            throw new \Exception("Erro na chamada SOAP para Movitel ({$wscode}): " . $e->getMessage());
        }
    }

    public function pushUssdMessage(string $msisdn, string $smsContent, float $amount, string $refNo, string $language = 'pt')
    {
        $transId = (string) Str::uuid(); // Gere um ID único para sua transação
        $params = [
            'partnerCode' => $this->config['partner_code'],
            'msisdn' => $msisdn,
            'smsContent' => $smsContent,
            'transAmount' => (string) $amount,
            'transId' => $transId, // SEU ID de transação
            'language' => $language,
            'refNo' => $refNo ?: $transId, // Seu número de referência
            'key' => $this->config['key'],
        ];
        // Guarde $transId no seu banco de dados associado à sua operação interna.
        // Ele será usado no callback e para consultas futuras.
        return $this->makeRequest('pushUssdMessage', $params);
    }

    public function queryTransactionStatus(string $clientTransId, string $transType)
    {
        $params = [
            'partnerCode' => $this->config['partner_code'],
            'transId' => $clientTransId, // O transId que você enviou na requisição original
            'transType' => $transType, // Ex: C2B, B2C, QUERY_TXN
            'key' => $this->config['key'],
        ];
        return $this->makeRequest('pushUssdQueryTrans', $params);
    }

    public function disbursementB2C(string $msisdn, string $remark, float $amount)
    {
        $transId = (string) Str::uuid();
        $params = [
            'partnerCode' => $this->config['partner_code'], // Pode ser diferente para B2C, ex: "00204"
            'msisdn' => $msisdn,
            'smsContent' => $remark,
            'transAmount' => (string) $amount,
            'transId' => $transId,
            'key' => $this->config['key'],
        ];
        return $this->makeRequest('pushUssdDisbursementB2C', $params);
    }

    public function getBeneficiaryName(string $msisdn)
    {
        $transId = (string) Str::uuid();
        $params = [
            'transId' => $transId,
            'partnerCode' => $this->config['partner_code'],
            'msisdn' => $msisdn,
            'key' => $this->config['key'],
        ];
        return $this->makeRequest('queryBeneficiaryName', $params);
    }

    public function checkAccountBalance()
    {
        $transId = (string) Str::uuid();
        $params = [
            'transId' => $transId,
            'partnerCode' => $this->config['partner_code'],
            'key' => $this->config['key'],
        ];
        return $this->makeRequest('queryAccountBalance', $params);
    }
}