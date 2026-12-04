<?php
require __DIR__.'/../addons/shared/installation_delete.php';
function check_delete($value){if(!$value)throw new RuntimeException('Deletion authorization regression.');}
$token=str_repeat('a',64);$key=hash('sha256',$token);$input=array('idinst'=>array('7'),'post_uuid'=>array(7=>'12345678-1234-1234-1234-123456789012'),'installation_delete_grant'=>$token);
$initial=array('installation_delete_grants'=>array($key=>array('actor'=>'operator','expires'=>190,'selection'=>array(7,$input['post_uuid'][7]))));
$session=$initial;check_delete(!mka_installation_delete_consume($session,'other',$input,100));check_delete(isset($session['installation_delete_grants'][$key]));
$session=$initial;check_delete(!mka_installation_delete_consume($session,'operator',$input,191));
$session=$initial;$changed=$input;$changed['idinst']=array('8');$changed['post_uuid'][8]=$input['post_uuid'][7];check_delete(!mka_installation_delete_consume($session,'operator',$changed,100));
$session=$initial;$changed=$input;$changed['post_uuid'][7]='12345678-1234-1234-1234-999999999999';check_delete(!mka_installation_delete_consume($session,'operator',$changed,100));
$session=$initial;check_delete(mka_installation_delete_consume($session,'operator',$input,100));check_delete(!mka_installation_delete_consume($session,'operator',$input,100));
$session=$initial;$changed=$input;unset($changed['installation_delete_grant']);check_delete(!mka_installation_delete_consume($session,'operator',$changed,100));
echo "PASS actor, selected request, expiry and one-use deletion authorization\n";
