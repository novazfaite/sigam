<?php



if (10 < date('d') && date('d') < 20)
    $entidade = '70941';
else
    $entidade = '70940';

return [
    'VERSAO' => 'v1.0.0',
    'MYSQL_HOST' => 'localhost',
    'MYSQL_DB' => 'privatearea',
    'MYSQL_USER' => 'user_privatearea',
    'MYSQL_PASS' => env('MYSQL_PASS'),
    'DB_PORT' => '3306',
    'ENTIDADE' => $entidade,
    'PDF_PATH' => public_path() . '/pdfs/',
    'URL_BASE_Home' => env('URL_BASE_Home'),
    'URL_BASE' => env('URL_BASE'),
    'URL_CAMAPANY_DETAILS' =>env('URL_CAMAPANY_DETAILS'),
    'ABREVIATURA' => env('ABREVIATURA'),
    'LOGIN_SUBMIT' => env('LOGIN_SUBMIT'),
    'TITULO'=>env('TITULO'),
    'SUBTITULO2'=>env('SUBTITULO2'),
    'SUBTITULO1'=>env('SUBTITULO1'),
    //-------------------------------------
    //EMAIL
    'EMAIL_HOST' => env('EMAIL_HOST'),
    'EMAIL_FROM' => env('EMAIL_FROM'),
    'CC_EMAIL' => env('CC_EMAIL'),
    'REGISTO_ACADEMICO'=>env('REGISTO_ACADEMICO'),
    'EMAIL_FROM_SENDER' => env('EMAIL_FROM_SENDER'),
    'EMAIL_PASS' => env('EMAIL_PASS'),
    'EMAIL_PORT' => env('EMAIL_PORT'),
    'EMAIL_Encripty' => env('EMAIL_Encripty'),
    'MAIL_FROM_NAME' => env('MAIL_FROM_NAME'),
];
