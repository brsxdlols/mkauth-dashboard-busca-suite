<?php
require_once __DIR__.'/json_compat.php';
// Derived, non-authoritative data only. Never cache authentication, CSRF or session IDs.
function mka_private_cache_directory(){
 $runtime=function_exists('posix_geteuid')?(string)posix_geteuid():PHP_SAPI;
 return rtrim(sys_get_temp_dir(),'/').'/mka-suite-cache-'.substr(hash('sha256',dirname(__DIR__,2).'|'.$runtime),0,16);
}
function mka_private_cache($namespace,$key,$ttl,$build){
 if(!preg_match('/^[a-z0-9_-]{1,40}$/D',$namespace))throw new InvalidArgumentException('Invalid cache namespace');
 $dir=mka_private_cache_directory();
 if(is_link($dir)||(!is_dir($dir)&&!@mkdir($dir,0700,true)))return $build();
 if((fileperms($dir)&0077)!==0||(function_exists('posix_geteuid')&&fileowner($dir)!==posix_geteuid()))return $build();
 $path=$dir.'/'.$namespace.'-'.hash('sha256',(string)$key).'.json';$lock=$path.'.lock';
 if(is_link($path)||is_link($lock))return $build();
 $read=function()use($path){if(!is_file($path))return null;$data=json_decode((string)@file_get_contents($path),true);return is_array($data)&&isset($data['at'])&&array_key_exists('value',$data)?$data:null;};
 $cached=$read();$now=time();$valid=$cached&&$cached['at']<=$now+2&&$now-$cached['at']<=$ttl;
 if($valid&&$ttl>0)return $cached['value'];
 $h=@fopen($lock,'c');if(!$h)return $build();@chmod($lock,0600);
 if(!flock($h,LOCK_EX|LOCK_NB)){fclose($h);if($cached&&$cached['at']<=$now+2&&$now-$cached['at']<=max(30,$ttl))return $cached['value'];throw new RuntimeException('Cached indicator is being refreshed');}
 $temp=null;
 try{
  $latest=$read();if($ttl>0&&$latest&&$latest['at']<=time()+2&&time()-$latest['at']<=$ttl)return $latest['value'];
  $value=$build();$encoded=mka_json_encode(array('at'=>time(),'value'=>$value),mka_json_utf8_flag()|JSON_UNESCAPED_UNICODE);
  if($encoded!==false){$temp=tempnam($dir,'.cache-');if($temp!==false){chmod($temp,0600);if(file_put_contents($temp,$encoded)!==false)rename($temp,$path);}}
  return $value;
 }finally{if($temp&&is_file($temp))@unlink($temp);flock($h,LOCK_UN);fclose($h);}
}
