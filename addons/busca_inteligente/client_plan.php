<?php
require __DIR__.'/../shared/notification_bootstrap.php';
require_once __DIR__.'/../shared/installations.php';
require_once __DIR__.'/../shared/support_attendance.php';
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, private');
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){http_response_code(405);exit('Somente consulta.');}
$operator=(string)($_SESSION['MKA_Usuario']??$_SESSION['MM_Usuario']??'');
if(!mka_installation_permission($conn,$operator,'perm_clientes')&&!mka_installation_permission($conn,$operator,'perm_clifin')){http_response_code(403);exit('Sem permissão para consultar o cadastro.');}
$uuid=$_GET['uuid']??'';
if(!is_string($uuid)||!preg_match('/^[A-Za-z0-9-]{16,64}$/D',$uuid)){http_response_code(422);exit('Cliente inválido.');}
$canPrice=mka_installation_permission($conn,$operator,'perm_clifin')||mka_installation_permission($conn,$operator,'perm_planos');
session_write_close();
$conn->set_charset('utf8mb4');
$scope=mka_attendance_scope($conn,$operator);
$q=$conn->prepare("SELECT c.plano,c.desconto,c.acrescimo FROM sis_cliente c WHERE c.uuid_cliente=? AND ($scope) LIMIT 1");
$q->bind_param('s',$uuid);$q->execute();$client=$q->get_result()->fetch_assoc();$q->close();
if(!$client){http_response_code(404);exit('Cliente não encontrado nos grupos permitidos.');}
$q=$conn->prepare('SELECT * FROM sis_plano WHERE nome=? LIMIT 1');$q->bind_param('s',$client['plano']);$q->execute();$plan=$q->get_result()->fetch_assoc();$q->close();
if(!$plan){http_response_code(404);exit('Plano não encontrado no cadastro de planos.');}
function planEscape($text){return htmlspecialchars((string)$text,ENT_QUOTES,'UTF-8');}
function planMoney($value){$value=trim((string)$value);if(strpos($value,',')!==false)$value=str_replace(',','.',str_replace('.','',$value));return 'R$ '.number_format((float)$value,2,',','.');}
$fields=array('veldown'=>'Velocidade de download','velup'=>'Velocidade de upload','gardown'=>'Garantia de download','garup'=>'Garantia de upload','burst'=>'Burst','maxdown'=>'Download máximo (burst)','maxup'=>'Upload máximo (burst)','desadown'=>'Limite de download (burst)','desaup'=>'Limite de upload (burst)','tempodown'=>'Tempo de download (burst)','tempoup'=>'Tempo de upload (burst)','prioridade'=>'Prioridade','pool'=>'Pool de endereços','tipo'=>'Tipo','tecnologia'=>'Tecnologia','ipv6a'=>'IPv6 — configuração A','ipv6b'=>'IPv6 — configuração B');
$primary=array('veldown','velup','prioridade','tipo','tecnologia','pool','ipv6a','ipv6b');
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Configurações do plano</title><style>
*{box-sizing:border-box}body{margin:0;padding:14px;background:#f5f8fc;color:#23415b;font:13px/1.4 system-ui}h1{font-size:20px;margin:0 0 10px}.price,.description{padding:11px 14px;background:white;border:1px solid #d8e4f2;border-radius:10px;margin-bottom:0}.price strong{display:block;color:#1268db;font-size:24px}.price p{margin:5px 0;color:#61758a}.overview{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px}.overview:has(>section:only-child){grid-template-columns:1fr}.grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}.field{padding:9px 11px;border:1px solid #d8e4f2;background:#fff;border-radius:9px;overflow-wrap:anywhere}.field span{display:block;color:#64748b;font-size:11px}.field strong{display:block;margin-top:4px}.foot{font-size:12px;color:#64748b}@media(max-width:800px){.grid{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:550px){.overview{grid-template-columns:1fr}.grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:360px){.grid{grid-template-columns:1fr}}
.mobile-advanced{display:none}@media(max-width:550px){body{padding:10px;font-size:12px}.price,.description{padding:10px 12px}.price strong{font-size:22px}.grid{gap:6px}.field{padding:7px 9px}.main-grid>.is-advanced{display:none}.mobile-advanced{display:block;margin-top:10px}.mobile-advanced summary{padding:9px 0;color:#1268db;font-weight:600;cursor:pointer}.foot{font-size:11px}.description{line-height:1.3}}
</style></head><body><h1><?=planEscape($plan['nome'])?></h1>
<div class="overview"><?php if($canPrice){?><section class="price"><span>Valor cadastrado do plano</span><strong><?=planEscape(planMoney($plan['valor']))?></strong><p>Desconto no cadastro do cliente: <?=planEscape(planMoney($client['desconto']))?> · Acréscimo: <?=planEscape(planMoney($client['acrescimo']))?></p><p>As faturas podem incluir serviços, produtos e outros ajustes.</p></section><?php } ?>
<?php if(trim((string)($plan['descricao']??''))!==''){?><section class="description"><b>Descrição</b><div><?=nl2br(planEscape(strip_tags($plan['descricao'])))?></div></section><?php } ?>
</div><div class="grid main-grid"><?php foreach($fields as$key=>$label){if(!array_key_exists($key,$plan)||trim((string)$plan[$key])==='')continue;?><div class="field<?=in_array($key,$primary,true)?'':' is-advanced'?>"><span><?=planEscape($label)?></span><strong><?=planEscape($plan[$key])?></strong></div><?php } ?></div><details class="mobile-advanced"><summary>Configurações avançadas</summary><div class="grid"><?php foreach($fields as$key=>$label){if(in_array($key,$primary,true)||!array_key_exists($key,$plan)||trim((string)$plan[$key])==='')continue;?><div class="field"><span><?=planEscape($label)?></span><strong><?=planEscape($plan[$key])?></strong></div><?php } ?></div></details><p class="foot">Configurações do plano vinculado ao cliente, conforme cadastradas no MK-AUTH. Somente consulta.</p></body></html>
