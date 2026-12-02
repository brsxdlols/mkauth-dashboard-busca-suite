<?php
function retention_check($value,$name){if(!$value)throw new RuntimeException($name);echo 'PASS '.$name.PHP_EOL;}
function retention_fixture(mysqli $db) {
 mka_radius_retention_install($db);mka_radius_retention_install($db);$s=mka_radius_retention_state($db);retention_check(!$s['enabled']&&$s['days']===30,'disabled default and idempotent install');
 mka_radius_retention_save($db,'test','preview','14','1','');$s=mka_radius_retention_state($db);retention_check(!$s['enabled']&&$s['days']===14&&$s['revision']===2,'preview saves days without activation');
 try{mka_radius_retention_save($db,'test','enable','14','2','invalid');throw new LogicException('Missing preview accepted');}catch(DomainException $expected){}
 $raw=json_encode(['revision'=>2,'days'=>14,'generated_at'=>time(),'files'=>[],'free_bytes'=>1000000000]);$q=$db->prepare('UPDATE suite_radius_retention SET report=? WHERE id=1');$q->bind_param('s',$raw);$q->execute();
 $s=mka_radius_retention_state($db);mka_radius_retention_save($db,'test','enable','14','2',$s['report_digest']);retention_check(mka_radius_retention_state($db)['enabled'],'preview digest required to activate');
 try{mka_radius_retention_save($db,'test','disable','14','2','');throw new LogicException('Stale config accepted');}catch(DomainException $expected){}
 mka_radius_retention_save($db,'test','disable','14','3','');retention_check(!mka_radius_retention_state($db)['enabled'],'disable and revision protection');
 $db->query("UPDATE suite_radius_retention SET enabled=0,days=30,revision=1,operator='',report=NULL WHERE id=1");
 $raw=json_encode(['revision'=>1,'days'=>30,'generated_at'=>time(),'files'=>[],'free_bytes'=>1000000000]);$q=$db->prepare('UPDATE suite_radius_retention SET report=? WHERE id=1');$q->bind_param('s',$raw);$q->execute();
 retention_check(mka_radius_retention_enable_default($db),'installer activates default 30 days after preview');
 retention_check(!mka_radius_retention_enable_default($db),'reinstall preserves active choice');
 mka_radius_retention_save($db,'admin','disable','30','2','');
 retention_check(!mka_radius_retention_enable_default($db)&&!mka_radius_retention_state($db)['enabled'],'explicit disabled choice is preserved on update');
}
