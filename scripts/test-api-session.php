<?php
// Private files only: validate token persistence before releasing the native-like lock.
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../addons/shared/api_session.php';
$dir=sys_get_temp_dir().'/mka-api-session-test-'.bin2hex(random_bytes(6));mkdir($dir,0700);
ini_set('session.use_cookies','0');ini_set('session.gc_probability','0');session_save_path($dir);session_name('mka-api-test');
try{
 $deadline=time()+3600;
 foreach(array('payment_events.php'=>'mka_payment_csrf','time_status.php'=>'suite_time_csrf','visit_reminders_api.php'=>'suite_visit_reminders_csrf') as $endpoint=>$token){
  foreach(array(false,true) as $existing){
   session_id('fixture-'.bin2hex(random_bytes(10)));session_start();$_SESSION=array('MKA_Logado'=>true,'MKA_Usuario'=>'fixture','MKA_LLogout'=>$deadline,'native_field'=>'unchanged');
   if($existing)$_SESSION[$token]=str_repeat('a',48);
   $_SERVER['SCRIPT_FILENAME']=$endpoint;mka_api_session_finalize();
   if(session_status()===PHP_SESSION_ACTIVE)throw new RuntimeException('API retained session lock');
   $expected=$_SESSION[$token];$scope=$_SESSION['suite_poll_scope']??null;if(!is_string($scope)||!preg_match('/^[a-f0-9]{32}$/D',$scope))throw new RuntimeException('Missing independent polling scope');if(!is_string($expected)||strlen($expected)<48)throw new RuntimeException('Missing API token');
   session_start();
   if(($_SESSION['suite_poll_scope']??null)!==$scope||$_SESSION[$token]!==$expected||$_SESSION['MKA_LLogout']!==$deadline||$_SESSION['native_field']!=='unchanged')throw new RuntimeException('Token was not persisted or native session changed');
   if($existing&&$_SESSION[$token]!==str_repeat('a',48))throw new RuntimeException('Existing CSRF token changed');
   session_write_close();
  }
 }
 $_SERVER['SCRIPT_FILENAME']='web_session_counts.php';$_SERVER['HTTP_X_MKA_SESSION_HEARTBEAT']='1';$_SERVER['REMOTE_ADDR']='192.0.2.1';
 session_id('fixture-'.bin2hex(random_bytes(10)));session_start();$_SESSION=array('MKA_Logado'=>true,'MKA_Usuario'=>'fixture','MKA_LLogout'=>$deadline);
 mka_api_session_finalize();if(session_status()===PHP_SESSION_ACTIVE)throw new RuntimeException('Heartbeat retained native lock');
 session_start();if($_SESSION['suite_web_session_meta']['owner']!=='fixture'||$_SESSION['MKA_LLogout']!==$deadline)throw new RuntimeException('Heartbeat not persisted or extended authentication lifetime');session_write_close();
 echo 'PASS existing/new CSRF persistence, native fields/deadline unchanged, heartbeat and lock release before database work'.PHP_EOL;
}finally{if(session_status()===PHP_SESSION_ACTIVE)session_write_close();foreach(glob($dir.'/sess_*')?:array() as $file)unlink($file);rmdir($dir);}
