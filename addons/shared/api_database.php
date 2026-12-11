<?php
if(!defined('MKA_ADMIN_NATIVE_API_AUTHENTICATED')||!MKA_ADMIN_NATIVE_API_AUTHENTICATED){http_response_code(404);header('Content-Type: application/json; charset=utf-8');echo '{"code":"not_an_api_entrypoint"}';exit;}
// Minimal database/permission layer for authenticated JSON endpoints.
// No layout migrations, full user lists, preview writes or presentation helpers.
require_once __DIR__.'/json_compat.php';
require_once __DIR__.'/api_permissions.php';
try{$conn=@mysqli_connect('127.0.0.1','root','vertrigo','mkradius');}catch(Throwable $error){$conn=false;}
if(!$conn){http_response_code(503);header('Content-Type: application/json; charset=utf-8');echo '{"error":"Servico temporariamente indisponivel."}';exit;}
mysqli_set_charset($conn,'utf8mb4');
$mkaApiActor=(string)(!empty($_SESSION['MKA_Usuario'])?$_SESSION['MKA_Usuario']:($_SESSION['MM_Usuario']??''));
$mkaPollScope=$_SESSION['suite_poll_scope']??null;
if(is_string($mkaPollScope)&&preg_match('/^[a-f0-9]{32}$/D',$mkaPollScope))header('X-MKA-Poll-Scope: '.hash('sha256',$mkaApiActor.'|'.$mkaPollScope));
if(!function_exists('permissao')){
 function permissao($permission){global $conn,$mkaApiActor;return mka_api_permission($conn,$mkaApiActor,$permission);}
}
