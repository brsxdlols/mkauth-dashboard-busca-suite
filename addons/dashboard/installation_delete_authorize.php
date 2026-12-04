<?php
require __DIR__.'/../shared/notification_bootstrap.php';
require_once __DIR__.'/../shared/installations.php';
require_once __DIR__.'/../shared/installation_delete.php';
require_once __DIR__.'/../shared/ramal_api_access.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');
try{
 $actor=(string)($_SESSION['MKA_Usuario']??($_SESSION['MM_Usuario']??''));
 if(!mka_installation_permission($conn,$actor,'perm_instalacao')||!mka_installation_permission($conn,$actor,'perm_instDeletar'))throw new RuntimeException('Sem permissão para excluir solicitações.');
 if(empty($_SESSION['installation_delete_csrf']))$_SESSION['installation_delete_csrf']=bin2hex(random_bytes(32));
 if($_SERVER['REQUEST_METHOD']==='GET'){echo json_encode(array('csrf'=>$_SESSION['installation_delete_csrf'],'actor'=>$actor));exit;}
 if($_SERVER['REQUEST_METHOD']!=='POST'||!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['installation_delete_csrf'],$_POST['csrf']))throw new RuntimeException('Atualize a página e tente novamente.');
 list($id,$uuid)=mka_installation_delete_selection($_POST);
 $scope=mka_installation_scope($conn,$actor,mka_installation_permission($conn,$actor,'perm_instTodosUsuarios'));
 $q=$conn->prepare('SELECT s.id FROM sis_solic s WHERE s.id=? AND s.uuid_solic=? AND '.mka_installation_where($scope));$q->bind_param('is',$id,$uuid);$q->execute();if(!$q->get_result()->fetch_row())throw new RuntimeException('Solicitação indisponível ou fora do seu acesso.');
 $manifest=mka_ramal_password_manifest();if(!$manifest)throw new RuntimeException('Validação nativa de senha indisponível. Atualize a instalação.');
 $password=$_POST['password']??null;if(!is_string($password)||$password==='')throw new RuntimeException('Informe a senha do usuário logado.');
 $ticket=mka_ramal_rate_begin(dirname(__DIR__,3).'/dados/suite-ramal-password/rate-limits',$actor.':installation-delete');$valid=false;
 try{
  $q=$conn->prepare('SELECT sha,ativo,validade FROM sis_acesso WHERE login=? LIMIT 1');$q->bind_param('s',$actor);$q->execute();$user=$q->get_result()->fetch_assoc();
  $valid=$user&&$user['ativo']==='sim'&&(!$user['validade']||strtotime($user['validade'])>=strtotime(date('Y-m-d')))&&mka_ramal_verify_operator_password($password,(string)$user['sha'],$manifest['verify_method']);
 }finally{mka_ramal_rate_end($ticket,$valid);unset($password,$_POST['password']);}
 if(!$valid)throw new RuntimeException('Senha do usuário logado incorreta.');
 $grants=$_SESSION['installation_delete_grants']??array();foreach($grants as $key=>$grant)if(($grant['expires']??0)<time())unset($grants[$key]);
 if(count($grants)>=5)$grants=array_slice($grants,-4,null,true);
 $token=bin2hex(random_bytes(32));$grants[hash('sha256',$token)]=array('actor'=>$actor,'selection'=>array($id,$uuid),'expires'=>time()+90);$_SESSION['installation_delete_grants']=$grants;
 echo json_encode(array('ok'=>true,'grant'=>$token));
}catch(Throwable $e){http_response_code(403);echo json_encode(array('ok'=>false,'error'=>$e instanceof RuntimeException?$e->getMessage():'Não foi possível confirmar a exclusão.'));}
