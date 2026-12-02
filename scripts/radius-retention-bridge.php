<?php
if(PHP_SAPI!=='cli')exit(1);
ob_start();require '/opt/mk-auth/include/configure.php';require '/opt/mk-auth/include/conexao.php';ob_end_clean();
require '/opt/mk-auth/admin/addons/dashboard/radius_retention.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
try{
 $action=$argv[1]??'';
 if($action==='install'){mka_radius_retention_install($LOADMYSQL);$result=['installed'=>true];}
 elseif($action==='enable-default'){
  $default=mka_radius_retention_enable_default($LOADMYSQL);
  $result=['default_activated'=>$default,'state'=>mka_radius_retention_state($LOADMYSQL)];
 }
 elseif($action==='state'){$result=mka_radius_retention_state($LOADMYSQL);}
 elseif($action==='read'){$state=mka_radius_retention_state($LOADMYSQL);$result=['enabled'=>$state['enabled'],'days'=>$state['days'],'revision'=>$state['revision']];}
 elseif($action==='report'){
  $raw=stream_get_contents(STDIN,1048577);$data=json_decode($raw,true);
  if(strlen($raw)>1048576||!is_array($data)||!is_int($data['revision']??null))throw new RuntimeException('Invalid report');
  $revision=$data['revision'];$q=$LOADMYSQL->prepare('UPDATE suite_radius_retention SET report=? WHERE id=1 AND revision=?');$q->bind_param('si',$raw,$revision);$q->execute();$result=['saved'=>$q->affected_rows===1];
 }else throw new RuntimeException('Unknown action');
 echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){fwrite(STDERR,"Retenção indisponível; confira a instalação.\n");exit(1);}
