<?php
// Disposable database. Verify normal initialization cannot migrate schema.
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../addons/shared/layout_mode.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$db=new mysqli('127.0.0.1','root',getenv('TEST_DB_PASSWORD')?:'vertrigo');$schema='mka_suite_layout_test_'.bin2hex(random_bytes(6));
if(!preg_match('/^mka_suite_layout_test_[a-f0-9]{12}$/D',$schema))throw new RuntimeException('Unsafe fixture');
$db->query('CREATE DATABASE `'.$schema.'`');
try{
 $db->select_db($schema);mka_suite_ensure_layout_column($db);
 if($db->query('SHOW TABLES')->num_rows!==0)throw new RuntimeException('Ordinary initialization executed DDL');
 $db->query("CREATE TABLE dashboard_am_sis_cfg (id INT PRIMARY KEY, suite_layout_mode VARCHAR(10), custom_setting VARCHAR(20)) ENGINE=InnoDB");
 $db->query("INSERT INTO dashboard_am_sis_cfg VALUES(1,'legado','preserved')");
 define('MKA_SUITE_SCHEMA_MIGRATION',true);mka_suite_ensure_layout_column($db);
 $row=$db->query('SELECT * FROM dashboard_am_sis_cfg WHERE id=1')->fetch_assoc();
 if($row['suite_layout_mode']!=='legado'||$row['custom_setting']!=='preserved')throw new RuntimeException('Existing provider setting lost');
 foreach(mka_suite_layout_columns() as $column=>$definition)if(!array_key_exists($column,$row))throw new RuntimeException('Missing migrated column');
 $before=$db->query("SHOW SESSION STATUS LIKE 'Com_alter_table'")->fetch_assoc()['Value'];
 mka_suite_ensure_layout_column($db);mka_suite_get_support_destination($db);
 $after=$db->query("SHOW SESSION STATUS LIKE 'Com_alter_table'")->fetch_assoc()['Value'];
 if($before!==$after)throw new RuntimeException('Repeated initialization altered schema');
 $tmp=sys_get_temp_dir().'/'.$schema;mkdir($tmp,0700);
 $wrapper=$tmp.'/database.php';
 file_put_contents($wrapper,'<?php function mka_suite_connect_db(){return new mysqli("127.0.0.1","root",getenv("TEST_DB_PASSWORD")?:"vertrigo",'.var_export($schema,true).');} require '.var_export(realpath(__DIR__.'/../addons/shared/layout_mode.php'),true).';');
 $backupHash=null;
 for($run=0;$run<2;$run++){
  $cmd=escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/migrate-layout-schema.php').' '.escapeshellarg($wrapper).' '.escapeshellarg($tmp.'/backup');
  $process=proc_open($cmd,array(0=>array('pipe','r'),1=>array('pipe','w'),2=>array('pipe','w')),$pipes);fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
  if(proc_close($process)!==0)throw new RuntimeException('CLI migration failed: '.$err);
  $file=$tmp.'/backup/layout-schema-before.json';$hash=hash_file('sha256',$file);
  if($backupHash!==null&&$hash!==$backupHash)throw new RuntimeException('Repeated migration overwrote original backup');$backupHash=$hash;
  if((fileperms($file)&0077)!==0)throw new RuntimeException('Backup is not private');
 }
 $saved=json_decode(file_get_contents($tmp.'/backup/layout-schema-before.json'),true);
 $savedRows=unserialize(base64_decode($saved['rows_php_base64']),array('allowed_classes'=>false));
 if($saved['database']!==$schema||$savedRows[0]['custom_setting']!=='preserved')throw new RuntimeException('Recovery snapshot lost provider scope/settings');
 echo 'PASS real CLI migration, private recovery snapshot and repeated backup preservation'.PHP_EOL;
 echo 'PASS explicit migration only, legacy/custom values preserved, complete schema and repeat without ALTER'.PHP_EOL;
}finally{$db->query('DROP DATABASE `'.$schema.'`');if(isset($tmp)&&is_dir($tmp)){foreach(glob($tmp.'/backup/*')?:array() as $file)unlink($file);if(is_dir($tmp.'/backup'))rmdir($tmp.'/backup');if(is_file($tmp.'/database.php'))unlink($tmp.'/database.php');rmdir($tmp);}}
