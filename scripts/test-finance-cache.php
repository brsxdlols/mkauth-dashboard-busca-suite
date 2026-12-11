<?php
// Financial authorization/cache integration with stub identity and a disposable DB only.
// Native authentication itself is tested independently by test-admin-session-http.py.
if(PHP_SAPI!=='cli')exit(1);
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$db=new mysqli('127.0.0.1','root',getenv('TEST_DB_PASSWORD')?:'vertrigo');
$schema='mka_suite_finance_test_'.bin2hex(random_bytes(6));
if(!preg_match('/^mka_suite_finance_test_[a-f0-9]{12}$/D',$schema))throw new RuntimeException('Unsafe fixture schema');
$tmp=sys_get_temp_dir().'/'.$schema;mkdir($tmp,0700);
$db->query('CREATE DATABASE `'.$schema.'`');
function finance_assert($ok,$message){if(!$ok)throw new RuntimeException($message);}
try{
 $db->select_db($schema);
 foreach(array("CREATE TABLE sis_acesso (login VARCHAR(64),cli_grupos VARCHAR(100)) ENGINE=InnoDB","CREATE TABLE sis_cliente (login VARCHAR(64),grupo VARCHAR(64)) ENGINE=InnoDB","CREATE TABLE sis_lanc (login VARCHAR(64),valor DECIMAL(12,2),status VARCHAR(20),deltitulo INT,datavenc DATETIME) ENGINE=InnoDB","CREATE TABLE sis_caixa (data DATETIME,entrada DECIMAL(12,2),saida DECIMAL(12,2)) ENGINE=InnoDB","CREATE TABLE sis_opcao (nome VARCHAR(100),valor VARCHAR(100)) ENGINE=InnoDB") as $sql)$db->query($sql);
 $db->query("INSERT INTO sis_acesso VALUES ('full','full_clientes'),('cash','full_clientes'),('group','g1'),('denied','full_clientes')");
 $db->query("INSERT INTO sis_cliente VALUES ('alpha','g1'),('beta','g2')");
 $db->query("INSERT INTO sis_lanc VALUES ('alpha',10,'aberto',0,CURRENT_DATE),('beta',20,'vencido',0,CURRENT_DATE),('alpha',90,'aberto',1,CURRENT_DATE)");
 $db->query("INSERT INTO sis_caixa VALUES (CURRENT_DATE,100,30)");
 $api=file_get_contents(__DIR__.'/../addons/dashboard/finance_today_api.php');
 $api=str_replace("require __DIR__.'/../shared/notification_bootstrap.php';","require __DIR__.'/fixture-bootstrap.php';",$api);
 $api=str_replace("__DIR__.'/finance_period.php'",var_export(realpath(__DIR__.'/../addons/dashboard/finance_period.php'),true),$api);
 $api=str_replace("__DIR__.'/../shared/private_cache.php'",var_export(realpath(__DIR__.'/../addons/shared/private_cache.php'),true),$api);
 file_put_contents($tmp.'/api.php',$api);
 $bootstrap='<?php $conn=new mysqli("127.0.0.1","root",getenv("TEST_DB_PASSWORD")?:"vertrigo",'.var_export($schema,true).');$conn->set_charset("utf8mb4");$_SESSION=array("MKA_Usuario"=>$_GET["role"]);function permissao($permission){if(!empty($_GET["revoke"]))return false;$all=array("full"=>array("perm_relFin","perm_caixa","perm_saldoCaixa","perm_titulos"),"cash"=>array("perm_caixa"),"group"=>array("perm_relFin","perm_caixa","perm_saldoCaixa"),"denied"=>array());return in_array($permission,$all[$_GET["role"]],true);}';
 file_put_contents($tmp.'/fixture-bootstrap.php',$bootstrap);
 $runner='<?php $_GET=json_decode($argv[1],true);ob_start();register_shutdown_function(function(){global $conn;$body=ob_get_clean();$status=http_response_code()?:200;$queries=$conn->query("SHOW SESSION STATUS LIKE ".chr(39)."Com_select".chr(39))->fetch_assoc()["Value"];echo json_encode(array("status"=>$status,"queries"=>(int)$queries,"body"=>json_decode($body,true)));});require __DIR__."/api.php";';
 file_put_contents($tmp.'/runner.php',$runner);
 $request=function($role,$extra=array())use($tmp){
  $args=array_merge(array('role'=>$role,'period'=>'day'),$extra);
  $cmd=escapeshellarg(PHP_BINARY).' '.escapeshellarg($tmp.'/runner.php').' '.escapeshellarg(json_encode($args));
  $process=proc_open($cmd,array(0=>array('pipe','r'),1=>array('pipe','w'),2=>array('pipe','w')),$pipes);
  fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$exit=proc_close($process);
  if($exit!==0||!is_array($reply=json_decode($out,true)))throw new RuntimeException('Fixture child failed: '.$err);
  return $reply;
 };
 $first=$request('full');finance_assert($first['status']===200&&$first['body']['due']['amount']==30&&$first['body']['cash']['balance']==70,'Original amounts changed');
 $cached=$request('full');finance_assert($cached['body']===$first['body']&&$cached['queries']<$first['queries'],'Cached request did not avoid aggregate queries');
 $group=$request('group');finance_assert($group['body']['due']['amount']==10&&$group['body']['cash']===null,'Restricted group received general cash/other clients');
 $cash=$request('cash');finance_assert($cash['body']['due']===null&&!isset($cash['body']['cash']['balance']),'Balance permission leaked across cache scopes');
 finance_assert($request('denied')['status']===403&&$request('full',array('revoke'=>'1'))['status']===403,'Cache bypassed current permission denial');
 $db->query("INSERT INTO sis_lanc VALUES ('alpha',5,'aberto',0,CURRENT_DATE)");
 finance_assert($request('full')['body']['due']['amount']==30,'Automatic cache TTL ignored');
 finance_assert($request('full',array('refresh'=>'1'))['body']['due']['amount']==35,'Manual refresh did not bypass TTL');
 $db->query("INSERT INTO sis_opcao VALUES ('suite_finance_summary_enabled','nao')");finance_assert($request('full')['status']===403,'Disabled summary served cached values');
 echo 'PASS financial amounts, reduced aggregate SQL, groups, balance permissions, revocation, manual refresh and disabled widget'.PHP_EOL;
 echo 'MEASURE isolated fixture SELECTs first='.$first['queries'].' cached='.$cached['queries'].PHP_EOL;
}finally{$db->query('DROP DATABASE `'.$schema.'`');foreach(glob($tmp.'/*') as $file)unlink($file);rmdir($tmp);}
