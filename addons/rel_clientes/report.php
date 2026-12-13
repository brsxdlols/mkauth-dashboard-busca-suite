<?php
require_once __DIR__.'/../shared/notification_bootstrap.php';
require_once __DIR__.'/../shared/installations.php';
require_once __DIR__.'/../shared/support_attendance.php';
require_once __DIR__.'/report_model.php';
$operator=(string)($_SESSION['MKA_Usuario']??$_SESSION['MM_Usuario']??'');
if(!mka_installation_permission($conn,$operator,'perm_relFat')){http_response_code(403);exit('Sem permissão para consultar relatórios de clientes.');}
$scope=mka_attendance_scope($conn,$operator);
$period=rc_period($_GET);
$dimensions=array('cidade'=>'Cidade','bairro'=>'Bairro','estado'=>'Estado','plano'=>'Plano','vendedor'=>'Vendedor','tecnico'=>'Técnico');
$dimension=isset($_GET['filtro'])&&is_string($_GET['filtro'])&&isset($dimensions[$_GET['filtro']])?$_GET['filtro']:'cidade';
$value=isset($_GET['valor'])&&is_string($_GET['valor'])?trim($_GET['valor']):'';
if($value===''&&isset($_GET[$dimension])&&is_string($_GET[$dimension])&&$_GET[$dimension]!=='%')$value=trim($_GET[$dimension]);
$search=isset($_GET['busca'])&&is_string($_GET['busca'])?substr(trim($_GET['busca']),0,160):'';
$kind=rc_kind(isset($_GET['tipo'])&&is_string($_GET['tipo'])?$_GET['tipo']:'todos');
$state=isset($_GET['situacao'])&&in_array($_GET['situacao'],array('ativos','desativados','todos'),true)?$_GET['situacao']:'ativos';
$months=array('01'=>'Jan','02'=>'Fev','03'=>'Mar','04'=>'Abr','05'=>'Mai','06'=>'Jun','07'=>'Jul','08'=>'Ago','09'=>'Set','10'=>'Out','11'=>'Nov','12'=>'Dez','all'=>'Ano inteiro');
$labels=array('todos'=>'Todos os movimentos','instalacao'=>'Instalações','reativacao'=>'Reativações','cancelamento'=>'Cancelamentos','adicional'=>'Novos adicionais','instalacoes_reativacoes'=>'Instalações e reativações');
$events=$plans=$segments=$options=array();$counts=array_fill_keys(array_keys($labels),0);$problem='';
function rc_url($changes=array()){
 global $period,$dimension,$value,$search,$kind,$state;
 $data=array('mes'=>$period['month'],'ano'=>$period['year'],'filtro'=>$dimension,'valor'=>$value,'busca'=>$search,'tipo'=>$kind,'situacao'=>$state);
 return '?'.http_build_query(array_merge($data,$changes));
}
try{
 if($rcTab==='planos'){
  $plans=rc_query($conn,"SELECT p.nome,p.valor,COALESCE(SUM(x.active_count),0) active_count,COALESCE(SUM(x.inactive_count),0) inactive_count,COALESCE(SUM(x.additional_count),0) additional_count FROM sis_plano p LEFT JOIN (SELECT c.plano,SUM(c.cli_ativado='s') active_count,SUM(c.cli_ativado='n') inactive_count,0 additional_count FROM sis_cliente c WHERE ($scope) GROUP BY c.plano UNION ALL SELECT a.plano,0,0,COUNT(*) FROM sis_adicional a INNER JOIN sis_cliente c ON c.login=a.login WHERE ($scope) GROUP BY a.plano) x ON x.plano=p.nome GROUP BY p.nome,p.valor ORDER BY p.nome");
 }else{
  if($rcTab==='segmentos')$options=rc_query($conn,"SELECT DISTINCT c.`$dimension` value FROM sis_cliente c WHERE ($scope) AND c.`$dimension` IS NOT NULL AND c.`$dimension`<>'' ORDER BY c.`$dimension`");
  $events=rc_movement_events($conn,$scope,$period,$search,$dimension,$rcTab==='segmentos'?$value:'');
  foreach($events as $event){$counts['todos']++;$counts[$event['kind']]++;$key=$event['segment'];if(!isset($segments[$key]))$segments[$key]=array('name'=>$key,'instalacao'=>0,'adicional'=>0,'reativacao'=>0,'cancelamento'=>0);$segments[$key][$event['kind']]++;}
 }
}catch(Throwable $error){error_log('Relatorio clientes: '.$error->getMessage());$problem='Não foi possível carregar o relatório. Tente novamente ou consulte o administrador.';}
$counts['instalacoes_reativacoes']=$counts['instalacao']+$counts['reativacao'];
$nativeExt=is_file(__DIR__.'/../../login.hhvm')?'.hhvm':'.php';
require __DIR__.'/report_view.php';
