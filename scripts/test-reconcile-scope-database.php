<?php
if(PHP_SAPI!=='cli')exit(2);
if(!getenv('MK_TEST_DB_PASSWORD')){echo "SKIP explicit fixture database credentials absent\n";exit(0);}
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$source=file_get_contents(__DIR__.'/install-radius-reconcile.sh');preg_match("/<<'GUARD_PHP'\n(.*?)\nGUARD_PHP/s",$source,$guard);eval(substr($guard[1],5));
$db=new mysqli(getenv('MK_TEST_DB_HOST')?:'127.0.0.1',getenv('MK_TEST_DB_USER')?:'root',getenv('MK_TEST_DB_PASSWORD'),getenv('MK_TEST_DB_NAME')?:'test');$db->set_charset('latin1');
// Session-local fixture tables shadow names only on this disposable connection.
$db->query('CREATE TEMPORARY TABLE sis_cliente(login VARCHAR(64) CHARACTER SET latin1 COLLATE latin1_swedish_ci PRIMARY KEY) ENGINE=InnoDB');
$db->query('CREATE TEMPORARY TABLE sis_adicional(login VARCHAR(64),username VARCHAR(64) PRIMARY KEY) ENGINE=InnoDB');
try{
 $db->query("INSERT INTO sis_cliente VALUES ('local'),('Pad ')");
 $db->query("INSERT INTO sis_adicional VALUES ('local','child'),('missing','orphan')");
 mka_reconcile_scope_load($db,array('LOCAL','pad','child','foreign','orphan',"x') OR 1=1--"));
 foreach(array('local','pad','child')as$name)if(!mka_reconcile_is_owned($name))throw new RuntimeException('Valid native identity lost');
 foreach(array('foreign','orphan',"x') OR 1=1--")as$name)if(mka_reconcile_is_owned($name))throw new RuntimeException('Foreign/orphan/injected identity accepted');
 $before=$GLOBALS['mka_reconcile_query_count'];mka_reconcile_scope_load($db,array('foreign','LOCAL','child'));
 if($GLOBALS['mka_reconcile_query_count']!==$before)throw new RuntimeException('Known scope was queried again');
 echo "PASS actual prepared IN queries, native main/additional joins, orphan exclusion, case/padding, bound injection and cache\n";
}catch(Exception $error){$db->query('DROP TEMPORARY TABLE sis_adicional');$db->query('DROP TEMPORARY TABLE sis_cliente');throw $error;}
$db->query('DROP TEMPORARY TABLE sis_adicional');$db->query('DROP TEMPORARY TABLE sis_cliente');
