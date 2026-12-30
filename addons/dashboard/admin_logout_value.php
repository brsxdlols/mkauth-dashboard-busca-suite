<?php
require __DIR__.'/../shared/notification_bootstrap.php';
header('Cache-Control: no-store, private');header('Content-Type: application/json; charset=utf-8');
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){http_response_code(405);header('Allow: GET');exit('{}');}
if(!permissao('perm_config')){http_response_code(403);exit('{}');}
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
try{
 $query=$conn->prepare("SELECT valor FROM sis_opcao WHERE nome='timelogout' LIMIT 2");
 $query->execute();$rows=$query->get_result()->fetch_all(MYSQLI_ASSOC);
 if(count($rows)!==1||!ctype_digit((string)$rows[0]['valor']))throw new RuntimeException('Unexpected native timeout');
 echo json_encode(array('minutes'=>(int)$rows[0]['valor']));
}catch(Throwable $e){http_response_code(503);echo '{}';}
