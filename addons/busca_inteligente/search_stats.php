<?php
// Client totals only affect displayed quantities; filters and search remain available.

$statsNow = isset($now) && $now !== '' ? $now : date('Y-m-d');
$stats = array('clients'=>0,'additional'=>0,'free'=>0,'observation'=>0,'blocked'=>0,'late'=>0,'online'=>0,'offline'=>0,'no_booklet'=>0,'no_titles'=>0);
$statsClient = @mka_perf_query($link,"SELECT COUNT(*) clients,SUM(c.bloqueado='nao') free_count,SUM(c.observacao='sim') observation_count,SUM(c.bloqueado='sim') blocked_count,SUM(c.parc_abertas='0' AND c.isento='nao' AND c.tipo_cob='carne') no_booklet,SUM(c.tit_abertos='0' AND c.isento='nao' AND c.tipo_cob='titulo') no_titles FROM sis_cliente c WHERE $grupos c.cli_ativado='s'",'card-base');
if($statsClient&&($sr=mysqli_fetch_assoc($statsClient))){$stats['clients']=(int)$sr['clients'];$stats['free']=(int)$sr['free_count'];$stats['observation']=(int)$sr['observation_count'];$stats['blocked']=(int)$sr['blocked_count'];$stats['no_booklet']=(int)$sr['no_booklet'];$stats['no_titles']=(int)$sr['no_titles'];}
$statsAdditional=@mka_perf_query($link,"SELECT COUNT(*) total FROM sis_adicional a LEFT JOIN sis_cliente c ON a.login=c.login WHERE $grupos c.cli_ativado='s'",'card-additional');if($statsAdditional&&($sr=mysqli_fetch_assoc($statsAdditional)))$stats['additional']=(int)$sr['total'];
$statsLate=@mysqli_query($link,"SELECT COUNT(DISTINCT l.login) total FROM sis_lanc l LEFT JOIN sis_cliente c ON l.login=c.login WHERE $grupos c.cli_ativado='s' AND l.status<>'pago' AND l.deltitulo=0 AND l.datavenc<='$statsNow'");if($statsLate&&($sr=mysqli_fetch_assoc($statsLate)))$stats['late']=(int)$sr['total'];
// Normalize each login set once; UNION and DISTINCT prevent duplicate session counts.
if (empty($isMultiBusiness)) {
require_once __DIR__.'/../shared/online_rule.php';
$statsOnline=mka_perf_query($link,mka_online_sql($grupos),'card-online');
if(!$statsOnline) throw new RuntimeException('Não foi possível consultar clientes online.');
$stats['online']=mysqli_num_rows($statsOnline);
}
$statsTotal=$stats['clients']+$stats['additional'];$stats['offline']=$statsTotal-$stats['online'];
mka_perf_cards($stats['online'],$stats['offline']);
$percent=function($value,$base){return $base>0?number_format(($value/$base)*100,2,',','.').'%' :'0,00%';};
$searchStats=array(
 array('Total',$statsTotal,'100,00%','index.php','is-primary','fa-users'),array('Adicionais',$stats['additional'],$percent($stats['additional'],$statsTotal),'?busca=adicionais','is-light','fa-user-plus'),array('Livres',$stats['free'],$percent($stats['free'],$stats['clients']),'?busca=','is-info','fa-user-check'),array('Observação',$stats['observation'],$percent($stats['observation'],$stats['clients']),'?busca=obs','is-observation','fa-eye'),array('Bloqueados',$stats['blocked'],$percent($stats['blocked'],$stats['clients']),'?busca=bloq','is-danger','fa-user-lock'),array('Atraso',$stats['late'],$percent($stats['late'],$stats['clients']),'?busca=atrasado','is-warning','fa-clock'),array('Online',$stats['online'],$percent($stats['online'],$statsTotal),'?busca=on','is-success','fa-wifi'),array('Offline',$stats['offline'],$percent($stats['offline'],$statsTotal),'?busca=off','is-dark','fa-plug-circle-xmark'),array('Sem carnê',$stats['no_booklet'],$percent($stats['no_booklet'],$statsTotal),'?busca=sem+carne','is-outline-danger','fa-file-circle-xmark'),array('Sem títulos',$stats['no_titles'],$percent($stats['no_titles'],$statsTotal),'?busca=sem+tit','is-outline-danger','fa-receipt')
);
$currentStatSearch = array_key_exists('busca', $_GET) ? strtolower(trim((string)$_GET['busca'])) : null;
if (!empty($isMultiBusiness)) $searchStats = array_merge(array_slice($searchStats, 0, 6), array_slice($searchStats, 8, 2));
require_once __DIR__.'/../shared/layout_mode.php';
if(mka_suite_get_search_disabled_card($link)==='s'){
$stats['disabled'] = 0;
$statsDisabled = mysqli_query($link, "SELECT COUNT(*) total FROM sis_cliente c WHERE $grupos c.cli_ativado='n'");
if ($statsDisabled && ($sr = mysqli_fetch_assoc($statsDisabled))) $stats['disabled'] = (int)$sr['total'];
// Disabled customers are separate from the existing active-customer totals.
$searchStats[] = array('Desativados', $stats['disabled'], null, '?busca=desativado', 'is-disabled', 'fa-user-slash');
}
// Keep billing exceptions last.
$billingStats = array(); $orderedStats = array();
foreach ($searchStats as $stat) {
    if ($stat[3] === '?busca=sem+carne' || $stat[3] === '?busca=sem+tit') $billingStats[] = $stat;
    else $orderedStats[] = $stat;
}
require_once __DIR__.'/../shared/support_attendance.php';
require_once __DIR__.'/../shared/installations.php';
$todayStart=date('Y-m-d').' 00:00:00';$todayEnd=date('Y-m-d',strtotime('tomorrow')).' 00:00:00';
$todayOperator=(string)($_SESSION['MKA_Usuario']??($_SESSION['MM_Usuario']??''));
$todayCards=array();
if(mka_installation_permission($link,$todayOperator,'perm_instalacao')){
 $todayScope=mka_installation_scope($link,$todayOperator,mka_installation_permission($link,$todayOperator,'perm_instTodosUsuarios'));
 $todayRows=$link->query("SELECT COUNT(*) total FROM sis_solic s WHERE ".mka_installation_where($todayScope)." AND s.visita>='$todayStart' AND s.visita<'$todayEnd'");
 $todayCards[]=array('Instalações hoje',(int)$todayRows->fetch_assoc()['total'],'Agendadas','instalacoes.php?hoje=1','is-today-install','fa-screwdriver-wrench');
}
$todayScope=mka_attendance_scope($link,$todayOperator);
$todayRows=$link->query("SELECT COUNT(*) total FROM sis_suporte sup INNER JOIN sis_cliente c ON c.login=sup.login WHERE ($todayScope) AND c.cli_ativado='s' AND sup.status='aberto' AND sup.visita>='$todayStart' AND sup.visita<'$todayEnd'");
$todayCards[]=array('Chamados hoje',(int)$todayRows->fetch_assoc()['total'],'Agendados','chamados_abertos.php?hoje=1','is-today-ticket','fa-headset');
$searchStats = array_merge($orderedStats, $todayCards, $billingStats);
?>
<style>.search-stat-card.is-disabled{--accent:#6b7280;--card-bg:linear-gradient(145deg,#7b818b,#626975);color:#fff}.search-stat-card.is-today-install{--accent:#7460c6;--card-bg:linear-gradient(145deg,#947be5,#7054bd)}.search-stat-card.is-today-ticket{--accent:#087c91;--card-bg:linear-gradient(145deg,#20aabe,#087c91)}@media(min-width:1200px){.search-stat-grid .search-stat-card{flex:1 1 116px;max-width:140px}}@media(min-width:1200px){.search-stat-grid{display:grid;grid-template-columns:repeat(7,minmax(0,1fr))}.search-stat-grid .search-stat-card{min-width:0;max-width:none;width:auto;box-sizing:border-box}}@media(min-width:1500px){.search-stat-grid{grid-template-columns:repeat(13,minmax(0,1fr))}.search-stat-grid .search-stat-card{padding:9px 8px}.search-stat-grid .search-stat-value{font-size:24px}.search-stat-grid .search-stat-percent{font-size:9px}.search-stat-grid .search-stat-number-row{gap:2px}.search-stat-grid .search-stat-label{font-size:9px;max-width:calc(100% - 24px)}}@media(min-width:1850px){.search-stat-grid .search-stat-value{font-size:28px}.search-stat-grid .search-stat-percent{font-size:10px}}.search-stat-grid .search-stat-card .search-stat-icon{width:20px;height:20px;font-size:11px;top:9px;right:8px;border-radius:6px}.search-stat-grid .search-stat-card .search-stat-label{max-width:calc(100% - 28px);overflow-wrap:anywhere}.search-stat-grid .is-today-install .search-stat-number-row,.search-stat-grid .is-today-ticket .search-stat-number-row{flex-direction:column;align-items:flex-start;gap:3px;white-space:normal}.search-stat-grid .is-today-install .search-stat-percent,.search-stat-grid .is-today-ticket .search-stat-percent{font-size:9px;line-height:1.15}.search-stat-grid .is-today-install .search-stat-value,.search-stat-grid .is-today-ticket .search-stat-value{font-variant-numeric:tabular-nums;letter-spacing:0}@media(max-width:560px){.search-stat-grid .is-today-install,.search-stat-grid .is-today-ticket{height:76px}}
@media(max-width:560px){.search-stat-grid{align-items:stretch}.search-stat-grid .search-stat-card{height:76px;box-sizing:border-box}.search-stat-grid .search-stat-card.is-primary{grid-column:1 / -1;height:76px}.search-stat-grid .search-stat-card .search-stat-label{max-width:calc(100% - 30px);margin-bottom:5px}.search-stat-grid .search-stat-card .search-stat-number-row{margin-top:auto}.search-stat-grid .search-stat-card.is-today-install,.search-stat-grid .search-stat-card.is-today-ticket{height:76px}}
@media(min-width:1200px) and (max-width:1499.98px){.search-stat-grid{box-sizing:border-box;min-width:0}.search-stat-grid .search-stat-card.is-primary{grid-column:span 2}}
@media(max-width:560px){.search-stat-grid.has-even-cards .search-stat-card.is-primary{grid-column:auto}}
</style>
<div class="search-stat-grid no_print <?=count($searchStats)%2===0?'has-even-cards':''?>" aria-label="Resumo de clientes">
<?php foreach($searchStats as $stat){
    $targetStatSearch = null;
    if (strpos($stat[3], '?busca=') !== false) { $statQuery = array(); parse_str((string)parse_url($stat[3], PHP_URL_QUERY), $statQuery); $targetStatSearch = isset($statQuery['busca']) ? strtolower(trim((string)$statQuery['busca'])) : ''; }
    $statSelected = ($targetStatSearch === null) ? ($stat[3]==='index.php' && $currentStatSearch === null) : ($currentStatSearch !== null && $currentStatSearch === $targetStatSearch);
?><a class="search-stat-card <?= $stat[4]; ?><?= $statSelected ? ' is-selected' : ''; ?>" href="<?= $stat[3]; ?>"<?= $statSelected ? ' aria-current="true"' : ''; ?>><span class="search-stat-icon"><i class="fa-solid <?= $stat[5]; ?>"></i></span><span class="search-stat-content"><span class="search-stat-number-row"><strong class="search-stat-value"><?= (!empty($acesso_permitido) || in_array($stat[3],array('?busca=sem+carne','?busca=sem+tit'),true)) ? (int)$stat[1] : ''; ?></strong><?php if($stat[2]!==null){?><small class="search-stat-percent"><?= !empty($acesso_permitido) ? (strpos($stat[3],'hoje=1')!==false?'':'/ ').htmlspecialchars($stat[2],ENT_QUOTES,'UTF-8') : ''; ?></small><?php } ?></span><span class="search-stat-label"><?= htmlspecialchars($stat[0],ENT_QUOTES,'UTF-8'); ?></span></span></a><?php } ?>
</div>
