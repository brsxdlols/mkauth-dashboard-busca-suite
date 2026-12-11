<?php
// Server-rendered, read-only monthly installation sheet. No customer HTML is accepted.
require_once __DIR__.'/report_model.php';
function rc_art_number($value){
 $value=trim((string)$value);
 if($value===''||!preg_match('/^-?[0-9.,]+$/D',$value))return null;
 if(strpos($value,',')!==false)$value=str_replace(',','.',str_replace('.','',$value));
 return is_numeric($value)?(float)$value:null;
}
function rc_art_money($value){$n=rc_art_number($value);return $n===null?'Não informado':number_format($n,2,',','.');}
function rc_art_address($row){
 $suffix=trim((string)($row['endereco_res']??''))!==''?'_res':'';$parts=array();
 foreach(array('endereco','numero','complemento','bairro','cidade') as $field){$v=trim((string)($row[$field.$suffix]??''));if($v!=='')$parts[]=$v;}
 return array(implode(', ',$parts),$row['cep'.$suffix]??'',$row['estado'.$suffix]??'');
}
function rc_art_technology($value){
 $value=trim((string)$value);
 // Same codes as the native MK-AUTH plan form; unknown codes remain visible.
 $labels=array('A'=>'xDSL','B'=>'Cable Modem','C'=>'Spread Spectrum','D'=>'Fixed Wireless Access','E'=>'MMDS','F'=>'DTH','G'=>'Satélite','H'=>'Fibra óptica','I'=>'Power Line Communication','J'=>'Fibra e coaxial','K'=>'WiMAX','L'=>'LTE','M'=>'Ethernet','N'=>'Frame Relay','O'=>'ATM');
 return $value===''?'Não informada':($labels[$value]??$value);
}
function rc_art_rows($db,$scope,$period,$search='',$dimension='cidade',$value=''){
 if(!in_array($dimension,array('cidade','bairro','estado','plano','vendedor','tecnico'),true))throw new InvalidArgumentException('Filtro inválido');
 $where="($scope) AND c.data_ins>=? AND c.data_ins<?";$params=array($period['from'],$period['until']);
 if($search!==''){$where.=' AND (LOCATE(?,c.nome)>0 OR LOCATE(?,c.login)>0)';$params[]=$search;$params[]=$search;}
 if($value!==''){$where.=" AND c.`$dimension`=?";$params[]=$value;}
 return rc_query($db,"SELECT c.nome,c.cpf_cnpj,c.endereco,c.numero,c.complemento,c.bairro,c.cidade,c.cep,c.estado,c.endereco_res,c.numero_res,c.complemento_res,c.bairro_res,c.cidade_res,c.cep_res,c.estado_res,c.data_ins,c.adesao,c.desconto,c.acrescimo,p.valor plan_price,p.tecnologia FROM sis_cliente c LEFT JOIN sis_plano p ON p.nome=c.plano WHERE $where ORDER BY c.data_ins,c.nome",$params);
}
function rc_art_html($rows,$provider,$period,$search='',$region=''){
 $months=array('01'=>'Janeiro','02'=>'Fevereiro','03'=>'Março','04'=>'Abril','05'=>'Maio','06'=>'Junho','07'=>'Julho','08'=>'Agosto','09'=>'Setembro','10'=>'Outubro','11'=>'Novembro','12'=>'Dezembro');
 $label=($period['month']==='all'?'Ano inteiro':$months[$period['month']]).' / '.$period['year'];
 ob_start(); ?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><title>Ativações ART/TRT</title><style>
@page{size:A4 landscape;margin:10mm}body{font:9px Arial,sans-serif;color:#111;margin:0}h1{font-size:16px;margin:0 0 8px}h2{font-size:12px;margin:0 0 5px}.header{margin-bottom:14px}.meta{margin:5px 0;font-size:10px}table{width:100%;border-collapse:collapse;table-layout:fixed}thead{display:table-header-group}tr{page-break-inside:avoid}th,td{border:1px solid #555;padding:5px 4px;vertical-align:middle;word-wrap:break-word}th{background:#4472c4;color:white;font-size:8px;text-align:center}td{text-align:center}td.name,td.address{text-align:left}.foot{font-size:9px;color:#444;margin-top:12px;line-height:1.5}th:nth-child(1){width:16%}th:nth-child(2){width:10%}th:nth-child(3){width:26%}th:nth-child(4){width:7%}th:nth-child(5){width:3%}th:nth-child(6){width:9%}th:nth-child(7){width:9%}th:nth-child(8){width:10%}th:nth-child(9){width:10%}
</style></head><body><div class="header"><h1>DADOS PARA ART / TRT - ATIVAÇÕES</h1><h2><?=rc_h($provider['razao']?:$provider['nome'])?></h2><div class="meta">CNPJ: <?=rc_h($provider['cnpj']??'')?> · Período: <?=rc_h($label)?> · Instalações: <?=count($rows)?></div>
<?php if($search!==''||$region!==''): ?><div class="meta">Filtros: <?=rc_h(implode(' · ',array_filter(array($search!==''?'Cliente: '.$search:'',$region))))?></div><?php endif; ?></div>
<table><thead><tr><?php foreach(array('NOME COMPLETO / RAZÃO SOCIAL','CPF / CNPJ','ENDEREÇO COMPLETO','CEP','UF','DATA DE INSTALAÇÃO','VALOR DA INSTALAÇÃO','VALOR DA MENSALIDADE','TECNOLOGIA USADA') as $heading): ?><th><?=rc_h($heading)?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach($rows as $row): $address=rc_art_address($row);$price=rc_art_number($row['plan_price']??'');$discount=rc_art_number($row['desconto']??'0');$extra=rc_art_number($row['acrescimo']??'0');$monthly=$price===null||$discount===null||$extra===null?null:$price-$discount+$extra; ?>
<tr><td class="name"><?=rc_h($row['nome'])?></td><td><?=rc_h($row['cpf_cnpj']??'')?></td><td class="address"><?=rc_h($address[0])?></td><td><?=rc_h($address[1])?></td><td><?=rc_h($address[2])?></td><td><?=rc_h(date('d/m/Y',strtotime($row['data_ins'])))?></td><td><?=rc_h(rc_art_money($row['adesao']??''))?></td><td><?=rc_h($monthly===null?'Não informado':number_format($monthly,2,',','.'))?></td><td><?=rc_h(rc_art_technology($row['tecnologia']??''))?></td></tr>
<?php endforeach; if(!$rows): ?><tr><td colspan="9">Nenhuma instalação no período e nos filtros selecionados.</td></tr><?php endif; ?></tbody></table>
<p class="foot">Valores em reais (R$). Instalação = adesão cadastrada. Mensalidade = valor atual do plano - desconto + acréscimo do cliente; não representa pagamentos ou valores históricos. Tecnologia conforme cadastro do plano.<br>Instalações pela data de instalação do cadastro, incluindo clientes posteriormente desativados. Reativações, cancelamentos e adicionais não compõem esta planilha. Dados limitados aos grupos permitidos ao operador.<br>Documento de apoio ao envio de ART/TRT. Gerado em <?=rc_h(date('d/m/Y H:i'))?>.</p></body></html>
<?php return ob_get_clean();
}
