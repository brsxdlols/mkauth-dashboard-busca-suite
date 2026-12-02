<?php
if(PHP_SAPI!=='cli')exit(1);
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$root=dirname(__DIR__);$mode=$argv[1]??'';
if(!in_array($mode,['retention','causes','dates'],true))exit(2);
if(isset($argv[2])){require $argv[2];$db=$LOADMYSQL;}else{$db=new mysqli('127.0.0.1','root',(string)getenv('MK_TEST_DB_PASSWORD'));}
$schema='suite_policy_fixture_'.bin2hex(random_bytes(6));$db->query('CREATE DATABASE `'.$schema.'`');
try{
 $db->select_db($schema);
 if($mode==='retention'){require $root.'/addons/dashboard/radius_retention.php';require __DIR__.'/test-radius-retention.php';retention_fixture($db);}
 elseif($mode==='causes'){require $root.'/addons/shared/session_termination.php';require __DIR__.'/test-session-termination.php';cause_fixture($db);}
 else{
  require $root.'/addons/dashboard/website_request_dates.php';
  $db->query("CREATE TABLE sis_solic(uuid_solic VARCHAR(64) PRIMARY KEY,status VARCHAR(20),processamento DATETIME NULL) ENGINE=InnoDB");
  $db->query("INSERT INTO sis_solic VALUES('old','aberto',NULL)");mka_website_request_install($db);mka_website_request_install($db);
  $db->query("INSERT INTO sis_solic VALUES('new','aberto',NULL)");$first=$db->query("SELECT created_at FROM suite_website_request_dates WHERE uuid_solic='new'")->fetch_assoc()['created_at'];
  if(!$first)throw new Exception('New timestamp missing');
  $db->query("DELETE FROM sis_solic WHERE uuid_solic='new'");$db->query("INSERT INTO sis_solic VALUES('new','aberto',NULL)");
  if($db->query("SELECT created_at FROM suite_website_request_dates WHERE uuid_solic='new'")->fetch_assoc()['created_at']!==$first)throw new Exception('Restore changed creation time');
  if(mka_website_request_date($db,'old',null)!==''||mka_website_request_date($db,'old','2026-02-30 12:00:00')!=='')throw new Exception('Unknown/invalid date invented');
  if(mka_website_request_date($db,'old','2026-12-02 15:20:23')!=='02/12/2026 15:20:23')throw new Exception('Date/time formatting failed');
  echo 'PASS site timestamp creation, reinstall, deletion/restore, unknown date and date/time format'.PHP_EOL;
 }
}finally{$db->query('DROP DATABASE `'.$schema.'`');}
