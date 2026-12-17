<?php
// Native configuration must be loaded before choosing this installation's cookie.
function mka_admin_session_expected_cookie() {
 $admin=dirname(__DIR__,2);if(!is_file($admin.'/login.hhvm')&&is_file($admin.'/login.php'))return 'mka';
 if(defined('KEY2PROVEDOR'))return '_admin-'.sha1(KEY2PROVEDOR).'-MKA';
 $path=dirname(__DIR__,3).'/dados/suite-native-admin-cookie.json';
 if(is_readable($path)&&!is_link($path)){$policy=json_decode((string)@file_get_contents($path),true);$name=is_array($policy)?($policy['cookie_name']??null):null;if(is_string($name)&&preg_match('/^(?:mka|_admin-[a-f0-9]{40}-MKA)$/D',$name))return $name;}
 return null;
}
function mka_admin_session_choose_cookie($cookies,$expected=null) {
 if($expected!==null)$names=isset($cookies[$expected])?array($expected):array();
 else {
  $names=array();foreach(array_keys($cookies) as $name)if(preg_match('/^_admin-[a-f0-9]{40}-MKA$/D',$name))$names[]=$name;
  if(count($names)===0&&isset($cookies['mka']))$names=array('mka');
 }
 if(count($names)!==1)return null;
 $name=$names[0];$id=$cookies[$name];
 return is_string($id)&&preg_match('/^[A-Za-z0-9,-]{1,128}$/D',$id)?$name:null;
}
function mka_admin_session_cookie_name(){return mka_admin_session_choose_cookie($_COOKIE,mka_admin_session_expected_cookie());}
function mka_admin_session_authenticated(){
 if(isset($_SESSION['MKA_LLogout'])&&is_numeric($_SESSION['MKA_LLogout'])&&time()>(int)$_SESSION['MKA_LLogout'])return false;
 return !empty($_SESSION['MKA_Logado'])||!empty($_SESSION['mka_logado'])||!empty($_SESSION['MM_Usuario']);
}
function mka_admin_session_start() {
 $expected=mka_admin_session_expected_cookie();
 if(session_status()===PHP_SESSION_ACTIVE)return $expected===null||session_name()===$expected;
 $name=mka_admin_session_cookie_name();if($name===null)return false;
 session_name($name);return session_start();
}
function mka_admin_session_is_api() {
 return (defined('MKA_ADMIN_JSON_REQUEST')&&MKA_ADMIN_JSON_REQUEST)
  ||strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH']??''))==='xmlhttprequest'
  ||strpos((string)($_SERVER['HTTP_ACCEPT']??''),'application/json')!==false;
}
function mka_admin_session_diagnostic($reason,$status) {
 $file=dirname(__DIR__,3).'/dados/suite-session-diagnostics.json';
 if(!is_readable($file))return;
 $config=json_decode((string)@file_get_contents($file),true);
 if(!is_array($config)||(int)($config['enabled_until']??0)<=time())return;
 $directory='/var/tmp/mka-suite-session-diagnostics';
 if(!is_dir($directory)||is_link($directory))return;
 $host=preg_replace('/[^a-zA-Z0-9.:-]/','',substr((string)($_SERVER['HTTP_HOST']??''),0,160));
 $path=parse_url((string)($_SERVER['REQUEST_URI']??''),PHP_URL_PATH);$path=preg_replace('/[^a-zA-Z0-9_\/.:-]/','',substr((string)$path,0,200));
 $actor=preg_replace('/[^a-zA-Z0-9_.@-]/','',substr((string)($_SESSION['MKA_Usuario']??($_SESSION['MM_Usuario']??'')),0,64));
 $cache=$directory.'/'.hash('sha256',$reason.'|'.$host.'|'.$path.'|'.$actor);
 $handle=@fopen($cache,'c+');if(!$handle)return;
 if(!flock($handle,LOCK_EX|LOCK_NB)){fclose($handle);return;}
 $last=(int)stream_get_contents($handle);if(time()-$last<300){flock($handle,LOCK_UN);fclose($handle);return;}
 ftruncate($handle,0);rewind($handle);fwrite($handle,(string)time());@chmod($cache,0600);flock($handle,LOCK_UN);fclose($handle);
 $count=0;foreach(array_keys($_COOKIE) as $name)if(preg_match('/^_admin-[a-f0-9]{40}-MKA$/D',$name))$count++;
 $expected=mka_admin_session_expected_cookie();
 $entry=json_encode(array('time'=>date('c'),'user'=>$actor,'host'=>$host,'endpoint'=>$path,'reason'=>$reason,'http'=>$status,'candidate_count'=>$count,'php_session_active'=>session_status()===PHP_SESSION_ACTIVE,'native_cookie_known'=>$expected!==null,'native_cookie_present'=>$expected!==null&&isset($_COOKIE[$expected]),'native_auth_present'=>mka_admin_session_authenticated(),'native_flag_present'=>!empty($_SESSION['MKA_Logado']),'deadline_expired'=>isset($_SESSION['MKA_LLogout'])&&is_numeric($_SESSION['MKA_LLogout'])&&time()>(int)$_SESSION['MKA_LLogout']));
 $logPath=$directory.'/events.jsonl';if(is_link($logPath))return;
 $log=@fopen($logPath,'ab');if(!$log)return;@chmod($logPath,0600);
 if(flock($log,LOCK_EX)){fwrite($log,$entry."\n");flock($log,LOCK_UN);}fclose($log);
}
function mka_admin_session_response($reason) {
 $login='/admin/login'.(is_file(dirname(__DIR__,2).'/login.hhvm')?'.hhvm':'.php');
 // A native login can redirect an expired but still flagged session back home.
 // Let the native logout clear/audit only this browser's expired session first.
 $expired=isset($_SESSION['MKA_LLogout'])&&is_numeric($_SESSION['MKA_LLogout'])&&time()>(int)$_SESSION['MKA_LLogout'];
 $flag=!empty($_SESSION['MKA_Logado'])||!empty($_SESSION['mka_logado'])||!empty($_SESSION['MM_Usuario']);
 $expected=mka_admin_session_expected_cookie();
 $own=session_status()===PHP_SESSION_ACTIVE&&($expected===null||session_name()===$expected);
 if($expired&&$flag&&$own){
  foreach(array('hhvm','php') as $extension){
   if(is_file(dirname(__DIR__,2).'/logout.'.$extension)){$login='/admin/logout.'.$extension;break;}
  }
 }
 $api=mka_admin_session_is_api();mka_admin_session_diagnostic($reason,$api?401:302);
 if(session_status()===PHP_SESSION_ACTIVE)session_abort();
 header('Cache-Control: no-store, private');
 if(!$api){header('Location: '.$login,true,(($_SERVER['REQUEST_METHOD']??'GET')==='POST'?303:302));return '';}
 http_response_code(401);header('Content-Type: application/json; charset=utf-8');
 return json_encode(array('error'=>'Sessao administrativa expirada. Entre novamente.','code'=>'authentication_required','login_url'=>$login));
}
function mka_admin_session_failure($reason){echo mka_admin_session_response($reason);exit;}
function mka_admin_session_verify() {
 if(!mka_admin_session_start())mka_admin_session_failure('cookie_missing_invalid_or_active_mismatch');
 if(!mka_admin_session_authenticated())mka_admin_session_failure(isset($_SESSION['MKA_LLogout'])&&is_numeric($_SESSION['MKA_LLogout'])&&time()>(int)$_SESSION['MKA_LLogout']?'native_logout_deadline_reached':'native_auth_missing');
 $count=0;foreach(array_keys($_COOKIE) as $name)if(preg_match('/^_admin-[a-f0-9]{40}-MKA$/D',$name))$count++;
 mka_admin_session_diagnostic($count>1?'native_cookie_selected_among_candidates':'native_session_valid',200);
}
function mka_admin_session_preflight() {
 if(session_status()===PHP_SESSION_ACTIVE){mka_admin_session_verify();return;}
 if(mka_admin_session_cookie_name()===null)mka_admin_session_failure('cookie_missing_or_invalid');
 // Let addons.inc initialize the native session itself, after native configuration.
}
function mka_admin_session_begin_native() {
 $GLOBALS['mka_suite_native_loader_pending']=true;
 ob_start();$GLOBALS['mka_suite_native_loader_level']=ob_get_level();
 if(!empty($GLOBALS['mka_suite_native_loader_shutdown']))return;
 $GLOBALS['mka_suite_native_loader_shutdown']=true;
 register_shutdown_function(function(){
  if(empty($GLOBALS['mka_suite_native_loader_pending']))return;
  $error=error_get_last();if($error&&in_array($error['type'],array(E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR),true)){if(!headers_sent())http_response_code(500);return;}
  if(mka_admin_session_authenticated())return;
  if(session_status()!==PHP_SESSION_ACTIVE){
   if(ob_get_level()===$GLOBALS['mka_suite_native_loader_level'])ob_end_clean();
   mka_admin_session_diagnostic('native_bootstrap_unavailable',503);
   http_response_code(503);header('Cache-Control: no-store, private');
   if(mka_admin_session_is_api()){header('Content-Type: application/json; charset=utf-8');echo '{"error":"Servico administrativo temporariamente indisponivel.","code":"session_bootstrap_unavailable"}';}
   else echo '<!doctype html><meta charset="utf-8"><title>Acesso administrativo</title><main><h1>Acesso temporariamente indisponivel</h1><p>Tente carregar a pagina novamente.</p></main>';
   return;
  }
  if(ob_get_level()===$GLOBALS['mka_suite_native_loader_level'])ob_end_clean();
  // Native authentication rejected the request. Preserve other shutdown callbacks.
  echo mka_admin_session_response('native_loader_rejected');
 });
}
function mka_admin_session_end_native() {
 $GLOBALS['mka_suite_native_loader_pending']=false;
 if(!mka_admin_session_authenticated()){
  if(ob_get_level()===$GLOBALS['mka_suite_native_loader_level'])ob_end_clean();
  mka_admin_session_failure(isset($_SESSION['MKA_LLogout'])&&is_numeric($_SESSION['MKA_LLogout'])&&time()>(int)$_SESSION['MKA_LLogout']?'native_logout_deadline_reached':'native_auth_missing');
 }
 if(ob_get_level()===$GLOBALS['mka_suite_native_loader_level'])ob_end_flush();
 mka_admin_session_verify();
}
