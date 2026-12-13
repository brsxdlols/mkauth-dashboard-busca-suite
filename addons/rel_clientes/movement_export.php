<?php
require_once __DIR__.'/art_trt_model.php';
function rc_export_labels(){return array('todos'=>'Todos os movimentos','instalacao'=>'Instalações','ativacoes'=>'Ativações','instalacoes_reativacoes'=>'Instalações e reativações','reativacao'=>'Reativações','cancelamento'=>'Cancelamentos','adicional'=>'Novos adicionais');}
function rc_export_kind($value){$labels=rc_export_labels();return is_string($value)&&isset($labels[$value])?$value:'todos';}
function rc_export_events($events,$kind){
 return array_values(array_filter($events,function($event)use($kind){return $kind==='todos'||($kind==='instalacoes_reativacoes'?in_array($event['kind'],array('instalacao','reativacao'),true):($kind==='ativacoes'?in_array($event['kind'],array('instalacao','adicional'),true):$event['kind']===$kind));}));
}
function rc_export_rows($db,$scope,$period,$search='',$dimension='cidade',$value='',$kind='todos'){
 $events=rc_export_events(rc_movement_events($db,$scope,$period,$search,$dimension,$value),rc_export_kind($kind));
 $ids=array_values(array_unique(array_column($events,'uuid')));$details=array();
 foreach(array_chunk($ids,500)as$chunk){
  $placeholders=implode(',',array_fill(0,count($chunk),'?'));
  $rows=rc_query($db,"SELECT c.uuid_cliente,c.nome,c.cpf_cnpj,c.endereco,c.numero,c.complemento,c.bairro,c.cidade,c.cep,c.estado,c.endereco_res,c.numero_res,c.complemento_res,c.bairro_res,c.cidade_res,c.cep_res,c.estado_res,c.adesao,c.desconto,c.acrescimo,p.valor plan_price,p.tecnologia FROM sis_cliente c LEFT JOIN sis_plano p ON p.nome=c.plano WHERE ($scope) AND c.uuid_cliente IN ($placeholders)",$chunk);
  foreach($rows as$row)$details[$row['uuid_cliente']]=$row;
 }
 $result=array();foreach($events as$event){if(!isset($details[$event['uuid']]))throw new RuntimeException('Cadastro indisponível durante a exportação. Atualize e tente novamente.');$row=$details[$event['uuid']];$row['event_date']=$event['date'];$row['event_kind']=$event['kind'];$row['event_detail']=$event['detail'];$result[]=$row;}return $result;
}
function rc_export_html($rows,$provider,$period,$kind='todos',$search='',$region=''){
 $labels=rc_export_labels();$kind=rc_export_kind($kind);$counts=array_fill_keys(array('instalacao','reativacao','cancelamento','adicional'),0);
 foreach($rows as$row)$counts[$row['event_kind']]++;
 $summary=array();foreach($counts as$key=>$count)if($count)$summary[]=$labels[$key].': '.$count;
 $month=$period['month']==='all'?'Ano inteiro':$period['month'];
 ob_start(); ?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><title>Relatório de movimentações</title><style>
@page{size:A4 landscape;margin:10mm}body{font:9px Arial,sans-serif;color:#111;margin:0}h1{font-size:16px;margin:0 0 7px}h2{font-size:12px;margin:0 0 5px}.meta{font-size:10px;margin:5px 0}.header{margin-bottom:12px}table{width:100%;border-collapse:collapse;table-layout:fixed}thead{display:table-header-group}tr{page-break-inside:avoid}th,td{border:1px solid #777;padding:5px 4px;vertical-align:middle;word-wrap:break-word}th{background:#215fa7;color:#fff;font-size:8px}td{text-align:center}td.name,td.address{text-align:left}th:nth-child(1){width:16%}th:nth-child(2){width:10%}th:nth-child(3){width:23%}th:nth-child(4){width:7%}th:nth-child(5){width:3%}th:nth-child(6){width:10%}th:nth-child(7){width:10%}th:nth-child(8){width:6%}th:nth-child(9){width:8%}th:nth-child(10){width:7%}.foot{font-size:9px;color:#444;line-height:1.5;margin-top:12px}.kind{font-weight:bold}.cancelamento{color:#a91d36}.instalacao{color:#06734f}.reativacao{color:#6830ad}.adicional{color:#087e96}
</style></head><body><div class="header"><h1>RELATÓRIO DE MOVIMENTAÇÕES — <?=rc_h($labels[$kind])?></h1><h2><?=rc_h(!empty($provider['razao'])?$provider['razao']:($provider['nome']??'Provedor'))?></h2><div class="meta">CNPJ: <?=rc_h($provider['cnpj']??'')?> · Período: <?=rc_h($month.' / '.$period['year'])?> · Total: <?=count($rows)?></div><div class="meta"><?=rc_h(implode(' · ',$summary))?></div>
<?php if($search!==''||$region!==''): ?><div class="meta">Filtros: <?=rc_h(implode(' · ',array_filter(array($search!==''?'Cliente: '.$search:'',$region))))?></div><?php endif; ?></div>
<table><thead><tr><?php foreach(array('NOME COMPLETO / RAZÃO SOCIAL','CPF / CNPJ','ENDEREÇO COMPLETO','CEP','UF','DATA E HORA','MOVIMENTAÇÃO','ADESÃO (R$)','MENSALIDADE (R$)','TECNOLOGIA')as$heading): ?><th><?=rc_h($heading)?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach($rows as$row):$address=rc_art_address($row);$price=rc_art_number($row['plan_price']??'');$discount=rc_art_number($row['desconto']??'0');$extra=rc_art_number($row['acrescimo']??'0');$monthly=$price===null||$discount===null||$extra===null?null:$price-$discount+$extra; ?>
<tr><td class="name"><?=rc_h($row['nome'])?></td><td><?=rc_h($row['cpf_cnpj']??'')?></td><td class="address"><?=rc_h($address[0])?></td><td><?=rc_h($address[1])?></td><td><?=rc_h($address[2])?></td><td><?=rc_h(rc_date($row['event_date']))?></td><td class="kind <?=rc_h($row['event_kind'])?>"><?=rc_h($labels[$row['event_kind']])?></td><td><?=rc_h(rc_art_money($row['adesao']??''))?></td><td><?=rc_h($monthly===null?'Não informado':number_format($monthly,2,',','.'))?></td><td><?=rc_h(rc_art_technology($row['tecnologia']??''))?></td></tr>
<?php endforeach;if(!$rows): ?><tr><td colspan="10">Nenhuma movimentação no período e nos filtros selecionados.</td></tr><?php endif; ?></tbody></table>
<p class="foot">Exportação completa do período e dos filtros selecionados, incluindo todas as páginas. Dados limitados aos grupos permitidos ao operador.<br>Valores atuais do cadastro do titular: adesão e mensalidade (plano − desconto + acréscimo). Não representam pagamentos nem valores históricos das movimentações. Tecnologia conforme plano atual do titular.<br>Relatório de consulta. Gerado em <?=rc_h(date('d/m/Y H:i'))?>.</p></body></html>
<?php return ob_get_clean();
}
