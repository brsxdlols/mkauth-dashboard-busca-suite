<?php
require __DIR__.'/../shared/notification_bootstrap.php';
require_once __DIR__.'/pg_flags.php';
require_once __DIR__.'/registration_defaults.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){http_response_code(405);exit;}
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
try{
 $row=$conn->query('SELECT enabled FROM suite_dashboard_pg_settings WHERE id=1')->fetch_assoc();
 if(!$row)throw new RuntimeException('Missing Dashboard policy');
 $native=mka_dashboard_pg_native_state($conn);
 $registration=mka_registration_state($conn);
 echo json_encode(array('enabled'=>(bool)$row['enabled']&&$native['applicable'],'simultaneous'=>$registration['simultaneous']));
}catch(Throwable $error){http_response_code(503);echo json_encode(array('error'=>'Configuração indisponível.'));}
