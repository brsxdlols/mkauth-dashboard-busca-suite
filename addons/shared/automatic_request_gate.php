<?php
// This is admission control, never authentication. Native authentication still runs.
// A single background request per PHP session may wait on native locks at a time.
// The OS lock survives client aborts until the PHP request actually ends.
function mka_auto_gate_acquire($directory,$key){
 if(is_link($directory))return null;
 if(!is_dir($directory)&&!@mkdir($directory,0700,true))return null;
 if(function_exists('posix_geteuid')&&fileowner($directory)!==posix_geteuid())return null;
 if((fileperms($directory)&0077)!==0)return null;
 $path=$directory.'/'.hash('sha256',$key).'.lock';if(is_link($path))return null;
 $h=@fopen($path,'c');if(!$h)return null;@chmod($path,0600);
 if(!flock($h,LOCK_EX|LOCK_NB)){fclose($h);return false;}
 return $h;
}
function mka_auto_request_enter(){
 $method=$_SERVER['REQUEST_METHOD']??'GET';
 $automatic=($_SERVER['HTTP_X_MKA_AUTOMATIC']??'')==='1'||(defined('MKA_AUTOMATIC_LEGACY_READ')&&MKA_AUTOMATIC_LEGACY_READ);
 if(!$automatic||($method!=='GET'&&!($method==='POST'&&defined('MKA_AUTOMATIC_READONLY_POST')&&MKA_AUTOMATIC_READONLY_POST)))return;
 require_once __DIR__.'/admin_session.php';
 $expected=mka_admin_session_expected_cookie();
 if($expected===null)return; // Let native initialization resolve unsupported layouts.
 $cookie=mka_admin_session_choose_cookie($_COOKIE,$expected);if($cookie===null)return;
 $sid=$_COOKIE[$cookie];$save=session_save_path();if(strpos($save,';')!==false)$save=substr($save,strrpos($save,';')+1);
 // Native MK-AUTH may select /var/tmp after the FPM default has been initialized.
 // Resolve admission without starting a session or loading an obfuscated native class.
 $directories=array($save,'/var/tmp');
 if(class_exists('MKAC_SESSAO',false)&&is_callable(array('MKAC_SESSAO','dir_sessao'))){try{$directories[]=MKAC_SESSAO::dir_sessao();}catch(Throwable $error){}}
 $exists=false;foreach($directories as $directory){if(!is_string($directory)||$directory==='')continue;$file=rtrim($directory,'/').'/sess_'.$sid;if(!is_link($file)&&is_file($file)){$exists=true;break;}}
 if(!$exists)return; // Unsupported native storage remains under the native authentication flow.
 $runtime=function_exists('posix_geteuid')?(string)posix_geteuid():PHP_SAPI;
 $directory=rtrim(sys_get_temp_dir(),'/').'/mka-suite-auto-'.substr(hash('sha256',dirname(__DIR__,2).'|'.$runtime),0,16);
 $handle=mka_auto_gate_acquire($directory,$cookie.'|'.$sid);
 if($handle===false||$handle===null){http_response_code($handle===false?429:503);header('Retry-After: 60');header('Cache-Control: no-store, private');header('Content-Type: application/json; charset=utf-8');echo '{"code":"automatic_request_busy","retry_after":60}';exit;}
 if(is_resource($handle))register_shutdown_function(function()use($handle){flock($handle,LOCK_UN);fclose($handle);});
}
