<?php
if(PHP_SAPI!=='cli')exit(1);
$source=str_replace("\r\n","\n",file_get_contents(__DIR__.'/install-radius-reconcile.sh'));
preg_match_all("/<<'PHP'\n(.*?)\nPHP\n/s",$source,$matches);
if(count($matches[1])!==2)throw new RuntimeException('Unexpected runtime/status templates');
$root=sys_get_temp_dir().'/mka-radius-status-test-'.bin2hex(random_bytes(6));
mkdir($root.'/admin/addons/shared',0700,true);mkdir($root.'/admin/addons/dashboard',0700,true);
file_put_contents($root.'/admin/addons/shared/notification_bootstrap.php',"<?php if(!defined('MKA_ADMIN_LIGHTWEIGHT_API')||!MKA_ADMIN_LIGHTWEIGHT_API)exit(90);define('FIXTURE_BOOTSTRAP_LOADED',true);");
file_put_contents($root.'/status.json','{"stats":{"fixture":9},"failed_routers":[]}');
$endpoint=str_replace("'/var/lib/mkauth_radius_ppp_reconcile/status.json'",var_export($root.'/status.json',true),$matches[1][1]);
try{
 foreach(array('admin/addons/dashboard/radius_status.php','admin/radius_status.php')as$path){
  file_put_contents($root.'/'.$path,$endpoint);
  $command='require '.var_export($root.'/'.$path,true).';if(!defined("FIXTURE_BOOTSTRAP_LOADED"))exit(91);';
  exec(escapeshellarg(PHP_BINARY).' -r '.escapeshellarg($command),$output,$exit);
  $data=json_decode(implode("\n",$output),true);$output=array();
  if($exit!==0||!$data['ok']||$data['stats']['fixture']!==9)throw new RuntimeException('Status alias did not use native-auth bootstrap: '.$path);
 }
 unlink($root.'/admin/addons/shared/notification_bootstrap.php');
 exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($root.'/admin/radius_status.php'),$output,$exit);
 $data=json_decode(implode("\n",$output),true);
 if($exit!==0||$data!==array('ok'=>false,'error'=>'Administrative bootstrap unavailable'))throw new RuntimeException('Missing authentication helper did not fail closed');
 echo "PASS Dashboard and native alias use authentication bootstrap; missing helper fails closed\n";
}finally{
 foreach(array('admin/addons/shared/notification_bootstrap.php','admin/addons/dashboard/radius_status.php','admin/radius_status.php','status.json')as$p)if(is_file($root.'/'.$p))unlink($root.'/'.$p);
 foreach(array('admin/addons/shared','admin/addons/dashboard','admin/addons','admin')as$p)rmdir($root.'/'.$p);rmdir($root);
}
