<?php
require __DIR__.'/native-activity-permissions.php';
function check_permission($ok,$message){if(!$ok)throw new RuntimeException($message);}
$root=sys_get_temp_dir().'/mka-activity-perms-'.bin2hex(random_bytes(8));
mkdir($root,0700);
$file=$root.'/logs_ajax-'.str_repeat('a',64).'.hhvm';
$private=$root.'/private';
try {
 file_put_contents($file,'fixture');chmod($file,0600);
 file_put_contents($private,'private');chmod($private,0600);
 mka_activity_runtime_permissions($file,$root);clearstatcache();
 check_permission((fileperms($root)&0777)===0750,'Directory remains inaccessible');
 check_permission((fileperms($file)&0777)===0640,'Runtime mode differs');
 check_permission((fileperms($private)&0777)===0600,'Private file changed');
 check_permission(fileowner($file)===0,'Runtime must remain root owned');
 unlink($file);symlink($private,$file);
 $refused=false;try{mka_activity_runtime_permissions($file,$root);}catch(RuntimeException $e){$refused=true;}
 check_permission($refused,'Symlink accepted');
 echo "Activity runtime permissions: OK\n";
} finally {if(is_link($file)||is_file($file))unlink($file);unlink($private);rmdir($root);}
