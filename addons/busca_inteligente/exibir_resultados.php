<?php
require_once __DIR__.'/../shared/layout_mode.php';
$suite_support_destination=mka_suite_get_support_destination($link);
$canActivateClients=false;
$canDeleteClients=false;
$canBulkBlockClients=false;
$activationOperator=(string)($_SESSION['MKA_Usuario']??$_SESSION['MM_Usuario']??'');
if($activationOperator!=='') {
    $bulkBlockPermission=$link->prepare("SELECT 1 FROM sis_perm WHERE usuario=? AND nome='perm_bloqueio' AND permissao='sim' LIMIT 1");
    if($bulkBlockPermission) {
        $bulkBlockPermission->bind_param('s',$activationOperator);
        if($bulkBlockPermission->execute())$canBulkBlockClients=(bool)$bulkBlockPermission->get_result()->fetch_row();
        $bulkBlockPermission->close();
    }

    $activationPermission=$link->prepare("SELECT 1 FROM sis_perm WHERE usuario=? AND nome='perm_ativacao' AND permissao='sim' LIMIT 1");
    if($activationPermission) {
        $activationPermission->bind_param('s',$activationOperator);
        if($activationPermission->execute())$canActivateClients=(bool)$activationPermission->get_result()->fetch_row();
        $activationPermission->close();
    }
    $deletePermission=$link->prepare("SELECT 1 FROM sis_perm WHERE usuario=? AND nome='perm_delcliente' AND permissao='sim' LIMIT 1");
    if($deletePermission) {
        $deletePermission->bind_param('s',$activationOperator);
        if($deletePermission->execute())$canDeleteClients=(bool)$deletePermission->get_result()->fetch_row();
        $deletePermission->close();
    }
}

// Failed or timed-out list queries must not reach mysqli result readers.
if ($result === false || $result_limit === false) {
    echo '<div role="alert" class="alert alert-warning">Não foi possível concluir a consulta da busca. Tente novamente ou consulte o diagnóstico de desempenho.</div>';
    return;
}
?>
<script>
    $(document).ready(function() {
        $('#selectall').click(function(event) { //on click 
            if (this.checked) { // check select status
                $('.login_select').each(function() { //loop through each checkbox
                    this.checked = true; //select all checkboxes with class "checkbox1"               
                });
            } else {
                $('.login_select').each(function() { //loop through each checkbox
                    this.checked = false; //deselect all checkboxes with class "checkbox1"                       
                });
            }
        });
    });

    function openTrafficModal(login, router, clientName, plano, concentrador) {
        <?php if (is_file(__DIR__.'/../mapa-clientes/monitor/index.php')) { ?>
        return mkaOpenClientMonitor(login,clientName);
        <?php } ?>
        var overlay = document.getElementById('trafficMonitorModal');
        var frame = document.getElementById('trafficMonitorFrame');
        var title = document.getElementById('trafficMonitorClient');
        var subtitle = document.getElementById('trafficMonitorPppoe');

        if (!overlay || !frame || !title || !subtitle) {
            return false;
        }

        title.textContent = clientName || 'Monitor de tráfego';
        subtitle.textContent = 'PPPoE monitorado: ' + login + (plano ? ' | Plano: ' + plano : '') + (concentrador ? ' | Concentrador: ' + concentrador : '');
        frame.src = 'monitor_traffic.php?embed=1&login=' + encodeURIComponent(login) + '&router=' + encodeURIComponent(router) + '&concentrador=' + encodeURIComponent(concentrador || '');
        overlay.classList.add('is-open');
        document.body.classList.add('traffic-modal-open');
        return false;
    }

    function closeTrafficModal() {
        var overlay = document.getElementById('trafficMonitorModal');
        var frame = document.getElementById('trafficMonitorFrame');
        if (overlay) {
            overlay.classList.remove('is-open');
        }
        if (frame) {
            frame.src = 'about:blank';
        }
        document.body.classList.remove('traffic-modal-open');
    }

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeTrafficModal();
        }
    });
</script>
<style>
    body.traffic-modal-open {
        overflow: hidden;
    }

    .traffic-monitor-modal {
        position: fixed;
        inset: 0;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: rgba(15, 23, 42, 0.52);
        z-index: 3000;
    }

    .traffic-monitor-modal.is-open {
        display: flex;
    }

    .traffic-monitor-dialog {
        width: min(1040px, calc(100vw - 32px));
        max-height: calc(100vh - 32px);
        overflow: hidden;
        border-radius: 14px;
        background: #f3f7fb;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.24);
        border: 1px solid rgba(209, 219, 230, 0.9);
    }

    .traffic-monitor-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 16px 20px;
        background: #ffffff;
        border-bottom: 1px solid #e5edf5;
    }

    .traffic-monitor-title {
        margin: 0;
        font-size: 19px;
        font-weight: 700;
        color: #16324a;
    }

    .traffic-monitor-subtitle {
        margin: 4px 0 0;
        font-size: 12px;
        color: #5c738a;
    }

    .traffic-monitor-close {
        border: 0;
        border-radius: 0;
        background: transparent;
        color: #31465a;
        width: 28px;
        height: 28px;
        padding: 0;
        font-size: 22px;
        font-weight: 700;
        line-height: 1;
        cursor: pointer;
    }

    .traffic-monitor-close:hover {
        color: #0f172a;
    }

    .traffic-monitor-frame {
        display: block;
        width: 100%;
        height: min(760px, calc(100vh - 110px));
        border: 0;
        background: #f3f7fb;
    }

    .client-status-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 999px;
        background: #eaf7ef;
        color: #1f8f4e;
        box-shadow: inset 0 0 0 1px rgba(31, 143, 78, 0.16);
    }

    .client-status-badge.is-offline {
        background: #f1f4f8;
        color: #5b6572 !important;
        box-shadow: inset 0 0 0 1px rgba(91, 101, 114, 0.14);
    }

    .client-status-badge.is-locked {
        background: #fff0f0;
        color: #dc3545 !important;
        box-shadow: inset 0 0 0 1px rgba(220, 53, 69, 0.14);
    }

    .client-status-badge.is-locked-online {
        background: #eaf7ef;
        color: #1f8f4e !important;
        box-shadow: inset 0 0 0 1px rgba(31, 143, 78, 0.16);
    }

    .client-status-badge.is-locked-offline {
        background: #eef1f4;
        color: #5b6572 !important;
        box-shadow: inset 0 0 0 1px rgba(17, 24, 39, 0.18);
        position: relative;
    }

    .client-status-badge .status-lock-overlay,
    .client-status-badge .status-clock-overlay {
        position: absolute;
        line-height: 1;
    }

    .client-status-badge .status-lock-overlay {
        right: -5px;
        bottom: -4px;
        font-size: 11px;
        color: #111827;
    }

    .client-status-badge .status-clock-overlay {
        right: -5px;
        top: -4px;
        font-size: 10px;
    }

    .client-status-badge.is-observation-online {
        background: #eaf7ef;
        color: #1f8f4e !important;
        box-shadow: inset 0 0 0 1px rgba(31, 143, 78, 0.16);
        position: relative;
    }

    .client-status-badge.is-observation-online .status-lock-overlay,
    .client-status-badge.is-observation-online .status-clock-overlay {
        color: #1f8f4e;
    }

    .client-status-badge.is-observation-offline {
        background: #f1f4f8;
        color: #5b6572 !important;
        box-shadow: inset 0 0 0 1px rgba(91, 101, 114, 0.14);
        position: relative;
    }

    .client-status-badge.is-observation-offline .status-lock-overlay,
    .client-status-badge.is-observation-offline .status-clock-overlay {
        color: #5b6572;
    }

    .overdue-title-action {
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 1px;
        min-width: 28px;
        color: #d92d3f !important;
        font-size: 12px;
        font-weight: 800;
        line-height: 1;
        text-decoration: none;
    }

    .overdue-title-action i,
    .overdue-title-action svg,
    .overdue-title-action .svg-inline--fa {
        width: 22px !important;
        height: 22px !important;
        font-size: 22px !important;
    }

    .overdue-title-action:hover {
        color: #9f1239 !important;
        transform: translateY(-1px);
    }

    .billing-alert-stack {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 5px;
        margin-top: 6px;
    }

    .ending-booklet-alert,
    .no-booklet-alert,
    .invalid-booklet-alert {
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-width: 28px;
        font-weight: 800;
        line-height: 1;
    }

    .ending-booklet-alert {
        color: #e59f00;
    }

    .ending-booklet-alert i,
    .ending-booklet-alert svg,
    .ending-booklet-alert .svg-inline--fa,
    .no-booklet-alert i,
    .no-booklet-alert svg,
    .no-booklet-alert .svg-inline--fa,
    .invalid-booklet-alert i,
    .invalid-booklet-alert svg,
    .invalid-booklet-alert .svg-inline--fa {
        width: 22px !important;
        height: 22px !important;
        font-size: 22px !important;
        line-height: 22px !important;
        text-align: center;
    }

    .ending-booklet-alert .remaining-title-count {
        margin-top: 1px;
        font-size: 14px;
    }

    .no-booklet-alert {
        color: #ffc107;
    }

    .invalid-booklet-alert {
        color: #dc3545;
    }

    .last-update-audit-wrap {
        position: relative;
        display: inline-block;
    }

    .last-update-user-link {
        font-weight: 700;
        text-decoration: underline dotted;
        text-underline-offset: 2px;
    }

    .last-update-popover {
        position: absolute;
        left: 50%;
        bottom: calc(100% + 9px);
        z-index: 1080;
        width: max-content;
        max-width: min(420px, 80vw);
        padding: 10px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #fff;
        color: #1f2937;
        box-shadow: 0 10px 28px rgba(15, 23, 42, .18);
        white-space: pre-line;
        transform: translateX(-50%);
        text-align: left;
        font-weight: 400;
        line-height: 1.35;
    }

    .last-update-popover::after {
        content: '';
        position: absolute;
        top: 100%;
        left: 50%;
        border: 7px solid transparent;
        border-top-color: #fff;
        transform: translateX(-50%);
    }

    .last-update-popover { padding-right:46px; min-width:240px; }
    .last-update-popover .last-update-history-more { position:absolute;right:10px;top:10px;display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;padding:0;border:1px solid #bdd3f5;border-radius:50%;background:#edf4ff;color:#1c60b7;font:700 20px/1 Arial,sans-serif;cursor:pointer;box-shadow:0 2px 5px #1b4f8510; }
    .last-update-popover .last-update-history-more:hover { background:#1d6ce0;color:#fff;border-color:#1d6ce0; }
    .last-update-popover .last-update-history-more:focus-visible { outline:2px solid #1d6ce0;outline-offset:2px; }
    @media(max-width:600px){.connection-settings-dialog .connection-settings-body{overflow-wrap:anywhere;min-width:0}.connection-settings-dialog header h2{font-size:18px}}
    .last-update-popover[hidden] {
        display: none !important;
    }

    .client-status-badge.is-disabled {
        background: #f3f5f7;
        color: #8a94a1 !important;
        box-shadow: inset 0 0 0 1px rgba(138, 148, 161, 0.14);
    }

    .client-action-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: center;
        margin-top: 4px;
    }

    .client-action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 30px;
        height: 30px;
        border-radius: 8px;
        background: #f3f7fb;
        color: #43566a;
        text-decoration: none;
        box-shadow: inset 0 0 0 1px rgba(179, 194, 209, 0.75);
        transition: all .15s ease;
    }

    button.client-action-btn[data-client-lifecycle] {
        border: 0;
        padding: 0;
        cursor: pointer;
        font: inherit;
    }

    .client-action-btn:hover {
        background: #eaf1f8;
        color: #1b3f64;
    }

    .client-action-btn.is-warning {
        background: #fff6dd;
        color: #9d6b00;
        box-shadow: inset 0 0 0 1px rgba(226, 186, 74, 0.85);
    }

    .client-action-btn.is-danger {
        background: #fff0f0;
        color: #c43a3a;
        box-shadow: inset 0 0 0 1px rgba(233, 136, 136, 0.8);
    }

    .client-action-btn.is-success {
        background: #eaf7ef;
        color: #18794a;
        box-shadow: inset 0 0 0 1px rgba(117, 202, 150, 0.8);
    }

    .client-action-btn.has-counter {
        justify-content: flex-start;
        gap: 7px;
        min-width: 48px;
        padding: 0 8px;
    }

    .badge-parcelas-inline {
        min-width: 16px;
        font-size: 11px;
        font-weight: 700;
        line-height: 1;
    }

    .map-link-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 8px;
        padding: 4px 10px;
        border-radius: 999px;
        background: #eef4ff;
        color: #1d4ed8;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        box-shadow: inset 0 0 0 1px rgba(29, 78, 216, 0.16);
    }

    .map-link-btn:hover {
        background: #dbeafe;
        color: #1e40af;
        text-decoration: none;
    }

    .client-add-status {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        color: #42576b;
        text-decoration: none;
    }

    .client-add-status.is-online {
        color: #18794a;
    }

    .client-add-status.is-offline {
        color: #66707c;
    }

    .client-head,
    .client-row {
        --bs-gutter-x: 0;
        align-items: flex-start;
    }

    .client-head {
        margin: 4px 0 6px;
        padding: 10px 8px;
        border-radius: 14px;
        background: #29313a;
        color: #ffffff;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.10);
    }

    .client-head .client-check-col {
        text-align: left;
    }

    .client-head a,
    .client-head .link-light {
        color: #ffffff !important;
        text-decoration: none;
    }

    .client-row {
        padding: 10px 8px;
        border-bottom: 1px solid rgba(148, 163, 184, 0.16);
        border-radius: 14px;
        transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease;
    }

    .client-row:hover {
        transform: translateY(-1px);
        box-shadow: 0 14px 28px rgba(15, 23, 42, 0.08);
        background-color: rgba(255, 255, 255, 0.94) !important;
    }

    .client-check-col {
        width: 28px;
        padding-top: 4px;
    }

    .client-status-col {
        width: 42px;
        padding: 0 6px 0 4px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
    }

    .client-name-col {
        padding-right: 12px;
    }

    .client-address-col {
        padding: 0 12px;
    }

    .client-contact-col {
        padding: 0 12px 0 4px;
        text-align: center;
    }

    .client-data-col {
        padding-left: 12px;
    }

    .connection-diagnostic-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 7px;
        padding: 6px 10px;
        border: 1px solid #a9c7e8;
        border-radius: 7px;
        background: #edf6ff;
        color: #155c9f;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
    }
    .connection-diagnostic-btn:hover { background: #dceeff; color: #0e477d; }
    .connection-diagnostic-btn.is-manual-block { border-color:#efb0b0; background:#fff4f4; color:#a92323; }
    .connection-diagnostic-btn.is-manual-block:hover { border-color:#df7f7f; background:#fee2e2; color:#8f1d1d; }
    .connection-diagnostic-btn.is-manual-unlock { border-color:#8fd7ae; background:#effcf4; color:#157347; }
    .connection-diagnostic-btn.is-manual-unlock:hover { border-color:#5fc58a; background:#dcf8e7; color:#0d6038; }

    .connection-actions { display:flex; flex-wrap:wrap; gap:7px; margin-top:7px; }
    @media(min-width:601px){.client-data-col{container-type:inline-size;container-name:clientconnection}}
    @container clientconnection (max-width:400px){.connection-actions .is-manual-block .connection-action-label,.connection-actions .is-manual-unlock .connection-action-label{display:none}.connection-actions .is-manual-block,.connection-actions .is-manual-unlock{min-width:28px;width:28px;justify-content:center;flex:none}}
    @container clientconnection (max-width:380px){.connection-actions{gap:3px!important}.connection-actions .connection-diagnostic-btn{font-size:10px!important;padding:5px 4px!important}}
    .connection-actions .connection-diagnostic-btn { margin-top:0; }
    @media(min-width:601px){.client-data-col .connection-actions{gap:4px}.client-data-col .connection-actions .connection-diagnostic-btn{font-size:11px;padding:5px 6px;white-space:nowrap;gap:4px}.client-data-col .connection-actions .connection-diagnostic-btn i{font-size:11px}}
    .invoice-summary-line { display:flex; align-items:center; flex-wrap:wrap; gap:7px; }
    .cut-day-link { font-weight:700; color:#155c9f; text-decoration:underline dotted; text-underline-offset:2px; }

    .client-name-col p,
    .client-address-col p,
    .client-contact-col p,
    .client-data-col p {
        margin-bottom: 6px;
    }

    .client-name-col .op_cliente,
    .client-name-col .client-action-toolbar {
        margin-bottom: 4px;
    }

    .client-name-col .observacao a { color: #d4a017 !important; }

    .client-address-col,
    .client-contact-col,
    .client-data-col {
        font-size: 14px;
        line-height: 1.35;
    }

    .client-meta-stack {
        display: flex;
        flex-direction: column;
        gap: 4px;
        margin: 6px 0 8px;
        font-size: 13px;
        line-height: 1.3;
        color: #42576b;
    }

    .client-meta-stack p {
        margin: 0;
    }

    .client-contract-line {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        align-items: center;
        gap: 8px;
        margin-top: 8px;
    }

    .client-address-details {
        margin: 0 !important;
        line-height: 1.5;
    }

    .client-contact-stack {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 5px;
        margin: 0 !important;
        line-height: 1.3;
    }

    .client-contact-email {
        display: flex;
        flex-direction: column;
        gap: 1px;
        margin-bottom: 3px;
        overflow-wrap: anywhere;
    }

    .client-contact-phone {
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .contract-inline-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        min-height: 27px;
        padding: 5px 10px;
        border: 1px solid transparent;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        line-height: 1;
        text-decoration: none !important;
        white-space: nowrap;
        transition: transform .15s ease, box-shadow .15s ease;
    }

    a.contract-inline-badge:hover {
        transform: translateY(-1px);
        box-shadow: 0 5px 12px rgba(22, 101, 52, .16);
    }

    .contract-inline-badge.contract-active {
        color: #087443;
        background: #e5f8ee;
        border-color: #aee7c8;
    }

    .contract-inline-badge.contract-warning {
        color: #8a5a00;
        background: #fff5d8;
        border-color: #f5d889;
    }

    .contract-inline-badge.contract-expired {
        color: #b42318;
        background: #fdebec;
        border-color: #f4b9bd;
    }

    .contract-inline-badge.contract-missing {
        color: #586b7f;
        background: #edf2f7;
        border-color: #d9e2ec;
    }

    .client-address-col .map-link-btn {
        margin-top: 8px;
    }

    .client-address-actions {
        padding-top: 10px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 7px;
        width: 100%;
    }

    .client-address-actions .client-contract-line,
    .client-address-actions .map-link-btn {
        justify-content: center !important;
        margin-top: 0 !important;
    }

    .client-head .center {
        margin: 0;
        text-align: left !important;
    }

    .client-head .client-name-col .center {
        text-align: center !important;
    }

    .client-head .client-address-col .center,
    .client-head .client-contact-col .center,
    .client-head .client-data-col .center {
        padding-left: 8px;
    }

    @media (min-width: 992px) {
        .client-head,
        .client-row {
            display: grid;
            grid-template-columns: 28px 42px minmax(300px, 1.35fr) minmax(330px, 1.45fr) minmax(170px, .75fr) minmax(330px, 1.25fr);
            column-gap: 12px;
        }

        .client-row {
            position: relative;
            margin-bottom: 12px;
            padding: 16px 10px 10px;
            border: 1px solid rgba(148, 163, 184, .18);
            overflow: hidden;
            align-items: stretch;
        }

        .client-row::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: #29313a !important;
        }

        .client-head > *,
        .client-row > * {
            width: auto !important;
            max-width: none !important;
            min-width: 0;
        }

        .client-check-col { grid-column: 1; }
        .client-status-col { grid-column: 2; }
        .client-name-col { grid-column: 3; }
        .client-address-col { grid-column: 4; }
        .client-contact-col { grid-column: 5; }
        .client-data-col { grid-column: 6; }

        .client-head {
            align-items: center;
        }

        .client-head .client-name-col .center,
        .client-head .client-address-col .center,
        .client-head .client-contact-col .center,
        .client-head .client-data-col .center {
            text-align: center !important;
            padding-left: 0;
        }

        .client-row .client-name-col,
        .client-row .client-address-col,
        .client-row .client-contact-col,
        .client-row .client-data-col {
            height: 100%;
            padding: 10px 12px;
            border: 1px solid rgba(148, 163, 184, .18);
            border-radius: 10px;
            background: rgba(255, 255, 255, .58);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .65);
        }

        .client-row.bg-light .client-name-col,
        .client-row.bg-light .client-address-col,
        .client-row.bg-light .client-contact-col,
        .client-row.bg-light .client-data-col {
            background: #f8fafc;
        }

        .client-row.bg-body-secondary .client-name-col,
        .client-row.bg-body-secondary .client-address-col,
        .client-row.bg-body-secondary .client-contact-col,
        .client-row.bg-body-secondary .client-data-col {
            background: rgba(255, 255, 255, .52);
        }

        .client-address-col {
            text-align: center;
        }

        .client-contact-col {
            text-align: center;
        }

        .client-data-col {
            text-align: left;
        }

        .client-contact-col p,
        .client-contact-col a {
            text-align: center;
            justify-content: center;
        }
    }

    @media (max-width: 991.98px) {
        .client-head {
            display: flex;
            align-items: center;
            min-height: 48px;
            padding: 10px 14px;
        }

        .client-head::after {
            content: 'Clientes encontrados';
            flex: 1;
            text-align: center;
            font-weight: 700;
            letter-spacing: .02em;
        }

        .client-head .client-status-col,
        .client-head .client-name-col,
        .client-head .client-address-col,
        .client-head .client-contact-col,
        .client-head .client-data-col {
            display: none;
        }

        .client-row {
            display: grid;
            grid-template-columns: 28px 42px minmax(0, 1fr);
            column-gap: 8px;
            padding: 14px 12px;
        }

        .client-row > * {
            width: auto !important;
            max-width: none !important;
            min-width: 0;
        }

        .client-row .client-check-col {
            grid-column: 1;
            grid-row: 1;
        }

        .client-row .client-status-col {
            grid-column: 2;
            grid-row: 1;
            padding: 0;
        }

        .client-row .client-name-col {
            grid-column: 3;
            grid-row: 1;
            padding: 0 0 10px;
        }

        .client-row .client-address-col,
        .client-row .client-contact-col,
        .client-row .client-data-col {
            grid-column: 1 / -1;
            padding: 12px 4px 4px;
            border-top: 1px solid rgba(148, 163, 184, .20);
            text-align: left;
        }

        .client-row .client-address-col {
            margin-top: 2px;
        }

        .client-row .client-contact-col p,
        .client-row .client-contact-col a {
            justify-content: flex-start;
            text-align: left;
        }

        .client-row .client-contract-line {
            justify-content: flex-start;
        }

        .client-row .map-link-btn {
            margin-top: 6px;
        }
    }

    @media (max-width: 575.98px) {
        .client-results-count {
            display: block;
            margin: 12px 5px 8px;
            font-size: 14px;
            line-height: 1.35;
        }

        .client-head {
            min-height: 44px;
            margin-bottom: 8px;
            padding: 8px 12px;
        }

        .client-row {
            position: relative;
            grid-template-columns: 28px minmax(0, 1fr);
            margin-bottom: 14px;
            padding: 16px 10px 11px;
            border: 1px solid rgba(148, 163, 184, .18);
            border-top: 0;
            box-shadow: 0 8px 20px rgba(15, 23, 42, .05);
            overflow: hidden;
        }

        .client-row::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: #29313a !important;
        }

        .client-row .client-name-col {
            grid-column: 1 / -1;
            grid-row: 2;
            padding: 6px 4px 7px;
            text-align: left;
        }

        .client-row .client-check-col {
            grid-column: 1;
            grid-row: 1;
            align-self: center;
        }

        .client-row .client-status-col {
            grid-column: 2;
            grid-row: 1;
            width: auto !important;
            padding: 0 4px !important;
            flex-direction: row;
            flex-wrap: wrap;
            align-items: center;
            justify-content: flex-start;
            gap: 8px;
        }

        .client-row .client-status-col .billing-alert-stack {
            display: inline-flex;
            flex-direction: row;
            align-items: center;
            gap: 8px;
        }

        .client-row .client-address-col,
        .client-row .client-contact-col,
        .client-row .client-data-col {
            padding: 8px 4px 2px;
        }

        .client-row .client-name-col p,
        .client-row .client-address-col p,
        .client-row .client-contact-col p,
        .client-row .client-data-col p {
            margin-bottom: 4px;
        }

        .client-row .client-meta-stack {
            gap: 2px;
            margin: 4px 0 6px;
        }

        .client-row .client-action-toolbar {
            gap: 5px;
        }

        .client-row .map-link-btn {
            margin-top: 4px;
        }

        .client-name-col,
        .client-address-col,
        .client-contact-col,
        .client-data-col {
            font-size: 13px;
        }

        .client-contact-email > b {
            display: none;
        }
    }

@media(max-width:600px){.client-row{padding:9px!important;row-gap:3px!important;margin-bottom:9px!important}.client-row .client-name-col,.client-row .client-address-col,.client-row .client-contact-col,.client-row .client-data-col{padding:5px 3px!important;font-size:12px!important;line-height:1.35}.client-row .client-name-col p,.client-row .client-address-col p,.client-row .client-contact-col p,.client-row .client-data-col p{margin-top:2px!important;margin-bottom:2px!important}.client-row .client-meta-stack{gap:1px!important;margin:3px 0!important}.client-row .client-action-toolbar{gap:4px!important;margin-block:5px!important}.client-row .client-address-col,.client-row .client-contact-col{text-align:left!important}.client-row .client-support-actions{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr));gap:5px!important;margin-top:6px!important}.client-row .client-support-actions .connection-diagnostic-btn{min-width:0;white-space:normal;font-size:10px;padding:6px 5px;line-height:1.3;text-align:center;justify-content:center}.client-row .map-link-btn{margin-top:3px!important;margin-bottom:2px!important;padding:5px 8px!important}.client-row .client-contact-phone{margin-block:2px!important}.client-row .client-status-col{gap:4px!important}.client-row .client-check-col{padding-block:0!important}.client-row .client-address-col .mt-3,.client-row .client-contact-col .mt-3{margin-top:5px!important}}

@media(max-width:600px){.client-row .client-address-actions{display:flex!important;flex-direction:row!important;flex-wrap:wrap!important;align-items:center!important;justify-content:flex-start!important;gap:5px!important;margin-top:5px!important}.client-row .client-address-actions>.client-contract-line{flex:0 0 100%;width:100%;text-align:left;justify-content:flex-start;margin:0 0 2px!important}.client-row .client-address-actions>.map-link-btn{display:inline-flex!important;width:auto!important;flex:0 1 auto!important;min-height:26px;padding:4px 7px!important;font-size:10px!important;line-height:1.2;margin:0!important;gap:4px}.client-row .client-contact-stack{align-items:flex-start!important;justify-content:flex-start!important;text-align:left!important;gap:3px!important;padding:0!important;margin:0!important}.client-row .client-contact-email{display:flex;justify-content:flex-start!important;text-align:left!important;gap:4px;max-width:100%;overflow-wrap:anywhere}.client-row .client-contact-phone{justify-content:flex-start!important;text-align:left!important;padding:0!important}.client-row .client-contact-col{border-top:0!important;padding-top:3px!important}}

@media(max-width:600px){.client-mobile-reordered .client-contact-col{display:none!important}.client-mobile-reordered .client-name-col .client-contact-stack{margin:4px 0!important}.client-mobile-reordered .client-data-col{grid-row:auto!important}.client-mobile-contract-footer{grid-column:1/-1;display:flex;flex-wrap:wrap;align-items:center;gap:6px;border-top:1px solid #dbe4ee;padding:7px 3px 2px}.client-mobile-contract-footer .client-contract-line{margin:0!important;text-align:left;flex:1 1 auto}.client-mobile-contract-footer .map-link-btn{width:auto!important;margin:0!important;font-size:10px!important;padding:5px 7px!important}.client-mobile-reordered .connection-diagnostic-actions{display:flex!important;flex-wrap:wrap!important;gap:5px!important}.client-mobile-reordered .connection-diagnostic-actions>*{flex:0 1 auto;font-size:10px!important;padding:6px 8px!important}.client-mobile-reordered .client-data-col .client-support-actions{margin-top:6px!important}}

.client-mobile-field-label{display:none}@media(max-width:600px){.client-row .client-mobile-field-label{display:inline}.client-row .client-contact-email>b{display:inline!important}.client-row .client-contact-phone:before{content:'Contato: ';font-weight:700;margin-right:3px}.client-row .client-address-details>.no_print{display:block!important}.client-row .client-contact-email{flex-wrap:wrap;gap:3px}}

@media(max-width:600px){.client-row .client-address-details>br{display:none}.client-row .client-address-details>span{display:block;margin:0!important;padding:0!important;line-height:1.35}.client-row .client-name-col .client-contact-stack{gap:1px!important;margin:1px 0!important;line-height:1.35}.client-row .client-contact-email{flex-direction:row!important;align-items:baseline!important;margin:0!important;gap:3px!important}.client-row .client-contact-phone{margin:0!important;line-height:1.35}.client-row .client-name-col p,.client-row .client-data-col .dados_cliente{margin-top:1px!important;margin-bottom:1px!important;line-height:1.35}.client-row .client-mac-line{display:flex;align-items:center;justify-content:space-between;gap:5px;min-height:22px!important;padding:0!important;margin:1px 0!important}.client-row .client-mac-line .binding-info-button{width:22px!important;height:22px!important;min-height:22px!important;padding:0!important;font-size:11px!important}.client-row .client-data-col p:empty{display:none}}

@media(max-width:600px){.client-row .connection-actions{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr));gap:5px!important;margin-top:5px!important}.client-row .connection-actions>.connection-diagnostic-btn{display:flex!important;align-items:center;justify-content:center;gap:3px;min-width:0;min-height:30px;width:100%;margin:0!important;padding:5px 4px!important;white-space:normal;font-size:10px!important;line-height:1.15;text-align:center}.client-row .client-action-toolbar .client-mobile-additional{display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;min-width:30px;border:1px solid #cbd8e8;border-radius:7px;background:#f4f8fd;color:#36506c;margin:0!important;padding:0!important}.client-row .client-mobile-additional i{font-size:13px!important}.client-row .client-mobile-additional b:empty{display:none}.client-row .client-name-col>p:empty{display:none}}

@media(max-width:600px){.client-row .client-action-toolbar{display:flex!important;flex-wrap:nowrap!important;gap:3px!important;width:100%;min-width:0}.client-row .client-action-toolbar>.client-action-btn,.client-row .client-action-toolbar>.client-mobile-additional{width:27px!important;min-width:0!important;max-width:none;height:28px!important;flex:1 1 25px!important;padding:0 2px!important;margin:0!important}.client-row .client-action-toolbar>.client-action-btn.has-counter{flex:1.5 1 36px!important}.client-row .client-action-toolbar i{font-size:11px!important}.client-row .client-action-toolbar .client-mobile-additional i{font-size:12px!important}}

@media(max-width:600px){.client-row .client-action-toolbar>.client-action-btn.has-counter{flex:0 0 47px!important;width:47px!important;font-size:11px!important;gap:4px!important}.client-row .client-action-toolbar>.client-action-btn.has-counter i{font-size:13px!important}.client-row .client-action-toolbar>.client-mobile-additional{flex:0 0 25px!important;width:25px!important}.client-row .client-action-toolbar>.client-mobile-additional i{font-size:11px!important;width:14px;line-height:1;text-align:center}}

@media(max-width:600px){body .client-row .client-action-toolbar>.client-action-btn.has-counter{flex-basis:49px!important;width:49px!important;font-size:12px!important}body .client-row .client-action-toolbar>.client-action-btn.has-counter i{font-size:14px!important}body .client-row .client-action-toolbar>.client-mobile-additional{flex-basis:24px!important;width:24px!important}body .client-row .client-action-toolbar>.client-mobile-additional i.fa-user-plus{font-size:10px!important}body .client-row .client-address-details .client-mobile-map-pin{display:inline-flex!important;align-items:center;justify-content:center;font-size:0!important;width:27px!important;height:25px!important;min-height:25px!important;padding:0!important;margin:0 0 0 8px!important;vertical-align:middle;gap:0!important}body .client-row .client-mobile-map-pin i{font-size:13px!important}body .client-row .client-address-actions:has(>.client-contract-line:empty){margin:0!important}body .client-mobile-reordered .client-address-actions{margin-top:0!important;min-height:0!important}}

@media(max-width:600px){body .client-row .client-action-toolbar [data-invoices-uuid]{width:48px!important;flex:0 0 48px!important;font-size:12px!important;gap:4px!important}body .client-row .client-action-toolbar [data-invoices-uuid] svg,body .client-row .client-action-toolbar [data-invoices-uuid] i{width:14px!important;height:15px!important;font-size:14px!important}body .client-row .client-action-toolbar .client-mobile-additional svg,body .client-row .client-action-toolbar .client-mobile-additional i{width:12px!important;height:12px!important;font-size:12px!important}body .client-row .client-mobile-map-pin svg,body .client-row .client-mobile-map-pin i{display:inline-block!important;width:13px!important;height:14px!important;font-size:13px!important;color:#1768df}}

@media(max-width:600px){body .client-row .client-action-toolbar>.client-action-btn,body .client-row .client-action-toolbar>.client-mobile-additional{flex:1 1 0!important;width:0!important;min-width:0!important;height:28px!important;box-sizing:border-box}body .client-row .client-action-toolbar>[data-invoices-uuid],body .client-row .client-action-toolbar>.client-action-btn.has-counter{flex:0 0 40px!important;width:40px!important;gap:3px!important;font-size:11px!important}body .client-row .client-action-toolbar>.client-mobile-additional{padding:0 2px!important}body .client-row .client-action-toolbar>[data-invoices-uuid] svg,body .client-row .client-action-toolbar>[data-invoices-uuid] i{width:12px!important;height:13px!important;font-size:12px!important}}

@media(max-width:600px){body .client-row .client-address-details>span:has(.client-mobile-map-pin){display:flex!important;align-items:center;gap:3px;width:100%}body .client-row .client-address-details .client-mobile-map-pin{margin-left:auto!important;flex:0 0 27px}}

@media(max-width:600px){body .client-mobile-reordered .client-address-actions{display:none!important}body .client-mobile-reordered .client-address-col{padding-bottom:2px!important}body .client-mobile-reordered .client-address-details{margin-bottom:0!important}body .client-mobile-reordered .client-data-col{padding-top:5px!important}body .client-mobile-reordered .client-address-details>span:has(.client-mobile-map-pin){min-height:25px;line-height:25px}}

@media(max-width:600px){body .client-mobile-contract-footer{display:grid;grid-template-columns:minmax(0,1.8fr) minmax(0,1fr);gap:5px;padding-top:7px;align-items:stretch}body .client-mobile-contract-footer .client-contract-line{display:flex;min-width:0;width:100%;margin:0!important}body .client-mobile-contract-footer .contract-inline-badge,body .client-mobile-contract-footer>.map-link-btn{display:flex!important;align-items:center;justify-content:center;box-sizing:border-box;width:100%!important;min-width:0;height:30px!important;min-height:30px!important;padding:5px 6px!important;margin:0!important;border-radius:7px!important;font:650 10px/1.2 system-ui,sans-serif!important;white-space:normal;gap:4px}body .client-mobile-contract-footer .contract-inline-badge svg,body .client-mobile-contract-footer .contract-inline-badge i,body .client-mobile-contract-footer>.map-link-btn svg,body .client-mobile-contract-footer>.map-link-btn i{width:11px!important;height:11px!important;font-size:11px!important;flex-shrink:0}}

@media(max-width:600px){body .client-row .client-address-details>span:has(.client-mobile-map-pin){align-items:baseline!important;min-height:20px!important;line-height:1.35!important;position:relative;padding-right:33px!important}body .client-row .client-address-details .client-mobile-map-pin{position:absolute;right:0;top:50%;transform:translateY(-50%);height:22px!important;min-height:22px!important;width:25px!important;margin:0!important}}

@media(max-width:600px){body .client-row .client-address-details>.client-cep-row{display:grid!important;grid-template-columns:minmax(0,1fr) 25px;align-items:center!important;gap:5px;min-height:24px!important;height:24px!important;line-height:24px!important;padding:0!important}body .client-row .client-cep-text{display:block;line-height:24px!important;margin:0;padding:0}body .client-row .client-address-details .client-mobile-map-pin{position:static!important;transform:none!important;align-self:center;justify-self:end;width:25px!important;height:24px!important;min-height:24px!important;padding:0!important;margin:0!important;line-height:1!important}}

@media(max-width:600px){body .client-row .client-address-details>.client-cep-row{display:flex!important;justify-content:space-between!important;align-items:center!important;width:100%!important;height:auto!important;min-height:24px!important;padding:0!important}body .client-row .client-cep-row>.client-cep-text{flex:1 1 auto;min-width:0}body .client-row .client-address-details .client-cep-row>.client-mobile-map-pin{display:flex!important;position:static!important;transform:none!important;margin:0 0 0 auto!important;flex:0 0 25px!important;width:25px!important;height:24px!important}}
</style>
<script>
function mkaShowLastUpdateDetails(link) {
    var wrap = link.closest('.last-update-audit-wrap');
    var popover = wrap ? wrap.querySelector('.last-update-popover') : null;
    if (!popover) return false;
    if (window.matchMedia('(max-width:600px)').matches) { var historyButton=popover.querySelector('[data-client-update-history]');if(historyButton){popover.hidden=true;historyButton.click();return false;} }
    document.querySelectorAll('.last-update-popover:not([hidden])').forEach(function (item) {
        if (item !== popover) item.hidden = true;
    });
    popover.hidden = !popover.hidden;
    return false;
}

document.addEventListener('click', function (event) {
    if (!event.target.closest('.last-update-audit-wrap')) {
        document.querySelectorAll('.last-update-popover:not([hidden])').forEach(function (item) {
            item.hidden = true;
        });
    }
});
</script>
<?php

//Contagem dos clientes adicionais na pesquisa

$caracters_remove = array("-", "(", ")");

$count_adicional = 0;
$logins_resultado = array();
while ($get_login = mysqli_fetch_assoc($result)) {
    $login_atual = trim((string) $get_login['login']);
    if ($login_atual !== '') {
        $logins_resultado[$login_atual] = true;
    }
}

// Conta os adicionais de todos os resultados em uma unica consulta. A versao
// anterior executava uma consulta por cliente (mais de 900 no card Online).
if (!empty($logins_resultado)) {
    $logins_sql = array();
    foreach (array_keys($logins_resultado) as $login_resultado) {
        $logins_sql[] = "'" . mysqli_real_escape_string($link, $login_resultado) . "'";
    }
    $query_count_adicional = mysqli_query(
        $link,
        "SELECT COUNT(*) AS total FROM sis_adicional WHERE login IN (" . implode(',', $logins_sql) . ")"
    );
    if ($query_count_adicional && ($row_count_adicional = mysqli_fetch_assoc($query_count_adicional))) {
        $count_adicional = (int) $row_count_adicional['total'];
    }
}

$tot_resultados = mysqli_num_rows($result);

// Paginação
$limite = mysqli_num_rows($result_limit);
$tot_paginas = $tot_resultados / $registros_por_pagina;

// agora vamos criar os botões "Anterior e próximo"
$anterior = $pc - 1;
$proximo = $pc + 1;

$busca2 = "";
if (isset($_GET['busca'])) {
    $busca2 = $_GET['busca'];
}
$busca2 = str_replace("+", "%2B", $busca2);

//$url_REF = "?busca=$busca2&organizar=name&num_registros=$registros_por_pagina&pagina=$pc";

// The disabled card counts customer records, not their additional logins.
$tot_clientes = !empty($disabledScope) ? $tot_resultados : $tot_resultados + $count_adicional;
if ($acesso_permitido) echo '<b class="client-results-count">Resultados Encontrados = ' . (int)$tot_clientes . '</b>';
?>

<div class='row text-light text-center client-head'>
    <div class='col-auto no_print client-check-col'>
        <input type='checkbox' name='selectall' id='selectall' />
    </div>
    <div class='col-auto client-status-col'> </div>
    <div class='col-12 col-md-3 client-name-col'>
        <p class='center'>Nome Completo</p>
    </div>

    <div class='col-12 col-md-4 client-address-col'>
        <p class='center'>Endereço</p>
    </div>
    <div class='col-12 col-md-2 client-contact-col'>
        <p class='center'>Contato</p>
    </div>
    <div class='col-12 col-md-3 client-data-col'>
        <p class='center'><?= !empty($isMultiBusiness) ? 'Cadastro e financeiro' : 'Dados da Conexão'; ?></p>
    </div>
</div>

<?php
if (!empty($isMultiBusiness)) {
    $username_on = $ip_conn = $nas_ip = $nas_nome = array();
} elseif (true) {
    // INFO DE CLIENTES ONLINE COM MKAUTH
    $ipv6_delegated = array();
    $radius_ipv6_fields = array();
    foreach (array('delegatedipv6prefix', 'delegatedipv6address', 'delegatedipv6addressmk', 'ipv6_script') as $ipv6_field) {
        $ipv6_column_query = @mysqli_query($link, "SHOW COLUMNS FROM radacct LIKE '" . $ipv6_field . "'");
        if ($ipv6_column_query && mysqli_num_rows($ipv6_column_query) > 0) $radius_ipv6_fields[] = $ipv6_field;
    }
    $radius_ipv6_select = empty($radius_ipv6_fields) ? '' : ', ' . implode(', ', $radius_ipv6_fields);
    require_once __DIR__.'/../shared/online_rule.php';
    $username_on = array();
    $allowedOnlineSql = mka_online_sql($grupos);
    $query_cliente_on = mysqli_query($link, "SELECT username, nasipaddress, framedipaddress{$radius_ipv6_select} FROM radacct WHERE acctstoptime IS NULL AND COALESCE(acctupdatetime,acctstarttime)>=DATE_SUB(NOW(),INTERVAL 15 MINUTE) AND LOWER(TRIM(username)) IN ($allowedOnlineSql) ORDER BY radacctid ASC");

    while ($row2 = mysqli_fetch_assoc($query_cliente_on)) {
        $username_on[trim(strtolower($row2['username']))] = trim(strtolower($row2['username']));

        $nas_ip[trim(strtolower($row2['username']))] = $row2['nasipaddress'];
        $ip_conn[trim(strtolower($row2['username']))] = $row2['framedipaddress'];
        $ipv6_key = trim(strtolower($row2['username']));
        unset($ipv6_delegated[$ipv6_key]); // Do not inherit a PD from an older session.
        foreach ($radius_ipv6_fields as $ipv6_field) {
            if (isset($row2[$ipv6_field]) && !empty($row2[$ipv6_field])) { $ipv6_delegated[$ipv6_key] = $row2[$ipv6_field]; break; }
        }
    }

    $query_nas_map = mysqli_query($link, "SELECT nasname, shortname FROM nas");
    if ($query_nas_map) {
        while ($nas_map = mysqli_fetch_assoc($query_nas_map)) {
            $nas_label = !empty($nas_map['shortname']) ? $nas_map['shortname'] : $nas_map['nasname'];
            if (!empty($nas_map['nasname'])) {
                $nas_nome[$nas_map['nasname']] = $nas_label;
            }
        }
    }
} else {
    // INFO DE CLIENTES ONLINE COM MIKROTIK VIA API

    require('api/routeros_api.class.php');

    $query_nas = mysqli_query($link, "SELECT * FROM nas");

    while ($nas = mysqli_fetch_assoc($query_nas)) {
        $ramal_ip[] = $nas['nasname'];

        $ramal_ip2 = $nas['nasname'];
        $login_router[$ramal_ip2] = $nas['userapi'] == '' ? 'mkauth' : $nas['userapi'];
        $pass_router[$ramal_ip2]  = $nas['senha'];
        $nas_nome[$ramal_ip2] = !empty($nas['shortname']) ? $nas['shortname'] : $nas['nasname'];
        if (!empty($nas['nasipaddress'])) {
            $nas_nome[$nas['nasipaddress']] = $nas_nome[$ramal_ip2];
        }
    }

    $API = new RouterosAPI();

    $API->debug = false;

    foreach ($ramal_ip as $key => $ip) {
        if ($API->connect($ip, $login_router[$ip], $pass_router[$ip])) {
            $busca_cliente = $API->comm('/ppp/active/print', false);

            /*echo "<pre>";
                print_r($busca_cliente);
                echo "</pre>";*/
            foreach ($busca_cliente as $key => $value) {
                //$ip_conn[$value['name']] = $value['address'];

                $username_on[trim(strtolower($value['name']))] = $value['name'];

                $nas_ip[trim(strtolower($value['name']))] = $ip;
                $ip_conn[trim(strtolower($value['name']))] = $value['address'];
            }

            $API->disconnect();
        }
    }
}

// debug($username_on);

// Titulos Vencidos
// $now = date('Y-m-d');

$billing_accounts = array();
$billing_name_column = @mysqli_query($link, "SHOW COLUMNS FROM sis_boleto LIKE 'nome'");
if ($billing_name_column && mysqli_num_rows($billing_name_column) > 0) {
    $billing_accounts_query = @mysqli_query($link, "SELECT id, nome FROM sis_boleto");
    if ($billing_accounts_query) while ($billing_account_row = mysqli_fetch_assoc($billing_accounts_query)) {
        $billing_accounts[(string) $billing_account_row['id']] = trim((string) $billing_account_row['nome']);
    }
}

$tit = array();
$qTitulos = mysqli_query($link, "SELECT l.login FROM sis_lanc l LEFT JOIN sis_cliente c ON l.login = c.login WHERE l.status NOT LIKE 'pago' AND l.deltitulo = 0 AND l.datavenc <= '$now' AND c.cli_ativado = 's'");
while ($row = mysqli_fetch_assoc($qTitulos)) {
    $titulo_login = strtolower(trim($row['login']));
    if ($titulo_login !== '') {
        $tit[$titulo_login] = isset($tit[$titulo_login]) ? $tit[$titulo_login] + 1 : 1;
    }
}

// arsort($tit);
// debug($tit);

?>

<?php if (empty($isMultiBusiness)) { ?>
<div id="trafficMonitorModal" class="traffic-monitor-modal" onclick="if(event.target === this){ closeTrafficModal(); }">
    <div class="traffic-monitor-dialog">
        <div class="traffic-monitor-header">
            <div>
                <p id="trafficMonitorClient" class="traffic-monitor-title">Monitor de tráfego</p>
                <p id="trafficMonitorPppoe" class="traffic-monitor-subtitle">PPPoE monitorado</p>
            </div>
            <button type="button" class="traffic-monitor-close" onclick="closeTrafficModal()" aria-label="Fechar monitor">X</button>
        </div>
        <iframe id="trafficMonitorFrame" class="traffic-monitor-frame" src="about:blank" loading="lazy"></iframe>
    </div>
</div>

<?php } ?>
<form method='POST' action='' target='_blank'>

    <?php

    require_once __DIR__.'/../shared/invoice_financial_notes.php';
    $noteClientUuids=array();while($noteClient=mysqli_fetch_assoc($result_limit))$noteClientUuids[]=$noteClient['uuid_cliente'];
    if(mysqli_num_rows($result_limit)>0)mysqli_data_seek($result_limit,0);
    $financialNoteCounts=mka_invoice_note_counts($link,$noteClientUuids);
    $cont = 1;

    while ($row = mysqli_fetch_assoc($result_limit)) {
        $nome_cliente = $row['nome'];
        $nome_cliente_res = $row['nome_res'];
        $cpf_cnpj_cliente = $row['cpf_cnpj'];
        $login_cliente = $row['login'];
        $client_mac=trim((string)($row['mac']??''));
        $client_saved_ip=trim((string)($row['ip']??''));
        $client_saved_ipv6=trim((string)($row['pool6']??''));
        $client_bind_mac=(string)($row['automac']??'');
        $client_fix_ip=(string)($row['autoip']??'');
        $senha_cliente = $row['senha'];
        $end_cliente = $row['endereco'];
        $numero_casa = $row['numero'];
        $bairro_cliente = $row['bairro'];
        $complemento_cliente = isset($row['complemento']) == '' ? '' : $row['complemento'] . "<br>";
        $cidade_cliente = $row['cidade'];
        $cep_cliente = isset($row['cep']) ? trim((string) $row['cep']) : '';
        $conta_id_cliente = isset($row['conta']) ? trim((string) $row['conta']) : '';
        $conta_cliente = isset($billing_accounts[$conta_id_cliente]) ? $billing_accounts[$conta_id_cliente] : $conta_id_cliente;
        $dias_corte_cliente = isset($row['dias_corte']) ? (int) $row['dias_corte'] : 0;

        $uf_cliente = $row['estado'];
        $plano_cliente = $row['plano'];
        $venc_cliente = $row['venc'];

        $fones_cliente = $row['fone'];
        $fones_cliente = str_replace($caracters_remove, '', $fones_cliente);

        $fones_cliente2 = $row['celular'];
        $fones_cliente2 = str_replace($caracters_remove, '', $fones_cliente2);

        $fones_cliente3 = $row['celular2'];
        $fones_cliente3 = str_replace($caracters_remove, '', $fones_cliente3);


        $titulos_vencidos = $row['tit_vencidos'];
        $titulo_login_key = strtolower(trim($login_cliente));
        $quantidade_titulos_vencidos = isset($tit[$titulo_login_key]) ? (int) $tit[$titulo_login_key] : 0;
        $tem_titulo_vencido = $quantidade_titulos_vencidos > 0;
        $bloqueado = $row['bloqueado'];
        $tipo_bloqueio = isset($row['tipobloq']) ? strtolower(trim((string) $row['tipobloq'])) : '';
        $data_bloq = $row['data_bloq'];
        $observacao = $row['observacao'];
        $obs_data = $row['rem_obs'];
        $cli_ativado = $row['cli_ativado'];
        $data_desativado = $row['data_desativacao'];
        $comodato = $row['comodato'];
        $equipamento = $row['equipamento'];
        $data_cad = $row['data_ins'];

        $dataCon = $row['cadastro'];

        $diaCad = substr($dataCon, 0, 2);
        $mesCad = substr($dataCon, 3, 2);
        $anoCad = substr($dataCon, 6, 4);

        $cli_ativado = $row['cli_ativado'];

        


        $last_update = $row['last_update'];
        $uuid_cliente = $row['uuid_cliente'];
        $switch_cliente = $row['switch'];
        $loc_cliente = $row['coordenadas'];
        $cli_email = $row['email'];
        $cli_parc_abertas = $row['parc_abertas'];
        $cli_tit_abertos = $row['tit_abertos'];
        $parcelas_validas = ($cli_parc_abertas >= 0 && $cli_parc_abertas <= 24)
            && ($cli_tit_abertos >= 0 && $cli_tit_abertos <= 24);
        $num_parcelas = $parcelas_validas ? (int) max($cli_parc_abertas, $cli_tit_abertos) : 0;
        $carne_terminando = $parcelas_validas && $num_parcelas >= 1 && $num_parcelas <= 3;
        $sem_carne = $parcelas_validas && $num_parcelas === 0;

        $contract_row = mka_contract_get_latest($link, $uuid_cliente, $login_cliente);
        if (!$contract_row) {
            // Usa a mesma origem da tela de Contratos: PDFs assinados pelo MK-AUTH.
            $contract_row = mka_contract_get_native_signed($uuid_cliente);
        }
        $contract_status = mka_contract_build_status($contract_row);
        $contract_inline = mka_contract_render_inline($contract_status, $uuid_cliente);

        $caixa_herm = $row['caixa_herm'];
        $porta_splitter = $row['porta_splitter'];

        $cpf_cnpj_fmt = trim((string) $cpf_cnpj_cliente) !== '' ? $cpf_cnpj_cliente : '-';
        $email_fmt = trim((string) $cli_email) !== '' ? $cli_email : '-';
        $data_cad_fmt = (!empty($data_cad) && strtotime($data_cad)) ? date('d/m/Y - H:i:s', strtotime($data_cad)) : '-';
        $last_update_fmt = (!empty($last_update) && strtotime($last_update)) ? date('d/m/Y - H:i:s', strtotime($last_update)) : '-';
        $last_update_user = '';
        foreach (array('last_update_user', 'usuario_alteracao', 'ultima_alteracao_usuario', 'alterado_por', 'user_update', 'last_user', 'usuario') as $update_user_field) {
            if (!empty($row[$update_user_field])) {
                $last_update_user = trim((string) $row[$update_user_field]);
                break;
            }
        }
        $last_update_details = isset($row['last_update_details']) ? trim((string) $row['last_update_details']) : '';
        $last_update_display = $last_update_fmt;
        $venc_cliente_fmt = trim((string) $venc_cliente) !== '' ? $venc_cliente : '-';

        $color = $bloqueado == "sim" ? "bloqueado" : ($observacao == "sim" ? "observacao" : "");

        // Score Integration kKKKKkkkkKKKKK
        $cliente_tempo = 0;
        $score = $score_base;
        // echo $score.", ";

        $scoreCurrentYear = (int) date('Y');
        $scoreRegistrationYear = preg_match('/^[0-9]{4}$/D', (string) $anoCad) ? (int) $anoCad : 0;
        $cliente_tempo = $scoreRegistrationYear >= 1900 && $scoreRegistrationYear <= $scoreCurrentYear
            ? ($scoreCurrentYear - $scoreRegistrationYear) * (is_numeric($ano_fidelizacao) ? (float) $ano_fidelizacao : 0) : 0;

        /*if ($cliente_tempo > $ano_fidelizacao * 5) {
        $cliente_tempo = $ano_fidelizacao * 5;
    }*/

        $cliente_tempo = $cliente_tempo > $ano_fidelizacao * 5 ? $cliente_tempo = $ano_fidelizacao * 5 : $cliente_tempo;

        $score += $cliente_tempo;

        $query_titulos = mysqli_query($link, "SELECT datapag, datavenc FROM sis_lanc WHERE login LIKE '$login_cliente' AND deltitulo = '0' AND datapag IS NOT NULL ORDER BY id DESC LIMIT 12");

        $scorePay = 0;
        $scoreHistoryLate = 0;
        $scoreHistoryOnTime = 0;
        $scoreHistoryEarly = 0;

        while ($row2 = mysqli_fetch_assoc($query_titulos)) {

            $data_pagamento = $row2['datapag'];

            // Data de vencimento com +1 dia para evitar problemas com pagamentos via API
            $data_vencimento = date('Y/m/d', strtotime("+1 day", strtotime($row2['datavenc'])));
            $data_vencimento = strtotime($data_vencimento);

            $data_pagamento = date('Y/m/d', strtotime($row2['datapag']));
            $data_pagamento = strtotime($data_pagamento);

            if ($data_vencimento < $data_pagamento) {
                $scorePay += $tit_apos_venc;
                $scoreHistoryLate++;
            } else if ($data_vencimento > $data_pagamento) {
                $scorePay += $tit_antes_venc;
                $scoreHistoryEarly++;
            } else {
                $scorePay += $tit_dia_venc;
                $scoreHistoryOnTime++;
            }
        }

        // echo $scorePay;

        switch ($titulos_vencidos) {
            case 0:
                $score += $scorePay + $tit_venc_0;
                break;
            case 1:
                $score += $scorePay + $tit_venc_1;
                break;
            case 2:
                $score += $scorePay + $tit_venc_2;
                break;
            case 3:
                $score += $scorePay + $tit_venc_3;
                break;
            case 4:
                $score += $scorePay + $tit_venc_4;
                break;
            case 5:
                $score += $scorePay + $tit_venc_5;
                break;
            case 6:
                $score += $scorePay + $tit_venc_6;
                break;
            default:
                $score += $scorePay + $tit_venc_7;
                break;
        }

        // echo $score;

        if ($score < ($max_score / 3)) {
            $scoreClass = 'is-critical'; $scoreTitle = 'Score crítico';
        } else if ($score >= ($max_score / 3) && $score < ($max_score / 2.5)) {
            $scoreClass = 'is-low'; $scoreTitle = 'Score baixo';
        } else if ($score >= ($max_score / 2.5) && $score < ($max_score / 2)) {
            $scoreClass = 'is-attention'; $scoreTitle = 'Score em atenção';
        } else if ($score >= ($max_score / 2) && $score < ($max_score / 1.4)) {
            $scoreClass = 'is-regular'; $scoreTitle = 'Score regular';
        } else if ($score >= ($max_score / 1.4) && $score < ($max_score / 1.05)) {
            $scoreClass = 'is-good'; $scoreTitle = 'Score bom';
        } else {
            $scoreClass = 'is-excellent'; $scoreTitle = 'Score excelente';
        }
        $scoreTrophy = $scoreClass === 'is-excellent' ? " <i class='bi bi-award-fill client-score-trophy' aria-hidden='true'></i>" : '';
        $scoreClientName = htmlspecialchars((string) $nome_cliente, ENT_QUOTES, 'UTF-8');
        $showScore = "<button type='button' class='client-score {$scoreClass}' title='{$scoreTitle} — clique para ver o histórico' data-client-name='{$scoreClientName}' data-score='{$score}' data-late='{$scoreHistoryLate}' data-ontime='{$scoreHistoryOnTime}' data-early='{$scoreHistoryEarly}'><span>Score</span><strong>{$score}</strong>{$scoreTrophy}</button>";


        // The end implementation for Score

        $bgColor = $cont % 2 == 0 ? "bg-body-secondary" : "bg-light";
        if (!empty($isMultiBusiness)) {
            include __DIR__ . '/multi_client_row.php';
            $cont++;
            continue;
        }
        //echo $bgColor;

    ?>

        <div class='row client-row small <?= $bgColor; ?>' data-live-client="<?= htmlspecialchars($login_cliente,ENT_QUOTES,'UTF-8'); ?>" data-live-port="<?= (int)$porta_acesso; ?>" data-live-ports="<?= htmlspecialchars(json_encode(array((int)$porta_acesso,(int)$porta_acesso2,(int)$porta_acesso3)),ENT_QUOTES,'UTF-8'); ?>">

            <div class='col-auto client-check-col'>
                <input type="checkbox" name="login[]" class="login_select" value="<?= htmlspecialchars($login_cliente,ENT_QUOTES,'UTF-8'); ?>" data-client-uuid="<?= htmlspecialchars($uuid_cliente,ENT_QUOTES,'UTF-8'); ?>" data-client-name="<?= htmlspecialchars($nome_cliente,ENT_QUOTES,'UTF-8'); ?>" data-client-blocked="<?= strtolower(trim((string)$bloqueado)) === 'sim' ? 'sim' : 'nao'; ?>">
            </div>

            <?php

            $query_cli_chamados = mysqli_query($link, "SELECT status FROM sis_suporte WHERE login LIKE '$login_cliente' AND status = 'aberto'");

            $num_chamados_aberto = mysqli_num_rows($query_cli_chamados);

            if ($cli_ativado == "n") {
                if ($data_desativado != '') {
                    $data_desativado = date('d/m/Y - H:i:s', strtotime($data_desativado));
                    $dataRenovacao = date('Y-m-d', strtotime('+1 year', strtotime($data_desativado))); // Usa cli_ativado como base para a renovação
                }
            ?>

                <div class='col-auto client-status-col'>
                    <span class="client-status-badge is-disabled" title="Cliente desativado">
                        <i class="fa-solid fa-user-xmark fs-5"></i>
                    </span>
                </div>
                <div class='col-12 col-md-3 client-name-col'>
                    <p class='desativado'>

                        <a href='../../cliente_det.<?= $links_ext; ?>?uuid=<?= $uuid_cliente; ?>' title='VER CLIENTE: <?= $nome_cliente; ?>'><strong><?= $nome_cliente; ?></strong></a>
                    </p>
<p class='info_add client-short-name'><b>Nome resumido:</b> <span style="color:blue"><?= htmlspecialchars((string)$nome_cliente_res,ENT_QUOTES,'UTF-8'); ?></span></p>

                    <p class='final_conn'><b>Desativado em:</b> <?= $data_desativado; ?></p>
                    <?php
                } else {
                    $data_bloq = date('d/m/Y - H:i:s', strtotime($data_bloq));
                    $obs_data = date('d/m/Y', strtotime($obs_data));

                    if (isset($username_on[trim(strtolower($login_cliente))])) {

                        if ($bloqueado == "sim") {
                    ?>
                            <div class='col-auto client-status-col'>
                                <a href='http://<?= "{$ip_conn[strtolower($login_cliente)]}:{$porta_acesso}"; ?>' target='_blank' class="client-status-badge is-locked-online" title="Cliente online e bloqueado">
                                    <i class="fa-solid fa-user-lock fs-5"></i>
                                </a>
                            <?php
                        } elseif ($observacao == "sim") {
                            ?>
                            <div class='col-auto client-status-col'>
                                <a href='http://<?= "{$ip_conn[strtolower($login_cliente)]}:{$porta_acesso}"; ?>' target='_blank' class="client-status-badge is-observation-online" title="Cliente online em observação">
                                    <i class="fa-solid fa-user-check fs-5"></i>
                                    <i class="fa-solid fa-lock-open status-lock-overlay"></i>
                                    <i class="fa-solid fa-clock status-clock-overlay"></i>
                                </a>
                            <?php
                        } else {
                            ?>

                                <div class='col-auto client-status-col'>
                                    <a href='http://<?= "{$ip_conn[strtolower($login_cliente)]}:{$porta_acesso}"; ?>' target='_blank' class="client-status-badge" title="Cliente online">
                                        <i class="fa-solid fa-user-check fs-5"></i>
                                    </a>
                                <?php
                            }

                            if ($num_chamados_aberto > 0) {
                                ?>
                                    <p class='titulos_vencidos'>

                                        <a href='<?= htmlspecialchars($suite_support_destination==='busca'?mka_suite_support_url('busca',$nome_cliente,$login_cliente,$links_ext):'/admin/suporte_aberto.'.($links_ext==='php'?'php':'hhvm').'?'.http_build_query(array('login'=>$login_cliente)),ENT_QUOTES,'UTF-8'); ?>' title='CHAMADOS ABERTOS: <?= $login_cliente; ?>'>
                                            <i class="fa-solid fa-headset fs-4"></i> <?= $num_chamados_aberto; ?></a>
                                    </p>

                                <?php
                            }

                            if ($tem_titulo_vencido || $carne_terminando || $sem_carne || !$parcelas_validas) {
                                ?>
                                <div class="billing-alert-stack">
                                <?php if ($tem_titulo_vencido) { ?>
                                    <a class="overdue-title-action" href='#faturas-em-aberto' data-invoices-uuid="<?= htmlspecialchars((string)$uuid_cliente,ENT_QUOTES,'UTF-8'); ?>" title='Ver faturas em aberto' >
                                        <i class="fa-solid fa-file-invoice-dollar"></i>
                                        <?= $quantidade_titulos_vencidos; ?>
                                    </a>
                                <?php } ?>
                                <?php if ($carne_terminando) { ?>
                                    <span class="ending-booklet-alert" title="Restam <?= $num_parcelas; ?> títulos no carnê de <?= $nome_cliente; ?>">
                                        <i class="fa-solid fa-triangle-exclamation"></i>
                                        <span class="remaining-title-count"><?= $num_parcelas; ?></span>
                                    </span>
                                <?php } elseif ($sem_carne) { ?>
                                    <span class="no-booklet-alert" title="O cliente não tem carnê">
                                        <i class="fa-solid fa-circle-exclamation"></i>
                                    </span>
                                <?php } elseif (!$parcelas_validas) { ?>
                                    <span class="invalid-booklet-alert" title="Número de parcelas inválido">
                                        <i class="fa-solid fa-circle-exclamation"></i>
                                    </span>
                                <?php } ?>
                                </div>
                                <?php
                            }
                                ?>
                                </div>

                                <?php
                                if ($bloqueado == "sim") {
                                ?>
                                    <div class='col-12 col-md-3 client-name-col'>
                                                 <p class='bloqueado'>
                                            <a href='../../cliente_det.<?= $links_ext; ?>?uuid=<?= $uuid_cliente; ?>' title='VER CLIENTE: <?= $nome_cliente; ?>'><strong><?= $nome_cliente; ?></strong></a>

                                        </p>
<p class='info_add client-short-name'><b>Nome resumido:</b> <span style="color:blue"><?= htmlspecialchars((string)$nome_cliente_res,ENT_QUOTES,'UTF-8'); ?></span></p>

                                        <p class='info_add'><b>Bloqueado em:</b> <?= $data_bloq; ?></p>
                                    <?php
                                } elseif ($observacao == "sim") {
                                    ?>
                                        <div class='col-12 col-md-3 client-name-col'>

                                            <p class='observacao' style='color:#d4a017;'>
                                                <a href='../../cliente_det.<?= $links_ext; ?>?uuid=<?= $uuid_cliente; ?>' title='VER CLIENTE: <?= $nome_cliente; ?>'><strong><?= $nome_cliente; ?></strong></a>
                                            </p>
<p class='info_add client-short-name'><b>Nome resumido:</b> <span style="color:blue"><?= htmlspecialchars((string)$nome_cliente_res,ENT_QUOTES,'UTF-8'); ?></span></p>

                                            <p class='info_add'><b>Obs será removida em:</b> <?= $obs_data; ?></p>

                                        <?php
                                    } else {
                                        ?>
                                            <div class='col-12 col-md-3 client-name-col'>

                                                <p><a href='../../cliente_det.<?= $links_ext; ?>?uuid=<?= $uuid_cliente; ?>' title='VER CLIENTE: <?= $nome_cliente; ?>'><strong><?= $nome_cliente; ?></strong></a></p>
<p class='info_add client-short-name'><b>Nome resumido:</b> <span style="color:blue"><?= htmlspecialchars((string)$nome_cliente_res,ENT_QUOTES,'UTF-8'); ?></span></p>

                                            <?php
                                        }
                                    } else {

                                        $offline_history_login = mysqli_real_escape_string($link, $login_cliente);
                                        $query_cliente_off = mysqli_query($link, "SELECT MAX(acctstoptime) FROM radacct WHERE username = '$offline_history_login'");

                                        $row3 = mysqli_fetch_row($query_cliente_off);
                                        $final_conn = date('d/m/Y - H:i:s', strtotime($row3[0]));

                                        if ($bloqueado == "sim") {
                                            ?>
                                                <div class='col-auto client-status-col'>
                                                    <span class="client-status-badge is-locked-offline" title="Cliente offline e bloqueado">
                                                        <i class="fa-solid fa-user-slash fs-5"></i>
                                                        <i class="fa-solid fa-lock status-lock-overlay"></i>
                                                    </span>
                                                <?php
                                            } elseif ($observacao == "sim") {
                                                ?>
                                                    <div class='col-auto client-status-col'>
                                                        <span class="client-status-badge is-observation-offline" title="Cliente offline em observação">
                                                            <i class="fa-solid fa-user-check fs-5"></i>
                                                            <i class="fa-solid fa-lock-open status-lock-overlay"></i>
                                                            <i class="fa-solid fa-clock status-clock-overlay"></i>
                                                        </span>
                                                    <?php
                                            } else {
                                                ?>
                                                    <div class='col-auto client-status-col'>
                                                        <span class="client-status-badge is-offline" title="Cliente offline">
                                                            <i class="fa-solid fa-user-slash fs-5"></i>
                                                        </span>
                                                    <?php
                                                }

                                                if ($num_chamados_aberto > 0) {
                                                    ?>
                                                        <p class='titulos_vencidos'>

                                                            <a href='<?= htmlspecialchars($suite_support_destination==='busca'?mka_suite_support_url('busca',$nome_cliente,$login_cliente,$links_ext):'/admin/suporte_aberto.'.($links_ext==='php'?'php':'hhvm').'?'.http_build_query(array('login'=>$login_cliente)),ENT_QUOTES,'UTF-8'); ?>' title='CHAMADOS ABERTOS: <?= $login_cliente; ?>'>
                                                                <i class="fa-solid fa-headset fs-4"></i> <?= $num_chamados_aberto; ?>
                                                            </a>
                                                        </p>
                                                    <?php
                                                }

                                                if ($tem_titulo_vencido || $carne_terminando || $sem_carne || !$parcelas_validas) {
                                                    ?>
                                                    <div class="billing-alert-stack">
                                                    <?php if ($tem_titulo_vencido) { ?>
                                                        <a class="overdue-title-action" href='#faturas-em-aberto' data-invoices-uuid="<?= htmlspecialchars((string)$uuid_cliente,ENT_QUOTES,'UTF-8'); ?>" title='Ver faturas em aberto' >
                                                            <i class="fa-solid fa-file-invoice-dollar"></i>
                                                            <?= $quantidade_titulos_vencidos; ?>
                                                        </a>
                                                    <?php } ?>
                                                    <?php if ($carne_terminando) { ?>
                                                        <span class="ending-booklet-alert" title="Restam <?= $num_parcelas; ?> títulos no carnê de <?= $nome_cliente; ?>">
                                                            <i class="fa-solid fa-triangle-exclamation"></i>
                                                            <span class="remaining-title-count"><?= $num_parcelas; ?></span>
                                                        </span>
                                                    <?php } elseif ($sem_carne) { ?>
                                                        <span class="no-booklet-alert" title="O cliente não tem carnê">
                                                            <i class="fa-solid fa-circle-exclamation"></i>
                                                        </span>
                                                    <?php } elseif (!$parcelas_validas) { ?>
                                                        <span class="invalid-booklet-alert" title="Número de parcelas inválido">
                                                            <i class="fa-solid fa-circle-exclamation"></i>
                                                        </span>
                                                    <?php } ?>
                                                    </div>
                                                    <?php
                                                }
                                                    ?>
                                                    </div>

                                                    <?php
                                                    if ($bloqueado == "sim") {
                                                    ?>
                                                        <div class='col-12 col-md-3 client-name-col'>
                                                            <p class='bloqueado'>
                                                                <a href='../../cliente_det.<?= $links_ext; ?>?uuid=<?= $uuid_cliente; ?>' title='VER CLIENTE: <?= $nome_cliente; ?>'><strong><?= $nome_cliente; ?></strong></a>
                                                            </p>
<p class='info_add client-short-name'><b>Nome resumido:</b> <span style="color:blue"><?= htmlspecialchars((string)$nome_cliente_res,ENT_QUOTES,'UTF-8'); ?></span></p>

                                                            <p class='final_conn no_print'><b>Caiu em:</b> <?= $final_conn; ?></p>

                                                            <p class='info_add'><b>Bloqueado em:</b> <?= $data_bloq; ?></p>
                                                        <?php
                                                    } elseif ($observacao == "sim") {
                                                        ?>
                                                            <div class='col-12 col-md-3 client-name-col'>

                                                            <p class='observacao' style='color:#d4a017;'>
                                                                    <a href='../../cliente_det.<?= $links_ext; ?>?uuid=<?= $uuid_cliente; ?>' title='VER CLIENTE: <?= $nome_cliente; ?>'><strong><?= $nome_cliente; ?></strong></a>
                                                                </p>
<p class='info_add client-short-name'><b>Nome resumido:</b> <span style="color:blue"><?= htmlspecialchars((string)$nome_cliente_res,ENT_QUOTES,'UTF-8'); ?></span></p>

                                                                <p class='final_conn'><b>Caiu em:</b> <?= $final_conn; ?></p>

                                                                <p class='info_add'><b>Obs será removida em:</b> <?= $obs_data; ?></p>

                                                            <?php
                                                        } else {
                                                            ?>
                                                                <div class='col-12 col-md-3 client-name-col'>

                                                                    <p>
                                                                        <a href='../../cliente_det.<?= $links_ext; ?>?uuid=<?= $uuid_cliente; ?>' title='VER CLIENTE: <?= $nome_cliente; ?>'><strong><?= $nome_cliente; ?></strong></a>
                                                                    </p>
<p class='info_add client-short-name'><b>Nome resumido:</b> <span style="color:blue"><?= htmlspecialchars((string)$nome_cliente_res,ENT_QUOTES,'UTF-8'); ?></span></p>

                                                                    <p class='final_conn'><b>Caiu em:</b> <?= $final_conn; ?></p>
                                                            <?php
                                                        }
                                                    }
                                                }
                                                ?>

                                                            <div class='client-meta-stack'>
                                                                <p class='info_add'><b>CPF/CNPJ:</b> <?= $cpf_cnpj_fmt; ?></p>
                                                                <p class='info_add'><b>Data cadastro:</b> <?= $data_cad_fmt; ?></p>
                                                                <p class='info_add'><b>Última alteração:</b> <?= $last_update_display; ?><?php if ($last_update_user !== '') { ?> por <span class="last-update-audit-wrap"><a href="#" class="last-update-user-link" onclick="return mkaShowLastUpdateDetails(this);" title="Ver o que foi alterado"><?= htmlspecialchars($last_update_user, ENT_QUOTES, 'UTF-8'); ?></a><span class="last-update-popover" hidden><b>Alterações realizadas</b><br><?= htmlspecialchars($last_update_details !== '' ? $last_update_details : 'Detalhes não registrados para esta alteração.', ENT_QUOTES, 'UTF-8'); ?><br><button type="button" data-client-update-history="<?= htmlspecialchars($uuid_cliente,ENT_QUOTES,'UTF-8'); ?>" class="last-update-history-more" title="Ver histórico completo" aria-label="Ver histórico completo">+</button></span></span><?php } ?></p>
                                                                <p class='info_add invoice-summary-line'><span><b>Vencimento da fatura:</b> <?= $venc_cliente_fmt; ?></span> <?= $showScore; ?></p>
                                                                <p class='info_add'><b>Conta bancária:</b> <?= htmlspecialchars($conta_cliente !== '' ? $conta_cliente : '-', ENT_QUOTES, 'UTF-8'); ?></p>
                                                            </div>

                                                        <div class='op_cliente no_print client-action-toolbar'>
                                                            <?php if(!empty($financialNoteCounts[$uuid_cliente])) { ?><a class="financial-note-badge client-action-btn" href="#faturas-em-aberto" data-invoices-uuid="<?= htmlspecialchars((string)$uuid_cliente,ENT_QUOTES,'UTF-8'); ?>" title="Ver notas financeiras (<?= (int)$financialNoteCounts[$uuid_cliente]; ?>)" aria-label="Ver notas financeiras (<?= (int)$financialNoteCounts[$uuid_cliente]; ?>)"><i class="fa-solid fa-flag" aria-hidden="true"></i></a><?php } ?>
                                                            <a class="client-action-btn has-counter<?= $tem_titulo_vencido ? ' is-danger' : ''; ?>" href='#faturas-em-aberto' data-invoices-uuid="<?= htmlspecialchars((string)$uuid_cliente,ENT_QUOTES,'UTF-8'); ?>" aria-haspopup="dialog" title='Ver faturas em aberto'>
                                                                <i class="fa-solid fa-file-invoice"></i>
                                                                <span class="badge-parcelas-inline" title="Número de parcelas em aberto"><?= $num_parcelas; ?></span>
                                                            </a>
                                                            <a class="client-action-btn" href='../../cliente_alt.<?= $links_ext; ?>?uuid=<?= $uuid_cliente; ?>' title='ALTERAR CLIENTE: <?= $nome_cliente; ?>'>
                                                                <i class="fa-solid fa-user-pen"></i>
                                                            </a>
                                                            <a class="client-action-btn" href='<?= htmlspecialchars(mka_suite_support_url($suite_support_destination,$nome_cliente,$login_cliente,$links_ext), ENT_QUOTES, 'UTF-8'); ?>' title='VER CHAMADOS: <?= $nome_cliente; ?>'>
                                                                <i class="fa-solid fa-headset"></i>
                                                            </a>
<?php if ($bloqueado == "sim") { ?>
                                                            <a class="client-action-btn is-warning" href='#' onclick="return mkaOpenTrustUnlock(<?= htmlspecialchars(json_encode($login_cliente), ENT_QUOTES, 'UTF-8'); ?>);" title="Desbloqueio de Confiança">
                                                                <i class="fa-solid fa-lock-open"></i>
                                                            </a>
                                                            <?php } ?>
                                                            <a class="client-action-btn" href='#' onclick="return mkaOpenContentModal('../../cliente_info.<?= $links_ext; ?>?cliente=<?= urlencode($uuid_cliente); ?>', <?= htmlspecialchars(json_encode('Detalhes do cliente — ' . $nome_cliente), ENT_QUOTES, 'UTF-8'); ?>);" title='DETALHES CLIENTE: <?= $nome_cliente; ?>'>
                                                                <i class="fa-solid fa-circle-info"></i>
                                                            </a>
                                                            <a class="client-action-btn" href="#" onclick="return mkaOpenContentModal('contract_preview.php?uuid=<?= rawurlencode((string)$uuid_cliente); ?>', 'Prévia do contrato');" title="Prévia do contrato do cadastro" aria-label="Prévia do contrato do cadastro"><i class="fa-solid fa-file-lines" aria-hidden="true"></i></a>
                                                            <a class="client-action-btn" href='#' onclick="return mkaOpenContentModal('contrato_popup.php?embed=1&uuid=<?= urlencode($uuid_cliente); ?>&login=<?= urlencode($login_cliente); ?>&nome=<?= urlencode($nome_cliente); ?>', 'Ativar ou renovar contrato');" title="Ativar ou renovar contrato">
                                                                <i class="fa-solid fa-file-signature"></i>
                                                            </a>
                                                            <?php if ($cli_email != '') { ?>
                                                                <a class="client-action-btn" href='mailto:<?= $cli_email; ?>' title='Enviar e-mail para <?= $nome_cliente; ?>'>
                                                                    <i class="fa-solid fa-envelope"></i>
                                                                </a>
                                                            <?php } ?>
                                                            <?php if ($cli_ativado === 'n' && $canActivateClients) { ?>
                                                            <button type="button" class="client-action-btn is-success" style="border:0;padding:0;cursor:pointer;background:#16a34a;color:#fff" title="Ativar cliente" aria-label="Ativar cliente" data-activate-client="<?= htmlspecialchars($login_cliente,ENT_QUOTES,'UTF-8'); ?>" data-activate-name="<?= htmlspecialchars($nome_cliente,ENT_QUOTES,'UTF-8'); ?>" data-activate-url="../../executar_ativacao.<?= htmlspecialchars($links_ext,ENT_QUOTES,'UTF-8'); ?>?acao=ativacao"><i class="fa-solid fa-power-off" aria-hidden="true"></i></button>
                                                            <?php } ?>
                                                            <?php if ($cli_ativado !== 'n' && $canActivateClients) { ?>
                                                            <button type="button" class="client-action-btn" style="background:#111827;color:#fff;box-shadow:none" data-client-lifecycle="disable" data-client-login="<?= htmlspecialchars($login_cliente,ENT_QUOTES,'UTF-8'); ?>" data-client-name="<?= htmlspecialchars($nome_cliente,ENT_QUOTES,'UTF-8'); ?>" data-client-native-url="../../cliente_onoff.<?= htmlspecialchars($links_ext,ENT_QUOTES,'UTF-8'); ?>" title="Desativar cliente e informar motivo" aria-label="Desativar cliente e informar motivo"><i class="fa-solid fa-power-off" aria-hidden="true"></i></button>
                                                            <?php } ?>
                                                            <?php if ($canDeleteClients) { ?>
                                                            <button type="button" class="client-action-btn is-danger" data-client-lifecycle="delete" data-client-login="<?= htmlspecialchars($login_cliente,ENT_QUOTES,'UTF-8'); ?>" data-client-name="<?= htmlspecialchars($nome_cliente,ENT_QUOTES,'UTF-8'); ?>" data-client-native-url="../../cliente_del.<?= htmlspecialchars($links_ext,ENT_QUOTES,'UTF-8'); ?>" title="Excluir cliente" aria-label="Excluir cliente"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                                                            <?php } ?>
                                                            <?php if (!empty($nas_ip[strtolower($login_cliente)])) { ?>
                                                                <a class="client-action-btn is-success" href='#' onclick='return openTrafficModal(<?= json_encode($login_cliente); ?>, <?= json_encode($nas_ip[strtolower($login_cliente)]); ?>, <?= json_encode($nome_cliente); ?>, <?= json_encode($plano_cliente); ?>, <?= json_encode(isset($nas_nome[$nas_ip[strtolower($login_cliente)]]) ? $nas_nome[$nas_ip[strtolower($login_cliente)]] : ""); ?>);' title='Tráfego em tempo real'>
                                                                    <i class="fa-solid fa-chart-line"></i>
                                                                </a>
                                                            <?php } ?>
                                                            <a class="client-action-btn client-additional-action" href='../../adicionais.<?= $links_ext; ?>?uuid_cliente=<?= $uuid_cliente; ?>' title="Novo Cliente Adicional" aria-label="Adicionar cadastro adicional"><i class="fa-solid fa-user-plus" aria-hidden="true"></i></a>
                                                        </div>

                                                            <?php

                                                            $query_cli_adicional = mysqli_query($link, "SELECT username, nome, uuid_adicional FROM sis_adicional WHERE login LIKE '$login_cliente' ORDER BY username");

                                                            $num_cli_adicional = mysqli_num_rows($query_cli_adicional);
                                                            if ($num_cli_adicional > 0) {
                                                            ?>
                                                        <p><a href='../../adicionais.<?= $links_ext; ?>?uuid_cliente=<?= $uuid_cliente; ?>' title='CLIENTES ADICIONAIS: <?= $nome_cliente; ?>'><b>Adicionais:</b></a>
                                                            <?php

                                                                while ($add = mysqli_fetch_assoc($query_cli_adicional)) {
                                                                    $username_cli_adicional = $add['username'];
                                                                    $nome_cli_adicional = $add['nome'];
                                                                    $uuid_cli_adicional = $add['uuid_adicional'];

                                                                    /*$query_add_on = mysqli_query($link, "SELECT username FROM radacct WHERE username LIKE '$username_cli_adicional' AND acctstoptime IS NULL");

            while($add_on = mysqli_fetch_assoc($query_add_on)){
                
            }*/

                                                                    $add_online = ($username_on[trim(strtolower($username_cli_adicional))] ?? '');

                                                                    if (isset($username_on[trim(strtolower($username_cli_adicional))])) {
                                                            ?>
                                                                    <a class='client-add-status is-online' data-additional-uuid='<?= htmlspecialchars($uuid_cli_adicional, ENT_QUOTES, 'UTF-8'); ?>' href='../../adicional_alt.<?= $links_ext; ?>?uuid=<?= htmlspecialchars($uuid_cli_adicional, ENT_QUOTES, 'UTF-8'); ?>' title='VER ADICIONAL: <?= $nome_cli_adicional; ?>'>
                                                                        <i class="fa-solid fa-circle-check"></i><?= $username_cli_adicional; ?></a>


                                                                <?php
                                                                    } else {
                                                                ?>
                                                                    <a class='client-add-status is-offline' data-additional-uuid='<?= htmlspecialchars($uuid_cli_adicional, ENT_QUOTES, 'UTF-8'); ?>' href='../../adicional_alt.<?= $links_ext; ?>?uuid=<?= htmlspecialchars($uuid_cli_adicional, ENT_QUOTES, 'UTF-8'); ?>' title='VER ADICIONAL: <?= $nome_cli_adicional; ?>'>
                                                                        <i class="fa-solid fa-circle-minus"></i><?= $username_cli_adicional; ?></a>
                                                            <?php
                                                                    }
                                                                }
                                                            } else {
                                                            ?>

                                                            
                                                        <?php
                                                            }

                                                        ?>
                                                        </p>
                                                                </div>

                                                                <div class='col-12 col-md-4 client-address-col text-center'>
                                                                    <p class='client-address-details'>
                                                                        <b class="client-mobile-field-label">Endereço: </b><?= $end_cliente; ?> <b>nº</b> <?= $numero_casa; ?>

                                                                        <?= $bairro_cliente; ?>
                                                                        <?= $complemento_cliente; ?>
                                                                        <span class='no_print'><b class="client-mobile-field-label">Cidade: </b><?= $cidade_cliente; ?> / <?= $uf_cliente; ?></span><br>
                                                                        <span class="client-cep-row"><span class="client-cep-text"><b>CEP:</b> <?= htmlspecialchars($cep_cliente !== '' ? $cep_cliente : '-', ENT_QUOTES, 'UTF-8'); ?></span></span><br>

                                                                        <?php
                                                                        $loc_cliente_limpo = trim((string) $loc_cliente);
                                                                        $mapa_link = '';
                                                                        if ($loc_cliente_limpo !== '' && preg_match('/^\s*-?\d+(?:\.\d+)?\s*,\s*-?\d+(?:\.\d+)?\s*$/', $loc_cliente_limpo)) {
                                                                            $mapa_link = 'https://www.google.com/maps?q=' . rawurlencode($loc_cliente_limpo);
                                                                        } else {
                                                                            $endereco_mapa = array_filter(array(
                                                                                trim((string) $end_cliente),
                                                                                trim((string) $numero_casa),
                                                                                trim((string) $bairro_cliente),
                                                                                trim((string) $cidade_cliente),
                                                                                trim((string) $uf_cliente)
                                                                            ));
                                                                            if (!empty($endereco_mapa)) {
                                                                                $mapa_link = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(implode(', ', $endereco_mapa));
                                                                            }
                                                                        }

                                                                        ?>
                                                                    </p>
                                                                    <div class="client-address-actions">
                                                                        <div class="client-contract-line"><?= $contract_inline; ?></div>
                                                                        <?php if (!mka_contract_has_document($link, $uuid_cliente)) { ?>
                                                                        <a class="map-link-btn no_print" href="relcontratos.php?client=<?= urlencode($uuid_cliente); ?>&amp;attach=1" title="Ir aos contratos para anexar o documento"><i class="fa-solid fa-upload"></i> Anexar contrato</a>
                                                                        <?php } ?>
                                                                        <?php if ($mapa_link != '') { ?>
                                                                            <a class="map-link-btn no_print" href="<?= $mapa_link; ?>" target="_blank" rel="noopener noreferrer" title="Abrir localização no Google Maps">
                                                                                <i class="fa-solid fa-location-dot"></i> Localização no mapa
                                                                            </a>
                                                                        <?php } ?>
                                                                    </div>
                                                                </div>

                                                                <!-- <hr class="d-block d-sm-none"> -->

                                                                <div class='col-12 col-md-2 client-contact-col'>
                                                                    <div class="client-contact-stack">
                                                                        <span class="client-contact-email"><b>E-mail:</b><span><?= htmlspecialchars($email_fmt, ENT_QUOTES, 'UTF-8'); ?></span></span>
                                                                        <?php
                                                                        if ($fones_cliente != '') {
                                                                        ?>
                                                                            <a class="client-contact-phone" href='<?= $link_whats . $fones_cliente; ?>' title='Whatsapp para <?= $fones_cliente; ?>' target='_blank'><?= $fones_cliente; ?>
                                                                                <i class="fa-brands fa-square-whatsapp fs-5 text-success"></i>
                                                                            </a>

                                                                        <?php
                                                                        }
                                                                        ?>

                                                                        <?php
                                                                        if ($fones_cliente2 != '') {
                                                                        ?>
                                                                            <a class="client-contact-phone" href='<?= $link_whats . $fones_cliente2; ?>' title='Whatsapp para <?= $fones_cliente2; ?>' target='_blank'><?= $fones_cliente2; ?>
                                                                                <i class="fa-brands fa-square-whatsapp fs-5 text-success"></i>
                                                                            </a>

                                                                        <?php
                                                                        }
                                                                        ?>

                                                                        <?php
                                                                        if ($fones_cliente3 != '') {
                                                                        ?>
                                                                            <a class="client-contact-phone" href='<?= $link_whats . $fones_cliente3; ?>' title='Whatsapp para <?= $fones_cliente3; ?>' target='_blank'><?= $fones_cliente3; ?>
                                                                                <i class="fa-brands fa-square-whatsapp fs-5 text-success"></i>
                                                                            </a>

                                                                        <?php
                                                                        }
                                                                        ?>

<div class="client-support-actions no_print" style="display:flex;flex-direction:column;align-items:stretch;margin-top:12px;gap:5px">                                                                        <?php if(!isset($suite_can_client_support))$suite_can_client_support=mka_installation_permission($link,(string)$usuario_logado,'perm_chamados');if($suite_can_client_support){ ?>
                                                                        <button type="button" class="connection-diagnostic-btn" data-open-attendance="<?= htmlspecialchars($login_cliente,ENT_QUOTES,'UTF-8'); ?>" data-attendance-uuid="<?= htmlspecialchars($uuid_cliente,ENT_QUOTES,'UTF-8'); ?>" data-attendance-name="<?= htmlspecialchars($nome_cliente,ENT_QUOTES,'UTF-8'); ?>"><i class="fa-solid fa-comments"></i> Registrar atendimento</button>
                                                                        <a class="connection-diagnostic-btn" data-open-native-ticket href="/admin/suporte_ins.<?= htmlspecialchars($links_ext,ENT_QUOTES,'UTF-8'); ?>?login=<?= urlencode($login_cliente); ?>"><i class="fa-solid fa-headset"></i> Abrir ordem de serviço</a>
                                                                        <?php } ?></div>
                                                                    </div>
                                                                </div>

                                                                <style>
                                                                    .small2 {
                                                                        font-size: 0.8em;
                                                                    }
                                                                </style>
                                                                <div class='col-12 col-md-3 client-data-col'>                                                              
                                                                    
                                                                      <p class='dados_cliente'>                                                                   
                                                                        <b>Login:</b> <?= $login_cliente; ?> /
                                                                        <b>Senha:</b> <?= $senha_cliente; ?> 
                                                                    </p>

                                                                    <p class='dados_cliente <?= $color ?>' data-live-ip>

                                                                    <?php
                                                                                                                                                $access_ip = trim((string)($ip_conn[strtolower($login_cliente)] ?? ''));
                                                                        $access_port = (int)$porta_acesso;
                                                                        if ($access_port<1 || $access_port>65535) $access_port=80;
                                                                        $access_host = strpos($access_ip, ':')!==false ? '['.$access_ip.']' : $access_ip;
                                                                        $client_default_access_url = filter_var($access_ip,FILTER_VALIDATE_IP) ? ($access_port===443?'https':'http').'://'.$access_host.':'.$access_port : '#';
if ($observacao == "sim" && !empty($ip_conn[strtolower($login_cliente)])) {
                                                                        ?>
                                                                               <a href="<?= htmlspecialchars($client_default_access_url, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="Acessar equipamento pela porta <?= $access_port; ?>" class="bg-warning text-dark px-1 py-0 rounded-pill small2 text-decoration-none">
                                                                                <b>IP:</b> <?= $ip_conn[strtolower($login_cliente)]; ?>
                                                                                OBSERVACAO </a>

                                                                        <?php
                                                                        }
                                                                        else if ($bloqueado == "nao" && !empty($ip_conn[strtolower($login_cliente)])) {
                                                                        ?>
<a href="<?= htmlspecialchars($client_default_access_url, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="Acessar equipamento pela porta <?= $access_port; ?>" class="bg-success text-white px-1 py-0 rounded-pill small2 text-decoration-none">
                                                                                <b>IP:</b> <?= $ip_conn[strtolower($login_cliente)]; ?>
                                                                                ONLINE </a>



                                                                        <?php
                                                                        } else if ($bloqueado == "sim" && !empty($ip_conn[strtolower($login_cliente)])) {
                                                                        ?>

                                                                            <a href="<?= htmlspecialchars($client_default_access_url, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="Acessar equipamento pela porta <?= $access_port; ?>" class="bg-success text-white px-1 py-0 rounded-pill small2 text-decoration-none">
                                                                                <b>IP:</b> <?= $ip_conn[strtolower($login_cliente)]; ?>
                                                                                BLOQUEADO </a>

                                                                        <?php
                                                                        } else if (empty($ip_conn[strtolower($login_cliente)])) {
                                                                        ?>
                                                                            <span class="bg-danger text-white px-1 py-0 rounded-pill small2" style="background-color: #575656 !important;">IP: OFFLINE</span>

                                                                        <?php

                                                                        } else {
                                                                            
                                                                        }
                                                                                                ?>

                                                                        <a href='http://<?= "{$ip_conn[strtolower($login_cliente)]}:{$porta_acesso}"; ?>' target='_blank' title='Acessar porta <?= $porta_acesso; ?>'> <?= $porta_acesso; ?></a>

                                                                        <a href='http://<?= "{$ip_conn[strtolower($login_cliente)]}:{$porta_acesso2}"; ?>' target='_blank' title='Acessar porta <?= $porta_acesso2; ?>'> <?= $porta_acesso2; ?></a>

                                                                        <a href='http://<?= "{$ip_conn[strtolower($login_cliente)]}:{$porta_acesso3}"; ?>' target='_blank' title='Acessar porta <?= $porta_acesso3; ?>'> <?= $porta_acesso3; ?></a>


                                                                    </p>

                                                                    <p class="dados_cliente" data-live-ipv6>
                                                                    <?php $client_live_ipv6 = trim((string)($ipv6_delegated[strtolower(trim($login_cliente))] ?? '')); ?>
                                                                    <?php if ($client_live_ipv6 !== ''): ?>
                                                                        <span class="px-1 py-0 rounded-pill small2" style="background-color:#ffb347;color:#442400;overflow-wrap:anywhere"><b>IPv6:</b> <?= htmlspecialchars($client_live_ipv6, ENT_QUOTES, 'UTF-8'); ?> ONLINE</span>
                                                                    <?php else: ?><b>IPv6:</b> -<?php endif; ?>
                                                                    </p>
                                                                    <p class="dados_cliente"><b>IPv6 cadastrado:</b> <?= htmlspecialchars($client_saved_ipv6!==''?$client_saved_ipv6:'-',ENT_QUOTES,'UTF-8'); ?></p>
                                                                    <p class="dados_cliente"><b>IPv4 cadastrado:</b> <?= htmlspecialchars($client_saved_ip!==''?$client_saved_ip:'Não preenchido',ENT_QUOTES,'UTF-8'); ?></p>
                                                                    <div class="dados_cliente client-mac-line"><span><b>MAC:</b> <span data-client-mac-value><?= htmlspecialchars($client_mac!==''?$client_mac:'Não preenchido',ENT_QUOTES,'UTF-8'); ?></span></span><button type="button" class="connection-diagnostic-btn binding-info-button" data-binding-info data-binding-login="<?= htmlspecialchars($login_cliente,ENT_QUOTES,'UTF-8'); ?>" data-saved-mac="<?= htmlspecialchars($client_mac,ENT_QUOTES,'UTF-8'); ?>" data-saved-ip="<?= htmlspecialchars($client_saved_ip,ENT_QUOTES,'UTF-8'); ?>" data-binding-mac="<?= htmlspecialchars($client_bind_mac,ENT_QUOTES,'UTF-8'); ?>" data-binding-ip="<?= htmlspecialchars($client_fix_ip,ENT_QUOTES,'UTF-8'); ?>" aria-label="Ver parâmetros de MAC e IP" title="Ver parâmetros de MAC e IP">?</button></div>
                                                                    <p class='dados_cliente'>

                                                                        <b>Plano:</b> <a href="#" onclick="return mkaOpenContentModal('client_plan.php?uuid=<?= rawurlencode((string)$uuid_cliente); ?>', 'Plano do cliente');" title="Consultar configurações e valor do plano"><?= htmlspecialchars((string)$plano_cliente,ENT_QUOTES,'UTF-8'); ?></a>
							                </p>
<p class='dados_cliente'><b>Dias de corte:</b> <a class="cut-day-link no_print" href="#" onclick="return mkaOpenContentModal('client_cut_day.php?id=<?= urlencode($uuid_cliente); ?>', <?= htmlspecialchars(json_encode('Alterar dia de corte — ' . $nome_cliente), ENT_QUOTES, 'UTF-8'); ?>);" title="Consultar ou alterar os dias de corte"><?= $dias_corte_cliente; ?></a><span class="d-print-inline d-none"><?= $dias_corte_cliente; ?></span></p>
                                                                    

                                                                    

                                                                    <p class='dados_cliente'>

                                                                        <?php
                                                                        if ($comodato == "sim") {
                                                                        ?>
                                                                            <b>Equipamento:</b> <?= $equipamento; ?>
                                                                        <?php
                                                                        }
                                                                        if ($switch_cliente != '') {
                                                                        ?>
                                                                            <b>Switch:</b> <?= $switch_cliente; ?>
                                                                        <?php
                                                                        }

                                                                        if ($caixa_herm != "") {
                                                                        ?>
                                                                            <b>CTO:</b> <?= $caixa_herm; ?>
                                                                            <?php
                                                                            if ($porta_splitter != "") {
                                                                            ?>
                                                                                <b>PORTA:</b> <?= $porta_splitter; ?>
                                                                        <?php
                                                                            }
                                                                        }

                                                                        ?>

                                                                    </p>

                                                                    <div class="connection-actions no_print">
                                                                        <button type="button" class="connection-diagnostic-btn" data-clear-client-mac="<?= htmlspecialchars($login_cliente,ENT_QUOTES,'UTF-8'); ?>">Limpar MAC</button>


                                                                        <a class="connection-diagnostic-btn" href="../radius/live.php?login=<?= urlencode($login_cliente); ?>" data-radius-login="<?= htmlspecialchars($login_cliente, ENT_QUOTES, 'UTF-8'); ?>">RADIUS</a>
                                                                        <a class="connection-diagnostic-btn" href='det_conn.php?login=<?= rawurlencode((string)$login_cliente); ?>' title="Ver as últimas 10 conexões"><i class="fa-solid fa-clock-rotate-left"></i> Conexões</a>
                                                                        <a class="connection-diagnostic-btn" href="#" onclick="return mkaOpenRepairDiagnostic(<?= htmlspecialchars(json_encode($login_cliente), ENT_QUOTES, 'UTF-8'); ?>, <?= htmlspecialchars(json_encode($nome_cliente), ENT_QUOTES, 'UTF-8'); ?>);" title="Diagnosticar e reparar este cliente"><i class="fa-solid fa-screwdriver-wrench"></i> Diagnostico</a>

                                                                        <?php if (strtolower(trim((string) $bloqueado)) === 'sim') { ?>
                                                                        <a class="connection-diagnostic-btn is-manual-unlock" href="#" onclick="return mkaRunClientBlock(<?= htmlspecialchars(json_encode($uuid_cliente), ENT_QUOTES, 'UTF-8'); ?>, <?= htmlspecialchars(json_encode($nome_cliente), ENT_QUOTES, 'UTF-8'); ?>, 'desbloqueio');" aria-label="Desbloquear sem conceder prazo de confiança" title="Desbloquear sem conceder prazo de confiança"><i class="fa-solid fa-lock-open" aria-hidden="true"></i><span class="connection-action-label">Desbloquear</span></a>
                                                                        <?php } else { ?>
                                                                        <a class="connection-diagnostic-btn is-manual-block" href="#" onclick="return mkaRunClientBlock(<?= htmlspecialchars(json_encode($uuid_cliente), ENT_QUOTES, 'UTF-8'); ?>, <?= htmlspecialchars(json_encode($nome_cliente), ENT_QUOTES, 'UTF-8'); ?>, 'bloqueio');" aria-label="Bloquear este cliente" title="Bloquear este cliente pelo MK-AUTH"><i class="fa-solid fa-lock" aria-hidden="true"></i><span class="connection-action-label">Bloquear</span></a>
                                                                        <?php } ?>
                                                                    </div>
                                                                </div>

                                                            </div>
                                                            <!-- <hr class="m-0 p-0 fw-bold"/> -->
                                                        <?php
                                                        $cont++;
                                                    }
                                                        ?>

                                                        <?php if (empty($disabledScope) && $canBulkBlockClients && $acesso_permitido) { ?>
                                                        <div class="mka-bulk-block-toolbar no_print" data-bulk-block-toolbar>
                                                            <button type="button" class="mka-bulk-select" data-bulk-select>Selecionar todos desta página</button>
                                                            <span data-bulk-selected aria-live="polite">0 selecionados</span>
                                                            <button type="button" class="mka-bulk-unlock" data-bulk-client-block="desbloqueio" data-native-block-url="../../executar_bloqueio.<?= htmlspecialchars($links_ext,ENT_QUOTES,'UTF-8'); ?>"><i class="fa-solid fa-lock-open" aria-hidden="true"></i> Desbloquear selecionados</button>
                                                            <button type="button" class="mka-bulk-lock" data-bulk-client-block="bloqueio" data-native-block-url="../../executar_bloqueio.<?= htmlspecialchars($links_ext,ENT_QUOTES,'UTF-8'); ?>"><i class="fa-solid fa-lock" aria-hidden="true"></i> Bloquear selecionados</button>
                                                        </div>
                                                        <?php } ?>
                                                        <div class='opcoes no_print' style='display:flex;align-items:center;flex-wrap:wrap;gap:8px'>
                                                            <button type="button" title="Prévia dos contratos selecionados" aria-label="Prévia dos contratos selecionados" style="border:0;background:transparent;color:#2563eb;padding:0;width:32px;height:32px;cursor:pointer;font-size:28px" onclick="var selected=this.form.querySelectorAll('.login_select:checked');if(!selected.length){alert('Selecione pelo menos um cliente para visualizar o contrato.');return;}var query=new URLSearchParams();selected.forEach(function(input){query.append('uuid[]',input.dataset.clientUuid);});mkaOpenContentModal('contract_preview.php?'+query.toString(),'Prévia dos contratos');"><i class="fa-solid fa-file-lines" aria-hidden="true"></i></button>

                                                            <input type='image' src='img/icon_menu_add_cliente.png' formaction='../../cliente_ins.<?= $links_ext; ?>' title='Adicionar Cliente' />

                                                            <input type='image' src='img/icon_menu_deletar.png' formaction='../../cliente_del.<?= $links_ext; ?>' title='Deletar Clientes' />
                                                            <input type='image' src='img/icon_menu_editar.png' formaction='../../clientes_upd.<?= $links_ext; ?>' title='Editar Clientes' />
                                                            <?php if (!empty($disabledScope) && $canActivateClients) { ?>
                                                            <button type="submit" class="client-activate-selected-icon" title="Ativar clientes selecionados" aria-label="Ativar clientes selecionados" style="border:0;background:transparent;color:#16a34a;padding:0;display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;cursor:pointer;font-size:28px;line-height:1" formaction="../../executar_ativacao.<?= htmlspecialchars($links_ext,ENT_QUOTES,'UTF-8'); ?>?acao=ativacao" formtarget="_self" onclick="if(!this.form.querySelector('.login_select:checked')){alert('Selecione pelo menos um cliente para ativar.');return false;}return confirm('Deseja ativar os clientes selecionados?');"><i class="fa-solid fa-power-off" aria-hidden="true"></i></button>
                                                            <?php } elseif (empty($disabledScope)) { ?>
                                                            <input type='image' src='img/icon_menu_desativar.png' formaction='../../cliente_onoff.<?= $links_ext; ?>' title='Desativar Clientes' />
                                                            <?php } ?>
                                                            
                                                            <input type='image' src='img/icon_menu_mapa.png' formaction='../../clientes_map.google.<?= $links_ext; ?>' title='Ver no Mapa' />
                                                            <input type='image' src='img/icon_menu_email2.png' formaction='../../send_cliente.<?= $links_ext; ?>' title='Enviar Mensagem' />
                                                            <?php if (empty($isMultiBusiness)) { ?><input type='image' src='img/icon_menu_reparar.png' formaction='../../reparar.<?= $links_ext; ?>' title='Reparar Clientes' /><?php } ?>

                                                        </div>



                                                        <?php
                                                        //$tot_resultados += $num_cli_adicional;

                                                        // $endtime = microtime(true);

                                                        // $tempo_sql = (($endtime - $starttime) * 1000);
                                                        // $tempo_sql = number_format($tempo_sql, 2);

                                                        // echo "<p class='no_print'><b>Tempo de Consulta no Banco de Dados:</b> $tempo_sql milissegundos</p>";

                                                        //echo "</table>";

                                                        $url = "?busca=$busca2&organizar=$organizar&num_registros=$registros_por_pagina&filtro=" . rawurlencode((string)$filtro);
                                                        if (!empty($disabledScope)) $url .= '&disabled_q=' . rawurlencode($disabledSearchTerm);




                                                        ?>
                                                        <br>
                                                        <nav class="">
                                                            <ul class="pagination d-flex flex-wrap justify-content-center lead">

                                                                <?php
                                                                if ($pc > 1) {
                                                                ?>
                                                                    <li class="page-item">
                                                                        <span class="page-link"><a href="<?= $url; ?>&pagina=<?= $anterior; ?>">Anterior</a> </span>
                                                                    </li>
                                                                    <?php
                                                                }

                                                                for ($i = 1; $i <= ceil($tot_paginas); $i++) {
                                                                    if ($pagina == $i) {
                                                                    ?>
                                                                        <li class="page-item active"><a class="page-link" href="<?= $url; ?>&pagina=<?= $i; ?>"><?= $i; ?></a></li>
                                                                    <?php
                                                                    } else {
                                                                    ?>
                                                                        <li class="page-item"><a class="page-link" href="<?= $url; ?>&pagina=<?= $i; ?>"><?= $i; ?></a></li>

                                                                    <?php
                                                                    }
                                                                }
                                                                if ($pc < $tot_paginas) {
                                                                    ?>
                                                                    <li class="page-item">
                                                                        <span class="page-link"><a href="<?= $url; ?>&pagina=<?= $proximo; ?>">Próxima</a> </span>
                                                                    </li>

                                                                <?php
                                                                }

                                                                ?>

                                                            </ul>
                                                        </nav>

                                                        </div>
</form>
