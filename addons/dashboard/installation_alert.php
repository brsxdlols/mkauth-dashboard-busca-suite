<?php
require_once __DIR__.'/../shared/json_compat.php';

require_once __DIR__.'/website_request_dates.php';
ob_start();require __DIR__.'/config.php';ob_end_clean();header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
if(!permissao('perm_instalacao')){http_response_code(403);exit(json_encode(array('success'=>false)));}if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){http_response_code(405);exit;}
session_write_close();
try{$q=$conn->prepare("SELECT COUNT(*) AS total FROM sis_solic WHERE status='aberto' AND (datainst<=? OR visita<=? OR datainst IS NULL)");$q->bind_param('ss',$nova_data_1,$nova_data_1);$q->execute();$total=(int)$q->get_result()->fetch_assoc()['total'];$latest=null;if($total){$q=$conn->prepare("SELECT uuid_solic,nome,login,processamento FROM sis_solic WHERE status='aberto' AND (datainst<=? OR visita<=? OR datainst IS NULL) ORDER BY processamento DESC,datainst LIMIT 1");$q->bind_param('ss',$nova_data_1,$nova_data_1);$q->execute();$row=$q->get_result()->fetch_assoc();if($row)$latest=array('uuid'=>$row['uuid_solic'],'name'=>trim((string)$row['nome']),'login'=>trim((string)$row['login']),'date'=>mka_website_request_date($conn,$row['uuid_solic'],$row['processamento']));}echo mka_json_response(array('success'=>true,'total'=>$total,'latest'=>$latest),JSON_UNESCAPED_UNICODE|mka_json_utf8_flag());}catch(Throwable $e){http_response_code(503);echo json_encode(array('success'=>false));}
