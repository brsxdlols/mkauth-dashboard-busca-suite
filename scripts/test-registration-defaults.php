<?php
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../addons/dashboard/registration_defaults.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
if(isset($argv[1])){require $argv[1];$db=$LOADMYSQL;}else $db=new mysqli('127.0.0.1','root',(string)getenv('MK_TEST_DB_PASSWORD'));
function registration_check($ok,$message){if(!$ok)throw new RuntimeException($message);}
$schema='suite_registration_fixture_'.bin2hex(random_bytes(6));$db->query('CREATE DATABASE '.$schema);
try{
 $db->select_db($schema);$db->query("CREATE TABLE sis_cliente(id INT PRIMARY KEY AUTO_INCREMENT,nome VARCHAR(64),simultaneo VARCHAR(3) DEFAULT 'nao',pgcorte VARCHAR(3) DEFAULT 'nao',pgaviso VARCHAR(3) DEFAULT 'nao') ENGINE=InnoDB");
 $db->query("INSERT INTO sis_cliente(nome,simultaneo) VALUES('existing','nao')");
 mka_registration_install($db);mka_registration_install($db);registration_check(!mka_registration_state($db)['simultaneous'],'Fresh installation forced simultaneous access');
 $db->query("INSERT INTO sis_cliente(nome,simultaneo) VALUES('disabled','nao')");registration_check($db->query("SELECT simultaneo FROM sis_cliente WHERE nome='disabled'")->fetch_row()[0]==='nao','Disabled policy forced value');
 mka_registration_save($db,'fixture','sim',1);mka_registration_install($db);registration_check(mka_registration_state($db)['simultaneous'],'Reinstall reset saved choice');
 $db->query("INSERT INTO sis_cliente(nome,simultaneo) VALUES('enabled','nao')");$r=$db->query("SELECT simultaneo,pgcorte,pgaviso FROM sis_cliente WHERE nome='enabled'")->fetch_assoc();registration_check($r['simultaneo']==='sim'&&$r['pgcorte']==='nao'&&$r['pgaviso']==='nao','Insert enforcement or other fields changed');
 registration_check($db->query("SELECT simultaneo FROM sis_cliente WHERE nome='existing'")->fetch_row()[0]==='nao','Existing client modified');
 $db->query("UPDATE sis_cliente SET simultaneo='nao',nome='edited' WHERE nome='enabled'");registration_check($db->query("SELECT simultaneo FROM sis_cliente WHERE nome='edited'")->fetch_row()[0]==='nao','Policy forced edits');
 try{mka_registration_save($db,'fixture','nao',1);throw new LogicException('Stale preference accepted');}catch(UnexpectedValueException $expected){}
 mka_registration_save($db,'fixture','nao',2);mka_registration_install($db);registration_check(!mka_registration_state($db)['simultaneous'],'Explicit disable overwritten');
 $db->query('DROP TRIGGER mka_dashboard_simultaneous_insert');$db->query("CREATE TRIGGER mka_dashboard_simultaneous_insert BEFORE INSERT ON sis_cliente FOR EACH ROW SET NEW.nome='custom'");
 try{mka_registration_install($db);throw new LogicException('Unknown trigger overwritten');}catch(RuntimeException $expected){}
 $r=$db->query("SELECT ACTION_STATEMENT FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND TRIGGER_NAME='mka_dashboard_simultaneous_insert'")->fetch_row()[0];registration_check(strpos($r,'custom')!==false,'Custom trigger changed');
 echo 'PASS fresh default off, opt-in INSERT enforcement, existing clients and edits preserved, unrelated fields preserved, reinstall/CAS and custom trigger preservation'.PHP_EOL;
}finally{$db->query('DROP DATABASE '.$schema);}
