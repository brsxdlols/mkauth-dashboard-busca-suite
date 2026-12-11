<?php
// Record only the public native cookie NAME; never a cookie value or session ID.
if(PHP_SAPI!=='cli')exit(1);
$admin=rtrim($argv[1]??'/opt/mk-auth/admin','/');$backup=$argv[2]??'';$base=dirname($admin);
if(!is_file($base.'/include/configure.php')){echo "[info] Configuracao nativa ausente no destino alternativo; preservado.\n";exit;}
require_once $base.'/include/configure.php';
try{
 if(is_file($admin.'/login.hhvm')&&defined('KEY2PROVEDOR'))$name='_admin-'.sha1(KEY2PROVEDOR).'-MKA';
 elseif(!is_file($admin.'/login.hhvm')&&is_file($admin.'/login.php'))$name='mka';
 else throw new RuntimeException('Nome de sessao nativa nao reconhecido.');
 $path=$base.'/dados/suite-native-admin-cookie.json';if(!is_dir(dirname($path))||is_link($path))throw new RuntimeException('Diretorio nativo de dados nao reconhecido.');
 $content=json_encode(array('schema'=>1,'cookie_name'=>$name))."\n";
 if(is_file($path)&&file_get_contents($path)===$content){echo "[OK] Metadados do cookie nativo ja atualizados.\n";exit;}
 if(!$backup)throw new RuntimeException('Backup obrigatorio.');if(!is_dir($backup)&&!mkdir($backup,0700,true))throw new RuntimeException('Falha no diretorio de backup.');chmod($backup,0700);
 if(is_file($path)&&!copy($path,$backup.'/suite-native-admin-cookie.json'))throw new RuntimeException('Falha no backup dos metadados.');
 $tmp=tempnam(dirname($path),'.admin-cookie-');if($tmp===false)throw new RuntimeException('Falha ao preparar metadados.');
 try{if(file_put_contents($tmp,$content)!==strlen($content)||!chmod($tmp,0644)||!rename($tmp,$path))throw new RuntimeException('Falha na gravacao atomica dos metadados.');}finally{if(is_file($tmp))unlink($tmp);}
 echo "[OK] Nome do cookie administrativo vinculado a configuracao nativa.\n";
}catch(Throwable $e){fwrite(STDERR,'[erro] '.$e->getMessage()."\n");exit(1);}
