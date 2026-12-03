<?php
require __DIR__.'/../shared/notification_bootstrap.php';
require_once __DIR__.'/../shared/installations.php';
require_once __DIR__.'/../shared/support_attendance.php';
require_once __DIR__.'/registration_defaults.php';
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: no-store, private');
$operator=(string)(!empty($_SESSION['MKA_Usuario'])?$_SESSION['MKA_Usuario']:($_SESSION['MM_Usuario']??''));
if(!mka_installation_permission($conn,$operator,'perm_config')||mka_attendance_scope($conn,$operator)!=='1=1'){http_response_code(403);exit('A configuração geral requer permissão de configuração e acesso a todos os grupos.');}
if(empty($_SESSION['registration_defaults_csrf']))$_SESSION['registration_defaults_csrf']=bin2hex(random_bytes(32));
$error='';$message='';$state=null;
try{
 if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
  if(!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['registration_defaults_csrf'],$_POST['csrf']))throw new DomainException('Sessão expirada. Atualize a página.');
  mka_registration_save($conn,$operator,$_POST['simultaneous']??'',$_POST['revision']??'');$message='Configuração salva no servidor.';
 }
 mka_registration_assert($conn);$state=mka_registration_state($conn);
}catch(Throwable $e){$error=$e->getMessage();try{$state=mka_registration_state($conn);}catch(Throwable $ignored){}}
function registration_escape($value){return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Padrões de novos cadastros</title><style>body{margin:0;background:#fff;color:#18324b;font:15px/1.6 system-ui,sans-serif}main{max-width:850px;margin:24px auto;padding:0 18px}section{border:1px solid #d6e1ee;border-radius:12px;padding:22px;margin:18px 0}h1{font-size:25px}h2{font-size:19px}label{display:block;margin:15px 0}button{padding:11px 16px;border:0;border-radius:6px;background:#1762ca;color:#fff;font:inherit;cursor:pointer}.success{color:#086b37}.error{color:#a41d1d}a{color:#1762ca}</style></head><body><main><a href="cfg.php">← Configurações gerais do Dashboard</a><h1>Padrões de novos cadastros</h1>
<?php if($message!==''){ ?><p class="success" role="status"><?=registration_escape($message)?></p><?php } ?><?php if($error!==''){ ?><p class="error" role="alert"><?=registration_escape($error)?></p><?php } ?>
<?php if($state){ ?><section><h2>Acessos simultâneos: “Sim” nos novos clientes</h2><p>Quando ativado, o formulário marca “Sim” e o servidor grava “Sim” ao incluir um cliente, inclusive se o formulário enviar “Não”. A regra atua somente no cadastro inicial. Edições posteriores e clientes existentes mantêm seus valores.</p>
<form method="post"><input type="hidden" name="csrf" value="<?=registration_escape($_SESSION['registration_defaults_csrf'])?>"><input type="hidden" name="revision" value="<?=$state['revision']?>"><label><input type="radio" name="simultaneous" value="sim" <?=$state['simultaneous']?'checked':''?>> Sim, ativar para novos cadastros</label><label><input type="radio" name="simultaneous" value="nao" <?=!$state['simultaneous']?'checked':''?>> Não, respeitar o valor enviado pelo cadastro</label><button>Salvar configuração</button></form><p>Esta opção vem <strong>desativada nas novas instalações</strong>. Atualizações preservam a escolha salva. Não há aplicação automática em lote nem alteração do limite de sessões de clientes existentes.</p></section><?php } ?></main></body></html>
