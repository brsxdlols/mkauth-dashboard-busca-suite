<?php
// Read-only billing audit. Never creates charges, receives payments or changes clients.
function mka_finance_filters($input,$today=null) {
    $today=$today?:new DateTimeImmutable('today');
    $read=function($key,$default)use($input){if(!isset($input[$key]))return $default;if(!is_string($input[$key]))throw new InvalidArgumentException('Filtro inválido.');return trim($input[$key]);};
    $from=$read('from',$today->format('Y-m'));$to=$read('to',$today->modify('first day of next month')->format('Y-m'));
    foreach(array($from,$to) as $month)if(!preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/D',$month))throw new InvalidArgumentException('Informe mês e ano válidos.');
    $start=new DateTimeImmutable($from.'-01');$last=new DateTimeImmutable($to.'-01');
    if($last<$start||($last->format('Y')-$start->format('Y'))*12+(int)$last->format('m')-(int)$start->format('m')>11)throw new InvalidArgumentException('Selecione até 12 meses consecutivos, em ordem.');
    $filter=array('from'=>$from,'to'=>$to,'basis'=>$read('basis','due'),'mode'=>$read('mode','missing'),'match'=>$read('match','any'),'search'=>$read('search',''),'billing'=>$read('billing','all'),'status'=>$read('status','all'),'page'=>max(1,min(100000,(int)$read('page','1'))));
    foreach(array('basis'=>array('due','reference'),'mode'=>array('missing','ending','titles'),'match'=>array('any','all'),'billing'=>array('all','titulo','carne'),'status'=>array('all','open','paid')) as $key=>$allowed)if(!in_array($filter[$key],$allowed,true))throw new InvalidArgumentException('Filtro inválido.');
    if(strlen($filter['search'])>200)throw new InvalidArgumentException('Pesquisa muito longa.');
    $filter['months']=array();for($d=$start;$d<=$last;$d=$d->modify('+1 month'))$filter['months'][]=$d->format('Y-m');
    $filter['start']=$start->format('Y-m-d');$filter['until']=$last->modify('+1 month')->format('Y-m-d');return $filter;
}
function mka_finance_month_predicate($month,$basis) {
    // Month strings originate only from the strict calendar parser above.
    if(!preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/D',$month))throw new InvalidArgumentException('Mês inválido.');
    $d=new DateTimeImmutable($month.'-01');
    if($basis==='due')return "(l.datavenc>='".$d->format('Y-m-d')."' AND l.datavenc<'".$d->modify('+1 month')->format('Y-m-d')."')";
    if($basis!=='reference')throw new InvalidArgumentException('Base inválida.');
    $names=array('JAN','FEV','MAR','ABR','MAI','JUN','JUL','AGO','SET','OUT','NOV','DEZ');
    return "UPPER(TRIM(l.referencia)) IN ('".$names[(int)$d->format('m')-1].'/'.$d->format('Y')."','".$d->format('m/Y')."','".$d->format('Y-m')."')";
}
function mka_finance_valid_monthly() {
    return "l.tipo='mensalidade' AND COALESCE(l.deltitulo,0)=0 AND l.status IN ('aberto','vencido','pago')";
}
function mka_finance_query($f,$scope) {
    $params=array();$where="($scope) AND c.cli_ativado='s' AND COALESCE(c.isento,'nao')<>'sim'";
    if($f['search']!==''){$where.=' AND (c.nome LIKE ? OR c.login LIKE ?)';$params[]='%'.$f['search'].'%';$params[]='%'.$f['search'].'%';}
    if($f['billing']!=='all'){$where.=' AND c.tipo_cob=?';$params[]=$f['billing'];}
    $valid=mka_finance_valid_monthly();$periods=array();$aggregates=array();$missing=array();$eligible=array();
    foreach($f['months'] as $i=>$month){
        $predicate=mka_finance_month_predicate($month,$f['basis']);$periods[]='('.$predicate.')';
        $aggregates[]="MAX(CASE WHEN $predicate THEN 1 ELSE 0 END) AS m$i";
        $end=(new DateTimeImmutable($month.'-01'))->modify('+1 month')->format('Y-m-d');
        $eligible[$i]="(c.data_ins IS NULL OR c.data_ins='0000-00-00 00:00:00' OR c.data_ins<'$end')";
        $missing[]="(".$eligible[$i]." AND COALESCE(f.m$i,0)=0)";
    }
    $period='('.implode(' OR ',$periods).')';
    if($f['mode']==='titles'){
        $from="FROM sis_cliente c INNER JOIN sis_lanc l ON l.login=c.login WHERE $where AND $valid AND $period";
        if($f['status']==='open')$from.=" AND l.status IN ('aberto','vencido')";
        if($f['status']==='paid')$from.=" AND l.status='pago'";
        $select='SELECT c.uuid_cliente,c.nome,c.login,c.tipo_cob,l.id,l.recibo,l.datavenc,l.referencia,l.status,l.valor,l.tipocob,l.codigo_carne ';
        return array('select'=>$select,'from'=>$from,'order'=>' ORDER BY l.datavenc,c.nome,l.id','params'=>$params);
    }
    if($f['mode']==='missing'){
        $from='FROM sis_cliente c LEFT JOIN (SELECT l.login,'.implode(',',$aggregates)." FROM sis_lanc l WHERE $valid AND $period GROUP BY l.login) f ON f.login=c.login WHERE $where AND (".implode($f['match']==='all'?' AND ':' OR ',$missing).')';
        $columns=array();foreach($f['months'] as $i=>$month)$columns[]='CASE WHEN '.$eligible[$i]." THEN COALESCE(f.m$i,0) ELSE NULL END AS m$i";
        return array('select'=>'SELECT c.uuid_cliente,c.nome,c.login,c.tipo_cob,'.implode(',',$columns).' ','from'=>$from,'order'=>' ORDER BY c.nome,c.login','params'=>$params);
    }
    // Ending uses the last due date among ALL valid monthly charges, including paid.
    // A later charge outside the selected window prevents a false ending alert.
    $from="FROM sis_cliente c INNER JOIN (SELECT l.login,MAX(l.datavenc) last_due,SUM(l.status IN ('aberto','vencido')) open_count FROM sis_lanc l WHERE $valid GROUP BY l.login) f ON f.login=c.login WHERE $where AND f.last_due>='".$f['start']."' AND f.last_due<'".$f['until']."'";
    return array('select'=>'SELECT c.uuid_cliente,c.nome,c.login,c.tipo_cob,f.last_due,f.open_count ','from'=>$from,'order'=>' ORDER BY f.last_due,c.nome,c.login','params'=>$params);
}
function mka_finance_execute($db,$sql,$params) {
    $q=$db->prepare($sql);if($params)$q->bind_param(str_repeat('s',count($params)),...$params);$q->execute();return $q->get_result();
}
function mka_finance_report($db,$f,$scope,$export=false) {
    $query=mka_finance_query($f,$scope);$total=(int)mka_finance_execute($db,'SELECT COUNT(*) '.$query['from'],$query['params'])->fetch_row()[0];
    if($export&&$total>10000)throw new DomainException('A exportação permite até 10.000 registros. Refine os filtros.');
    $page=min($f['page'],max(1,(int)ceil($total/50)));$limit=$export?10000:50;$offset=$export?0:($page-1)*50;
    $rows=mka_finance_execute($db,$query['select'].$query['from'].$query['order']." LIMIT $limit OFFSET $offset",$query['params'])->fetch_all(MYSQLI_ASSOC);
    return array('rows'=>$rows,'total'=>$total,'page'=>$page,'pages'=>max(1,(int)ceil($total/50)));
}
function mka_finance_csv_value($value) {
    $value=(string)$value;return preg_match('/^[\s]*[=+@-]/u',$value)||preg_match('/^[\t\r\n]/',$value)?"'".$value:$value;
}
