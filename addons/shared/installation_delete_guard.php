<?php
// Runs before the native handler; other installation actions remain native.
(function(){
 if(!in_array('del.instalar',array($_GET['acao']??null,$_POST['acao']??null,$_REQUEST['acao']??null),true))return;
 if(session_status()===PHP_SESSION_NONE){
  $names=array();foreach(array_keys($_COOKIE) as $name)if(preg_match('/^_admin-[a-f0-9]{40}-MKA$/D',$name))$names[]=$name;
  if(count($names)===1)session_name($names[0]);elseif(count($names)===0&&isset($_COOKIE['mka']))session_name('mka');else{http_response_code(403);exit('Confirme a exclusão com sua senha pela Dashboard.');}
  session_start();
 }
 require_once __DIR__.'/installation_delete.php';
 $actor=(string)($_SESSION['MKA_Usuario']??($_SESSION['MM_Usuario']??''));
 if($_SERVER['REQUEST_METHOD']!=='POST'||$actor===''||(empty($_SESSION['MKA_Logado'])&&empty($_SESSION['MM_Usuario']))||!mka_installation_delete_consume($_SESSION,$actor,$_POST,time())){
  http_response_code(403);exit('Confirme a exclusão com sua senha pela Dashboard.');
 }
 // Persist consumption before the native handler can redirect or terminate.
 session_write_close();session_start();
})();
