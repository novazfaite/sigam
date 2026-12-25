<?php

return [
    'api_url' => env('MOVITEL_API_URL'),
    'username' => env('MOVITEL_USERNAME'),
    'password' => env('MOVITEL_PASSWORD'),
    'partner_code' => env('MOVITEL_PARTNER_CODE'),
    'key' => env('MOVITEL_KEY'),
    'options' => [ // Opções para SoapClient
        'trace' => 1, // Habilita tracing para debug
        'exceptions' => true, // Lança exceções em caso de falhas SOAP
        // Os comandos Artisan também carregam a configuração quando o PHP de consola não tem SOAP.
        'cache_wsdl' => defined('WSDL_CACHE_NONE') ? WSDL_CACHE_NONE : 0,
        'connection_timeout' => 65, // Ajustar conforme necessidade (PushMessage espera 60s)
        // 'stream_context' => stream_context_create([
        //     'ssl' => [
        //         'verify_peer' => false, // Apenas se necessário e com cautela
        //         'verify_peer_name' => false,
        //     ]
        // ]),
    ]
];