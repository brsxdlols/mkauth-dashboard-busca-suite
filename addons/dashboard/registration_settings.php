<?php
require __DIR__.'/../shared/notification_bootstrap.php';
header('Content-Type: text/html; charset=UTF-8');header('Cache-Control: no-store, private');
require_once __DIR__.'/pg_flags.php';
require_once __DIR__.'/registration_defaults.php';
require_once __DIR__.'/../shared/installations.php';
require_once __DIR__.'/../shared/support_attendance.php';
$operator=(string)(!empty($_SESSION['MKA_Usuario'])?$_SESSION['MKA_Usuario']:($_SESSION['MM_Usuario']??''));
if($operator===''||!mka_installation_permission($conn,$operator,'perm_config')||mka_attendance_scope($conn,$operator)!=='1=1'){http_response_code(403);exit('Sem permissão para configurar o Dashboard.');}
$canApplyExisting=mka_attendance_scope($conn,$operator)==='1=1';
if(empty($_SESSION['registration_defaults_csrf']))$_SESSION['registration_defaults_csrf']=bin2hex(random_bytes(32));
$message='';$error='';$registration=null;
try{
 if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
  $csrf=$_POST['csrf']??null;
  $valid=is_string($csrf)&&(hash_equals($_SESSION['registration_defaults_csrf'],$csrf)||(!empty($_SESSION['dashboard_pg_csrf'])&&hash_equals($_SESSION['dashboard_pg_csrf'],$csrf)));
  if(!$valid)throw new DomainException('Sessão expirada. Atualize a página.');
  $action=$_POST['action']??'save_simultaneous';
  if($action==='save_simultaneous'){mka_registration_save($conn,$operator,$_POST['simultaneous']??'',$_POST['revision']??'');$message='Padrão de acessos simultâneos salvo no servidor.';}
  elseif($action==='save'){mka_dashboard_pg_save($conn,$operator,$_POST['enabled']??'',$_POST['revision']??'');$message='Configuração salva no servidor.';}
  elseif($action==='apply'){
   if(!$canApplyExisting)throw new DomainException('Aplicação global requer acesso a todos os grupos de clientes.');
   if(($_POST['confirm']??'')!=='sim'||!ctype_digit((string)($_POST['expected']??'')))throw new InvalidArgumentException('Confirme a quantidade de clientes antes de aplicar.');
   $result=mka_dashboard_pg_apply($conn,$operator,(int)$_POST['expected']);$message=$result['changed'].' cliente(s) atualizado(s). Valores anteriores preservados no lote '.$result['batch'].'.';
  }elseif($action==='rollback'){if(!$canApplyExisting)throw new DomainException('Rollback global requer acesso a todos os grupos de clientes.');$result=mka_dashboard_pg_rollback($conn,$operator,$_POST['batch']??'');$message=$result['restored'].' cliente(s) restaurado(s); '.$result['preserved'].' registro(s) preservado(s) por alteração posterior ou exclusão.';}
  else throw new InvalidArgumentException('Ação inválida.');
 }
 $state=mka_dashboard_pg_status($conn);mka_registration_assert($conn);$registration=mka_registration_state($conn);
}catch(Throwable $exception){$error=$exception->getMessage();try{$state=mka_dashboard_pg_status($conn);}catch(Throwable $ignored){$state=null;}}
if($registration===null){try{$registration=mka_registration_state($conn);}catch(Throwable $ignored){}}
function registration_escape($value){return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function pg_escape($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Padrões de novos cadastros — Dashboard</title><style>body{margin:0;background:#fff;color:#18324b;font:15px/1.5 Arial}main{max-width:920px;margin:24px auto;padding:0 16px}section{background:#fff;border:1px solid #d6e1ee;border-radius:12px;padding:20px;margin:18px 0}h1{font-size:24px}h2{font-size:19px}button,a.button{display:inline-block;padding:10px 15px;border:1px solid #1762ca;border-radius:7px;background:#1762ca;color:#fff;text-decoration:none;cursor:pointer}button:disabled{opacity:.5;cursor:default}table{border-collapse:collapse;width:100%;font-size:13px}th,td{text-align:left;padding:8px;border-bottom:1px solid #e4ebf4}.success{color:#086b37}.error{color:#a41d1d}label{display:block;margin:12px 0}small{color:#50657b}</style></head><body><main>
<a href="cfg.php">← Configurações do Dashboard</a><h1>Padrões de novos cadastros</h1>
<?php if($message!==''){ ?><p class="success" role="status"><?=pg_escape($message)?></p><?php } ?>
<?php if($error!==''){ ?><p class="error" role="alert"><?=pg_escape($error)?></p><?php } ?>
<?php if($state){ ?>
<section id="pg-flags"><h2>PGCORTE e PGAVISO como “Sim”</h2><p>Quando ativado, o servidor mantém PGCORTE e PGAVISO como “Sim” em novos cadastros e atualizações de clientes, inclusive se um formulário enviar “Não”. A regra só atua quando o bloqueio nativo está habilitado; a opção “não exibir” é respeitada. Nas instalações novas, a manutenção automática vem ativada.</p>
<?php if(!$state['applicable']){ ?><p><strong>Bloqueio nativo como “não exibir” ou indisponível.</strong> A política fica suspensa: não força os campos, não acrescenta controles ao cadastro e não permite aplicar um lote.</p><?php } ?>
<form method="post"><input type="hidden" name="csrf" value="<?=pg_escape($_SESSION['registration_defaults_csrf'])?>"><input type="hidden" name="action" value="save"><input type="hidden" name="revision" value="<?=$state['revision']?>">
<label><input type="radio" name="enabled" value="sim" <?=$state['enabled']?'checked':''?>> Sim, manter automaticamente</label><label><input type="radio" name="enabled" value="nao" <?=!$state['enabled']?'checked':''?>> Não, respeitar os valores enviados</label><button>Salvar configuração</button></form>
<p><small>Esta opção pertence ao Dashboard e não depende do MySQL Guardian. Apenas os campos PGCORTE e PGAVISO são definidos pela política.</small></p></section>
<?php } ?>
<?php if($registration){ ?><section id="simultaneous"><h2>Acessos simultâneos: “Sim” nos novos clientes</h2><p>Quando ativado, o formulário marca “Sim” e o servidor grava “Sim” ao incluir um cliente, inclusive se o formulário enviar “Não”. A regra atua somente no cadastro inicial. Edições posteriores e clientes existentes mantêm seus valores.</p>
<form method="post"><input type="hidden" name="csrf" value="<?=registration_escape($_SESSION['registration_defaults_csrf'])?>"><input type="hidden" name="action" value="save_simultaneous"><input type="hidden" name="revision" value="<?=$registration['revision']?>"><label><input type="radio" name="simultaneous" value="sim" <?=$registration['simultaneous']?'checked':''?>> Sim, ativar para novos cadastros</label><label><input type="radio" name="simultaneous" value="nao" <?=!$registration['simultaneous']?'checked':''?>> Não, respeitar o valor enviado pelo cadastro</label><button>Salvar configuração</button></form><p>Esta opção vem <strong>desativada nas novas instalações</strong>. Atualizações preservam a escolha salva. Não há aplicação automática em lote nem alteração do limite de sessões de clientes existentes.</p></section><?php } ?>
<?php if($state){ ?>
<section><h2>Aplicar PGCORTE e PGAVISO aos clientes já cadastrados</h2><p><strong><?=$state['pending']?> cliente(s)</strong> estão com pelo menos um dos campos diferente de “Sim”, incluindo cadastros desativados. A aplicação altera somente PGCORTE e PGAVISO e registra os valores anteriores para rollback.</p>
<form method="post"><input type="hidden" name="csrf" value="<?=pg_escape($_SESSION['registration_defaults_csrf'])?>"><input type="hidden" name="action" value="apply"><input type="hidden" name="expected" value="<?=$state['pending']?>"><label><input type="checkbox" name="confirm" value="sim" required> Confirmo aplicar “Sim” aos dois campos nesses <?=$state['pending']?> cliente(s).</label><button <?=$state['pending']===0||!$state['applicable']?'disabled':''?>>Aplicar aos clientes cadastrados</button></form></section>
<section><h2>Aplicações e rollback de PGCORTE e PGAVISO</h2><p>Desative a manutenção automática antes de restaurar um lote. O rollback preserva clientes cujos dois campos tenham sido alterados depois da aplicação.</p><div style="overflow:auto"><table><thead><tr><th>Data / operador</th><th>Clientes</th><th>Estado</th><th>Restaurar valores anteriores</th></tr></thead><tbody>
<?php foreach($state['batches'] as $batch){ ?><tr><td><?=pg_escape($batch['created_at'])?><br><?=pg_escape($batch['operator'])?></td><td><?=(int)$batch['changed_count']?></td><td><?=pg_escape(array('applied'=>'Aplicado','partial'=>'Rollback parcial','rolled_back'=>'Restaurado')[$batch['status']]??$batch['status'])?></td><td><?php if(in_array($batch['status'],array('applied','partial'),true)){ ?><form method="post"><input type="hidden" name="csrf" value="<?=pg_escape($_SESSION['registration_defaults_csrf'])?>"><input type="hidden" name="action" value="rollback"><input type="hidden" name="batch" value="<?=pg_escape($batch['batch'])?>"><button <?=$state['enabled']?'disabled':''?>>Restaurar lote</button></form><?php } ?></td></tr><?php } ?>
</tbody></table></div></section><?php } ?></main></body></html>
