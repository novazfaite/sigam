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
    'URL_BASE_Home' => 'https://sigam.am.ac.mz/',
    'URL_BASE' => 'http://72.167.53.71/api/',
    //'URL_BASE' => 'https://apisiga.seranice.com/api/',
    'URL_CAMAPANY_DETAILS' => 'http://72.167.53.71/api/get_campany',
    //'URL_CAMAPANY_DETAILS' => 'https://apisiga.seranice.com/api/get_campany',
    'ABREVIATURA' => 'SIGAM',
    //'LOGIN_SUBMIT' => 'https://apisiga.seranice.com/api/login_submit',
    'LOGIN_SUBMIT' => 'http://72.167.53.71/api/login_submit',

    'TITULO'=>'ACADEMIA MILITAR "MARECHAL SAMORA MACHEL"',
    'SUBTITULO2'=>'DIRECÇÃO CIENTÍFICA',
    'SUBTITULO1'=>'DEPARTAMENTO DE CURSOS DE PÓS LABORAL',
    //-------------------------------------
    //EMAIL
    'EMAIL_HOST' => 'mail.smtp2go.com',
    'EMAIL_FROM' => 'SIGAM@seranice.com',
    'CC_EMAIL' => 'registoacademicodpl@gmail.com',
    'REGISTO_ACADEMICO'=>'REGISTO ACADÉMICO',
    'EMAIL_FROM_SENDER' => 'SIGAM@seranice.com',
    'EMAIL_PASS' => env('EMAIL_PASS'),
    'EMAIL_PORT' => 587,
    'EMAIL_Encripty' => 'TSL',
    'MAIL_FROM_NAME' => 'Sistema de Gestão Académica da Academia Militar - Cursos Pos-Laboral',
];
