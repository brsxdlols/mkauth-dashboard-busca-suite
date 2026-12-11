<?php
// Real DDL confined to a disposable schema; native financial tables are never used.
if(PHP_SAPI!=='cli')exit(1);require __DIR__.'/migrate-financial-index.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);$db=new mysqli('127.0.0.1','root',getenv('TEST_DB_PASSWORD')?:'vertrigo');
$schema='mka_suite_findex_test_'.bin2hex(random_bytes(6));if(!preg_match('/^mka_suite_findex_test_[a-f0-9]{12}$/D',$schema))exit(1);
$tmp=sys_get_temp_dir().'/'.$schema;mkdir($tmp,0700);$db->query('CREATE DATABASE `'.$schema.'`');
function index_check($ok,$reason){if(!$ok)throw new RuntimeException($reason);}
try{$db->select_db($schema);index_check($db->query('SELECT DATABASE() d')->fetch_assoc()['d']===$schema,'Fixture database selection failed');
 foreach(array('TokuDB','InnoDB') as $engine){
  $db->query('DROP TABLE IF EXISTS sis_lanc');$db->query('CREATE TABLE sis_lanc(id INT PRIMARY KEY,chave_gnet2 VARCHAR(32),valor DECIMAL(12,2)) ENGINE='.$engine.' DEFAULT CHARSET=latin1');
  $db->query("INSERT INTO sis_lanc VALUES (1,'fixture-key',10),(2,'fixture-key',20),(3,NULL,30)");
  $before=$db->query('SELECT * FROM sis_lanc ORDER BY id')->fetch_all(MYSQLI_ASSOC);
  $plan=mka_financial_index_migrate($db,'plan');index_check(!$plan['usable_indexes'],'Plan mutated the fixture');
  $backup=$tmp.'/'.$engine;
  $created=mka_financial_index_migrate($db,'apply',$backup);index_check($created['status']==='created','Online index not created');
  $file=$backup.'/financial-index-v1.json';$hash=hash_file('sha256',$file);index_check((fileperms($file)&0077)===0,'Migration snapshot not private');
  $repeat=mka_financial_index_migrate($db,'apply',$backup);index_check($repeat['status']==='already_indexed'&&hash_file('sha256',$file)===$hash,'Repeated apply changed original migration record');
  index_check($before===$db->query('SELECT * FROM sis_lanc ORDER BY id')->fetch_all(MYSQLI_ASSOC),'Financial rows changed');
  $rollbackLocked=false;
  try{$rollback=mka_financial_index_migrate($db,'rollback',$backup);}catch(Throwable $e){if($engine!=='TokuDB'||!in_array((int)$e->getCode(),array(1845,1846),true))throw $e;$rollbackLocked=true;$rollback=mka_financial_index_migrate($db,'rollback',$backup,true);}
  index_check($rollback['status']==='rolled_back','Owned index rollback failed');
  index_check(!$db->query("SHOW INDEX FROM sis_lanc WHERE Key_name='".MKA_FINANCIAL_INDEX."'")->num_rows,'Owned index survived rollback');
  $db->query('CREATE INDEX native_existing_chave ON sis_lanc(chave_gnet2)');
  $prior=mka_financial_index_migrate($db,'apply');index_check($prior['status']==='already_indexed','Existing native index ignored');
  $again=mka_financial_index_migrate($db,'rollback',$backup);index_check($again['status']==='already_rolled_back','Rollback cycle repeated');
  index_check($db->query("SHOW INDEX FROM sis_lanc WHERE Key_name='native_existing_chave'")->num_rows===1,'Foreign native index removed');
  index_check($before===$db->query('SELECT * FROM sis_lanc ORDER BY id')->fetch_all(MYSQLI_ASSOC),'Rollback changed financial rows');
  echo 'PASS '.$engine.' hot/create LOCK=NONE, preserved duplicate/NULL values, idempotence, private snapshot, foreign-index preservation and rollback; rollback_write_lock='.($rollbackLocked?'required':'not_required').PHP_EOL;
 }
}finally{$db->query('DROP DATABASE `'.$schema.'`');foreach(glob($tmp.'/*')?:array() as $dir){foreach(glob($dir.'/*')?:array() as $file)unlink($file);rmdir($dir);}rmdir($tmp);}
