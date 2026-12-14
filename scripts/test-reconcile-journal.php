<?php
if (isset($argv[1])) require $argv[1];
else {
    $source=file_get_contents(__DIR__.'/install-radius-reconcile.sh');
    $start=strpos($source,'// mka-reconcile-journal-v1');
    $end=strpos($source,'function offline_guard_path(', $start);
    if($start===false||$end===false)throw new RuntimeException('Journal template missing');
    eval(substr($source,$start,$end-$start));
}
function check($ok,$message){if(!$ok)throw new RuntimeException($message);}
$base=sys_get_temp_dir().'/mka-journal-test-'.bin2hex(function_exists('random_bytes')?random_bytes(6):openssl_random_pseudo_bytes(6));mkdir($base,0700);
$file=$base.'/reopen-rollback-'.date('Ymd').'.jsonl';
$record=array('saved_at'=>date('c'),'operation'=>'reopen','row_php_base64'=>base64_encode(serialize(array('radacctid'=>1,'username'=>"fixture\xff"))));
$priorCfg=isset($cfg)?$cfg:null;$cfg=array('rollback_min_free_bytes'=>PHP_INT_MAX);$blocked=false;
try{mka_journal_prepare($file,$record);}catch(Exception $error){$blocked=true;}
if(!$blocked||file_exists($file))throw new RuntimeException('Low disk reserve did not refuse before accounting');$cfg=$priorCfg;
$j=mka_journal_prepare($file,$record);check(is_file($j['pending']),'write ahead missing');
mka_journal_finish($j,0);check(!file_exists($file)&&!file_exists($j['pending']),'no-op journal grew');
$j=mka_journal_prepare($file,$record);mka_journal_finish($j,null);check(is_file($j['pending']),'uncertain result lost recovery');
$blocked=false;try{mka_journal_prepare($file,$record);}catch(Exception $e){$blocked=true;}check($blocked,'duplicate pending accepted');
mka_journal_finish($j,1);check(!file_exists($j['pending']),'applied pending not finalized');
$d=json_decode(file_get_contents($file),true);check($d['row_php_base64']===$record['row_php_base64'],'exact bytes lost');
check(count(file($file))===1,'unexpected journal count');
$record['row_php_base64']=base64_encode(serialize(array('radacctid'=>2)));
$j=mka_journal_prepare($file,$record);mkdir($base.'/blocked');$j['file']=$base.'/blocked';
$failed=false;try{mka_journal_finish($j,1);}catch(Exception $e){$failed=true;}
check($failed&&is_file($j['pending']),'append failure lost recovery');
unlink($j['pending']);rmdir($base.'/blocked');unlink($file);rmdir($base.'/journal-pending');rmdir($base);
echo "PASS write-ahead, no-op, uncertain SQL, duplicate pending, exact bytes, applied journal, disk reserve and append failure\n";
