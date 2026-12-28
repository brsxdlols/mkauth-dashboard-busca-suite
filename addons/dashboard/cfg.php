<?php
include('config.php');
require_once __DIR__ . '/../shared/layout_mode.php';

require_once __DIR__.'/finance_period.php';
if (empty($_SESSION['suite_finance_summary_csrf'])) $_SESSION['suite_finance_summary_csrf']=bin2hex(random_bytes(32));
require_once __DIR__.'/../shared/mobile_menu.php';
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['mobile_menu_present'])){
 try{mka_mobile_menu_save($conn,$_POST['mobile_menu_version']??null,permissao('perm_config'),$_SESSION['suite_finance_summary_csrf'],$_POST['finance_summary_csrf']??null);}
 catch(DomainException $e){http_response_code(403);exit($e->getMessage());}
 catch(InvalidArgumentException $e){http_response_code(422);exit($e->getMessage());}
}
$mobileMenuVersion=mka_mobile_menu_version($conn);

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['finance_summary_present'])) {
    if (!permissao('perm_config') || !hash_equals($_SESSION['suite_finance_summary_csrf'],(string)($_POST['finance_summary_csrf']??''))) {
        http_response_code(403); exit('Sessão inválida. Atualize a página.');
    }
    $financeVisible=(string)($_POST['finance_summary_enabled']??'');
    if (!in_array($financeVisible,array('sim','nao'),true)) { http_response_code(422); exit('Opção financeira inválida.'); }
    mka_finance_summary_save($conn,$financeVisible);
}
$financeSummaryEnabled=mka_finance_summary_enabled($conn);

$sectionLegacyQuery=mysqli_query($conn,"SELECT tbl_chamados_abertos,tbl_contas_pagar FROM dashboard_am_sis_cfg ORDER BY id DESC LIMIT 1");
$sectionLegacy=$sectionLegacyQuery?mysqli_fetch_assoc($sectionLegacyQuery):array();
$sectionPositions=array('calls'=>($sectionLegacy['tbl_chamados_abertos']??'s')==='s'?'after':'hidden','installations'=>($sectionLegacy['tbl_chamados_abertos']??'s')==='s'?'after':'hidden','payables'=>($sectionLegacy['tbl_contas_pagar']??'s')==='s'?'before':'hidden');
$qSections=mysqli_query($conn,"SELECT nome,valor FROM sis_opcao WHERE nome IN ('suite_section_calls','suite_section_installations','suite_section_payables')");
if($qSections)while($pSection=mysqli_fetch_assoc($qSections))if(in_array($pSection['valor'],array('before','after','hidden'),true))$sectionPositions[substr($pSection['nome'],14)]=$pSection['valor'];
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['section_position'])){
 if(!permissao('perm_config')||!hash_equals($_SESSION['suite_finance_summary_csrf'],(string)($_POST['finance_summary_csrf']??''))){http_response_code(403);exit('Sessão inválida.');}
 foreach(array('calls','installations','payables') as $key){$value=(string)($_POST['section_position'][$key]??'');if(!in_array($value,array('before','after','hidden'),true)){http_response_code(422);exit('Posição inválida.');}$name='suite_section_'.$key;$stmt=$conn->prepare('INSERT INTO sis_opcao(nome,valor) VALUES(?,?) ON DUPLICATE KEY UPDATE valor=VALUES(valor)');$stmt->bind_param('ss',$name,$value);$stmt->execute();$sectionPositions[$key]=$value;}
}

if(empty($_SESSION['suite_shortcuts_visible_csrf']))$_SESSION['suite_shortcuts_visible_csrf']=bin2hex(random_bytes(32));
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['shortcuts_visible_present'])){
 if(!permissao('perm_config')||!hash_equals($_SESSION['suite_shortcuts_visible_csrf'],(string)($_POST['shortcuts_visible_csrf']??''))){http_response_code(403);exit('Sessão inválida. Atualize a página.');}
 $visible=(string)($_POST['shortcuts_visible']??'');if(!in_array($visible,array('s','n'),true)){http_response_code(422);exit('Opção inválida.');}
 $stmt=$conn->prepare('UPDATE dashboard_am_sis_cfg SET suite_show_shortcuts=? WHERE id=(SELECT id FROM (SELECT MAX(id) id FROM dashboard_am_sis_cfg) latest)');$stmt->bind_param('s',$visible);$stmt->execute();
}
$showAllShortcuts=mka_suite_get_show_shortcuts($conn);

require_once __DIR__ . '/../shared/router_monitoring.php';
if(empty($_SESSION['suite_router_monitoring_csrf']))$_SESSION['suite_router_monitoring_csrf']=bin2hex(random_bytes(32));
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['router_monitoring_present'])) {
    if(!permissao('perm_config') || !hash_equals($_SESSION['suite_router_monitoring_csrf'],(string)($_POST['router_monitoring_csrf']??''))) {
        http_response_code(403);exit('Sessão inválida. Atualize a página.');
    }
    mka_router_monitoring_save($conn,$_POST['router_monitoring_enabled']??array());
}
$routerMonitoringDisabled=mka_router_monitoring_disabled($conn);
$routerMonitoringRouters=mka_router_monitoring_routers($conn);

?>

<!DOCTYPE html>
<?php
if (isset($_SESSION['MM_Usuario'])) {
    echo '<html lang="pt-BR">'; // Fix versão antiga MK-AUTH
} else {
    echo '<html lang="pt-BR" class="has-navbar-fixed-top">';
}
?>

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="/admin/addons/shared/admin_mobile.js?v=20261124-1" defer></script>
    <meta charset="utf-8">
    <title>MK - AUTH :: <?php echo $Manifest->{'name'} . " - V " . $Manifest->{'version'};  ?></title>


    <link href="css/bootstrap.css" rel="stylesheet" type="text/css" />
    <link href="../../estilos/mk-auth.css" rel="stylesheet" type="text/css" />
    <link href="../../estilos/font-awesome.css" rel="stylesheet" type="text/css" />

    <script src="../../scripts/jquery.js"></script>
    <script src="../shared/server_clock.js?v=20261211-perf1"></script>
    <script src="../../scripts/mk-auth.js?v=20261211-perf1"></script>

    <link href="css/estilo.css" rel="stylesheet" type="text/css" />
    <link href="../shared/addon_header_mobile.css?v=20261122-cfg-1" rel="stylesheet" type="text/css" />
    <style>
        :root {
            --cfg-primary: #1769e8;
            --cfg-primary-soft: #edf5ff;
            --cfg-border: #dce6f2;
            --cfg-text: #17324f;
            --cfg-muted: #6f8195;
            --cfg-bg: #ffffff;
        }
        body { background: var(--cfg-bg); }
        .cfg-shell { max-width: 1640px; margin: 0 auto; padding: 24px 18px 42px; }
        .cfg-form { color: var(--cfg-text); }
        .cfg-hero {
            display: flex; align-items: center; justify-content: space-between; gap: 18px;
            margin-bottom: 18px; padding: 22px 24px; border: 1px solid var(--cfg-border);
            border-radius: 18px; background: linear-gradient(135deg, #fff 0%, #f3f8ff 100%);
            box-shadow: 0 10px 30px rgba(29, 67, 111, .07);
        }
        .cfg-hero-icon {
            display: flex; align-items: center; justify-content: center; flex: 0 0 50px;
            width: 50px; height: 50px; border-radius: 14px; color: #fff;
            background: linear-gradient(135deg, #1769e8, #3194ff); font-size: 22px;
        }
        .cfg-hero-copy { flex: 1; }
        .cfg-performance-actions { display:flex;align-items:center;gap:12px;flex-wrap:wrap; }
        .cfg-performance-actions .mka-performance-launch { display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border:0;border-radius:10px;background:#2563eb;color:#fff!important;font-size:13px;font-weight:600;text-decoration:none;box-shadow:0 4px 12px #2563eb26; }
        .cfg-performance-actions .mka-performance-launch:hover { background:#1d4ed8; }
        @media(max-width:760px){.cfg-hero{flex-wrap:wrap}}
        .cfg-hero h1 { margin: 0 0 4px; font-size: 24px; font-weight: 700; }
        .cfg-hero p { margin: 0; color: var(--cfg-muted); font-size: 14px; }
        .cfg-badge {
            padding: 7px 12px; border-radius: 999px; background: #e6f7ee;
            color: #17804c; font-size: 12px; font-weight: 700; white-space: nowrap;
        }
        .cfg-card {
            margin-bottom: 18px; padding: 22px; border: 1px solid var(--cfg-border);
            border-radius: 18px; background: #fff; box-shadow: 0 8px 24px rgba(29, 67, 111, .055);
        }
        .cfg-card-head { display: flex; align-items: center; gap: 12px; margin-bottom: 18px; }
        .cfg-card-head > i {
            display: flex; align-items: center; justify-content: center; width: 38px; height: 38px;
            border-radius: 11px; background: var(--cfg-primary-soft); color: var(--cfg-primary); font-size: 16px;
        }
        .cfg-card-head h2 { margin: 0 0 2px; font-size: 17px; font-weight: 700; }
        .cfg-card-head p { margin: 0; color: var(--cfg-muted); font-size: 12px; }
        .cfg-settings-grid { margin: 0 -5px; }
        .cfg-settings-grid > [class*="col-"] { padding: 5px; margin: 0 !important; }
        .cfg-form .form-control, .cfg-form .form-select {
            min-height: 56px; border-color: var(--cfg-border); border-radius: 11px;
            background-color: #fbfdff; box-shadow: none;
        }
        .cfg-form .form-control:focus, .cfg-form .form-select:focus {
            border-color: #75adf8; box-shadow: 0 0 0 3px rgba(23, 105, 232, .1); background: #fff;
        }
        .cfg-form .form-floating > label { color: var(--cfg-muted); }
        .cfg-diagnostic { margin: 0; }
        .cfg-diagnostic .btn {
            min-height: 48px; border-radius: 11px; border: 0; color: #fff;
            background: linear-gradient(135deg, #1769e8, #2485f5);
            box-shadow: 0 7px 16px rgba(23, 105, 232, .18);
        }
        .cfg-diagnostic .btn:hover { color: #fff; transform: translateY(-1px); }
        .cfg-shortcuts { counter-reset: shortcut; }
        .cfg-shortcut-row {
            counter-increment: shortcut; display: grid !important;
            grid-template-columns: 46px 58px 76px minmax(220px, 1.35fr) 82px minmax(180px, .65fr);
            gap: 0; margin-bottom: 8px !important; padding: 0 !important;
            border: 1px solid var(--cfg-border); border-radius: 11px; overflow: hidden; background: #fbfdff;
        }
        .cfg-shortcut-row:before {
            content: counter(shortcut, decimal-leading-zero); display: flex; align-items: center;
            justify-content: center; color: var(--cfg-primary); background: var(--cfg-primary-soft); font-weight: 700;
        }
        .cfg-shortcut-row .input-group-text, .cfg-shortcut-row .form-control {
            min-height: 44px; border: 0; border-left: 1px solid var(--cfg-border); border-radius: 0; background: transparent;
        }
        .cfg-shortcut-row .input-group-text { color: var(--cfg-muted); font-size: 11px; font-weight: 700; }
        .cfg-shortcut-row .form-control { font-size: 13px; }
        .cfg-shortcut-row > .form-control {
            width: 100% !important;
            min-width: 0 !important;
        }
        .cfg-actions {
            position: sticky; bottom: 10px; z-index: 20; display: flex; justify-content: flex-end;
            gap: 10px; margin: 20px 0; padding: 12px; border: 1px solid var(--cfg-border);
            border-radius: 15px; background: rgba(255, 255, 255, .94); box-shadow: 0 12px 35px rgba(20, 51, 85, .14);
            backdrop-filter: blur(8px);
        }
        .cfg-actions .btn { width: auto; min-width: 170px; min-height: 44px; border-radius: 10px; font-weight: 700; }
        @media (max-width: 991px) {
            .cfg-settings-grid > [class*="col-"] { width: 50%; }
            .cfg-shortcut-row { grid-template-columns: 42px 48px 64px minmax(150px, 1.2fr) 70px minmax(130px, .8fr); }
        }
        @media (max-width: 680px) {
            .cfg-shell { padding: 14px 10px 30px; }
            .cfg-hero { align-items: flex-start; padding: 18px; }
            .cfg-badge { display: none; }
            .cfg-card { padding: 15px; border-radius: 14px; }
            .cfg-settings-grid > [class*="col-"] { width: 100%; }
            .cfg-shortcut-row { display: flex !important; flex-wrap: wrap; padding: 8px !important; border-radius: 10px; }
            .cfg-shortcut-row:before { width: 38px; min-height: 42px; border-radius: 8px; }
            .cfg-shortcut-row .input-group-text { display: none; }
            .cfg-shortcut-row .form-control { flex: 1 1 calc(100% - 42px); border-left: 0; }
            .cfg-shortcut-row .form-control:last-child { flex-basis: 100%; border-top: 1px solid var(--cfg-border); }
            .cfg-actions { position: static; flex-direction: column-reverse; }
            .cfg-actions .btn { width: 100%; }
        }

        .cfg-topic-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
        .cfg-topic-grid>.form-floating{width:100%;margin:0!important;padding:0;min-width:0}
        .cfg-topic-grid>.form-floating>label{white-space:normal;line-height:1.25;max-width:100%;height:auto;color:#52657d}
        .cfg-topic-grid .form-select{cursor:pointer;padding-right:38px}
        .cfg-topic-grid .form-control,.cfg-topic-grid .form-select{min-height:66px}
        .cfg-router-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:20px 0}
        .cfg-router{position:relative;display:flex;align-items:center;gap:16px;justify-content:space-between;padding:18px;border:1px solid #d6e1ef;border-radius:14px;background:#f9fbfe;cursor:pointer;margin:0;min-width:0}
        .cfg-router-copy{display:flex;flex-direction:column;gap:4px;min-width:0;overflow-wrap:anywhere}
        .cfg-router-copy strong{font-size:14px;color:#213d60}.cfg-router-copy small{color:#62758e;font-size:12px}
        .cfg-router-on,.cfg-router-off{font-size:12px;font-weight:600;margin-top:4px}.cfg-router-on{color:#158052}.cfg-router-off{color:#62758e}
        .cfg-router-input{position:absolute;width:1px;height:1px;opacity:0}
        .cfg-router-switch{width:46px;height:26px;border-radius:20px;background:#a8b5c6;flex-shrink:0;position:relative}
        .cfg-router-switch:after{content:'';position:absolute;top:3px;left:3px;width:20px;height:20px;border-radius:50%;background:white;box-shadow:0 1px 3px #0002}
        .cfg-router-input:checked~.cfg-router-switch{background:#1a73e8}.cfg-router-input:checked~.cfg-router-switch:after{left:23px}
        .cfg-router-input:focus-visible~.cfg-router-switch{outline:3px solid #91bffc;outline-offset:4px}
        .cfg-router-input:checked~.cfg-router-copy .cfg-router-off,.cfg-router-input:not(:checked)~.cfg-router-copy .cfg-router-on{display:none}
        @media(max-width:680px){.cfg-topic-grid,.cfg-router-grid{grid-template-columns:minmax(0,1fr)}.cfg-actions{bottom:0;flex-wrap:wrap}.cfg-actions .btn{min-width:0;flex:1}.cfg-topic-grid .form-control,.cfg-topic-grid .form-select{min-height:72px}}
        .cfg-topic-grid>.form-floating{display:flex;flex-direction:column}
        .cfg-topic-grid>.form-floating>label{position:static!important;order:-1;transform:none!important;opacity:1!important;padding:0 0 7px!important;font-size:13px;font-weight:600;pointer-events:auto}
        .cfg-topic-grid .form-control,.cfg-topic-grid .form-select{padding:12px 38px 12px 14px!important;min-height:48px;height:auto}
    </style>



</head>

<body class="mka-dashboard-config">

    <?php include("../../topo.php"); ?>

    <?php
    mka_suite_ensure_layout_column($conn);
    $suite_layout_mode = mka_suite_get_layout_mode($conn);
    $suite_dashboard_support_destination=mka_suite_get_dashboard_support_destination($conn);
    $suite_dashboard_installations_destination=mka_suite_get_dashboard_installations_destination($conn);
    $radius_alert_enabled = mka_suite_get_radius_alert_enabled($conn);
    $ip_conflict_alert_enabled = mka_suite_get_ip_conflict_alert_enabled($conn);

    $query_atual_cfg = mysqli_query($conn, "SELECT * FROM dashboard_am_sis_cfg ORDER BY id DESC LIMIT 1");
    while ($cfg = mysqli_fetch_array($query_atual_cfg)) {
        $exb_ticket_medio = $cfg['exb_ticket_medio'];
        $exb_saldo_conta = $cfg['exb_saldo_conta'];
        $exb_clientes_ramal = $cfg['exb_clientes_ramal'];
        $exb_balanco_faturamento = $cfg['exb_balanco_faturamento'];
        $exb_balanco_clientes = $cfg['exb_balanco_clientes'];
        $exb_balanco_chamados = $cfg['exb_balanco_chamados'];
        $exb_busca_inteligente = $cfg['exb_busca_inteligente'];
        $contabilizar_bloq_offline = $cfg['contabilizar_bloq_offline'];
        $exb_graficos_em_baixo = ($cfg['tbl_logs_sistema']??'s')==='s'?$cfg['exb_graficos_em_baixo']:'h';
        $tbl_logs_sistema = $cfg['tbl_logs_sistema'];
        $tbl_chamados_abertos = $cfg['tbl_chamados_abertos'];
        $tbl_contas_pagar = $cfg['tbl_contas_pagar'];
        $popup_clientes_sessao = isset($cfg['popup_clientes_sessao']) ? $cfg['popup_clientes_sessao'] : 'n';
        $popup_clientes_sessao_duracao = isset($cfg['popup_clientes_sessao_duracao']) ? (int) $cfg['popup_clientes_sessao_duracao'] : 3;
        $qtd_meses_graficos = $cfg['qtd_meses_graficos'];
        $limite_ticket = $cfg['limite_ticket'];
        $link = $cfg['link'];
        $texto = $cfg['texto'];
        $tot_acesso_rapido = $cfg['tot_acesso_rapido'];
        $suite_layout_mode = isset($cfg['suite_layout_mode']) ? mka_suite_normalize_layout_mode($cfg['suite_layout_mode']) : $suite_layout_mode;
    }

    $exb_ticket_medio = isset($_POST['exb_ticket_medio']) ? $_POST['exb_ticket_medio'] : $exb_ticket_medio;
    $exb_saldo_conta = isset($_POST['exb_saldo_conta']) ? $_POST['exb_saldo_conta'] : $exb_saldo_conta;
    $exb_clientes_ramal = isset($_POST['exb_clientes_ramal']) ? $_POST['exb_clientes_ramal'] : $exb_clientes_ramal;

    $exb_balanco_faturamento = isset($_POST['exb_balanco_faturamento']) ? $_POST['exb_balanco_faturamento'] : $exb_balanco_faturamento;

    $exb_balanco_clientes = isset($_POST['exb_balanco_clientes']) ? $_POST['exb_balanco_clientes'] : $exb_balanco_clientes;

    $exb_balanco_chamados = isset($_POST['exb_balanco_chamados']) ? $_POST['exb_balanco_chamados'] : $exb_balanco_chamados;

    $exb_busca_inteligente = isset($_POST['exb_busca_inteligente']) ? $_POST['exb_busca_inteligente'] : $exb_busca_inteligente;

    $contabilizar_bloq_offline = isset($_POST['contabilizar_bloq_offline']) ? $_POST['contabilizar_bloq_offline'] : $contabilizar_bloq_offline;

    $exb_graficos_em_baixo = isset($_POST['exb_graficos_em_baixo']) ? $_POST['exb_graficos_em_baixo'] : $exb_graficos_em_baixo;

    $tbl_logs_sistema = isset($_POST['tbl_logs_sistema']) ? $_POST['tbl_logs_sistema'] : $tbl_logs_sistema;

    $tbl_chamados_abertos = isset($_POST['tbl_chamados_abertos']) ? $_POST['tbl_chamados_abertos'] : $tbl_chamados_abertos;

    $tbl_contas_pagar = isset($_POST['tbl_contas_pagar']) ? $_POST['tbl_contas_pagar'] : $tbl_contas_pagar;

    $popup_clientes_sessao = isset($_POST['popup_clientes_sessao']) ? $_POST['popup_clientes_sessao'] : $popup_clientes_sessao;
    $popup_clientes_sessao_duracao = isset($_POST['popup_clientes_sessao_duracao']) ? $_POST['popup_clientes_sessao_duracao'] : $popup_clientes_sessao_duracao;
    $suite_layout_mode = isset($_POST['suite_layout_mode']) ? $_POST['suite_layout_mode'] : $suite_layout_mode;
    $suite_dashboard_support_destination=isset($_POST['suite_dashboard_support_destination'])&&$_POST['suite_dashboard_support_destination']==='native'?'native':(isset($_POST['suite_dashboard_support_destination'])?'busca':$suite_dashboard_support_destination);
    $suite_dashboard_installations_destination=isset($_POST['suite_dashboard_installations_destination'])&&$_POST['suite_dashboard_installations_destination']==='native'?'native':(isset($_POST['suite_dashboard_installations_destination'])?'busca':$suite_dashboard_installations_destination);
    $ip_conflict_alert_enabled = isset($_POST['ip_conflict_alert_enabled']) ? ($_POST['ip_conflict_alert_enabled'] === 's' ? 's' : 'n') : $ip_conflict_alert_enabled;
    $radius_alert_enabled = isset($_POST['radius_alert_enabled']) ? ($_POST['radius_alert_enabled'] === 'n' ? 'n' : 's') : $radius_alert_enabled;

    $qtd_meses_graficos = isset($_POST['qtd_meses_graficos']) ? $_POST['qtd_meses_graficos'] : $qtd_meses_graficos;

    $limite_ticket = isset($_POST['limite_ticket']) ? $_POST['limite_ticket'] : $limite_ticket;

    $links = explode(',', $link);
    $textos = explode(',', $texto);
    
    $tot_acesso_rapido = isset($_POST['tot_acesso_rapido']) ? $_POST['tot_acesso_rapido'] : $tot_acesso_rapido;

    /*debug($_POST['link']);   

    debug($_POST['texto']);*/
    $i = 0;
    foreach($links as $v){
        $links[$i] = isset($_POST['link'][$i]) ? $_POST['link'][$i] : $links[$i];
        $textos[$i] = isset($_POST['texto'][$i]) ? $_POST['texto'][$i] : $textos[$i];
        $i++;
    }

    $cfgDefault = function ($value, $default = 's') {
        $value = trim((string) $value);
        return $value === '' ? $default : $value;
    };

    $exb_ticket_medio = $cfgDefault($exb_ticket_medio, 's');
    $exb_saldo_conta = $cfgDefault($exb_saldo_conta, 's');
    $exb_clientes_ramal = $cfgDefault($exb_clientes_ramal, 'n');
    $exb_balanco_faturamento = $cfgDefault($exb_balanco_faturamento, 's');
    $exb_balanco_clientes = $cfgDefault($exb_balanco_clientes, 's');
    $exb_balanco_chamados = $cfgDefault($exb_balanco_chamados, 's');
    $exb_busca_inteligente = $cfgDefault($exb_busca_inteligente, 's');
    $contabilizar_bloq_offline = $cfgDefault($contabilizar_bloq_offline, 's');
    $exb_graficos_em_baixo = $cfgDefault($exb_graficos_em_baixo, 's');
    $tbl_logs_sistema = $cfgDefault($tbl_logs_sistema, 's');
    $tbl_chamados_abertos = $cfgDefault($tbl_chamados_abertos, 's');
    $tbl_contas_pagar = $cfgDefault($tbl_contas_pagar, 'n');
    $popup_clientes_sessao = $cfgDefault($popup_clientes_sessao, 'n');
    $popup_clientes_sessao_duracao = max(1, min(15, (int) $popup_clientes_sessao_duracao));
    $suite_layout_mode = mka_suite_normalize_layout_mode($suite_layout_mode);

    ?>

    <div class='container-fluid cfg-shell'>
        <?php if (permissao('perm_config')) { ?>

            <form action="" method="POST" name="cfg_dashboard" class="cfg-form">
                <div class="cfg-hero">
                    <div class="cfg-hero-icon"><i class="fa fa-sliders"></i></div>
                    <div class="cfg-hero-copy">
                        <h1>Configurações do Dashboard</h1>
                        <p>Personalize os indicadores, alertas e recursos exibidos no sistema.</p>
                    </div>
                    <div class="cfg-performance-actions"><a href="radius_retention_settings.php" class="mka-performance-launch">Retenção do log RADIUS</a><a href="registration_settings.php" class="mka-performance-launch">Padrões de novos cadastros</a><a href="#mka-time-settings" class="mka-performance-launch">Horário e NTP</a><a href="#cfg-topic-visit-reminders" class="mka-performance-launch">Lembretes de visitas</a><a href="../busca_inteligente/performance.php" class="mka-performance-launch" data-mka-performance>Executar an&aacute;lise de desempenho</a><span class="cfg-badge"><i class="fa fa-check-circle"></i> Sistema configurável</span></div>
                </div>

                <section class="cfg-card cfg-topic" id="cfg-topic-layout">
                    <div class="cfg-card-head"><i class="fa fa-sliders" aria-hidden="true"></i><div><h2>Layout e navegação</h2><p>Escolha o layout e o destino dos atalhos de atendimento.</p></div></div>
                    <div class="cfg-topic-grid"><input type="hidden" name="shortcuts_visible_present" value="1"><input type="hidden" name="shortcuts_visible_csrf" value="<?=htmlspecialchars($_SESSION['suite_shortcuts_visible_csrf'],ENT_QUOTES,'UTF-8')?>">
<div class="form-floating cfg-field" id="cfg-shortcuts-field"><select class="form-select" name="shortcuts_visible" id="cfg-shortcuts-visible"><option value="s" <?=$showAllShortcuts?'selected':''?>>Sim</option><option value="n" <?=!$showAllShortcuts?'selected':''?>>Não</option></select><label for="cfg-shortcuts-visible">Mostrar todos os atalhos na Dashboard</label><small>Em Não, os links ficam no botão Atalhos. Em Sim, também aparecem abaixo dos cards principais.</small></div>

<div class="form-floating cfg-field">
                        <select class="form-select" name="suite_layout_mode" id="suite_layout_mode" aria-label="">
                            <?php
                            foreach (array('novo'=>'Nova', 'legado'=>'Legada', 'multi'=>'Multiempresas') as $mode=>$label) {
                                echo '<option value="'.$mode.'"'.($suite_layout_mode===$mode ? ' selected' : '').'>'.$label.'</option>';
                            }
                            ?>
                        </select>
                        <label for="suite_layout_mode">Layout Dashboard + Busca</label>
                    </div>
<input type="hidden" name="mobile_menu_present" value="1">
<div class="form-floating cfg-field"><select class="form-select" name="mobile_menu_version" id="mobile_menu_version"><option value="nova" <?=$mobileMenuVersion==='nova'?'selected':''?>>Nova</option><option value="legada" <?=$mobileMenuVersion==='legada'?'selected':''?>>Legada</option></select><label for="mobile_menu_version">Versão do menu mobile</label><small>Nova: submenus recolhidos, abertos ao tocar. Legada: submenus já expandidos. Aplica-se às páginas administrativas no celular.</small></div>

<div class="form-floating cfg-field">
                        <select class="form-select" name="suite_dashboard_support_destination" id="suite_dashboard_support_destination"><option value="busca" <?= $suite_dashboard_support_destination==='busca'?'selected':''; ?>>Central de chamados (novo)</option><option value="native" <?= $suite_dashboard_support_destination==='native'?'selected':''; ?>>Sistema nativo do MK-AUTH</option></select>
                        <label for="suite_dashboard_support_destination">Abrir Chamados da Dashboard em</label>
                    </div>
<div class="form-floating cfg-field">
                        <select class="form-select" name="suite_dashboard_installations_destination" id="suite_dashboard_installations_destination"><option value="busca" <?= $suite_dashboard_installations_destination==='busca'?'selected':''; ?>>Central de instalações (novo)</option><option value="native" <?= $suite_dashboard_installations_destination==='native'?'selected':''; ?>>Sistema nativo do MK-AUTH</option></select>
                        <label for="suite_dashboard_installations_destination">Abrir Instalações da Dashboard em</label>
                    </div>
<div class="form-floating cfg-field">
                        <select class="form-select" name="exb_busca_inteligente" id="cfg-exb_busca_inteligente" aria-label="">
                            <?php
                            if ($exb_busca_inteligente == 's') {
                                echo "
                        <option value='s' selected>Sim</option>
                        <option value='n'>Não</option>
                        ";
                            } else {
                                echo "
                        <option value='s'>Sim</option>
                        <option value='n' selected>Não</option>
                    ";
                            }
                            ?>
                        </select>
                        <label for="cfg-exb_busca_inteligente">Busca Inteligente Instalado?</label>
                    </div>
                    </div>
                </section>

                <section class="cfg-card cfg-topic" id="cfg-topic-clients">
                    <div class="cfg-card-head"><i class="fa fa-sliders" aria-hidden="true"></i><div><h2>Clientes e indicadores</h2><p>Defina os indicadores e a classificação exibida no painel.</p></div></div>
                    <div class="cfg-topic-grid">
<div class="form-floating cfg-field">
                        <select class="form-select" name="exb_clientes_ramal" id="cfg-exb_clientes_ramal" aria-label="">
                            <?php
                            if ($exb_clientes_ramal == 's') {
                                echo "
                        <option value='s' selected>Sim</option>
                        <option value='n'>Não</option>
                        ";
                            } else {
                                echo "
                        <option value='s'>Sim</option>
                        <option value='n' selected>Não</option>
                    ";
                            }
                            ?>
                        </select>
                        <label for="cfg-exb_clientes_ramal">Exibir Clientes Ramais</label>
                    </div>
<div class="form-floating cfg-field">
                        <select class="form-select" name="contabilizar_bloq_offline" id="cfg-contabilizar_bloq_offline" aria-label="">
                            <?php
                            if ($contabilizar_bloq_offline == 's') {
                                echo "
                        <option value='s' selected>Sim</option>
                        <option value='n'>Não</option>
                        ";
                            } else {
                                echo "
                        <option value='s'>Sim</option>
                        <option value='n' selected>Não</option>
                    ";
                            }
                            ?>
                        </select>
                        <label for="cfg-contabilizar_bloq_offline">Contabilizar Clientes Bloqueados nos Offline?</label>
                    </div>
<div class="form-floating cfg-field">
                        <select class="form-select" name="exb_balanco_clientes" id="cfg-exb_balanco_clientes" aria-label="">
                            <?php
                            if ($exb_balanco_clientes == 's') {
                                echo "
                        <option value='s' selected>Sim</option>
                        <option value='n'>Não</option>
                        ";
                            } else {
                                echo "
                        <option value='s'>Sim</option>
                        <option value='n' selected>Não</option>
                    ";
                            }
                            ?>
                        </select>
                        <label for="cfg-exb_balanco_clientes">Exibir Balanço Clientes</label>
                    </div>
                    </div>
                </section>

                <section class="cfg-card cfg-topic" id="cfg-topic-finance">
                    <div class="cfg-card-head"><i class="fa fa-sliders" aria-hidden="true"></i><div><h2>Financeiro e gráficos</h2><p>Organize os gráficos, o período e os valores considerados.</p></div></div>
                    <div class="cfg-topic-grid">
<input type="hidden" name="finance_summary_present" value="1">
<input type="hidden" name="finance_summary_csrf" value="<?=htmlspecialchars($_SESSION['suite_finance_summary_csrf'],ENT_QUOTES,'UTF-8')?>">
<div class="form-floating cfg-field">
<select class="form-select" name="finance_summary_enabled" id="cfg-finance-summary"><option value="sim" <?=$financeSummaryEnabled?'selected':''?>>Sim</option><option value="nao" <?=!$financeSummaryEnabled?'selected':''?>>Não</option></select>
<label for="cfg-finance-summary">Exibir resumo financeiro</label>
<small>Mostra A receber e Caixa. Cada usuário visualiza somente os valores permitidos.</small>
</div>

<div class="form-floating cfg-field">
                        <select class="form-select" name="exb_ticket_medio" id="cfg-exb_ticket_medio" aria-label="">
                            <?php
                            if ($exb_ticket_medio == 's') {
                                echo "
                        <option value='s' selected>Sim</option>
                        <option value='n'>Não</option>
                        ";
                            } else {
                                echo "
                        <option value='s'>Sim</option>
                        <option value='n' selected>Não</option>
                    ";
                            }
                            ?>
                        </select>
                        <label for="cfg-exb_ticket_medio">Exibir Ticket Medio</label>
                    </div>
<div class="form-floating cfg-field">
                        <select class="form-select" name="exb_saldo_conta" id="cfg-exb_saldo_conta" aria-label="">
                            <?php
                            if ($exb_saldo_conta == 's') {
                                echo "
                        <option value='s' selected>Sim</option>
                        <option value='n'>Não</option>
                        ";
                            } else {
                                echo "
                        <option value='s'>Sim</option>
                        <option value='n' selected>Não</option>
                    ";
                            }
                            ?>
                        </select>
                        <label for="cfg-exb_saldo_conta">Exibir Saldo em Conta</label>
                    </div>
<div class="form-floating cfg-field">
                        <select class="form-select" name="exb_balanco_faturamento" id="cfg-exb_balanco_faturamento" aria-label="">
                            <?php
                            if ($exb_balanco_faturamento == 's') {
                                echo "
                        <option value='s' selected>Sim</option>
                        <option value='n'>Não</option>
                        ";
                            } else {
                                echo "
                        <option value='s'>Sim</option>
                        <option value='n' selected>Não</option>
                    ";
                            }
                            ?>
                        </select>
                        <label for="cfg-exb_balanco_faturamento">Exibir Balanço Faturamento</label>
                    </div>
<div class="form-floating cfg-field">
                        <select class="form-select" name="exb_graficos_em_baixo" id="cfg-exb_graficos_em_baixo"><?php foreach(array('n'=>'Antes dos gráficos','s'=>'Depois dos gráficos','h'=>'Não mostrar') as $positionValue=>$positionLabel){ ?><option value="<?=$positionValue?>" <?=$exb_graficos_em_baixo===$positionValue?'selected':''?>><?=$positionLabel?></option><?php } ?></select>
                        <label for="cfg-exb_graficos_em_baixo">Posição do log de atividades</label><small style="display:block;margin-top:6px">Antes: logo abaixo do resumo financeiro, antes dos gráficos de ativações e faturamento. Depois: após todos os gráficos. Nunca aparece acima dos cards principais.</small>
                    </div>
<?php foreach(array('calls'=>'Chamados em aberto','installations'=>'Instalações pendentes','payables'=>'Contas a pagar') as $sectionKey=>$sectionLabel){ ?>
<div class="form-floating cfg-field"><select class="form-select" name="section_position[<?=$sectionKey?>]" id="section-position-<?=$sectionKey?>"><option value="before" <?=$sectionPositions[$sectionKey]==='before'?'selected':''?>>Antes dos gráficos</option><option value="after" <?=$sectionPositions[$sectionKey]==='after'?'selected':''?>>Depois dos gráficos</option><option value="hidden" <?=$sectionPositions[$sectionKey]==='hidden'?'selected':''?>>Não mostrar</option></select><label for="section-position-<?=$sectionKey?>">Posição: <?=$sectionLabel?></label><small>Antes: abaixo do resumo financeiro. Depois: após os gráficos detalhados.</small></div>
<?php } ?>
<div class="form-floating cfg-field">
                        <select class="form-select" name="qtd_meses_graficos" id="cfg-qtd_meses_graficos" aria-label="">
                            <?php
                            for ($i = 1; $i <= 6; $i++) {
                                if ($i == $qtd_meses_graficos) {
                                    echo "<option value='$i' selected>$i</option>";
                                } else {
                                    echo "<option value='$i'>$i</option>";
                                }
                            }
                            ?>
                        </select>
                        <label for="cfg-qtd_meses_graficos">Quantidade de Meses nos Gráficos</label>
                    </div>
<div class="form-floating cfg-field">
                        <input type="number" name="limite_ticket" class="form-control" id="limite_ticket" placeholder="Ticket" min="50" max="10000" step="50" value="<?php echo $limite_ticket; ?>">
                        <label for="limite_ticket">Valor Máximo de Mensalidade para Considerar no Ticket Médio R$</label>
                    </div>

                    </div>
                </section>

                <section class="cfg-card cfg-topic" id="cfg-topic-support">
                    <div class="cfg-card-head"><i class="fa fa-sliders" aria-hidden="true"></i><div><h2>Atendimentos e registros</h2><p>Escolha quais informações operacionais mostrar.</p></div></div>
                    <div class="cfg-topic-grid">
<div class="form-floating cfg-field">
                        <select class="form-select" name="exb_balanco_chamados" id="cfg-exb_balanco_chamados" aria-label="">
                            <?php
                            if ($exb_balanco_chamados == 's') {
                                echo "
                        <option value='s' selected>Sim</option>
                        <option value='n'>Não</option>
                        ";
                            } else {
                                echo "
                        <option value='s'>Sim</option>
                        <option value='n' selected>Não</option>
                    ";
                            }
                            ?>
                        </select>
                        <label for="cfg-exb_balanco_chamados">Exibir Balanco Chamados</label>
                    </div>


                    </div>
                </section>

                <section class="cfg-card cfg-topic" id="cfg-topic-visit-reminders">
                    <div class="cfg-card-head"><i class="fa fa-bell" aria-hidden="true"></i><div><h2>Lembretes de visitas</h2><p>Configuração global do provedor: vale para todos os usuários atuais e novos, em todas as páginas. Alterações salvas automaticamente.</p></div></div>
                    <div data-visit-preferences="ticket">
                        <div class="cfg-topic-grid">
                            <div class="form-floating cfg-field">
                                <select class="form-select" id="visit-ticket-enabled" data-visit-enabled disabled><option value="1">Sim</option><option value="0">Não</option></select>
                                <label for="visit-ticket-enabled">Exibir lembretes de chamados?</label>
                            </div>
                            <div class="form-floating cfg-field">
                                <select class="form-select" id="visit-ticket-advance" data-visit-advance disabled><option value="10">10 minutos antes</option><option value="5">5 minutos antes</option><option value="0">Na hora exata</option></select>
                                <label for="visit-ticket-advance">Quando avisar sobre chamados?</label>
                            </div>
                        </div>
                        <p role="status" aria-live="polite">Carregando preferências…</p>
                        <button type="button" class="mka-performance-launch" data-visit-apply disabled>Aplicar para todos</button>
                        <button type="button" data-visit-retry hidden>Tentar novamente</button>
                    </div>
                    <div data-visit-preferences="installation">
                        <div class="cfg-topic-grid">
                            <div class="form-floating cfg-field">
                                <select class="form-select" id="visit-installation-enabled" data-visit-enabled disabled><option value="1">Sim</option><option value="0">Não</option></select>
                                <label for="visit-installation-enabled">Exibir lembretes de instalações?</label>
                            </div>
                            <div class="form-floating cfg-field">
                                <select class="form-select" id="visit-installation-advance" data-visit-advance disabled><option value="10">10 minutos antes</option><option value="5">5 minutos antes</option><option value="0">Na hora exata</option></select>
                                <label for="visit-installation-advance">Quando avisar sobre instalações?</label>
                            </div>
                        </div>
                        <p role="status" aria-live="polite">Carregando preferências…</p>
                        <button type="button" class="mka-performance-launch" data-visit-apply disabled>Aplicar para todos</button>
                        <button type="button" data-visit-retry hidden>Tentar novamente</button>
                    </div>
                    <script src="../shared/visit_reminder_preferences.js?v=20261228-global-1" defer></script>
                </section>

                <section class="cfg-card cfg-topic" id="cfg-topic-alerts">
                    <div class="cfg-card-head"><i class="fa fa-sliders" aria-hidden="true"></i><div><h2>Alertas de conexão</h2><p>Controle os avisos de clientes e os alertas de rede.</p></div></div>
                    <div class="cfg-topic-grid">
<div class="form-floating cfg-field">
                        <select class="form-select" name="popup_clientes_sessao" id="cfg-popup_clientes_sessao" aria-label="">
                            <?php
                            if ($popup_clientes_sessao == 's') {
                                echo "
                        <option value='s' selected>Sim</option>
                        <option value='n'>Não</option>
                        ";
                            } else {
                                echo "
                        <option value='s'>Sim</option>
                        <option value='n' selected>Não</option>
                    ";
                            }
                            ?>
                        </select>
                        <label for="cfg-popup_clientes_sessao">Popup de Clientes ao Logar/Deslogar?</label>
                    </div>
<div class="form-floating cfg-field">
                        <input type="number" name="popup_clientes_sessao_duracao" class="form-control" id="popup_clientes_sessao_duracao" placeholder="3" min="1" max="15" step="1" value="<?php echo (int) $popup_clientes_sessao_duracao; ?>">
                        <label for="popup_clientes_sessao_duracao">Duração do popup (segundos)</label>
                        <small class="d-block text-muted mt-1">Tempo que o aviso de conexão ou desconexão fica na tela antes de fechar automaticamente. Ex.: 2 = 2 segundos (de 1 a 15).</small>
                    </div>
<div class="form-floating cfg-field">
                        <select class="form-select" name="ip_conflict_alert_enabled" id="ip_conflict_alert_enabled">
                            <option value="n" <?= $ip_conflict_alert_enabled === 'n' ? 'selected' : ''; ?>>Não</option>
                            <option value="s" <?= $ip_conflict_alert_enabled === 's' ? 'selected' : ''; ?>>Sim</option>
                        </select>
                        <label for="ip_conflict_alert_enabled">Exibir alerta de IP duplicado?</label>
                    </div>
<div class="form-floating cfg-field">
                        <select class="form-select" name="radius_alert_enabled" id="radius_alert_enabled">
                            <option value="s" <?php echo $radius_alert_enabled === 's' ? 'selected' : ''; ?>>Sim</option>
                            <option value="n" <?php echo $radius_alert_enabled === 'n' ? 'selected' : ''; ?>>Não</option>
                        </select>
                        <label for="radius_alert_enabled">Exibir alerta de sincronização dos ramais?</label>
                    </div>
                    </div>
                </section>

                <section class="cfg-card cfg-topic" id="cfg-topic-payments">
                    <div class="cfg-card-head"><i class="fa fa-sliders" aria-hidden="true"></i><div><h2>Notificações de pagamento</h2><p>Preferências de pagamento salvas automaticamente para seu usuário.</p></div></div>
                    <div class="cfg-topic-grid">
<div class="form-floating cfg-field">
                        <select class="form-select" id="payment_notifications_enabled" disabled><option value="1">Sim</option><option value="0">Não</option></select>
                        <label for="payment_notifications_enabled">Exibir notificações de pagamento?</label>
                        <small id="payment-preference-status" role="status">Salvo automaticamente para seu usuário.</small>
                        <script src="../shared/payment_preferences.js?v=20261121-segundos" defer></script>
                    </div>
                    </div>
                </section>



                <section class="cfg-card cfg-diagnostic">
                    <div class="cfg-card-head">
                        <i class="fa fa-plug"></i>
                        <div><h2>Diagnóstico dos Ramais / NAS</h2><p>Valide conectividade, porta e autenticação de todos os concentradores cadastrados.</p></div>
                    </div>
                    <div>
                        <input type="hidden" name="router_monitoring_present" value="1">
                        <input type="hidden" name="router_monitoring_csrf" value="<?= htmlspecialchars($_SESSION['suite_router_monitoring_csrf'],ENT_QUOTES,'UTF-8'); ?>">
                        <p>Monitoramento de integração por ramal. Desmarque equipamentos de backup ou fora de uso para ignorá-los nos testes e alertas da Dashboard. Salve as configurações após alterar.</p>
                        <div class="cfg-router-grid">
                        <?php foreach($routerMonitoringRouters as $monitorRouter): ?>
                        <label class="cfg-router"><input class="cfg-router-input" type="checkbox" role="switch" name="router_monitoring_enabled[]" value="<?= htmlspecialchars($monitorRouter['nasname'],ENT_QUOTES,'UTF-8'); ?>" <?= !in_array($monitorRouter['nasname'],$routerMonitoringDisabled,true)?'checked':''; ?>>
                            <span class="cfg-router-copy"><strong><?= htmlspecialchars($monitorRouter['shortname']?:$monitorRouter['nasname'],ENT_QUOTES,'UTF-8'); ?></strong><small><?= htmlspecialchars($monitorRouter['nasname'],ENT_QUOTES,'UTF-8'); ?></small><span class="cfg-router-on">Monitoramento ativo</span><span class="cfg-router-off">Monitoramento desativado</span></span>
                            <span class="cfg-router-switch" aria-hidden="true"></span>
                        </label>
                        <?php endforeach; ?>
                        </div>
                        <button type="button" class="btn btn-outline-primary w-100" id="test-radius-connections" onclick="return testRadiusConnections(this);"><i class="fa fa-plug"></i> Testar ramais monitorados</button>
                        <div id="radius-test-result" class="mt-2" aria-live="polite"></div>
                    </div>
                </section>

                <section class="cfg-card cfg-shortcuts">
                    <div class="cfg-card-head">
                        <i class="fa fa-bolt"></i>
                        <div><h2>Acesso Rápido</h2><p>Organize os atalhos que ficarão disponíveis na tela principal.</p></div>
                    </div>
                    <div class="row">
                    <div class="col-12 form-floating mb-2 g-1">
                        <input type="number" name="tot_acesso_rapido" class="form-control" id="tot_acesso_rapido" placeholder="" min="15" max="50" step="5" value="<?php echo $tot_acesso_rapido; ?>">
                        <label for="tot_acesso_rapido">Total de Atalhos no Acesso Rapido</label>
                    </div>
                    <?php
                    //debug($links);
                    for ($pos = 0; $pos <= $tot_acesso_rapido-1; $pos++) {
                    ?>
                        <div class="col-12 input-group input-group-sm mb-1 cfg-shortcut-row">
                            <span class="input-group-text">LINK</span>
                            <span class="input-group-text">
                            <?php
                            if(startsWith($links[$pos], strtolower("http"))){
                                echo " http://";
                            }else{
                                echo "admin/";
                            }
                            ?>
                            </span>

                            <input type="text" name="link[<?php echo $pos; ?>]" class="form-control" aria-label="" value="<?php echo "$links[$pos]"; ?>">

                            <span class="input-group-text">ATALHO</span>

                            <input type="text" name="texto[<?php echo $pos; ?>]" class="form-control" aria-label="" value="<?php echo "$textos[$pos]"; ?>">

                        </div>
                    <?php
                    }
                    ?>
                    <!-- <div class="col-6 form-floating mb-2 g-1">
                        <input type="text" name="link" class="form-control" id="link" placeholder="link" value="<?php echo $link; ?>">
                        <label for="link">LINK (Separe com Virgula (,))</label>
                    </div>
                    <div class="col-6 form-floating mb-2 g-1">
                        <input type="text" name="texto" class="form-control" id="texto" placeholder="texto" value="<?php echo $texto; ?>">
                        <label for="texto">TEXTO (Separe com Virgula (,))</label>
                    </div>-->
                    </div>
                </section>

                <div class="cfg-actions">

                    <button type="button" name="retorn" onclick="window.location.href = ('index.php');" class="btn btn-light"><i class="fa fa-arrow-left"></i> Voltar</button>

                    <button type="button" class="btn btn-outline-primary" data-dashboard-preview>Pré-visualização</button>
<button type="submit" name="OK" onclick="window.alert('Configurações Salvas');" class="btn btn-primary"><i class="fa fa-save"></i> Salvar configurações</button>
                </div>
                <!-- Rodapé -->
<?php include_once('../../baixo.php'); ?>

<!-- Scripts finais -->
<script src="../../menu.js.hhvm"></script>


            </form>

        <?php

            //debug($_POST['link']);
            //debug($_POST['texto']);
            $posted_links = isset($_POST['link']) && is_array($_POST['link']) ? $_POST['link'] : $links;
            $posted_textos = isset($_POST['texto']) && is_array($_POST['texto']) ? $_POST['texto'] : $textos;
            $links_db = implode(',', $posted_links);
            $textos_db = implode(',', $posted_textos);


            //debug($links_db);

            if (isset($_POST['OK'])) {
                $tbl_logs_sistema=$exb_graficos_em_baixo==='h'?'n':'s';
                $update_table_dashboard_am_sis_cfg = mysqli_query($conn, "UPDATE dashboard_am_sis_cfg 
            SET 
            exb_ticket_medio = '$exb_ticket_medio',
            exb_saldo_conta = '$exb_saldo_conta',
            exb_clientes_ramal = '$exb_clientes_ramal',
            exb_balanco_faturamento = '$exb_balanco_faturamento',
            exb_balanco_clientes = '$exb_balanco_clientes',
            exb_balanco_chamados = '$exb_balanco_chamados',
            exb_busca_inteligente = '$exb_busca_inteligente',
            contabilizar_bloq_offline = '$contabilizar_bloq_offline',
            exb_graficos_em_baixo = '$exb_graficos_em_baixo',
            tbl_logs_sistema = '$tbl_logs_sistema',
            tbl_chamados_abertos = '$tbl_chamados_abertos',
            tbl_contas_pagar = '$tbl_contas_pagar',
            popup_clientes_sessao = '$popup_clientes_sessao',
            popup_clientes_sessao_duracao = '$popup_clientes_sessao_duracao',
            qtd_meses_graficos = '$qtd_meses_graficos',
            limite_ticket = '$limite_ticket',
            link = '$links_db',
            texto = '$textos_db',
            tot_acesso_rapido = '$tot_acesso_rapido'
            WHERE id = 1");

                if (!$update_table_dashboard_am_sis_cfg) {
                    echo mysqli_error($link);
                }

                mka_suite_set_layout_mode($conn, $suite_layout_mode);
                mka_suite_set_dashboard_support_destination($conn,$suite_dashboard_support_destination);
                mka_suite_set_dashboard_installations_destination($conn,$suite_dashboard_installations_destination);
                mka_suite_set_radius_alert_enabled($conn, $radius_alert_enabled);
                mka_suite_set_ip_conflict_alert_enabled($conn, $ip_conflict_alert_enabled);
            }
            if (isset($conn) && $conn instanceof mysqli) {
                mysqli_close($conn);
            }
        } // FIm Permissao
        ?>

    </div>



    <script>
        //$('#systopo').hide();
        function radiusEscape(value) {
            var div = document.createElement('div');
            div.appendChild(document.createTextNode(value == null ? '' : String(value)));
            return div.innerHTML;
        }

        function testRadiusConnections(button) {
            var result = document.getElementById('radius-test-result');
            button.disabled = true;
            button.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Testando ramais monitorados...';
            result.innerHTML = '<div class="alert alert-info">Executando ping, porta e autenticação da API. Aguarde...</div>';

            var request = new XMLHttpRequest();
            request.open('POST', 'radius_test.php', true);
            request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
            request.onreadystatechange = function () {
                if (request.readyState !== 4) return;
                button.disabled = false;
                button.innerHTML = '<i class="fa fa-plug"></i> Testar ramais monitorados';
                if (request.status < 200 || request.status >= 300) {
                    result.innerHTML = '<div class="alert alert-danger">Falha HTTP ' + request.status + '. Não foi possível executar o teste.</div>';
                    return;
                }
                try {
                    var response = JSON.parse(request.responseText);
                    var rows = '';
                    var routers = response.routers || [];
                    for (var i = 0; i < routers.length; i++) {
                        var router = routers[i];
                        var state = router.ok ? '<span class="text-success"><b>OK</b></span>' : '<span class="text-danger"><b>Falha</b></span>';
                        rows += '<tr><td>' + radiusEscape(router.name || '-') + '</td><td>' + radiusEscape(router.router || '-') + '</td><td>' + state + '</td><td>' + (window.mkaRamalSyncHelp ? window.mkaRamalSyncHelp.reasonHtml(router) : radiusEscape(router.reason || '')) + '</td></tr>';
                    }
                    var level = response.ok ? 'success' : (response.executed ? 'warning' : 'danger');
                    result.innerHTML = '<div class="alert alert-' + level + '">' + radiusEscape(response.message || '') + '</div>' +
                        '<div class="table-responsive"><table class="table table-sm table-striped"><thead><tr><th>Ramal</th><th>IP</th><th>Status</th><th>Diagnóstico</th></tr></thead><tbody>' + rows + '</tbody></table></div>';
                } catch (error) {
                    result.innerHTML = '<div class="alert alert-danger">O servidor retornou uma resposta inválida. Atualize a página e tente novamente.</div>';
                }
            };
            request.onerror = function () {
                button.disabled = false;
                button.innerHTML = '<i class="fa fa-plug"></i> Testar ramais monitorados';
                result.innerHTML = '<div class="alert alert-danger">Falha de comunicação com o servidor.</div>';
            };
            request.send('action=test');
            return false;
        }
    </script>
<script src="../shared/ramal_sync_help.js?v=20261127-1"></script>
<script src="../shared/performance_modal.js?v=20261013-3"></script>
<script src="/admin/addons/dashboard/cfg_preview.js?v=20261203-1" defer></script>
</body>

</html>


