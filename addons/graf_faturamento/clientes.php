<?php
require __DIR__.'/../shared/notification_bootstrap.php';
require_once __DIR__.'/../shared/installations.php';
require_once __DIR__.'/../shared/support_attendance.php';
require_once __DIR__.'/../shared/client_finance_report.php';
header('Cache-Control: no-store, private');
$operator=(string)($_SESSION['MKA_Usuario']??($_SESSION['MM_Usuario']??''));
if(!mka_installation_permission($conn,$operator,'perm_relFat')||!mka_installation_permission($conn,$operator,'perm_clifin')){http_response_code(403);exit('Sem permissão para consultar o financeiro de clientes.');}
$scope=mka_attendance_scope($conn,$operator);$link=$conn;$conn->set_charset('utf8mb4');
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
function cf_escape($value){return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function cf_url($f,$changes=array()){$keys=array('from','to','basis','mode','match','search','billing','status');$q=array_intersect_key($f,array_flip($keys));return '?'.http_build_query(array_merge($q,$changes));}
function cf_date($value){if(!$value)return '—';$date=DateTimeImmutable::createFromFormat('!Y-m-d',substr($value,0,10));return $date?$date->format('d/m/Y'):'—';}
$error='';$result=null;
try{
 $input=$_GET;
 // An earlier final month selects that month even without browser scripting.
 if(isset($input['from'],$input['to'])&&is_string($input['from'])&&is_string($input['to'])&&preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/D',$input['from'])&&preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/D',$input['to'])&&$input['to']<$input['from'])$input['from']=$input['to'];
 $filters=mka_finance_filters($input);if($filters['mode']==='ending')$filters['basis']='due';
 $export=isset($_GET['export'])&&$_GET['export']==='csv';
 $result=mka_finance_report($conn,$filters,$scope,$export);
 if($export){
  header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="financeiro-clientes-'.$filters['from'].'-'.$filters['to'].'.csv"');
  $out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");
  $head=array('Cliente','Login','Cobrança');
  if($filters['mode']==='missing')foreach($filters['months'] as $month)$head[]=substr($month,5,2).'/'.substr($month,0,4);
  elseif($filters['mode']==='ending')$head=array_merge($head,array('Último vencimento','Mensalidades em aberto'));
  else $head=array_merge($head,array('Título','Vencimento','Referência','Situação','Valor original'));
  fputcsv($out,$head,';');
  foreach($result['rows'] as $row){$line=array($row['nome'],$row['login'],$row['tipo_cob']==='carne'?'Carnê':'Título');
   if($filters['mode']==='missing')foreach($filters['months'] as $i=>$month)$line[]=$row['m'.$i]===null?'Cadastro posterior':((int)$row['m'.$i]===1?'Lançada':'Não lançada');
   elseif($filters['mode']==='ending')$line=array_merge($line,array(cf_date($row['last_due']),$row['open_count']));
   else $line=array_merge($line,array($row['recibo'],cf_date($row['datavenc']),$row['referencia'],$row['status'],number_format((float)$row['valor'],2,',','')));
   fputcsv($out,array_map('mka_finance_csv_value',$line),';');
  }fclose($out);exit;
 }
}catch(InvalidArgumentException $e){http_response_code(400);$error=$e->getMessage();$filters=mka_finance_filters(array());
 // Keep safe submitted values visible; never query an invalid range.
 foreach(array('from','to') as $key)if(isset($_GET[$key])&&is_string($_GET[$key])&&preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/D',$_GET[$key]))$filters[$key]=$_GET[$key];
 foreach(array('basis'=>array('due','reference'),'mode'=>array('missing','ending','titles'),'match'=>array('any','all'),'billing'=>array('all','titulo','carne'),'status'=>array('all','open','paid')) as $key=>$allowed)if(isset($_GET[$key])&&is_string($_GET[$key])&&in_array($_GET[$key],$allowed,true))$filters[$key]=$_GET[$key];
 if(isset($_GET['search'])&&is_string($_GET['search']))$filters['search']=substr($_GET['search'],0,200);
}
catch(DomainException $e){http_response_code(400);$error=$e->getMessage();}
catch(Throwable $e){http_response_code(503);$error='Não foi possível consultar o financeiro. Confira a compatibilidade da instalação.';error_log('Client finance report unavailable: '.get_class($e));}
header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html><html lang="pt-BR" class="has-navbar-fixed-top"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Boletos dos clientes</title>
<link rel="stylesheet" href="/admin/estilos/mk-auth.css"><link rel="stylesheet" href="/admin/estilos/bi-icons.css"><link rel="stylesheet" href="client_finance.css?v=20261203-2">
<script src="/admin/scripts/jquery.js"></script><script src="/admin/scripts/mk-auth.js"></script></head><body class="cf-body">
<?php include('../../topo.php'); ?>
<div class="cf-report"><header class="cf-heading"><div><small>FINANCEIRO · CONFERÊNCIA</small><h1>Boletos dos clientes</h1></div><a href="index.php">Voltar ao Faturamento</a></header>
<?php include __DIR__.'/nav/tabs.php'; ?>
<nav class="cf-tabs" aria-label="Tipo de conferência"><?php foreach(array('missing'=>'Mensalidades não lançadas','ending'=>'Títulos / carnês a finalizar','titles'=>'Títulos do período') as $mode=>$label){ ?><a href="<?=cf_escape(cf_url($filters,array('mode'=>$mode)))?>" <?=$filters['mode']===$mode?'class="is-active" aria-current="page"':''?>><?=cf_escape($label)?></a><?php } ?></nav>
<form class="cf-filters" method="get"><input type="hidden" name="mode" value="<?=cf_escape($filters['mode'])?>">
<label>CLIENTE OU LOGIN<input name="search" placeholder="Pesquisar cliente ou login…" maxlength="200" value="<?=cf_escape($filters['search'])?>"></label>
<label>DO MÊS<input type="month" name="from" required value="<?=cf_escape($filters['from'])?>"></label><label>ATÉ O MÊS<input type="month" name="to" required value="<?=cf_escape($filters['to'])?>"></label>
<label>CONFERIR POR<select name="basis"><option value="due" <?=$filters['basis']==='due'?'selected':''?>>Vencimento</option><option value="reference" <?=$filters['basis']==='reference'?'selected':''?> <?=$filters['mode']==='ending'?'disabled':''?>>Referência da mensalidade</option></select></label>
<label>COBRANÇA<select name="billing"><?php foreach(array('all'=>'Títulos e carnês','titulo'=>'Título','carne'=>'Carnê') as $value=>$label){ ?><option value="<?=$value?>" <?=$filters['billing']===$value?'selected':''?>><?=$label?></option><?php } ?></select></label>
<?php if($filters['mode']==='missing'){ ?><label>FALTA DE MENSALIDADE<select name="match"><option value="any" <?=$filters['match']==='any'?'selected':''?>>Em algum mês selecionado</option><option value="all" <?=$filters['match']==='all'?'selected':''?>>Em todos os meses selecionados</option></select></label><?php } ?>
<?php if($filters['mode']==='titles'){ ?><label>SITUAÇÃO<select name="status"><?php foreach(array('all'=>'Todas','open'=>'Em aberto / vencidas','paid'=>'Pagas') as $value=>$label){ ?><option value="<?=$value?>" <?=$filters['status']===$value?'selected':''?>><?=$label?></option><?php } ?></select></label><?php } ?>
<button type="submit">Pesquisar</button><a class="cf-button" href="clientes.php?mode=<?=cf_escape($filters['mode'])?>">Limpar</a></form>
<p class="cf-note" id="cf-period-feedback" role="status" aria-live="polite"></p>
<?php if($error!==''){ ?><p class="cf-error" role="alert"><?=cf_escape($error)?></p><?php } ?>
<p class="cf-note">Clientes ativos e não isentos, dentro dos seus grupos de acesso. Apenas mensalidades: cobranças avulsas, títulos excluídos e cancelados não entram. Mensalidades pagas contam como lançadas.</p>
<?php if($filters['mode']==='ending'){ ?><p class="cf-note">A finalizar: o último vencimento lançado está no período selecionado, sem mensalidade posterior. Inclui títulos pagos e em aberto; não significa ausência de pagamento nem encerramento do contrato.</p><?php }elseif($filters['mode']==='missing'){ ?><p class="cf-note"><?php if($filters['basis']==='reference'){ ?>Conferência pela referência gravada no título (ex.: DEZ/2026). Referências vazias ou fora desse formato não comprovam o lançamento no mês.<?php }else{ ?>Conferência pelo mês do vencimento. Um título pago no mês anterior continua contando pelo seu vencimento.<?php } ?> “Cadastro posterior” indica cliente cadastrado depois do mês conferido.</p><?php } ?>
<?php if($result){ ?><div class="cf-summary"><div><small>REGISTROS ENCONTRADOS</small><strong><?=$result['total']?></strong></div><div><small>PERÍODO</small><strong><?=cf_escape(substr($filters['from'],5).'/'.substr($filters['from'],0,4).' a '.substr($filters['to'],5).'/'.substr($filters['to'],0,4))?></strong></div><div><small>CONFERÊNCIA</small><strong><?=$filters['basis']==='due'?'Vencimento':'Referência'?></strong></div></div>
<div class="cf-table-heading"><h2>Clientes e mensalidades</h2><div><a class="cf-button" href="<?=cf_escape(cf_url($filters,array('export'=>'csv')))?>">Exportar CSV</a><button type="button" onclick="window.print()">Imprimir</button></div></div>
<div class="cf-table-wrap"><table role="table"><thead role="rowgroup"><tr role="row"><th role="columnheader">CLIENTE / LOGIN</th><th role="columnheader">COBRANÇA</th><?php if($filters['mode']==='missing'){ foreach($filters['months'] as $month){ ?><th role="columnheader"><?=cf_escape(substr($month,5).'/'.substr($month,0,4))?></th><?php }}elseif($filters['mode']==='ending'){ ?><th role="columnheader">ÚLTIMO VENCIMENTO</th><th role="columnheader">EM ABERTO</th><?php }else{ ?><th role="columnheader">TÍTULO</th><th role="columnheader">VENCIMENTO</th><th role="columnheader">REFERÊNCIA</th><th role="columnheader">SITUAÇÃO</th><th role="columnheader">VALOR ORIGINAL</th><?php } ?><th role="columnheader">CLIENTE</th></tr></thead><tbody role="rowgroup">
<?php foreach($result['rows'] as $row){ ?><tr role="row"><td role="cell" class="cf-client-name"><?=cf_escape($row['nome'])?><small class="cf-login"><?=cf_escape($row['login'])?></small></td><td role="cell" data-label="Cobrança"><?=$row['tipo_cob']==='carne'?'Carnê':'Título'?></td>
<?php if($filters['mode']==='missing'){ foreach($filters['months'] as $i=>$month){$v=$row['m'.$i]; ?><td role="cell" data-label="<?=cf_escape(substr($month,5).'/'.substr($month,0,4))?>"><span class="cf-badge <?=$v===null?'cf-na':((int)$v===1?'cf-ok':'cf-missing')?>"><?=$v===null?'Cadastro posterior':((int)$v===1?'Lançada':'Não lançada')?></span></td><?php }}elseif($filters['mode']==='ending'){ ?><td role="cell" data-label="Último vencimento"><?=cf_escape(cf_date($row['last_due']))?></td><td role="cell" data-label="Em aberto"><?=(int)$row['open_count']?></td><?php }else{ ?><td role="cell" data-label="Título"><?=cf_escape($row['recibo'])?></td><td role="cell" data-label="Vencimento"><?=cf_escape(cf_date($row['datavenc']))?></td><td role="cell" data-label="Referência"><?=cf_escape($row['referencia'])?></td><td role="cell" data-label="Situação"><?=cf_escape($row['status'])?></td><td role="cell" data-label="Valor original">R$ <?=number_format((float)$row['valor'],2,',','.')?></td><?php } ?>
<td role="cell" class="cf-client-action"><a href="/admin/addons/busca_inteligente/index.php?<?=cf_escape(http_build_query(array('busca'=>$row['login'])))?>">Abrir cliente</a></td></tr><?php } ?>
<?php if(!$result['rows']){ ?><tr role="row"><td role="cell" class="cf-empty" colspan="20">Nenhum registro encontrado com esses filtros.</td></tr><?php } ?></tbody></table></div>
<nav class="cf-pagination" aria-label="Paginação"><?php if($result['page']>1){ ?><a href="<?=cf_escape(cf_url($filters,array('page'=>$result['page']-1)))?>">← Anterior</a><?php } ?><span>Página <?=$result['page']?> de <?=$result['pages']?> · até 50 registros por página</span><?php if($result['page']<$result['pages']){ ?><a href="<?=cf_escape(cf_url($filters,array('page'=>$result['page']+1)))?>">Próxima →</a><?php } ?></nav><?php } ?></div>
<?php include('../../baixo.php'); ?><script src="../../menu.js.php"></script><script src="client_finance_period.js?v=20261203-2" defer></script></body></html>
