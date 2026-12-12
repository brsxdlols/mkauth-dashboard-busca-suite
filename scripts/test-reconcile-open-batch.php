<?php
$source=file_get_contents(__DIR__.'/install-radius-reconcile.sh');
$start=strpos($source,'function mka_reconcile_open_index(');
$end=strpos($source,'function log_line(', $start);
eval(substr($source,$start,$end-$start));
function check_batch($ok,$reason){if(!$ok)throw new RuntimeException($reason);}
foreach(array(500,1000,3000,5000,10000,20000) as $size){
 $rows=array();for($i=0;$i<$size;$i++)$rows[]=array('radacctid'=>$i+1,'username'=>'user'.$i,'acctsessionid'=>'0x'.dechex($i),'accounting_stale'=>0);
 $index=mka_reconcile_open_index($rows);
 for($i=0;$i<$size;$i++)check_batch(mka_reconcile_open_find($index,'user'.$i,dechex($i))['radacctid']===$i+1,'batch identity');
 echo 'PASS indexed fixture identities: '.$size.PHP_EOL;
}
$rows=array(array('radacctid'=>1,'username'=>' A ','acctsessionid'=>'0xabc','accounting_stale'=>0),array('radacctid'=>2,'username'=>'a','acctsessionid'=>'abc ','accounting_stale'=>0));
$index=mka_reconcile_open_index($rows);
check_batch(mka_reconcile_open_find($index,'a','abc')['radacctid']===2,'latest identity');
check_batch(mka_reconcile_open_find($index,'b','abc')===null,'different subscriber');
$rows[]=array('radacctid'=>3,'username'=>"caf".chr(233),'acctsessionid'=>'abc','accounting_stale'=>0);
check_batch(mka_reconcile_open_find(mka_reconcile_open_index($rows),'a','abc')===false,'non ASCII must use legacy collation');
echo 'PASS duplicate, padding, separate subscriber and unsafe collation fallback'.PHP_EOL;

check_batch(mka_reconcile_batch_collation(array('username'=>'utf8mb4_general_ci','acctsessionid'=>'latin1_swedish_ci')),'Known ASCII-compatible collation rejected');
check_batch(!mka_reconcile_batch_collation(array('username'=>'utf8_turkish_ci','acctsessionid'=>'utf8mb4_general_ci')),'Unknown locale must preserve native SQL case rules');
check_batch(mka_reconcile_open_find(mka_reconcile_open_index(array(),false),'user','abc')===false,'Unverified collation must use native lookup');
echo 'PASS explicit collation allowlist and unknown locale SQL fallback'.PHP_EOL;

$nullIndex=mka_reconcile_open_index(array(array('radacctid'=>1,'username'=>null,'acctsessionid'=>'abc')));
check_batch(mka_reconcile_open_find($nullIndex,'','abc')===null,'SQL NULL must not become an empty login match');
check_batch(mka_reconcile_id_after('9223372036854775807','9223372036854775806'),'Large native accounting ID comparison lost precision');
echo 'PASS SQL NULL behavior and exact large accounting ID order'.PHP_EOL;
