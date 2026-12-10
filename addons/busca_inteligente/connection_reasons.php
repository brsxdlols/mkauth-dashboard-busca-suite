<?php
require_once __DIR__.'/../shared/json_compat.php';

require __DIR__.'/../shared/notification_bootstrap.php';
require_once __DIR__.'/../shared/installations.php';
require_once __DIR__.'/../shared/session_termination.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');
function termination_reply($status,$data){http_response_code($status);echo mka_json_response($data,JSON_UNESCAPED_UNICODE|mka_json_utf8_flag());exit;}
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET')termination_reply(405,array('error'=>'Método não permitido.'));
$operator=(string)(!empty($_SESSION['MKA_Usuario'])?$_SESSION['MKA_Usuario']:($_SESSION['MM_Usuario']??''));
if(!mka_installation_permission($conn,$operator,'perm_logcliente'))termination_reply(403,array('error'=>'Sem permissão para consultar conexões.'));
$login=$_GET['login']??null;
if(!is_string($login)||trim($login)===''||strlen($login)>255)termination_reply(422,array('error'=>'Login inválido.'));
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
try{termination_reply(200,array('items'=>mka_session_termination_payload(mka_session_termination_rows($conn,$operator,$login))));}
catch(DomainException $error){termination_reply(403,array('error'=>$error->getMessage()));}
catch(Throwable $error){error_log('Connection termination reasons unavailable.');termination_reply(503,array('error'=>'Motivos de encerramento indisponíveis.'));}
