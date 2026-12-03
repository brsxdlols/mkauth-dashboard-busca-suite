<?php
if(PHP_SAPI!=='cli')exit(1);
$root=__DIR__.'/../addons/graf_faturamento/';
$pages=array('index.php','graf_det.php','clientes.php','graf_ramal_cli.php','graf_ramal.php','graf_5a.php','graf_nome.php','graf_cidade_cli.php','graf_bairro_cli.php','graf_periodo.php');
$reference=null;
foreach($pages as $page){
 if(strpos(file_get_contents($root.$page),"nav/tabs.php")===false)throw new RuntimeException('Page bypasses shared navigation: '.$page);
 $_SERVER['SCRIPT_NAME']='/admin/addons/graf_faturamento/'.$page;ob_start();include $root.'nav/tabs.php';$html=ob_get_clean();
 preg_match_all('/<a href="([^"]+)"/',$html,$links);
 if($reference===null)$reference=$links[1];
 if($links[1]!==$reference)throw new RuntimeException('Tabs reordered: '.$page);
 preg_match_all('/<a href="([^"]+)" aria-current="page"/',$html,$active);
 if(count($active[1])!==1||$active[1][0]!=='/admin/addons/graf_faturamento/'.$page)throw new RuntimeException('Wrong selected tab: '.$page);
 if(strpos($html,'aria-current="page" onclick="return false;"')===false)throw new RuntimeException('Selected tab would reset its filters');
}
if(count($reference)!==11||$reference[0]!=='/admin/addons/graf_faturamento/index.php'||$reference[1]!=='/admin/addons/graf_faturamento/graf_det.php'||$reference[2]!=='/admin/addons/rel_caixa/'||$reference[3]!=='/admin/addons/graf_faturamento/clientes.php')throw new RuntimeException('Navigation contract changed');
echo 'PASS all ten billing pages share fixed tab order, selected item and active-click filter preservation'.PHP_EOL;
