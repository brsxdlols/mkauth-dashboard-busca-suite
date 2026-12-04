<?php
if(PHP_SAPI!=='cli')exit(1);
$admin=rtrim($argv[1]??'/opt/mk-auth/admin','/');$backup=$argv[2]??'';
try{
 if(!$backup||!is_dir($backup))throw new RuntimeException('Backup directory required.');
 $target=$admin.'/avisobot.hhvm';
 if(is_link($target)||!is_file($target))throw new RuntimeException('Native notification endpoint unavailable.');
 $raw=file_get_contents($target);
 if(strpos($raw,'mka-suite-native-notifications-v1')!==false){echo "[desempenho] Avisos: liberação antecipada da sessão já instalada.\n";exit;}
 $helper=$admin.'/addons/shared/native_notification_performance.php';
 require $admin.'/addons/shared/native_activity_performance.php';require $helper;
 eval('?>'.mka_activity_decoder_source($raw,$target));
 if(!isset($mkaActivityDecoded)||!is_string($mkaActivityDecoded))throw new RuntimeException('Native notification decoding failed.');
 mka_notification_patch_body($mkaActivityDecoded);
 $storage='/var/lib/mkauth-suite-native-notifications';if(!is_dir($storage)&&!mkdir($storage,0755,true))throw new RuntimeException('Original storage unavailable.');
 $original=$storage.'/avisobot-'.hash('sha256',$raw).'.hhvm';
 if(!file_exists($original)&&file_put_contents($original,$raw,LOCK_EX)===false)throw new RuntimeException('Original backup failed.');
 if(is_link($original)||hash_file('sha256',$original)!==hash('sha256',$raw))throw new RuntimeException('Original checksum mismatch.');
 chmod($original,0444);if(!copy($target,$backup.'/avisobot-before.hhvm'))throw new RuntimeException('Rollback backup failed.');
 $wrapper="<?php\n/* mka-suite-native-notifications-v1 */\nrequire_once ".var_export($admin.'/addons/shared/native_activity_performance.php',true).";\nrequire_once ".var_export($helper,true).";\n\$mkaNotificationOriginal=".var_export($original,true).";\ntry{eval('?>'.mka_activity_decoder_source(file_get_contents(\$mkaNotificationOriginal),\$mkaNotificationOriginal));\$mkaNotificationProgram=mka_notification_patch_body(\$mkaActivityDecoded);}catch(Throwable \$e){http_response_code(503);exit('Avisos temporariamente indisponiveis.');}\neval(\$mkaNotificationProgram);\n";
 $stage=$target.'.notification-next';if(file_exists($stage)||is_link($stage))throw new RuntimeException('Unexpected staging file.');
 if(file_put_contents($stage,$wrapper,LOCK_EX)===false)throw new RuntimeException('Staging failed.');
 exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($stage).' 2>&1',$lint,$status);
 if($status){unlink($stage);throw new RuntimeException('Wrapper syntax check failed.');}
 chmod($stage,fileperms($target)&0777);chown($stage,fileowner($target));chgrp($stage,filegroup($target));
 if(!rename($stage,$target))throw new RuntimeException('Atomic installation failed.');
 echo "[desempenho] Avisos: sessão liberada após autenticação; notificações nativas preservadas.\n";
}catch(Throwable $e){fwrite(STDERR,'[aviso] Avisos nativos preservados: '.$e->getMessage()."\n");exit(1);}
