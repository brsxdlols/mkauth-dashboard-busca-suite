<?php
function mka_web_session_reason($reason){
 if(!is_string($reason)||!preg_match('//u',$reason)||preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$reason))throw new RuntimeException('Informe um motivo válido.');
 $reason=preg_replace('/\s+/u',' ',trim($reason));
 if(!preg_match('/^.{3,1000}$/usD',$reason))throw new RuntimeException('Informe um motivo com 3 a 1000 caracteres.');
 return $reason;
}
function mka_web_session_audit_message($event,$result){
 foreach(array('actor','owner','reason') as $field)$event[$field]=htmlspecialchars($event[$field],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
 return 'Sessão administrativa | Responsável: '.$event['actor'].' | Usuário desconectado: '.$event['owner'].' | Data/hora: '.$event['time'].' ('.$event['zone'].') | Motivo: '.$event['reason'].' | Resultado: '.$result.' | Referência: '.$event['reference'];
}
function mka_web_session_audit_begin($db,$actor,$owner,$reason,$ip){
 $reason=mka_web_session_reason($reason);$event=array('actor'=>$actor,'owner'=>$owner,'reason'=>$reason,'time'=>date('d/m/Y H:i:s'),'zone'=>date_default_timezone_get(),'reference'=>bin2hex(random_bytes(12)),'ids'=>array());
 $date=date('Y-m-d H:i:s');$ip=filter_var($ip,FILTER_VALIDATE_IP)?$ip:'';$text=mka_web_session_audit_message($event,'autorizado; aguardando encerramento');
 if(!$db->begin_transaction())throw new RuntimeException('Não foi possível iniciar o registro no log. A sessão foi preservada.');
 try{
  foreach(array_unique(array($actor,$owner)) as $login){
   $id=hash('sha256','web-session:'.$event['reference'].':'.$login);
   $q=$db->prepare("INSERT INTO sis_ativ (id,registro,data,login,ip,tipo,operacao) VALUES (?,?,?,?,?,'admin','deslogar')");if(!$q)throw new RuntimeException('Histórico nativo indisponível.');
   $q->bind_param('sssss',$id,$text,$date,$login,$ip);if(!$q->execute())throw new RuntimeException('Não foi possível registrar o encerramento.');$q->close();$event['ids'][]=$id;
  }
  if(!$db->commit())throw new RuntimeException('Registro nativo não confirmado.');return $event;
 }catch(Throwable $e){$db->rollback();throw new RuntimeException('Não foi possível gravar no log do sistema. A sessão foi preservada.');}
}
function mka_web_session_audit_finish($db,$event,$success){
 $text=mka_web_session_audit_message($event,$success?'sessão encerrada':'encerramento não concluído por esta ação');
 foreach($event['ids'] as $id){$q=$db->prepare('UPDATE sis_ativ SET registro=? WHERE id=?');$q->bind_param('ss',$text,$id);if(!$q->execute())throw new RuntimeException('Registro do resultado pendente no log do sistema.');$q->close();}
}
