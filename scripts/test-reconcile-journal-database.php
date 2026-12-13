<?php
// Explicit isolated database fixtures only. Never references the native radacct table.
if(PHP_SAPI!=='cli')exit(2);
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
if(!getenv('MK_TEST_DB_PASSWORD')){echo "SKIP explicit fixture database credentials absent\n";exit(0);}
$source=file_get_contents(__DIR__.'/install-radius-reconcile.sh');
$a=strpos($source,'// mka-reconcile-journal-v1');$b=strpos($source,'function offline_guard_path(',$a);eval(substr($source,$a,$b-$a));
$db=new mysqli(getenv('MK_TEST_DB_HOST')?:'127.0.0.1',getenv('MK_TEST_DB_USER')?:'root',getenv('MK_TEST_DB_PASSWORD'),getenv('MK_TEST_DB_NAME')?:'test');
$engines=array();$result=$db->query('SHOW ENGINES');while($row=$result->fetch_assoc())if(in_array(strtoupper($row['Engine']),array('INNODB','TOKUDB'))&&in_array($row['Support'],array('YES','DEFAULT'))) $engines[]=$row['Engine'];
foreach($engines as $engine){
 $suffix=bin2hex(random_bytes(6));$table='suite_storage_fixture_'.$suffix;
 $directory=sys_get_temp_dir().'/'.$table;mkdir($directory,0700);$file=$directory.'/reopen-rollback-'.date('Ymd').'.jsonl';
 try{
  $db->query("CREATE TABLE `$table` (id INT PRIMARY KEY, stopped INT NOT NULL, updated INT NOT NULL) ENGINE=".$engine);
  $db->query("INSERT INTO `$table` VALUES (1,10,20)");
  $before=$db->query("SELECT * FROM `$table` WHERE id=1")->fetch_assoc();
  $record=array('operation'=>'reopen','row_php_base64'=>base64_encode(serialize($before)));
  // Accounting wins a race after the snapshot: compare-and-swap must do nothing.
  $db->query("UPDATE `$table` SET updated=21 WHERE id=1");
  $journal=mka_journal_prepare($file,$record);
  $db->query("UPDATE `$table` SET stopped=0,updated=22 WHERE id=1 AND stopped=10 AND updated=20");
  $affected=$db->affected_rows;mka_journal_finish($journal,$affected);
  if($affected!==0||file_exists($file)||file_exists($journal['pending']))throw new RuntimeException('No-op race produced history');
  $before=$db->query("SELECT * FROM `$table` WHERE id=1")->fetch_assoc();$record['row_php_base64']=base64_encode(serialize($before));
  $journal=mka_journal_prepare($file,$record);
  $db->query("UPDATE `$table` SET stopped=0,updated=22 WHERE id=1 AND stopped=10 AND updated=21");
  $affected=$db->affected_rows;mka_journal_finish($journal,$affected);
  if($affected!==1||count(file($file))!==1||file_exists($journal['pending']))throw new RuntimeException('Applied update journal mismatch');
  // Repeating the old conditional operation must not append another snapshot.
  $journal=mka_journal_prepare($file,$record);
  $db->query("UPDATE `$table` SET stopped=0,updated=22 WHERE id=1 AND stopped=10 AND updated=21");
  $affected=$db->affected_rows;mka_journal_finish($journal,$affected);
  if($affected!==0||count(file($file))!==1)throw new RuntimeException('Repeated no-op grew journal');
  echo 'PASS '.$engine.' actual affected rows, accounting race, applied journal and repeated no-op'.PHP_EOL;
 }finally{
  $db->query("DROP TABLE IF EXISTS `$table`");
  foreach(glob($directory.'/journal-pending/*') as $entry)unlink($entry);
  if(is_dir($directory.'/journal-pending'))rmdir($directory.'/journal-pending');
  if(file_exists($file))unlink($file);rmdir($directory);
 }
}
