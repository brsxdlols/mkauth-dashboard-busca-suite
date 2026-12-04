<?php
// Dedicated temporary schema and files only; never log out a real administrator.
if(PHP_SAPI!=='cli')exit(1);
$shared=$argv[1]??__DIR__.'/../addons/shared';
require $shared.'/web_session_audit.php';require $shared.'/web_session_management.php';require __DIR__.'/installer-database.php';
class MKAC_SESSAO{static function unserialize($raw){return unserialize($raw,array('allowed_classes'=>false));}}
function audit_check($condition,$message){if(!$condition)throw new RuntimeException($message);}
function audit_refused($call){try{$call();}catch(Throwable $e){return;}throw new RuntimeException('Unsafe action accepted.');}
if(getenv('MK_TEST_DB_PASSWORD')){putenv('MYSQL_PASS='.getenv('MK_TEST_DB_PASSWORD'));putenv('MYSQL_DB=mysql');}
$db=mka_installer_database_connect();$originalSchema=$db->query('SELECT DATABASE()')->fetch_row()[0];$db->set_charset('utf8mb4');$schema='suite_session_test_'.bin2hex(random_bytes(6));
if(!preg_match('/^suite_session_test_[a-f0-9]{12}$/D',$schema))exit(1);
$directory=sys_get_temp_dir().'/'.$schema;mkdir($directory,0700);
try{
 $db->query('CREATE DATABASE `'.$schema.'` CHARACTER SET utf8mb4');if(getenv('MK_TEST_DB_PASSWORD')){$db->query('CREATE TABLE `'.$schema.'`.sis_ativ (id varchar(64) PRIMARY KEY,registro longtext,data datetime,login varchar(64),ip varchar(64),tipo varchar(16),operacao varchar(64))');$db->query('CREATE TABLE `'.$schema.'`.sis_logs (id int PRIMARY KEY AUTO_INCREMENT,registro longtext,data varchar(255),login varchar(64),tipo varchar(20),operacao varchar(8))');}else{$db->query('CREATE TABLE `'.$schema.'`.sis_ativ LIKE mkradius.sis_ativ');$db->query('CREATE TABLE `'.$schema.'`.sis_logs LIKE mkradius.sis_logs');}$db->select_db($schema);
 $db->query("CREATE VIEW vtab_ativ AS SELECT id,registro,data,login,ip,tipo,operacao FROM sis_ativ UNION SELECT id,registro,STR_TO_DATE(data,'%d/%m/%Y %H:%i:%s'),login,'0.0.0.0',tipo,operacao FROM sis_logs");
 foreach(array('', '  ', 'ab',array('invalid')) as $bad)audit_refused(function()use($bad){mka_web_session_reason($bad);});
 $message=mka_web_session_audit_message(array('actor'=>'actor','owner'=>'target','time'=>'fixture','zone'=>'UTC','reference'=>'fixture','reason'=>'<img src=x onerror=alert(1)>'),'fixture');audit_check(strpos($message,'<img')===false&&strpos($message,'&lt;img')!==false,'Native audit markup must be inert');
 $reason=mka_web_session_reason("  Homologação\n motivo de teste  ");audit_check($reason==='Homologação motivo de teste','Reason normalization failed');
 $file='sess_'.str_repeat('a',26);file_put_contents($directory.'/'.$file,serialize(array('MKA_Logado'=>true,'MKA_Usuario'=>'target')));
 $event=null;mka_web_session_remove_file($directory,$file,'target','actor',true,'current',function()use($db,$reason,&$event){$event=mka_web_session_audit_begin($db,'actor','target',$reason,'192.0.2.8');});mka_web_session_audit_finish($db,$event,true);
 audit_check(!is_file($directory.'/'.$file),'Isolated target session was not removed');
 foreach(array('actor','target') as $login){$q=$db->prepare("SELECT registro,data,tipo,operacao FROM vtab_ativ WHERE login=?");$q->bind_param('s',$login);$q->execute();$rows=$q->get_result()->fetch_all(MYSQLI_ASSOC);audit_check(count($rows)===1,'Native user history missing');$row=$rows[0];foreach(array('Responsável: actor','Usuário desconectado: target',$reason,'sessão encerrada') as $part)audit_check(strpos($row['registro'],$part)!==false,'Native audit details missing');audit_check($row['tipo']==='admin'&&$row['operacao']==='deslogar'&&$row['data'],'Native audit metadata missing');}
 file_put_contents($directory.'/'.$file,serialize(array('MKA_Logado'=>true,'MKA_Usuario'=>'target')));$db->query('RENAME TABLE sis_ativ TO audit_unavailable');
 audit_refused(function()use($directory,$file,$db,$reason){mka_web_session_remove_file($directory,$file,'target','actor',true,'current',function()use($db,$reason){mka_web_session_audit_begin($db,'actor','target',$reason,'192.0.2.8');});});
 audit_check(is_file($directory.'/'.$file),'Logging failure must preserve session');$db->query('RENAME TABLE audit_unavailable TO sis_ativ');
 echo "PASS mandatory reason, isolated termination, native system/user history, Unicode, and fail-closed audit\n";
}finally{
 $db->select_db($originalSchema);$db->query('DROP DATABASE IF EXISTS `'.$schema.'`');
 foreach(glob($directory.'/*') as $file)unlink($file);rmdir($directory);
}
