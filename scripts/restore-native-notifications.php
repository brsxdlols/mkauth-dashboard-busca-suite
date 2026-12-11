<?php
// CLI-only recovery of the exact vendor bytes; no employee session is opened or removed.
if(PHP_SAPI!=='cli')exit(1);
$admin=rtrim($argv[1]??'/opt/mk-auth/admin','/');$backup=$argv[2]??'';
try{
 $target=$admin.'/avisobot.hhvm';if(!is_file($target)){echo "[info] Avisos nativos ausentes; preservado.\n";exit;}
 if(is_link($target))throw new RuntimeException('Avisos simbolicos; preservados.');
 $raw=file_get_contents($target);if(strpos($raw,'mka-suite-native-notifications-v1')===false){echo "[OK] Avisos nativos sem wrapper de sessao.\n";exit;}
 if(preg_match_all('/\$mkaNotificationOriginal=\x27([^\x27]+)\x27/',$raw,$matches)!==1)throw new RuntimeException('Wrapper desconhecido; preservado.');
 $original=$matches[1][0];$real=realpath($original);
 if(!$real||$real!==$original||is_link($original)||!preg_match('~^/var/lib/mkauth-suite-native-notifications/avisobot-([a-f0-9]{64})\.hhvm$~D',$original,$hash))throw new RuntimeException('Backup nativo nao reconhecido.');
 if(!hash_equals($hash[1],hash_file('sha256',$original)))throw new RuntimeException('Checksum nativo divergente.');
 if(!$backup)throw new RuntimeException('Backup obrigatorio.');if(!is_dir($backup)&&!mkdir($backup,0700,true))throw new RuntimeException('Falha no backup.');chmod($backup,0700);
 if(!copy($target,$backup.'/avisobot-wrapper-before.hhvm'))throw new RuntimeException('Falha ao salvar wrapper anterior.');
 $stage=tempnam($admin,'.native-notifications-');
 try{
  if(!copy($original,$stage))throw new RuntimeException('Falha ao preparar codigo nativo.');
  exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($stage).' 2>&1',$lint,$status);if($status)throw new RuntimeException('Sintaxe nativa inesperada.');
  if(file_get_contents($target)!==$raw)throw new RuntimeException('Endpoint alterado durante recuperacao.');
  chmod($stage,fileperms($target)&0777);chown($stage,fileowner($target));chgrp($stage,filegroup($target));
  if(!rename($stage,$target))throw new RuntimeException('Falha na restauracao atomica.');
 }finally{if(is_file($stage))unlink($stage);}
 echo "[OK] Avisos nativos restaurados; expiracao e encerramento de sessao preservados.\n";
}catch(Throwable $e){fwrite(STDERR,'[erro] '.$e->getMessage()."\n");exit(1);}
