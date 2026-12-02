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
 $db->query("CREATE TABLE sis_cliente(id INT PRIMARY KEY AUTO_INCREMENT,uuid_cliente VARCHAR(64),pgcorte ENUM('sim','nao') DEFAULT 'sim',pgaviso ENUM('sim','nao') DEFAULT 'sim',bloqueado VARCHAR(8) DEFAULT 'nao',valor DECIMAL(10,2) DEFAULT 100,nome VARCHAR(64)) ENGINE=".$engine);
 $db->query("INSERT INTO sis_cliente(uuid_cliente,pgcorte,pgaviso,nome) VALUES('fixture-a','nao','nao','A'),('fixture-b','sim','nao','B'),('fixture-c','sim','sim','C')");
 mka_dashboard_pg_install($db);mka_dashboard_pg_install($db);
 pg_check(mka_dashboard_pg_status($db)['pending']===2,'Install modified existing clients');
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
 echo 'PASS server-side insert/edit enforcement, disabled defaults, installation idempotency, count/config concurrency, atomic backups and selective rollback; unrelated fields preserved'.PHP_EOL;
}finally{$db->select_db('information_schema');$db->query('DROP DATABASE '.$schema);}
