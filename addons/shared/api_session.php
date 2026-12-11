<?php
// Called only after the native administrative session has been authenticated.
function mka_api_session_finalize(){
 // Non-authorizing coordination nonce: never derive browser sharing scope from a session ID.
 if(!is_string($_SESSION['suite_poll_scope']??null)||!preg_match('/^[a-f0-9]{32}$/D',$_SESSION['suite_poll_scope']))$_SESSION['suite_poll_scope']=bin2hex(random_bytes(16));
 $tokens=array('payment_events.php'=>'mka_payment_csrf','time_status.php'=>'suite_time_csrf','visit_reminders_api.php'=>'suite_visit_reminders_csrf');
 $script=basename((string)($_SERVER['SCRIPT_FILENAME']??''));
 $token=defined('MKA_ADMIN_API_TOKEN')?MKA_ADMIN_API_TOKEN:($tokens[$script]??null);
 if(in_array($token,array_values($tokens),true)&&empty($_SESSION[$token]))$_SESSION[$token]=bin2hex(random_bytes(32));
 if($script==='web_session_counts.php'&&($_SERVER['HTTP_X_MKA_SESSION_HEARTBEAT']??'')==='1'){
  require_once __DIR__.'/web_session_counts.php';mka_web_session_track_current();
 }
 if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
}
