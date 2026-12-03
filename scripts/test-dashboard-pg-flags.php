<?php
// Dedicated disposable schema only. No rows or triggers in the MK-AUTH schema are changed.
if(PHP_SAPI!=='cli')exit(1);
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
require $argv[1];
if(isset($argv[2])){require $argv[2];$db=$LOADMYSQL;}else{$db=new mysqli('127.0.0.1','root',(string)getenv('MK_TEST_DB_PASSWORD'));}
$schema='mka_pg_fixture_'.bin2hex(random_bytes(6));
function pg_check($condition,$message){if(!$condition)throw new RuntimeException($message);}
$db->query('CREATE DATABASE '.$schema);
try{
 $db->select_db($schema);
 $engine=getenv('MK_TEST_CLIENT_ENGINE')?:'InnoDB';if(!in_array($engine,array('InnoDB','TokuDB'),true))throw new RuntimeException('Unsupported fixture engine');
 $db->query("CREATE TABLE sis_opcao(nome VARCHAR(64),valor VARCHAR(64)) ENGINE=InnoDB");
 $db->query("INSERT INTO sis_opcao VALUES('pgcorte','rad')");
 $db->query("CREATE TABLE sis_cliente(id INT PRIMARY KEY AUTO_INCREMENT,uuid_cliente VARCHAR(64),pgcorte ENUM('sim','nao') DEFAULT 'sim',pgaviso ENUM('sim','nao') DEFAULT 'sim',bloqueado VARCHAR(8) DEFAULT 'nao',valor DECIMAL(10,2) DEFAULT 100,nome VARCHAR(64)) ENGINE=".$engine);
 $db->query("INSERT INTO sis_cliente(uuid_cliente,pgcorte,pgaviso,nome) VALUES('fixture-a','nao','nao','A'),('fixture-b','sim','nao','B'),('fixture-c','sim','sim','C')");
 mka_dashboard_pg_install($db);mka_dashboard_pg_install($db);
 pg_check(mka_dashboard_pg_status($db)['pending']===2,'Install modified existing clients');
 pg_check(mka_dashboard_pg_status($db)['enabled']===true,'Fresh install did not enable the default');
 mka_dashboard_pg_save($db,'fixture','sim',1);
 $db->query("INSERT INTO sis_cliente(uuid_cliente,pgcorte,pgaviso,nome) VALUES('fixture-new','nao','nao','New')");
 $row=$db->query("SELECT pgcorte,pgaviso,bloqueado,valor FROM sis_cliente WHERE uuid_cliente='fixture-new'")->fetch_assoc();
 pg_check($row['pgcorte']==='sim'&&$row['pgaviso']==='sim'&&$row['bloqueado']==='nao'&&(float)$row['valor']===100.0,'Server-side insert enforcement or unrelated field changed');
 $db->query("UPDATE sis_cliente SET pgcorte='nao',pgaviso='nao',nome='Edited' WHERE uuid_cliente='fixture-new'");
 $row=$db->query("SELECT pgcorte,pgaviso,nome FROM sis_cliente WHERE uuid_cliente='fixture-new'")->fetch_assoc();
 pg_check($row['pgcorte']==='sim'&&$row['pgaviso']==='sim'&&$row['nome']==='Edited','Server-side edit enforcement failed');
 try{mka_dashboard_pg_save($db,'fixture','nao',1);throw new RuntimeException('Stale config accepted');}catch(UnexpectedValueException $expected){}
 try{mka_dashboard_pg_apply($db,'fixture',999);throw new RuntimeException('Stale count accepted');}catch(UnexpectedValueException $expected){}
 pg_check((int)$db->query('SELECT COUNT(*) FROM suite_dashboard_pg_batches')->fetch_row()[0]===0,'Failed apply left audit rows');
 $batch=mka_dashboard_pg_apply($db,'fixture',2);
 pg_check($batch['changed']===2&&mka_dashboard_pg_status($db)['pending']===0,'Bulk apply failed');
 try{mka_dashboard_pg_rollback($db,'fixture',$batch['batch']);throw new RuntimeException('Rollback allowed under enabled enforcement');}catch(DomainException $expected){}
 mka_dashboard_pg_save($db,'fixture','nao',2);
 $db->query("UPDATE sis_cliente SET pgcorte='nao',nome='User edit' WHERE uuid_cliente='fixture-b'");
 $rollback=mka_dashboard_pg_rollback($db,'fixture',$batch['batch']);
 pg_check($rollback['restored']===1&&$rollback['preserved']===1,'Rollback did not preserve concurrent edit');
 $row=$db->query("SELECT pgcorte,pgaviso,bloqueado,valor FROM sis_cliente WHERE uuid_cliente='fixture-a'")->fetch_assoc();
 pg_check($row['pgcorte']==='nao'&&$row['pgaviso']==='nao'&&$row['bloqueado']==='nao'&&(float)$row['valor']===100.0,'Rollback values or unrelated fields changed');
 $row=$db->query("SELECT pgcorte,pgaviso,nome FROM sis_cliente WHERE uuid_cliente='fixture-b'")->fetch_assoc();
 pg_check($row['pgcorte']==='nao'&&$row['pgaviso']==='sim'&&$row['nome']==='User edit','Concurrent edit overwritten');
 // Native visibility wins even while the Dashboard preference remains enabled.
 mka_dashboard_pg_save($db,'fixture','sim',3);
 $db->query("UPDATE sis_opcao SET valor='nao' WHERE nome='pgcorte'");
 pg_check(mka_dashboard_pg_status($db)['effective']===false,'Hidden blocking still effective');
 $db->query("INSERT INTO sis_cliente(uuid_cliente,pgcorte,pgaviso,nome) VALUES('hidden','nao','nao','Hidden')");
 $db->query("UPDATE sis_cliente SET pgcorte='nao',pgaviso='nao',nome='Hidden edited' WHERE uuid_cliente='hidden'");
 $row=$db->query("SELECT pgcorte,pgaviso,nome FROM sis_cliente WHERE uuid_cliente='hidden'")->fetch_assoc();
 pg_check($row['pgcorte']==='nao'&&$row['pgaviso']==='nao'&&$row['nome']==='Hidden edited','Hidden controls forced on insert or edit');
 $before=(int)$db->query('SELECT COUNT(*) FROM suite_dashboard_pg_batches')->fetch_row()[0];
 try{mka_dashboard_pg_apply($db,'fixture',mka_dashboard_pg_status($db)['pending']);throw new RuntimeException('Hidden native block allowed bulk');}catch(DomainException $expected){}
 pg_check((int)$db->query('SELECT COUNT(*) FROM suite_dashboard_pg_batches')->fetch_row()[0]===$before,'Hidden native block left audit writes');
 $db->query("DELETE FROM sis_opcao WHERE nome='pgcorte'");
 $db->query("UPDATE sis_cliente SET pgcorte='nao',pgaviso='nao' WHERE uuid_cliente='hidden'");
 pg_check(!mka_dashboard_pg_native_state($db)['applicable'],'Missing native mode accepted');
 $db->query("INSERT INTO sis_opcao VALUES('pgcorte','rad'),('pgcorte','nao')");
 pg_check(!mka_dashboard_pg_native_state($db)['applicable'],'Ambiguous native mode accepted');
 $db->query("UPDATE sis_cliente SET pgcorte='nao',pgaviso='nao' WHERE uuid_cliente='hidden'");
 $row=$db->query("SELECT pgcorte,pgaviso FROM sis_cliente WHERE uuid_cliente='hidden'")->fetch_assoc();
 pg_check($row['pgcorte']==='nao'&&$row['pgaviso']==='nao','Ambiguous native mode forced values');
 $db->query("DELETE FROM sis_opcao WHERE nome='pgcorte'");$db->query("INSERT INTO sis_opcao VALUES('pgcorte','rad')");
 $db->query("UPDATE sis_cliente SET pgcorte='nao',pgaviso='nao' WHERE uuid_cliente='hidden'");
 $row=$db->query("SELECT pgcorte,pgaviso FROM sis_cliente WHERE uuid_cliente='hidden'")->fetch_assoc();
 pg_check($row['pgcorte']==='sim'&&$row['pgaviso']==='sim','Re-enabled native mode not honored immediately');
 // Upgrade only the exact earlier Dashboard body; save it for recovery.
 foreach(array('insert','update') as $event){$db->query('DROP TRIGGER mka_dashboard_pg_'.$event);$db->query('CREATE TRIGGER mka_dashboard_pg_'.$event.' BEFORE '.strtoupper($event).' ON sis_cliente FOR EACH ROW '.mka_dashboard_pg_legacy_trigger());}
 mka_dashboard_pg_install($db);mka_dashboard_pg_assert_enforcement($db);
 pg_check((int)$db->query('SELECT COUNT(*) FROM suite_dashboard_pg_trigger_backup')->fetch_row()[0]===2,'Legacy trigger backup missing');
 mka_dashboard_pg_save($db,'fixture','nao',4);mka_dashboard_pg_install($db);
 pg_check(mka_dashboard_pg_status($db)['enabled']===false,'Update overwrote an explicit disabled preference');
 $db->query('DROP TRIGGER mka_dashboard_pg_insert');$db->query("CREATE TRIGGER mka_dashboard_pg_insert BEFORE INSERT ON sis_cliente FOR EACH ROW SET NEW.nome=NEW.nome");
 try{mka_dashboard_pg_install($db);throw new LogicException('Unknown trigger replaced');}catch(RuntimeException $expected){}
 $body=$db->query("SELECT ACTION_STATEMENT FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND TRIGGER_NAME='mka_dashboard_pg_insert'")->fetch_row()[0];
 pg_check(strpos($body,'NEW.nome')!==false,'Custom trigger overwritten');
 echo 'PASS server-side insert/edit enforcement, enabled fresh defaults, native visibility gate, safe legacy trigger upgrade, explicit disabled preference preserved, installation idempotency, count/config concurrency, atomic backups and selective rollback; unrelated fields preserved'.PHP_EOL;
}finally{$db->select_db('information_schema');$db->query('DROP DATABASE '.$schema);}
