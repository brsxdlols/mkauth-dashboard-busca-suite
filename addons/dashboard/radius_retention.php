<?php
function mka_radius_retention_install(mysqli $db) {
 $db->query("CREATE TABLE IF NOT EXISTS suite_radius_retention (id TINYINT PRIMARY KEY,enabled TINYINT NOT NULL DEFAULT 0,days INT NOT NULL DEFAULT 30,revision INT NOT NULL DEFAULT 1,operator VARCHAR(100) NOT NULL DEFAULT '',report MEDIUMTEXT NULL,updated_at DATETIME NULL) ENGINE=InnoDB");
 $db->query('INSERT IGNORE INTO suite_radius_retention(id) VALUES(1)');
}
function mka_radius_retention_state(mysqli $db) {
 $row=$db->query('SELECT * FROM suite_radius_retention WHERE id=1')->fetch_assoc();
 if(!$row)throw new RuntimeException('RetenÃ§Ã£o ainda nÃ£o instalada.');
 $row['days']=(int)$row['days'];$row['revision']=(int)$row['revision'];$row['enabled']=(bool)$row['enabled'];$row['report_digest']=hash('sha256',(string)$row['report']);$row['report']=json_decode($row['report']??'null',true);return $row;
}
function mka_radius_retention_save(mysqli $db,$operator,$action,$days,$revision,$digest) {
 if(!is_string($days)||!ctype_digit($days)||(int)$days<1||(int)$days>3650||!is_string($revision)||!ctype_digit($revision))throw new InvalidArgumentException('Informe retenÃ§Ã£o entre 1 e 3650 dias.');
 $db->begin_transaction();try{
  $row=$db->query('SELECT * FROM suite_radius_retention WHERE id=1 FOR UPDATE')->fetch_assoc();
  if((int)$row['revision']!==(int)$revision)throw new DomainException('ConfiguraÃ§Ã£o alterada. Atualize a pÃ¡gina.');
  $enabled=0;
  if($action==='enable'){
   $report=json_decode($row['report']??'null',true);
   if(!is_string($digest)||!hash_equals(hash('sha256',(string)$row['report']),$digest)||!is_array($report)||isset($report['error'])||$report['revision']!==(int)$revision||$report['days']!==(int)$days||time()-(int)$report['generated_at']>180)throw new DomainException('Solicite uma prÃ©via atualizada antes de ativar.');
   $enabled=1;
  }elseif($action!=='preview'&&$action!=='disable')throw new InvalidArgumentException('AÃ§Ã£o invÃ¡lida.');
  if($action==='preview'&&(int)$row['enabled'])throw new DomainException('Desative a polÃ­tica antes de alterar o prazo e gerar outra prÃ©via.');
  $days=(int)$days;$q=$db->prepare('UPDATE suite_radius_retention SET enabled=?,days=?,revision=revision+1,operator=?,updated_at=NOW() WHERE id=1');$q->bind_param('iis',$enabled,$days,$operator);$q->execute();$db->commit();
 }catch(Throwable $e){$db->rollback();throw $e;}
}

function mka_radius_retention_enable_default(mysqli $db) {
 $state=mka_radius_retention_state($db);
 $default=!$state['enabled']&&$state['days']===30&&$state['revision']===1&&$state['operator']==='';
 if($default)mka_radius_retention_save($db,'suite-installer','enable','30','1',$state['report_digest']);
 return $default;
}
