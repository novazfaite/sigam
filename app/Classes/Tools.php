<?php

namespace App\Classes;

use chillerlan\QRCode\QRCode;
use DateTime;
use Endroid\QrCode\QrCode as QrCodeQrCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


class Tools
{
  public static function checksession()
  {
   return session()->has('user');
  }
public static function qrcode_generete($string){
    /* $qrCode = QrCodeQrCode::size(300)->generate($string);

        return response($qrCode)->header('Content-Type', 'image/svg+xml'); */
/*     $qrCode = new QrCodeQrCode();
$qrCode
    ->setText('Life is too short to be generating QR codes')
    ->setSize(300)
    ->setPadding(10)
    ->setErrorCorrection('high')
    ->setForegroundColor(array('r' => 0, 'g' => 0, 'b' => 0, 'a' => 0))
    ->setBackgroundColor(array('r' => 255, 'g' => 255, 'b' => 255, 'a' => 0))
    ->setLabel('Scan the code')
    ->setLabelFontSize(16)
    ->setImageType(QrCode::IMAGE_TYPE_PNG)
;

// now we can directly output the qrcode
header('Content-Type: '.$qrCode->getContentType());
$qrCode->render(); */

// or create a response object
//$response = new Response($qrCode->get(), 200, array('Content-Type' => $qrCode->getContentType()));


$data = 'otpauth://totp/test?secret=B3JX4VCVJDVNXNZ5&issuer=chillerlan.net';

// quick and simple:
return '<img src="'.(new QRCode())->render($string).'" alt="QR Code" />';
}


  public static function criarStamp()
  {
    //criar hasher
    $d = new DateTime();
    /* vai ter que cricar uma variavel ou contante denominado abreviatura */
    $chars = substr($d->format(".u"), 4, 3) . 'D' . date('Y') . date('m') . 'constants.ABREVIATURA' . date('d') . date('H') . date('i') . date('s') . date('d') . date('m') . date('Y');
    return $chars;
  }

  //--------------------------------------------------------------------------
  public static function SMSToken()
  {
    return rand(100000, 999999);
  }
  public static function aesEncriptar($valor)
  {
    return bin2hex(openssl_encrypt($valor, 'aes-256-cbc', 'xSWxPUpIS6nx3fMHkXupN5UWE7krcHO5', OPENSSL_RAW_DATA, 'hAG1cWT4AjBE3eRG'));
  }
  //==========================================================
  public static function aesDesencriptar($valor)
  {
    //verificar se a chave e valida
    if (strlen($valor) % 2 != 0) { // se o resto da divisao for diferente de zero
      return null;
    }
    return openssl_decrypt(hex2bin($valor), 'aes-256-cbc', 'xSWxPUpIS6nx3fMHkXupN5UWE7krcHO5', OPENSSL_RAW_DATA, 'hAG1cWT4AjBE3eRG');
  }

  public static function log($level, $messege, $email = '')
  {
    if (empty($email)) {
      if (!empty(session('login'))) {

        $email = session('login');
      } else {
        $email = session('email');
      }
    }
    if (session()->has('login')) {
      $messege = '[' .  $email . '] - ' . $messege;
    } else {
      $messege = '[ N/A ] - ' . $messege;
    }

    Log::channel('main')->$level($messege);
  }


  public static function alert($tipo, $mensagem, $titulo)
  {
      ?>
    <script type="text/javascript">
      Swal.fire({
        icon: "<?= $tipo ?>",
        type: "<?= $tipo ?>",
        title: "<?= $titulo ?>",
        text: "<?= $mensagem ?>",
        showConfirmButton: false,
        timer: 6000
      });
    </script>
      <?php
    session()->forget($tipo);
  }
public static function peurl()
{

    $str_result = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';

    return substr(str_shuffle($str_result),0, 50);
}

}
