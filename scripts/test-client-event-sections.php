<?php
if(PHP_SAPI!=='cli')exit(1);
require $argv[1];
function sections_check($ok,$message){if(!$ok)throw new RuntimeException($message);}
$events=array();for($i=0;$i<61;$i++)$events[]=array('kind'=>'instalacao','id'=>$i);
$events[]=array('kind'=>'adicional','id'=>61);for($i=0;$i<26;$i++)$events[]=array('kind'=>'cancelamento','id'=>100+$i);
$events[]=array('kind'=>'reativacao','id'=>200);
$s=rc_event_sections($events,'todos',array());
sections_check(array_keys($s)===array('ativacoes','cancelamentos','reativacoes'),'Section order');
sections_check($s['ativacoes']['total']===62&&count($s['ativacoes']['rows'])===50,'Activation pagination');
sections_check($s['cancelamentos']['total']===26&&count($s['cancelamentos']['rows'])===26,'Cancellations hidden by activations');
sections_check($s['reativacoes']['total']===1,'Reactivation missing');
$s=rc_event_sections($events,'todos',array('pagina_ativacoes'=>2,'pagina_cancelamentos'=>1));
sections_check(count($s['ativacoes']['rows'])===12&&$s['ativacoes']['rows'][11]['kind']==='adicional','Additional lost');
sections_check($s['cancelamentos']['page']===1,'Pagination coupled');
foreach(array('instalacao'=>61,'cancelamento'=>26,'reativacao'=>1,'adicional'=>1,'instalacoes_reativacoes'=>62)as$kind=>$total){$s=rc_event_sections($events,$kind,array('pagina'=>999));sections_check(count($s)===1&&$s[$kind]['total']===$total,'Filter isolation');sections_check($s[$kind]['page']===$s[$kind]['pages'],'Clamp');}
$s=rc_event_sections(array(),'todos',array('pagina_ativacoes'=>array(2)));sections_check($s['ativacoes']['page']===1&&$s['ativacoes']['rows']===array(),'Empty and invalid page');
$e=rc_event(array('nome'=>'Fixture','login'=>'fixture','uuid_cliente'=>'fixture-id','cidade'=>'Cidade teste','endereco'=>'Rua de teste','numero'=>'12'),'instalacao','2026-12-13');sections_check($e['city']==='Cidade teste'&&$e['address']==='Rua de teste, 12','Address missing');
echo "PASS sections, independent pagination, additions, filters, empty results and page bounds\n";
