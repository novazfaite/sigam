<?php
return [
    'api_host'              => env('MPESA_API_HOST', 'api.sandbox.vm.co.mz'),
    'public_key'            => env('MPESA_PUBLIC_KEY'),
    'api_key'               => env('MPESA_API_KEY'),
    'origin'                => env('MPESA_ORIGIN', '*'),
    'verifySSL'             => true,
    'service_provider_code' => env('MPESA_PROVIDER_NUMBER', '171717'),
    'initiator_identifier'  => env('MPESA_INITIATOR_IDENTIFIER'),
    'security_credential'   => env('MPESA_SECURITY_CREDENTIAL'),

    'c2b_endpoint'          => env('MPESA_C2B_ENDPOINT', ':18352/ipg/v1x/c2bPayment/singleStage/'),
    'c2b_callback_url' => env('MPESA_C2B_CALLBACK_URL', 'http://siga.seranice.com/callback/c2b'),
    'b2c_endpoint'          => env('MPESA_B2C_ENDPOINT', ':18345/ipg/v1x/b2cPayment/'),
    'query_endpoint'        => env('MPESA_Query_ENDPOINT', ':18353/ipg/v1x/queryTransactionStatus/'),
    'reversal_endpoint'     => env('MPESA_Reversal_ENDPOINT', ':18354/ipg/v1x/reversal/'),


    'c2b_method'            => env('MPESA_C2B_METHOD', 'POST'),
    'b2c_method'            => env('MPESA_B2C_METHOD', 'POST'),
    'query_method'          => env('MPESA_Query_METHOD', 'GET'),
    'reversal_method'       => env('MPESA_Reversal_METHOD', 'PUT'),
];
