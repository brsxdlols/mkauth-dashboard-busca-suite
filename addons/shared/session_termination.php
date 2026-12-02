<?php
require_once __DIR__.'/support_attendance.php';
require_once __DIR__.'/../rel_cli_offline/offline-disconnect.php';
function mka_session_termination_rows($db,$operator,$login) {
    $scope=mka_attendance_scope($db,$operator);
    $key=strtolower(trim($login));
    $q=$db->prepare("SELECT c.uuid_cliente owner_uuid,c.login username,($scope) allowed FROM sis_cliente c WHERE LOWER(TRIM(c.login))=? UNION SELECT c.uuid_cliente owner_uuid,a.username,($scope) allowed FROM sis_adicional a INNER JOIN sis_cliente c ON c.login=a.login WHERE LOWER(TRIM(a.username))=? LIMIT 2");
    $q->bind_param('ss',$key,$key);$q->execute();$owners=$q->get_result()->fetch_all(MYSQLI_ASSOC);
    if(count($owners)!==1 || !(int)$owners[0]['allowed'])throw new DomainException('Cliente indisponível, ambíguo ou fora dos grupos permitidos.');
    $owner=$owners[0];
    $q=$db->prepare('SELECT acctstarttime,acctstoptime,framedipaddress,acctterminatecause FROM radacct WHERE username=? ORDER BY acctstarttime DESC,radacctid DESC LIMIT 20');
    $q->bind_param('s',$owner['username']);$q->execute();$rows=array();$result=$q->get_result();
    while($row=$result->fetch_assoc()){$rows[]=$row;}
    return $rows;
}
function mka_session_termination_payload($rows) {
    $items=array();
    foreach($rows as $row){
        $reason=off_disconnect_reason($row['acctterminatecause']);
        $key=strtolower(str_replace(array(' ','_'),'-',$reason['raw']));
        if(in_array($key,array('user-request','1'),true))$reason['label']='Encerramento solicitado pelo lado do cliente/equipamento; não comprova uma ação manual da pessoa.';
        if(in_array($key,array('admin-reset','6'),true))$reason['label']='Encerramento administrativo; o accounting não identifica quem solicitou.';
        $aliases=array();
        foreach(array('acctstarttime','acctstoptime') as $field){
            $date=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',(string)$row[$field]);
            $aliases[$field]=$date?array($date->format('d/m/y H:i:s'),$date->format('d/m/Y H:i:s')):array();
        }
        $items[]=array('start'=>$aliases['acctstarttime'],'end'=>$aliases['acctstoptime'],'ip'=>(string)$row['framedipaddress'],'raw'=>$reason['raw'],'label'=>$reason['label']);
    }
    return $items;
}
