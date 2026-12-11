<?php
// Isolated CLI fixture only; session files live in a disposable test directory.
$base=$argv[1];$action=$argv[2];$method=$argv[3];$authorized=($argv[4]??'')==='authorized';
$_GET=array('acao'=>$action);$_POST=array();$_REQUEST=$_GET;$_SERVER['REQUEST_METHOD']=$method;
if($authorized){
 session_save_path($argv[5]);session_name('mka');session_start();
 $token=str_repeat('a',64);$uuid='12345678-1234-1234-1234-123456789012';
 $_SESSION=array('MKA_Logado'=>true,'MKA_Usuario'=>'fixture','native_permission'=>'unchanged','installation_delete_grants'=>array(hash('sha256',$token)=>array('actor'=>'fixture','expires'=>time()+60,'selection'=>array(1,$uuid))));
 $_POST=array('installation_delete_grant'=>$token,'idinst'=>array(1),'post_uuid'=>array(1=>$uuid));
}
require $base.'/installation_delete_guard.php';
if($authorized){
 if(session_status()!==PHP_SESSION_ACTIVE)session_start();
 if(!empty($_SESSION['installation_delete_grants'])||$_SESSION['native_permission']!=='unchanged'||$_SESSION['MKA_Usuario']!=='fixture')throw new RuntimeException('Grant or native identity changed');
 session_destroy();
}else{if(session_status()===PHP_SESSION_ACTIVE)throw new RuntimeException('Non-delete opened a session');}
echo 'NATIVE_CONTINUES';
