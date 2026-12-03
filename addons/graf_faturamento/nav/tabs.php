<?php
// One fixed order on every billing page; only the active item changes.
$billingTabPage=basename($_SERVER['SCRIPT_NAME']??'index.php');
$billingTabItems=array(
 array('index.php','ANUAL','bi-calendar3'),array('graf_det.php','DETALHADO','bi-list-columns'),
 array('/admin/addons/rel_caixa/','CAIXA','bi-cash-stack'),array('clientes.php','BOLETOS DOS CLIENTES','bi-people'),
 array('graf_ramal_cli.php','RAMAL 1','bi-router'),array('graf_ramal.php','RAMAL 2','bi-router'),
 array('graf_5a.php','GRAF 5 ANOS','bi-graph-up'),array('graf_nome.php','NOME','bi-person'),
 array('graf_cidade_cli.php','CIDADE','bi-buildings'),array('graf_bairro_cli.php','BAIRRO','bi-geo-alt'),
 array('graf_periodo.php','ULT MESES','bi-clock-history')
);
?>
<link rel="stylesheet" href="/admin/addons/graf_faturamento/billing_tabs.css?v=20261203-2">
<nav class="breadcrumb billing-tabs" aria-label="Navegação do Faturamento"><ul>
<?php foreach($billingTabItems as $tab){$active=$billingTabPage===$tab[0];$url=$tab[0][0]==='/'?$tab[0]:'/admin/addons/graf_faturamento/'.$tab[0]; ?>
<li <?=$active?'class="is-active"':''?>><a href="<?=htmlspecialchars($url,ENT_QUOTES,'UTF-8')?>" <?=$active?'aria-current="page" onclick="return false;"':''?>><i class="bi <?=$tab[2]?>" aria-hidden="true"></i><?=$tab[1]?></a></li>
<?php } ?><li class="billing-print-item"><button type="button" aria-label="Imprimir" title="Imprimir" class="gf-print-button" onclick="window.print()"><i class="bi bi-printer" aria-hidden="true"></i></button></li></ul></nav>
