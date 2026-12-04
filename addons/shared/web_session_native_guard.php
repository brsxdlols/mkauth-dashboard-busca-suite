<?php
// Old bookmarks/native GET links must not bypass the required reason and audit.
if(in_array('deslogar',array($_GET['acao']??null,$_POST['acao']??null,$_REQUEST['acao']??null),true)){
 if(($_SERVER['REQUEST_METHOD']??'GET')==='GET'){
  header('Location: /admin/addons/dashboard/web_sessions.php?scope=all&confirm=reason',true,303);exit;
 }
 http_response_code(403);exit('Confirme o encerramento e informe o motivo na lista de sessões do painel.');
}
