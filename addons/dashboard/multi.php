<?php
// Rendered only after index.php has authenticated the dashboard session.
if (!defined('MKA_MULTI_DASHBOARD')) { http_response_code(403); exit('Acesso negado.'); }
$cfgQuery = mysqli_query($conn, 'SELECT * FROM dashboard_am_sis_cfg ORDER BY id DESC LIMIT 1');
$multiCfg = $cfgQuery ? mysqli_fetch_assoc($cfgQuery) : array();
$multiCfg = $multiCfg ?: array();
$per_meses = max(1, min(24, isset($multiCfg['qtd_meses_graficos']) ? (int)$multiCfg['qtd_meses_graficos'] : 3));
$string_per = $per_meses.' meses';
$limite_ticket = max(1, isset($multiCfg['limite_ticket']) ? (int)$multiCfg['limite_ticket'] : 1000);
$exb_ticket_medio = isset($multiCfg['exb_ticket_medio']) ? $multiCfg['exb_ticket_medio'] : 's';
$exb_saldo_conta = isset($multiCfg['exb_saldo_conta']) ? $multiCfg['exb_saldo_conta'] : 's';
$exb_balanco_faturamento = 's';
$exb_balanco_clientes = $exb_balanco_chamados = 'n';
$canTotals = permissao('perm_numClientes');
$canFinance = permissao('perm_relFin') || permissao('perm_relFat');
$canConfig = permissao('perm_config');
$multiShortcutLinks = explode(',', isset($multiCfg['link']) ? $multiCfg['link'] : '');
$multiShortcutLabels = explode(',', isset($multiCfg['texto']) ? $multiCfg['texto'] : '');
$safeUser = mysqli_real_escape_string($conn, $usuario_logado);
$accessQuery = mysqli_query($conn, "SELECT cli_grupos FROM sis_acesso WHERE login='$safeUser' LIMIT 1");
$access = $accessQuery ? mysqli_fetch_assoc($accessQuery) : null;
if (!$access) { http_response_code(403); exit('Usuário sem acesso.'); }
$groupNames = array_values(array_filter(array_map('trim', explode(',', (string)$access['cli_grupos'])), function($g){return $g!=='' && $g!=='ped_fil';}));
$grupos = '';
if (trim((string)$access['cli_grupos'])!=='' && !in_array('full_clientes',$groupNames,true)) {
    $quoted = array();
    foreach ($groupNames as $group) $quoted[]="'".mysqli_real_escape_string($conn,$group)."'";
    $grupos = $quoted ? 'c.grupo IN ('.implode(',',$quoted).') AND ' : '1=0 AND ';
}
$cards = array(); $multiError = false;
if ($canTotals) {
    // Aggregate business status only; deliberately no connection/session queries.
    $q = mysqli_query($conn,"SELECT COUNT(*) clients, COALESCE(SUM(c.bloqueado='sim'),0) blocked, COALESCE(SUM(c.observacao='sim'),0) observation, COALESCE(SUM(c.parc_abertas='0' AND c.isento='nao' AND c.tipo_cob='carne'),0) no_booklet, COALESCE(SUM(c.tit_abertos='0' AND c.isento='nao' AND c.tipo_cob='titulo'),0) no_titles FROM sis_cliente c WHERE $grupos c.cli_ativado='s'");
    $counts = $q ? mysqli_fetch_assoc($q) : null;
    $q = mysqli_query($conn,"SELECT COUNT(*) additional FROM sis_adicional a INNER JOIN sis_cliente c ON c.login=a.login WHERE $grupos c.cli_ativado='s'");
    $extra = $q ? mysqli_fetch_assoc($q) : null;
    $safeDay = mysqli_real_escape_string($conn,$now);
    $q = mysqli_query($conn,"SELECT COUNT(DISTINCT l.login) late FROM sis_lanc l INNER JOIN sis_cliente c ON c.login=l.login WHERE $grupos c.cli_ativado='s' AND l.deltitulo=0 AND l.status NOT LIKE 'pago' AND l.datavenc<='$safeDay'");
    $late = $q ? mysqli_fetch_assoc($q) : null;
    $q = mysqli_query($conn,"SELECT COUNT(*) disabled FROM sis_cliente c WHERE $grupos c.cli_ativado='n'");
    $disabled = $q ? mysqli_fetch_assoc($q) : null;
    $multiError = !$counts || !$extra || !$late || !$disabled;
    if (!$multiError) {
        $base=(int)$counts['clients']; $additional=(int)$extra['additional']; $total=$base+$additional;
        $cards=array(
            array('Total',$total,$total,'','blue'),
            array('Livres',$base-(int)$counts['blocked'],$base,'','cyan'),
            array('Adicionais',$additional,$total,'adicionais','light'),
            array('Observação',(int)$counts['observation'],$base,'obs','mint'),
            array('Bloqueados',(int)$counts['blocked'],$base,'bloq','red'),
            array('Atrasados',(int)$late['late'],$base,'atrasado','yellow'),
            array('Desativados',(int)$disabled['disabled'],null,'desativado','gray'),
            array('Sem carnê',(int)$counts['no_booklet'],$total,'sem carne','outline-danger'),
            array('Sem títulos',(int)$counts['no_titles'],$total,'sem tit','outline-danger')
        );
    }
}
?>
<!doctype html><html lang="pt-BR" class="has-navbar-fixed-top"><head><?php include __DIR__.'/preview_runtime.php'; ?>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Dashboard Multiempresas</title>
<link href="css/bootstrap.css" rel="stylesheet"><link href="../../estilos/mk-auth.css" rel="stylesheet"><link href="../../estilos/font-awesome.css" rel="stylesheet">
<script src="../../scripts/jquery.js"></script><script src="../../scripts/mk-auth.js?v=20261211-perf1"></script>
<script src="/admin/addons/shared/visit_reminders.js?v=20261211-perf1" defer></script>
<script src="js/highcharts.js"></script><script src="js/exporting.js"></script>
<link href="../../estilos/bi-icons.css" rel="stylesheet">
<style>
.multi-page{background:#fff;color:#20364f}.multi-main{width:100%;max-width:1900px;margin:auto;padding:24px;box-sizing:border-box}.multi-heading{display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap;margin-bottom:22px}.multi-heading h1{font-size:27px;margin:0 0 6px}.multi-heading p{margin:0;color:#60738c}.multi-nav{display:flex;gap:8px;flex-wrap:wrap}.multi-nav a,.multi-search button{background:#1467df;color:white;border-radius:10px;padding:12px 18px;text-decoration:none;border:0;font-weight:600}.multi-search{display:flex;gap:10px;margin-bottom:20px}.multi-search input{min-width:0;flex:1;border:1px solid #ced9e7;border-radius:10px;padding:14px;background:white}.multi-summary{background:white;border:1px solid #d4dfed;border-radius:18px;padding:18px;margin-bottom:24px}.multi-summary h2{font-size:15px;margin:0 0 16px;text-transform:uppercase;letter-spacing:.06em}.multi-cards{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px}.multi-stat{display:flex;flex-direction:column;gap:14px;min-width:0;padding:18px;border-radius:15px;text-decoration:none!important;color:#173451!important;background:#f5f8fc;border:1px solid #d5e0ed}.multi-stat strong{font-size:clamp(28px,3vw,44px);line-height:1.1;font-weight:400;overflow-wrap:anywhere}.multi-stat span{font-weight:700}.multi-stat small{border-top:1px solid #ffffff55;padding-top:10px;font-size:15px}.multi-stat.blue{background:#2678ef;color:white!important}.multi-stat.cyan{background:#28bbd2}.multi-stat.mint{background:#86e4b1}.multi-stat.red{background:#e73551;color:white!important}.multi-stat.yellow{background:#ffca19}.multi-note{color:#60738c;font-size:13px;margin:14px 0 0}.multi-main .card{border-radius:16px;overflow:hidden}.multi-main .highcharts-figure{margin:0;min-width:0}.multi-main .row>*{min-width:0}@media(max-width:1100px){.multi-cards{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:600px){.multi-main{padding:14px}.multi-cards{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.multi-stat{padding:14px}.multi-search{flex-direction:column}.multi-heading h1{font-size:23px}}
</style><style>
.multi-stat.outline-danger{background:linear-gradient(180deg,#fff 0%,#fffdfd 100%);border:1px solid rgba(248,113,113,.72);color:#e23f53!important}.multi-stat.outline-danger small{border-top-color:rgba(248,113,113,.22)}
.multi-main{padding:14px 24px}.multi-heading{margin-bottom:12px}.multi-heading h1{font-size:23px}.multi-heading p{font-size:13px}
.multi-nav a,.multi-search button{padding:9px 13px}.multi-search{margin-bottom:12px}.multi-search input{padding:10px 14px}
.multi-summary{padding:12px;margin-bottom:14px}.multi-summary h2{margin-bottom:10px}.multi-stat{padding:12px;gap:8px;border-radius:12px}.multi-stat strong{font-size:30px}.multi-stat span{font-size:13px}.multi-stat small{font-size:12px;padding-top:6px}.multi-note{margin-top:8px;font-size:11px}
@media(min-width:1101px){.multi-cards{grid-template-columns:repeat(9,minmax(0,1fr));gap:8px}}
@media(min-width:601px) and (max-width:1100px){.multi-cards{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media(max-width:600px){.multi-main{padding:12px}.multi-stat strong{font-size:26px}}
.multi-quick-links{display:flex;flex-wrap:wrap;justify-content:center;gap:10px;padding:8px 8px 2px}
.multi-quick-links a,.multi-search button{display:inline-flex;align-items:center;justify-content:center;min-height:42px;padding:0 18px;border-radius:12px;font-size:14px;font-weight:700;text-decoration:none!important;box-shadow:0 8px 18px rgba(15,23,42,.10);transition:transform .18s ease,box-shadow .18s ease,filter .18s ease;background:linear-gradient(180deg,#6f7a86 0%,#5d6773 100%);color:#fff!important;border:0;text-transform:uppercase}
.multi-quick-links a:hover,.multi-search button:hover{transform:translateY(-2px);box-shadow:0 14px 24px rgba(15,23,42,.14);filter:brightness(1.02)}
.multi-quick-links a.is-primary,.multi-search button{background:linear-gradient(180deg,#2f80ff 0%,#1f6de8 100%)}
.multi-quick-links a.is-success{background:linear-gradient(180deg,#23995f 0%,#1d8d56 100%)}
.multi-quick-links a:focus-visible,.multi-search button:focus-visible{outline:3px solid #173451;outline-offset:3px}
.multi-stat{position:relative;border-radius:16px;gap:0;border:0;overflow:hidden}
.multi-stat span{padding-right:27px;font-size:11px;line-height:1.15;overflow-wrap:anywhere}
.multi-stat strong{margin-top:8px;text-align:center;font-weight:300;font-size:clamp(2rem,1.15vw + 1rem,2.8rem);line-height:.9;letter-spacing:0;font-variant-numeric:tabular-nums}
.multi-stat small{margin-top:8px;padding-top:7px;text-align:center;font-size:1.12rem;font-weight:600;line-height:1.15;border-top:1px solid rgba(15,23,42,.10)}
.multi-stat .multi-stat-icon{position:absolute;right:7px;top:7px;display:flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:7px;background:rgba(255,255,255,.20);font-size:12px}
.multi-stat.blue{background:linear-gradient(180deg,#2f80ff,#1f6de8);color:#fff!important}
.multi-stat.light{background:linear-gradient(180deg,#fff,#f8fafc);color:#1f2937!important;border:1px solid rgba(203,213,225,.88)}
.multi-stat.light .multi-stat-icon{background:#edf2f7}
.multi-stat.gray{background:linear-gradient(180deg,#87909e,#677281);color:#fff!important}
.multi-stat{transition:transform .18s ease,box-shadow .18s ease;cursor:pointer}
@media(hover:hover) and (pointer:fine){.multi-stat:hover{transform:translateY(-4px);box-shadow:0 9px 20px rgba(23,48,78,.20)}}
.multi-stat:focus-visible{outline:3px solid #185bd4;outline-offset:3px;box-shadow:0 6px 16px rgba(23,48,78,.18)}
.multi-stat:active{transform:translateY(-1px)}
@media(prefers-reduced-motion:reduce){.multi-stat{transition:none}.multi-stat:hover,.multi-stat:active{transform:none}}

.multi-stat.cyan{background:linear-gradient(180deg,#35c8eb,#22b8db);color:#0f172a!important}
.multi-stat.mint{background:linear-gradient(180deg,#96edba,#80E7AB);color:#0f5132!important}
.multi-stat.red{background:linear-gradient(180deg,#eb455a,#df3148);color:#fff!important}
.multi-stat.yellow{background:linear-gradient(180deg,#ffcf35,#ffc107);color:#2f2500!important}
.multi-stat.outline-danger{border:1px solid rgba(248,113,113,.72)}
.multi-stat.outline-danger small{border-top-color:rgba(248,113,113,.22)}
.multi-stat.outline-danger .multi-stat-icon{background:#fff0f2}

.multi-portal-search-row{display:flex;align-items:stretch;gap:10px;margin-bottom:16px}.multi-portal-link{flex:0 0 300px;display:flex;align-items:center;gap:12px;padding:12px 16px;border-radius:12px;background:#1969e8;color:#fff!important;text-decoration:none!important;box-shadow:0 5px 14px #1761c91a}.multi-portal-link>i{font-size:26px}.multi-portal-link>span{display:flex;flex-direction:column;gap:3px}.multi-portal-link strong{font-size:14px}.multi-portal-link small{font-size:11px}.multi-portal-link>b{margin-left:auto;font-size:22px}.multi-portal-search-row .multi-search{flex:1;min-width:0;margin:0}.multi-portal-search-row .multi-search input{width:100%;min-width:0}.multi-portal-search-row .multi-search button{min-width:92px}.multi-config-link{display:flex;align-items:center;justify-content:center;gap:8px;padding:12px 16px;border:1px solid #cbdaf0;border-radius:10px;background:#f5f8fc;color:#244770;text-decoration:none!important;font-size:13px;white-space:nowrap}.multi-config-link:hover{background:#eaf2ff}.multi-shortcuts{padding:16px!important}.multi-shortcuts-button{display:inline-flex;align-items:center;gap:6px;padding:11px 17px;border:0;border-radius:10px;background:#2879ef;color:#fff;font-size:13px;font-weight:700;box-shadow:0 6px 15px #204e851a;cursor:pointer}.multi-shortcuts-button:hover{background:#1765db}@media(max-width:1000px){.multi-portal-search-row{flex-wrap:wrap}.multi-portal-link{flex:1 1 100%;box-sizing:border-box}.multi-portal-search-row .multi-search{flex:1 1 65%}}@media(max-width:600px){.multi-portal-search-row .multi-search{flex-direction:row;flex-basis:100%}.multi-config-link{width:100%;box-sizing:border-box}.multi-portal-link{flex-basis:100%}}
.multi-stat.gray strong{margin-top:auto;margin-bottom:auto}
@media(max-width:600px){.multi-cards>.multi-stat-total{grid-column:1/-1}}
</style><link rel="stylesheet" href="/admin/addons/shared/ip_conflicts.css?v=20261020-1">
<script src="/admin/addons/shared/ip_conflicts.js?v=20261024-1" defer></script>
<link rel="stylesheet" href="dashboard_tables_mobile.css?v=20261126-1"><script src="dashboard_tables_mobile.js?v=20261126-1" defer></script><link rel="stylesheet" href="dashboard_density.css?v=<?=substr(hash_file('sha256',__DIR__.'/dashboard_density.css'),0,12)?>"><script src="dashboard_density.js?v=20261117-4" data-show-shortcuts="<?=mka_suite_get_show_shortcuts($conn)?'sim':'nao'?>" data-can-manage="<?=permissao('perm_config')?'sim':'nao'?>" defer></script><?php include __DIR__.'/mobile_layout.php'; ?></head><body class="multi-page mka-suite-dashboard-page">
<?php if (!defined('ADMIN2URL')) define('ADMIN2URL','/admin/'); include('../../topo.php'); include __DIR__.'/mkauth_dashboard_top.php'; mka_suite_render_top_spacing_style($conn); ?>
<main class="multi-main mka-suite-dashboard-start">

<div class="multi-portal-search-row">
<a class="multi-portal-link" href="/admin/addons/busca_inteligente/index.php"><i class="bi bi-grid-1x2-fill" aria-hidden="true"></i><span><strong>Acessar portal do sistema</strong><small>Clientes, atendimentos, chamados e instalações</small></span><b aria-hidden="true">→</b></a>
<form class="multi-search" action="../busca_inteligente/index.php" method="get"><input type="search" name="busca" aria-label="Pesquisar clientes" data-client-suggestions list="multi-client-suggestions" autocomplete="off" placeholder="Pesquisar cliente por nome, documento ou cadastro"><button type="submit">Buscar</button></form>
<?php if($canConfig){?><a class="multi-config-link" href="cfg.php"><i class="bi bi-gear-fill" aria-hidden="true"></i> Configurações</a><?php } ?>
</div>
<datalist id="multi-client-suggestions"></datalist>
<script src="/admin/addons/shared/client_suggestions.js?v=20261211-perf1" defer></script>
<section class="multi-summary"><h2>Clientes</h2>
<?php if (!$canTotals) { ?><p>Seu usuário não possui permissão para visualizar os totais.</p><?php } elseif($multiError) { ?><p role="alert">Não foi possível carregar os indicadores. Tente novamente.</p><?php } else { ?>
<div class="multi-cards"><?php $multiIcons=array('blue'=>'bi-people-fill','light'=>'bi-person-plus-fill','cyan'=>'bi-person-check-fill','mint'=>'bi-eye-fill','red'=>'bi-person-fill-lock','yellow'=>'bi-clock-fill','gray'=>'bi-person-x-fill'); foreach($cards as $card) { $multiIcon=isset($multiIcons[$card[4]])?$multiIcons[$card[4]]:($card[3]==='sem carne'?'bi-file-earmark-x-fill':'bi-receipt'); ?>
<a class="multi-stat <?= $card[4] ?><?=$card[4]==='blue'?' multi-stat-total':''?>" href="../busca_inteligente/index.php?busca=<?=rawurlencode($card[3])?>"><i class="multi-stat-icon <?= $multiIcon ?>" aria-hidden="true"></i><span><?=mka_contract_escape($card[0])?></span><strong><?=number_format($card[1],0,',','.')?></strong><?php if($card[2]!==null){?><small><?=number_format($card[2]>0 ? $card[1]/$card[2]*100 : 0,2,',','.')?>%</small><?php } ?></a>
<?php } ?></div><?php } ?></section>


<?php include __DIR__.'/finance_today.php'; $sectionPlacement='before';include __DIR__.'/dashboard_sections.php'; ?>
<?php include __DIR__.'/client_growth.php'; ?><?php include __DIR__.'/billing_preview.php'; ?>
<section class="multi-summary multi-shortcuts"><nav class="multi-quick-links" aria-label="Atalhos">
<button type="button" class="multi-shortcuts-button" data-dashboard-shortcuts><i class="bi bi-link-45deg" aria-hidden="true"></i> Atalhos</button>
<?php foreach($multiShortcutLinks as $shortcutIndex=>$shortcut) {
    $shortcut=trim($shortcut);
    if($shortcut==='') continue;
    $external=(bool)preg_match('~^https?://~i',$shortcut);
    if(!$external && preg_match('~^[a-z][a-z0-9+.-]*:|^//~i',$shortcut)) continue;
    $url=$external ? $shortcut : '/admin/'.ltrim($shortcut,'/');
    $label=isset($multiShortcutLabels[$shortcutIndex]) ? trim($multiShortcutLabels[$shortcutIndex]) : '';
    if($label==='') $label=$shortcut;
?><a href="<?=mka_contract_escape($url)?>"<?php if($external){?> class="is-success" target="_blank" rel="noopener noreferrer"<?php } ?>><?=mka_contract_escape($label)?></a><?php } ?>
</nav></section>
<?php if($canFinance) {
    $tot_fat_previsto=$tot_entrada=$tot_a_receber=$tot_contas_pagar=$tot_saida=$saldo=$tot_geral_entrada_sem_emprestimo=$tot_geral_emprestimos=0;
    include __DIR__.'/graphs_frame.php';
} else { ?><section class="multi-summary"><h2>Faturamento</h2><p>Seu usuário não possui permissão para visualizar os gráficos financeiros.</p></section><?php } ?>
<script src="shortcuts_modal.js?v=20261016-1"></script>
<?php $sectionPlacement='after';include __DIR__.'/dashboard_sections.php'; ?>
</main><?php include('../../baixo.php'); ?></body></html>

