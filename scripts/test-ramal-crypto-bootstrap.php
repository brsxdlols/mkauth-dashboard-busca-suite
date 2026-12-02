<?php
// Fresh-process fixture: native crypto is absent until the reveal helper loads it.
$root=sys_get_temp_dir().'/suite-ramal-crypto-'.bin2hex(random_bytes(8));
$library=($argv[2]??'classes')==='libs'?'libs':'classes';
$shared=$root.'/admin/addons/shared';mkdir($shared,0700,true);mkdir($root.'/'.$library,0700);
$helper=$shared.'/ramal_api_access.php';copy($argv[1].'/ramal_api_access.php',$helper);
function check($condition,$message){if(!$condition)throw new RuntimeException($message);}
try{
 require $helper;
 check(!class_exists('MKAC_CRYPT',false),'Fixture must start without native crypto');
 $hash=password_hash(hash('sha256','fictitious-operator-password'),PASSWORD_BCRYPT);
 $closed=false;try{mka_ramal_verify_operator_password('fictitious-operator-password',$hash,'verifyFixture');}catch(RuntimeException $e){$closed=true;}
 check($closed,'Missing native class must fail closed');
 file_put_contents($root.'/'.$library.'/crypt.class','<?php class MKAC_CRYPT { public static function verifyFixture($password,$stored){ return password_verify($password,$stored); } }');
 check(mka_ramal_verify_operator_password('fictitious-operator-password',$hash,'verifyFixture')===true,'Native verifier was not loaded on demand');
 check(class_exists('MKAC_CRYPT',false),'Native class must be loaded');
 $legacy=hash('sha256','fictitious-operator-password');
 check(mka_ramal_verify_operator_password('fictitious-operator-password',$legacy,'verifyFixture'),'Legacy native browser token rejected');
 check(!mka_ramal_verify_operator_password($legacy,$legacy,'verifyFixture'),'Stored browser token accepted as entered password');
 check(!mka_ramal_verify_operator_password('fictitious-operator-password',password_hash('fictitious-operator-password',PASSWORD_BCRYPT),'verifyFixture'),'Native browser transformation omitted');
 check(mka_ramal_verify_operator_password('wrong-password',$hash,'verifyFixture')===false,'Wrong password accepted');
 check(mka_ramal_verify_operator_password($hash,$hash,'verifyFixture')===false,'Stored hash accepted as password');
 check(mka_ramal_verify_operator_password('',$hash,'verifyFixture')===false,'Empty password accepted');
 echo "PASS lazy native crypto loading; missing class, wrong password and hash reuse rejected\n";
}finally{
 foreach(array($root.'/'.$library.'/crypt.class',$helper) as $p)if(is_file($p))unlink($p);
 foreach(array($shared,$root.'/admin/addons',$root.'/admin',$root.'/'.$library,$root) as $p)rmdir($p);
}
