<?php
// Additive migration of the suite-owned, small configuration table only.
if(PHP_SAPI!=='cli'||count($argv)!==3)exit(2);
define('MKA_SUITE_SCHEMA_MIGRATION',true);
require $argv[1];
$db=mka_suite_connect_db();if(!$db)throw new RuntimeException('Database unavailable');
$backup=$argv[2];if(is_link($backup)||(!is_dir($backup)&&!mkdir($backup,0700,true)))throw new RuntimeException('Private backup unavailable');chmod($backup,0700);
$database=mysqli_fetch_row(mysqli_query($db,'SELECT DATABASE()'))[0];
$state=array('database'=>$database,'migration'=>'layout-schema-v2','existed'=>false,'schema'=>null,'rows_php_base64'=>null);
$r=mysqli_query($db,"SHOW TABLES LIKE 'dashboard_am_sis_cfg'");
if($r&&mysqli_num_rows($r)){
 $state['existed']=true;$create=mysqli_query($db,'SHOW CREATE TABLE dashboard_am_sis_cfg');$state['schema']=mysqli_fetch_row($create)[1];
 $r=mysqli_query($db,'SELECT * FROM dashboard_am_sis_cfg LIMIT 10001');$rows=array();while($row=mysqli_fetch_assoc($r))$rows[]=$row;
 if(count($rows)>10000)throw new RuntimeException('Unexpected configuration table size; manual review required');
 $state['rows_php_base64']=base64_encode(serialize($rows));
}
$file=$backup.'/layout-schema-before.json';
if(is_link($file))throw new RuntimeException('Symbolic backup refused');
if(file_exists($file)){
 $prior=json_decode(file_get_contents($file),true);
 if(!is_array($prior)||($prior['migration']??'')!=='layout-schema-v2'||($prior['database']??null)!==$database)throw new RuntimeException('Existing backup scope differs; preserved');
}else{
 if(file_put_contents($file,json_encode($state,JSON_UNESCAPED_SLASHES),LOCK_EX)===false)throw new RuntimeException('Backup write failed');chmod($file,0600);
}
mka_suite_ensure_layout_column($db);
echo "[layout] Migration complete; existing settings preserved. No native table changed.\n";
