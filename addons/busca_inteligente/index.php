<?php
include('nav/header.php');
require_once __DIR__ . '/../shared/layout_mode.php';
require_once __DIR__ . '/../shared/search_performance.php';
// The session-bound diagnostic plan is authorized by performance_api.php, independently of client totals.
mka_perf_start($link,true);
// Multiempresas changes only the dashboard; both modes use the complete new search.
$isMultiBusiness = false;
require_once __DIR__ . '/../shared/client_update_audit.php';
require_once __DIR__ . '/../shared/manual_block_audit.php';
mka_client_audit_ensure_table(isset($link) ? $link : null);
mka_manual_block_audit_ensure_table(isset($link) ? $link : null);

if (mka_suite_get_layout_mode(isset($link) ? $link : null) === 'legado') {
    header('Location: ../busca_inteligente-legado/');
    exit;
}
?>

<body class="<?= $isMultiBusiness ? 'multi-business-search' : ''; ?>">

    <?php include('../../topo.php'); ?>
    <?php mka_suite_render_top_spacing_style($link); ?>

    <style>
        .multi-business-search .client-head { display:none; }
        .multi-business-search .multi-client-row { position:relative;display:grid;grid-template-columns:28px 42px minmax(0,1.35fr) minmax(0,1.45fr) minmax(0,.75fr) minmax(0,1.25fr);gap:12px;margin:0 0 12px;padding:16px 10px 10px;border:1px solid rgba(148,163,184,.18);border-radius:16px;overflow:hidden;font-size:.875em; }
        .multi-client-row::before { content:'';position:absolute;top:0;left:0;right:0;height:6px;background:#29313a; }
        .multi-client-row section { min-width:0;padding:10px 12px;border:1px solid rgba(148,163,184,.18);border-radius:10px;background:rgba(255,255,255,.58);box-shadow:inset 0 1px 0 rgba(255,255,255,.65);overflow-wrap:anywhere; }
        .multi-client-row.bg-light section { background:#f8fafc; }
        .multi-client-row.bg-body-secondary section { background:rgba(255,255,255,.52); }
        .multi-client-row section:nth-of-type(2),.multi-client-row section:nth-of-type(3) { text-align:center; }
        .multi-client-row h3,.multi-client-row h4 { margin:0 0 8px;font-size:inherit;font-weight:700; }
        .multi-client-row p { margin:4px 0; }
        .multi-status-col { text-align:center; }
        .multi-financial-alerts { display:flex;flex-direction:column;align-items:center;gap:8px;margin:8px 0; }
        .multi-financial-alerts > * { display:inline-flex;flex-direction:column;align-items:center;gap:2px; }
        .multi-financial-alerts .multi-alert-label { position:absolute;width:1px;height:1px;padding:0;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap; }
        .multi-name-col h3 { font-weight:400; }
        .multi-client-head { display:grid;grid-template-columns:28px 42px minmax(0,1.35fr) minmax(0,1.45fr) minmax(0,.75fr) minmax(0,1.25fr);gap:12px;align-items:center;padding:12px 10px;margin-bottom:6px;background:#29313a;color:#fff;border-radius:14px;text-align:center;font-size:.875em; }
        @media(min-width:1001px){.multi-client-row h4{display:none;}}
        @media(max-width:1000px){.multi-client-head{display:none;}}
        @media(max-width:1000px){.multi-business-search .multi-client-row{grid-template-columns:28px 42px minmax(0,1fr);}.multi-client-row section{grid-column:1 / -1;}.multi-client-row .multi-name-col{grid-column:3;}.multi-check-col{grid-column:1;}.multi-status-col{grid-column:2;}}
        .smart-toolbar { display:flex; align-items:center; justify-content:center; flex-wrap:wrap; gap:8px; margin:10px 15px 18px; padding:10px; border:1px solid #dbe5f0; border-radius:16px; background:#fff; box-shadow:0 10px 28px rgba(15,23,42,.06); }
        .smart-toolbar a { display:inline-flex; align-items:center; gap:7px; padding:9px 12px; border-radius:11px; color:#36506c; text-decoration:none; font-size:13px; font-weight:700; transition:background .18s ease,color .18s ease,transform .18s ease; }
        .smart-toolbar a:hover { background:#edf5ff; color:#1268db; transform:translateY(-1px); }
        .smart-toolbar a.is-active { background:#1268db; color:#fff; }
        .smart-toolbar i { font-size:16px; }
        .smart-search-form { margin:0 15px 8px; padding:12px; border:1px solid #dbe5f0; border-radius:16px; background:#fff; box-shadow:0 8px 22px rgba(15,23,42,.04); }
        .smart-search-form .form-control,
        .smart-search-form .form-select { border-color:#cbd8e8; border-radius:10px; }
        .smart-search-form .smart-search-button { border:0; border-radius:11px; background:#1268db; color:#fff; font-weight:700; box-shadow:none; }
        .smart-search-form .smart-search-button:hover { background:#0f5fc8; }
        .search-stat-grid { display:flex; flex-wrap:wrap; justify-content:center; gap:8px; width:calc(100% - 30px); margin:0 auto 14px; padding:12px; border:1px solid #d7e1eb; border-radius:16px; background:#f7f9fc; box-shadow:0 7px 20px rgba(15,23,42,.05); }
        .search-stat-card { --accent:#2563a8;--card-bg:#2563a8;position:relative;display:flex;flex:0 0 140px;height:92px;flex-direction:column;justify-content:space-between;align-items:stretch;overflow:hidden;padding:10px 11px;border:1px solid var(--accent);border-radius:12px;background:var(--card-bg);color:#fff;text-decoration:none;box-shadow:0 4px 10px rgba(15,23,42,.10);transition:transform .16s ease,box-shadow .16s ease,filter .16s ease; }
        .search-stat-card:hover { color:#fff;transform:translateY(-3px);filter:brightness(1.04);box-shadow:0 10px 22px rgba(15,23,42,.18); }
        .search-stat-card.is-selected { z-index:2;transform:translateY(-4px);filter:brightness(1.04) saturate(1.08);box-shadow:0 0 0 3px #fff,0 0 0 6px #155fc2,0 13px 25px rgba(21,95,194,.26); }
        .search-stat-icon { position:absolute;top:9px;right:9px;display:flex;align-items:center;justify-content:center;width:29px;height:29px;border-radius:8px;background:rgba(255,255,255,.19);color:inherit;font-size:14px; }
        .search-stat-content { display:flex;min-width:0;flex:1;flex-direction:column;justify-content:space-between;line-height:1.08; }.search-stat-label { order:-1;max-width:94px;margin:1px 0 8px;font-size:10px;font-weight:800;line-height:1.12;text-transform:uppercase; }
        .search-stat-number-row { display:flex;align-items:baseline;gap:4px;min-width:0;margin-top:auto;white-space:nowrap; }
        .search-stat-value { color:inherit;font-size:30px;font-weight:400;line-height:1;letter-spacing:-1px; }
        .search-stat-percent { flex:0 0 auto;color:inherit;font-size:11px;font-weight:800;line-height:1;letter-spacing:0;opacity:.96; }
        .search-stat-card.is-primary{--accent:#2472e8;--card-bg:linear-gradient(145deg,#438cff,#1763dc)}.search-stat-card.is-light{--accent:#cbd7e5;--card-bg:#fff;color:#15263a}.search-stat-card.is-info{--accent:#20abc5;--card-bg:linear-gradient(145deg,#48c9df,#20abc5)}.search-stat-card.is-observation{--accent:#67d99a;--card-bg:linear-gradient(145deg,#91e8b6,#69d99a);color:#075d35}.search-stat-card.is-danger{--accent:#e83b58;--card-bg:linear-gradient(145deg,#f35a70,#e83452)}.search-stat-card.is-warning{--accent:#efb400;--card-bg:linear-gradient(145deg,#ffd34d,#f5b900);color:#4d3900}.search-stat-card.is-success{--accent:#198f52;--card-bg:linear-gradient(145deg,#35a86d,#16854b)}.search-stat-card.is-dark{--accent:#202934;--card-bg:linear-gradient(145deg,#3d4651,#20262e)}.search-stat-card.is-outline-danger{--accent:#ef4960;--card-bg:#fff;color:#e42643}
        .search-stat-card.is-light:hover,.search-stat-card.is-light.is-selected{color:#15263a}.search-stat-card.is-observation:hover,.search-stat-card.is-warning:hover{color:inherit}.search-stat-card.is-outline-danger:hover,.search-stat-card.is-outline-danger.is-selected{color:#e42643}.search-stat-card.is-light .search-stat-icon{background:#edf2f7}.search-stat-card.is-outline-danger .search-stat-icon{background:#fff0f2}
        @media(max-width:1650px){.search-stat-card{flex-basis:132px}}@media(max-width:1200px){.search-stat-card{flex-basis:140px}}@media(max-width:560px){.search-stat-grid{width:calc(100% - 24px);padding:12px;box-sizing:border-box}.search-stat-card{flex-basis:calc(50% - 4px);min-width:0}}@media(max-width:350px){.search-stat-card{flex-basis:100%}}
        @media(max-width:560px){.search-stat-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));width:calc(100% - 16px);gap:6px;padding:8px;margin-bottom:10px;border-radius:12px}.search-stat-card{height:62px;min-height:0;padding:8px 9px;border-radius:9px;transform:none!important;box-shadow:0 2px 5px #0f172314}.search-stat-card.is-selected{box-shadow:0 0 0 2px #155fc2;z-index:1}.search-stat-label{font-size:9px;line-height:1.15;max-width:calc(100% - 24px);margin:0 0 5px}.search-stat-icon{width:22px;height:22px;top:6px;right:6px;border-radius:6px;font-size:11px}.search-stat-value{font-size:24px;letter-spacing:-.5px}.search-stat-percent{font-size:9px}.search-stat-number-row{gap:3px}}
        @media(max-width:575.98px){.smart-search-form{padding:9px;margin-inline:8px;border-radius:12px}.smart-search-form>.row{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:6px;margin:0}.smart-search-form>.row>div{grid-column:span 2;width:auto;padding:0;min-width:0}.smart-search-form>.row>div:first-child{grid-column:span 4}.smart-search-form .form-floating{height:46px!important;min-height:46px}.smart-search-form .form-control,.smart-search-form .form-select{height:46px!important;min-height:46px!important;font-size:16px;padding:18px 24px 3px 9px;border-radius:8px}.smart-search-form .form-floating>label{font-size:11px;padding:7px 9px;max-width:100%;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.smart-search-form .form-floating>.form-control:placeholder-shown:not(:focus)~label{font-size:12px;padding-top:13px;transform:none}.smart-search-form .form-floating>.form-select~label,.smart-search-form .form-floating>.form-control:focus~label,.smart-search-form .form-floating>.form-control:not(:placeholder-shown)~label{transform:scale(.85) translateY(-.35rem) translateX(.1rem)}.smart-search-form .smart-search-button{display:flex;align-items:center;justify-content:center;gap:5px;height:46px!important;min-height:46px;padding:6px;font-size:13px;border-radius:8px;white-space:nowrap}.smart-search-form .smart-search-button i{font-size:15px}}
        .manual-block-modal { position:fixed; inset:0; z-index:1120; display:flex; align-items:center; justify-content:center; padding:18px; background:rgba(15,23,42,.48); backdrop-filter:blur(4px); }
        .manual-block-modal[hidden] { display:none; }
        .manual-block-dialog { width:min(560px,100%); overflow:hidden; border:1px solid #d8e3ef; border-radius:18px; background:#fff; box-shadow:0 28px 80px rgba(15,23,42,.30); }
        .manual-block-head { display:flex; align-items:center; justify-content:space-between; padding:15px 18px; border-bottom:1px solid #e7edf4; color:#20364f; }
        .manual-block-head strong { font-size:16px; }.manual-block-close { width:32px; height:32px; border:0; border-radius:8px; background:#f1f5f9; color:#52667c; font-size:20px; }
        .manual-block-body { padding:18px; }.manual-block-client { margin:0 0 14px; color:#17324b; font-weight:750; }
        .manual-block-history { margin-bottom:15px; padding:13px 14px; border:1px solid #d9e4ef; border-radius:10px; background:#f6f9fc; color:#334e68; font-size:12px; line-height:1.5; }
        .manual-block-history[hidden] { display:none; }.manual-block-history strong { color:#17324b; }
        .manual-block-label { display:block; margin-bottom:7px; color:#29445f; font-size:13px; font-weight:750; }
        .manual-block-reason { width:100%; min-height:105px; resize:vertical; padding:11px 12px; border:1px solid #b9cadb; border-radius:9px; color:#17324b; font:inherit; }
        .manual-block-note { margin:9px 0 0; color:#687b90; font-size:11px; line-height:1.4; }
        .manual-block-actions { display:flex; justify-content:flex-end; gap:8px; padding:14px 18px; border-top:1px solid #e7edf4; background:#f8fafc; }
        .manual-block-actions button { padding:9px 14px; border:1px solid #cbd8e8; border-radius:8px; background:#fff; color:#29445f; font-weight:700; }
        .manual-block-actions .is-submit { border-color:#b42323; background:#b42323; color:#fff; }.manual-block-actions .is-submit.is-unlock { border-color:#15803d; background:#15803d; }
        .client-score { display:inline-flex; align-items:center; gap:5px; min-width:70px; padding:3px 9px 3px 7px; border:1px solid #d8e2ed; border-radius:999px; background:rgba(255,255,255,.82); color:#24364a; font:inherit; font-size:11px; font-weight:700; line-height:1.35; vertical-align:middle; box-shadow:0 1px 2px rgba(15,23,42,.04); cursor:pointer; }
        .client-score:hover { border-color:#9bb5d1; background:#fff; box-shadow:0 3px 9px rgba(15,23,42,.09); }
        .client-score::before { content:""; width:6px; height:6px; flex:0 0 6px; border-radius:50%; background:#94a3b8; }
        .client-score.is-critical::before { background:#e5484d; }
        .client-score.is-low::before { background:#f06a35; }
        .client-score.is-attention::before { background:#e9a400; }
        .client-score.is-regular::before { background:#d1a400; }
        .client-score.is-good::before { background:#20a66a; }
        .client-score.is-excellent::before { background:#07834f; }
        .client-score-trophy { color:#c69214; font-size:10px; }
        .score-modal { position:fixed; inset:0; z-index:1090; display:flex; align-items:center; justify-content:center; padding:18px; background:rgba(15,23,42,.36); backdrop-filter:blur(3px); }
        .score-modal[hidden] { display:none; }
        .score-modal-card { width:min(460px,100%); overflow:hidden; border:1px solid #d8e3ef; border-radius:18px; background:#fff; box-shadow:0 24px 70px rgba(15,23,42,.23); }
        .score-modal-head { display:flex; align-items:center; justify-content:space-between; padding:16px 18px; border-bottom:1px solid #e7edf4; }
        .score-modal-head h2 { margin:0; color:#20364f; font-size:16px; font-weight:750; }
        .score-modal-close { border:0; border-radius:8px; background:#f1f5f9; color:#52667c; font-size:20px; line-height:28px; width:32px; height:32px; }
        .score-modal-body { padding:20px; }
        .score-modal-client { margin:0 0 18px; color:#20364f; font-weight:700; text-align:center; overflow-wrap:anywhere; }
        .score-modal-value { display:flex; align-items:baseline; justify-content:center; gap:7px; margin-bottom:18px; color:#20364f; }
        .score-modal-value strong { font-size:34px; line-height:1; }
        .score-history-label { margin-bottom:9px; color:#687b90; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; }
        .score-history-dots { display:flex; flex-wrap:wrap; gap:7px; min-height:14px; padding:14px; border:1px solid #e3eaf2; border-radius:12px; background:#f8fafc; }
        .score-history-dot { width:11px; height:11px; border-radius:50%; box-shadow:0 0 0 2px #fff; }
        .score-history-dot.is-late { background:#e5484d; }.score-history-dot.is-ontime { background:#94a3b8; }.score-history-dot.is-early { background:#20c963; }
        .score-history-empty { color:#8494a7; font-size:12px; }
        .score-history-legend { display:flex; flex-wrap:wrap; gap:12px; margin-top:12px; color:#607286; font-size:11px; }
        .score-history-legend span { display:inline-flex; align-items:center; gap:5px; }.score-history-legend i { width:8px; height:8px; border-radius:50%; }
        .trust-unlock-modal { position:fixed; inset:0; z-index:1095; display:flex; align-items:center; justify-content:center; padding:18px; background:rgba(15,23,42,.42); backdrop-filter:blur(4px); }
        .trust-unlock-modal[hidden] { display:none; }
        .trust-unlock-card { width:min(520px,100%); overflow:hidden; border:1px solid #d8e3ef; border-radius:18px; background:#fff; box-shadow:0 24px 70px rgba(15,23,42,.26); }
        .trust-unlock-head { display:flex; align-items:center; justify-content:space-between; padding:14px 16px; border-bottom:1px solid #e7edf4; }
        .trust-unlock-head strong { color:#20364f; font-size:15px; }
        .trust-unlock-close { width:32px; height:32px; border:0; border-radius:8px; background:#f1f5f9; color:#52667c; font-size:20px; line-height:28px; }
        .trust-unlock-frame { display:block; width:100%; height:560px; border:0; background:#fff; }
        .content-view-modal { position:fixed; inset:0; z-index:1100; display:flex; align-items:center; justify-content:center; padding:18px; background:rgba(15,23,42,.48); backdrop-filter:blur(4px); }
        .content-view-modal[hidden] { display:none; }
        .content-view-card { display:flex; flex-direction:column; width:min(1120px,100%); height:min(860px,calc(100vh - 36px)); overflow:hidden; border:1px solid #d8e3ef; border-radius:18px; background:#fff; box-shadow:0 28px 80px rgba(15,23,42,.30); }
        .content-view-head { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:12px 16px; border-bottom:1px solid #e7edf4; background:#fff; }
        .content-view-head strong { color:#20364f; font-size:15px; }
        .content-view-head-actions { display:flex; align-items:center; justify-content:flex-end; gap:8px; margin-left:auto; }
        .content-view-action { display:inline-flex; align-items:center; gap:6px; height:34px; padding:0 11px; border:1px solid #cbd8e8; border-radius:9px; background:#f8fafc; color:#29445f; font-size:12px; font-weight:700; cursor:pointer; }
        .content-view-action:hover { border-color:#8fb5e2; background:#edf5ff; color:#1268db; }
        .content-view-action.is-primary { border-color:#1268db; background:#1268db; color:#fff; }
        .content-view-action[hidden] { display:none; }
        .content-view-close { width:34px; height:34px; border:0; border-radius:9px; background:#f1f5f9; color:#52667c; font-size:21px; line-height:30px; cursor:pointer; }
        .content-view-frame { display:block; width:100%; flex:1; min-height:0; border:0; background:#eef3f8; }
        .smart-state-toast-stack { position:fixed; bottom:24px; left:50%; transform:translateX(-50%); z-index:1085; width:min(900px,calc(100vw - 28px)); display:flex; flex-direction:column; gap:10px; pointer-events:none; }
        .smart-state-toast { position:relative; display:flex; align-items:center; gap:10px; padding:10px 44px 10px 12px; border:1px solid #0f5dcc; border-left:5px solid #0b4fae; border-radius:999px; background:linear-gradient(135deg,#2478e9 0%,#1264d6 100%); box-shadow:0 16px 38px rgba(18,100,214,.30); color:#fff; pointer-events:auto; animation:smartStateToastIn .25s ease both; }
        .smart-state-toast.is-action-blocked { border-color:#b91c1c; border-left-color:#7f1d1d; background:linear-gradient(135deg,#ef4444 0%,#dc2626 100%); box-shadow:0 16px 38px rgba(220,38,38,.30); }
        .smart-state-toast.is-action-unlocked { border-color:#15803d; border-left-color:#14532d; background:linear-gradient(135deg,#22a95b 0%,#168447 100%); box-shadow:0 16px 38px rgba(22,132,71,.30); }
        .smart-state-toast.is-action-trust { border-color:#d69e00; border-left-color:#a16207; background:linear-gradient(135deg,#facc15 0%,#eab308 100%); box-shadow:0 16px 38px rgba(234,179,8,.30); color:#3f3000; }
        .smart-state-toast.is-action-trust .smart-state-toast-label,.smart-state-toast.is-action-trust .smart-state-toast-title,.smart-state-toast.is-action-trust .smart-state-toast-meta { color:#3f3000; }
        .smart-state-toast.is-action-trust .smart-state-toast-label { color:rgba(63,48,0,.72); }
        .smart-state-toast.is-action-trust .smart-state-toast-icon { color:#3f3000; background:rgba(255,255,255,.30); }
        .smart-state-toast-icon { display:flex; align-items:center; justify-content:center; width:34px; height:34px; flex:0 0 34px; border-radius:50%; background:rgba(255,255,255,.18); box-shadow:inset 0 0 0 1px rgba(255,255,255,.22); color:#fff; font-size:15px; }
        .smart-state-toast-content { min-width:0; flex:1; display:grid; grid-template-columns:minmax(210px,1.2fr) minmax(240px,1fr) auto; align-items:center; gap:10px 20px; }.smart-state-identity{min-width:0;overflow:hidden}.smart-state-context{display:flex;align-items:center;gap:12px;min-width:0;overflow:hidden}.smart-state-toast-label { color:rgba(255,255,255,.78); font-size:9px; font-weight:800; letter-spacing:.07em; text-transform:uppercase; white-space:nowrap; }.smart-state-toast-title { display:block;max-width:100%;overflow:hidden;text-overflow:ellipsis;margin:0; color:#fff; font-size:13px; font-weight:750; white-space:nowrap; }.smart-state-toast-description { margin:0; color:#fff; font-size:10px; white-space:nowrap; }
        .smart-state-toast-meta { display:flex; width:100%; flex-direction:column; align-items:flex-start; flex-wrap:nowrap; gap:2px; color:#fff; font-size:10px; white-space:nowrap; overflow:hidden; }.smart-state-toast-meta span { display:flex; align-items:center; gap:6px; width:100%; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }.smart-state-toast-meta span i{flex:0 0 auto}
        .smart-state-connection { display:inline-flex; align-items:center; gap:6px; margin:0; padding:5px 9px; border-radius:999px; background:rgba(255,255,255,.94); color:#174a83; font-size:9px; font-weight:750; text-transform:uppercase; white-space:nowrap; }
        .smart-state-connection.is-online { background:#16a34a; color:#fff; }
        .smart-state-connection.is-offline { background:#475569; color:#fff; }
        .smart-state-connection.is-disconnected { background:#f59e0b; color:#fff; }
        .smart-state-toast-close { color:rgba(255,255,255,.82)!important; }.smart-state-toast-close:hover { color:#fff!important; background:rgba(255,255,255,.12)!important; }
        .smart-state-toast-close { position:absolute; top:7px; right:8px; width:27px; height:27px; border:0; border-radius:8px; background:transparent; color:#8290a4; font-size:18px; }.smart-state-toast-close:hover { background:#edf2f7;color:#334155; }
        @keyframes smartStateToastIn { from { opacity:0; transform:translateY(-10px); } to { opacity:1; transform:none; } }
        @media(max-width:760px){.smart-state-toast-stack{bottom:12px;width:calc(100vw - 20px)}.smart-state-toast{border-radius:18px;align-items:flex-start}.smart-state-toast-content{display:flex;align-items:flex-start;flex-wrap:wrap;justify-content:flex-start;gap:6px 10px}.smart-state-identity{width:100%}.smart-state-context{flex-wrap:wrap}.smart-state-toast-description{white-space:normal;width:100%}}
        @media (max-width:575.98px) { .smart-toolbar span { display:none; } .smart-toolbar { margin-inline:8px; } .smart-search-form { margin-inline:8px; } .content-view-modal{padding:8px}.content-view-card{height:calc(100vh - 16px);border-radius:14px}.content-view-head{padding:9px 10px;gap:6px}.content-view-head strong{max-width:145px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.content-view-action{width:34px;padding:0;justify-content:center}.content-view-action span{display:none}.content-view-head-actions{gap:5px} }
    @media(max-width:575.98px){.content-view-modal{height:100dvh;max-height:100dvh;box-sizing:border-box}.content-view-card{height:calc(100dvh - 16px)!important;max-height:calc(100dvh - 16px);min-height:0}.content-view-head{flex:0 0 auto}.content-view-frame{height:0;flex:1 1 0;min-height:0}}

@media(min-width:576px){.smart-search-form{padding:8px 10px}.smart-search-form .form-floating,.smart-search-form .form-control,.smart-search-form .form-select{height:44px!important;min-height:44px!important}.smart-search-form .form-control,.smart-search-form .form-select{font-size:14px;padding:17px 28px 3px 11px}.smart-search-form .form-floating>label{font-size:12px;padding:8px 11px}.smart-search-form .form-floating>.form-control:placeholder-shown:not(:focus)~label{padding-top:11px;transform:none}.smart-search-form .form-floating>.form-select~label,.smart-search-form .form-floating>.form-control:focus~label,.smart-search-form .form-floating>.form-control:not(:placeholder-shown)~label{transform:scale(.85) translateY(-.45rem) translateX(.1rem)}.smart-search-form .smart-search-button{height:44px!important;min-height:44px!important;padding:7px 12px;font-size:16px}}
</style>

    <?php require_once __DIR__.'/../shared/support_navigation.php';mka_support_navigation($link,$Manifest,(string)$usuario_logado,'home'); ?>

    <div class="score-modal no_print" id="clientScoreModal" hidden role="dialog" aria-modal="true" aria-labelledby="clientScoreModalTitle">
        <div class="score-modal-card">
            <div class="score-modal-head"><h2 id="clientScoreModalTitle">Detalhes do Score</h2><button type="button" class="score-modal-close" aria-label="Fechar">&times;</button></div>
            <div class="score-modal-body">
                <p class="score-modal-client" id="clientScoreModalName"></p>
                <div class="score-modal-value"><strong id="clientScoreModalValue">0</strong></div>
                <div class="score-history-label">Histórico dos últimos pagamentos</div>
                <div class="score-history-dots" id="clientScoreHistory"></div>
                <div class="score-history-legend"><span><i style="background:#e5484d"></i>Em atraso</span><span><i style="background:#94a3b8"></i>No vencimento</span><span><i style="background:#20c963"></i>Antecipado</span></div>
            </div>
        </div>
    </div>
    <div class="trust-unlock-modal no_print" id="trustUnlockModal" hidden role="dialog" aria-modal="true" aria-labelledby="trustUnlockModalTitle">
        <div class="trust-unlock-card">
            <div class="trust-unlock-head"><strong id="trustUnlockModalTitle">Desbloqueio de Confiança</strong><button type="button" class="trust-unlock-close" aria-label="Fechar">&times;</button></div>
            <iframe class="trust-unlock-frame" id="trustUnlockFrame" title="Desbloqueio de Confiança"></iframe>
        </div>
    </div>
    <div class="content-view-modal no_print" id="contentViewModal" hidden role="dialog" aria-modal="true" aria-labelledby="contentViewModalTitle">
        <div class="content-view-card">
            <div class="content-view-head"><strong id="contentViewModalTitle">Detalhes do cliente</strong><div class="content-view-head-actions"><button type="button" class="content-view-action" id="contentViewPhoto" hidden><i class="bi bi-camera-fill"></i><span>Trocar foto</span></button><button type="button" class="content-view-action" id="contentViewPrint" hidden><i class="bi bi-printer-fill"></i><span>Imprimir</span></button><button type="button" class="content-view-action is-primary" id="contentViewPdf" hidden><i class="bi bi-file-earmark-pdf-fill"></i><span>Baixar PDF</span></button><button type="button" class="content-view-close" aria-label="Fechar">&times;</button><input type="file" id="contentViewPhotoFile" accept="image/jpeg,image/png,image/webp" hidden></div></div>
            <iframe class="content-view-frame" id="contentViewFrame" title="Conteúdo do cliente"></iframe>
        </div>
    </div>
    <div class="manual-block-modal no_print" id="manualBlockModal" hidden role="dialog" aria-modal="true" aria-labelledby="manualBlockModalTitle">
        <form class="manual-block-dialog" id="manualBlockForm">
            <div class="manual-block-head"><strong id="manualBlockModalTitle">Bloquear cliente</strong><button type="button" class="manual-block-close" aria-label="Fechar">&times;</button></div>
            <div class="manual-block-body">
                <p class="manual-block-client" id="manualBlockClient"></p>
                <div class="manual-block-history" id="manualBlockHistory" hidden></div>
                <div class="manual-block-history" id="manualBlockForecast" hidden aria-live="polite"></div>
                <label class="manual-block-label" for="manualBlockReason" id="manualBlockReasonLabel">Motivo do bloqueio</label>
                <textarea class="manual-block-reason" id="manualBlockReason" maxlength="2000" required placeholder="Descreva o motivo desta operação"></textarea>
                <p class="manual-block-note" id="manualBlockNote">Se o financeiro estiver em dia, o sistema pode desbloquear automaticamente. Para manter o bloqueio, confira Op&#231;&#245;es &gt; Recursos de sistema.</p>
            </div>
            <div class="manual-block-actions"><button type="button" class="manual-block-cancel">Cancelar</button><button type="submit" class="is-submit" id="manualBlockSubmit">Confirmar bloqueio</button></div>
        </form>
    </div>
    <script src="../shared/block_forecast.js?v=20261013-2"></script>
    <script>
    (function () {
        var modal=document.getElementById('manualBlockModal'), form=document.getElementById('manualBlockForm');
        var title=document.getElementById('manualBlockModalTitle'), client=document.getElementById('manualBlockClient'), history=document.getElementById('manualBlockHistory');
        var label=document.getElementById('manualBlockReasonLabel'), reason=document.getElementById('manualBlockReason'), note=document.getElementById('manualBlockNote'), submit=document.getElementById('manualBlockSubmit');
        var waiting=false, current=null;
        function escapeHtml(value){var node=document.createElement('div');node.textContent=value==null?'':String(value);return node.innerHTML;}
        function closeModal(){if(waiting)return;modal.hidden=true;reason.value='';current=null;document.body.style.overflow='';}
        window.mkaRunClientBlock = function (uuid, name, action) {
            var isUnlock = action === 'desbloqueio';
            current={uuid:uuid,name:name,action:action};submit.disabled=false;title.textContent=isUnlock?'Desbloquear cliente':'Bloquear cliente';client.textContent=name;
            label.textContent=isUnlock?'Motivo do desbloqueio':'Motivo do bloqueio';submit.textContent=isUnlock?'Confirmar desbloqueio':'Confirmar bloqueio';submit.classList.toggle('is-unlock',isUnlock);
            note.textContent=isUnlock?"Para liberar por um prazo sem novo bloqueio por atraso, utilize o desbloqueio de confian\u00e7a.":"Se o financeiro estiver em dia, o sistema pode desbloquear automaticamente. Para manter o bloqueio, confira Op\u00e7\u00f5es > Recursos de sistema.";
            history.hidden=true;history.innerHTML='';modal.hidden=false;document.body.style.overflow='hidden';reason.focus();
            window.mkaLoadBlockForecast(uuid,document.getElementById('manualBlockForecast'));
            if(isUnlock){fetch('client_manual_block_audit.php?uuid='+encodeURIComponent(uuid),{credentials:'same-origin',cache:'no-store'}).then(function(r){return r.json();}).then(function(data){if(!current||current.uuid!==uuid)return;if(data.ok&&data.block){history.innerHTML='<strong>Registro do bloqueio</strong><br><b>Motivo:</b> '+escapeHtml(data.block.motivo)+'<br><b>Data:</b> '+escapeHtml(data.block.criado_em)+'<br><b>Usuário:</b> '+escapeHtml(data.block.usuario);history.hidden=false;}else{history.innerHTML='';history.hidden=true;}}).catch(function(){history.innerHTML='';history.hidden=true;});}
            return false;
        };
        form.addEventListener('submit',function(event){
            event.preventDefault();if(!current||!reason.value.trim()||waiting)return;submit.disabled=true;waiting=true;current.reason=reason.value.trim();note.textContent='Processando a operação e registrando o histórico...';
            var nativeUrl='../../executar_bloqueio<?= $ext_mk; ?>?acao='+encodeURIComponent(current.action)+'&uuid_cliente='+encodeURIComponent(current.uuid);
            var body=new URLSearchParams();body.set('uuid',current.uuid);body.set('action',current.action);body.set('reason',current.reason);
            function readResult(response){return response.json().then(function(data){if(!response.ok||!data.ok)throw new Error(data.message||'Não foi possível confirmar a operação.');return data;});}
            function postAudit(){return fetch('client_manual_block_audit.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body:body.toString()}).then(readResult);}
            fetch('client_manual_block_audit.php?uuid='+encodeURIComponent(current.uuid),{credentials:'same-origin',cache:'no-store'}).then(readResult).then(function(data){body.set('csrf',data.csrf);return postAudit();}).then(function(){return fetch(nativeUrl,{credentials:'same-origin',cache:'no-store'});}).then(function(response){if(!response.ok)throw new Error('Falha ao executar a operação nativa.');return response.text();}).then(function(text){if(/acesso negado/i.test(text))throw new Error('A sessão não possui permissão para executar esta operação.');body.set('phase','confirm');return postAudit();}).then(function(){window.location.reload();}).catch(function(error){waiting=false;submit.disabled=false;note.textContent=error.message||'Não foi possível concluir a operação.';});
        });
        modal.querySelector('.manual-block-close').addEventListener('click',closeModal);modal.querySelector('.manual-block-cancel').addEventListener('click',closeModal);
        modal.addEventListener('click',function(event){if(event.target===modal)closeModal();});document.addEventListener('keydown',function(event){if(event.key==='Escape'&&!modal.hidden&&!waiting)closeModal();});
    }());
    </script>
    <script>
    (function () {
        var modal = document.getElementById('clientScoreModal');
        var value = document.getElementById('clientScoreModalValue');
        var clientName = document.getElementById('clientScoreModalName');
        var history = document.getElementById('clientScoreHistory');
        function addDots(total, cssClass, title) {
            for (var i = 0; i < total; i++) { var dot = document.createElement('span'); dot.className = 'score-history-dot ' + cssClass; dot.title = title; history.appendChild(dot); }
        }
        function closeModal() { modal.hidden = true; document.body.style.overflow = ''; }
        document.addEventListener('click', function (event) {
            var trigger = event.target.closest('.client-score');
            if (trigger) {
                event.preventDefault(); history.innerHTML = ''; value.textContent = trigger.getAttribute('data-score') || '0';
                clientName.textContent = trigger.getAttribute('data-client-name') || '';
                addDots(parseInt(trigger.getAttribute('data-late') || '0', 10), 'is-late', 'Título pago em atraso');
                addDots(parseInt(trigger.getAttribute('data-ontime') || '0', 10), 'is-ontime', 'Título pago no vencimento');
                addDots(parseInt(trigger.getAttribute('data-early') || '0', 10), 'is-early', 'Título pago antecipadamente');
                if (!history.children.length) history.innerHTML = '<span class="score-history-empty">Ainda não há pagamentos no histórico.</span>';
                modal.hidden = false; document.body.style.overflow = 'hidden'; return;
            }
            if (event.target === modal || event.target.closest('.score-modal-close')) closeModal();
        });
        document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && !modal.hidden) closeModal(); });
    }());
    </script>
    <script>
    (function () {
        var modal=document.getElementById('trustUnlockModal'), frame=document.getElementById('trustUnlockFrame');
        function closeModal(){modal.hidden=true;frame.removeAttribute('src');document.body.style.overflow='';}
        window.mkaOpenTrustUnlock=function(login){frame.src='teste_obs.php?embed=1&login='+encodeURIComponent(login||'');modal.hidden=false;document.body.style.overflow='hidden';return false;};
        modal.querySelector('.trust-unlock-close').addEventListener('click',closeModal);
        modal.addEventListener('click',function(event){if(event.target===modal)closeModal();});
        window.addEventListener('message',function(event){
            if(!event.data||typeof event.data!=='object')return;
            if(event.data.type==='mka-trust-unlock-close')closeModal();
            if(event.data.type==='mka-trust-unlock-success'){closeModal();window.setTimeout(function(){window.location.reload();},350);}
        });
        document.addEventListener('keydown',function(event){if(event.key==='Escape'&&!modal.hidden)closeModal();});
    }());
    </script>
    <script>
    (function () {
        var modal=document.getElementById('contentViewModal'), frame=document.getElementById('contentViewFrame'), title=document.getElementById('contentViewModalTitle');
        var photoBtn=document.getElementById('contentViewPhoto'), printBtn=document.getElementById('contentViewPrint'), pdfBtn=document.getElementById('contentViewPdf'), photoFile=document.getElementById('contentViewPhotoFile'), clientUuid='', connectionsPromise=Promise.resolve();
        function closeModal(){modal.hidden=true;frame.removeAttribute('src');clientUuid='';photoBtn.hidden=printBtn.hidden=pdfBtn.hidden=true;document.body.style.overflow='';}
        function clean(value){var node=document.createElement('div');node.textContent=value==null?'':String(value);return node.innerHTML;}
        function injectConnections(doc,payload){if(doc.getElementById('mka-last-connections'))return;var items=payload&&payload.items?payload.items:[],rows='';items.forEach(function(item,index){rows+='<tr><td>'+(index+1)+'</td><td>'+clean(item.ip)+'</td><td>'+clean(item.start)+'</td><td>'+clean(item.end)+'</td><td>'+clean(item.mac)+'</td></tr>';});if(!rows)rows='<tr><td colspan="5">Nenhuma conexão encontrada.</td></tr>';var section=doc.createElement('section');section.id='mka-last-connections';section.className='mka-last-connections';section.innerHTML='<div class="mka-connections-title">Últimas 5 conexões do cliente</div><table><thead><tr><th>#</th><th>IP</th><th>Início</th><th>Fim</th><th>MAC</th></tr></thead><tbody>'+rows+'</tbody></table>';doc.body.appendChild(section);}
        function loadRecentConnections(doc){if(!clientUuid)return Promise.resolve();connectionsPromise=fetch('client_connections.php?uuid='+encodeURIComponent(clientUuid),{credentials:'same-origin',cache:'no-store'}).then(function(response){if(!response.ok)throw new Error('Falha ao consultar conexões.');return response.json();}).then(function(payload){if(payload.ok)injectConnections(doc,payload);}).catch(function(){injectConnections(doc,{items:[]});});return connectionsPromise;}
        function applyClientReportLayout(){try{var doc=frame.contentDocument;if(!doc)return;if(clientUuid&&!doc.getElementById('mka-client-report-layout')){var style=document.createElement('link');style.id='mka-client-report-layout';style.rel='stylesheet';style.href='/admin/addons/busca_inteligente/client_pdf.css?v=8';doc.head.appendChild(style);var zoom=document.createElement('style');zoom.id='mka-client-report-screen-zoom';zoom.textContent='@media screen{html,body{font-size:1.05rem!important;line-height:1.4!important}td,th{font-size:1rem!important;padding:.45rem .65rem!important}h1{font-size:2.15rem!important}h2{font-size:1.65rem!important}h3,h4{font-size:1.25rem!important}}';doc.head.appendChild(zoom);}Array.prototype.forEach.call(doc.images,function(img){if(/img_nao_disp\.gif(?:\?|$)/i.test(img.src||'')){img.src='/mkfiles/logo.jpg';img.alt='Logo do provedor';img.style.objectFit='contain';}});loadRecentConnections(doc);}catch(e){}}
        window.mkaOpenContentModal=function(url,modalTitle){var parsed=new URL(String(url||''),document.baseURI),isReport=/\/cliente_info\.(?:hhvm|php)$/.test(parsed.pathname);clientUuid=isReport?(parsed.searchParams.get('cliente')||''):'';var isClient=clientUuid!=='';title.textContent=modalTitle||'Detalhes';photoBtn.hidden=printBtn.hidden=pdfBtn.hidden=!isClient;frame.src=url;modal.hidden=false;document.body.style.overflow='hidden';return false;};
        window.mkaOpenRepairDiagnostic=function(login,clientName){
            clientUuid='';photoBtn.hidden=printBtn.hidden=pdfBtn.hidden=true;
            title.textContent='Diagnóstico da conexão — '+(clientName||login);
            frame.name='mkaRepairDiagnosticFrame';frame.src='client_diagnostic.php?login='+encodeURIComponent(login||'');modal.hidden=false;document.body.style.overflow='hidden';return false;
        };
        frame.addEventListener('load',applyClientReportLayout);
        frame.addEventListener('load',function(){
            try {
                var url=new URL(frame.src,document.baseURI);
                if(url.origin===window.location.origin&&/\/contract_preview\.php$/.test(url.pathname)&&frame.contentDocument&&frame.contentDocument.title){
                    title.textContent=frame.contentDocument.title;
                }
            } catch(error) {}
        });
        printBtn.addEventListener('click',function(){try{frame.contentWindow.focus();frame.contentWindow.print();}catch(e){window.alert('Não foi possível abrir a impressão.');}});
        pdfBtn.addEventListener('click',function(){if(!clientUuid)return;pdfBtn.disabled=true;var downloadName='dados_cliente.pdf';Promise.resolve(connectionsPromise).catch(function(){}).then(function(){var doc=frame.contentDocument;if(!doc||!doc.documentElement)throw new Error('As informações do cliente ainda não carregaram.');var data=new FormData();data.append('uuid',clientUuid);data.append('report_html','<!DOCTYPE html>\n'+doc.documentElement.outerHTML);return fetch('client_pdf.php',{method:'POST',credentials:'same-origin',body:data});}).then(function(response){var type=(response.headers.get('Content-Type')||'').toLowerCase(),disposition=response.headers.get('Content-Disposition')||'',nameMatch=disposition.match(/filename\*=UTF-8''([^;]+)|filename="?([^";]+)"?/i);if(nameMatch){try{downloadName=decodeURIComponent(nameMatch[1]||nameMatch[2]);}catch(e){downloadName=nameMatch[1]||nameMatch[2];}}if(!response.ok||type.indexOf('application/pdf')===-1)return response.text().then(function(message){var clean=document.createElement('div');clean.innerHTML=message;throw new Error(clean.textContent.trim()||'Não foi possível gerar o PDF.');});return response.blob();}).then(function(blob){if(blob.size<500)throw new Error('O servidor não retornou um PDF válido.');var url=URL.createObjectURL(blob),anchor=document.createElement('a');anchor.href=url;anchor.download=downloadName;document.body.appendChild(anchor);anchor.click();anchor.remove();window.setTimeout(function(){URL.revokeObjectURL(url);},2000);}).catch(function(error){window.alert(error.message||'Não foi possível gerar o PDF.');}).then(function(){pdfBtn.disabled=false;});});
        photoBtn.addEventListener('click',function(){photoFile.value='';photoFile.click();});
        photoFile.addEventListener('change',function(){if(!clientUuid||!photoFile.files||!photoFile.files[0])return;var data=new FormData();data.append('uuid',clientUuid);data.append('foto',photoFile.files[0]);photoBtn.disabled=true;fetch('client_photo.php',{method:'POST',credentials:'same-origin',body:data}).then(function(r){return r.json();}).then(function(result){if(!result.ok)throw new Error(result.message||'Falha ao trocar a foto.');frame.contentWindow.location.reload();}).catch(function(error){window.alert(error.message||'Falha ao trocar a foto.');}).then(function(){photoBtn.disabled=false;});});
        modal.querySelector('.content-view-close').addEventListener('click',closeModal);
        modal.addEventListener('click',function(event){if(event.target===modal)closeModal();});
        window.addEventListener('message',function(event){
            if(!event.data||typeof event.data!=='object')return;
            if(event.data.type==='mka-content-modal-close')closeModal();
            if(event.data.type==='mka-content-modal-refresh'){closeModal();window.setTimeout(function(){window.location.reload();},250);}
        });
        document.addEventListener('keydown',function(event){if(event.key==='Escape'&&!modal.hidden)closeModal();});
    }());
    </script>

    <div class="smart-state-toast-stack no_print" id="smartStateToastStack" aria-live="polite"></div>
    <script>
    (function () {
        var stack = document.getElementById('smartStateToastStack');
        function clean(value) { var node=document.createElement('div'); node.textContent=value == null ? '' : String(value); return node.innerHTML; }
        function showStateToast(data) {
            var storageKey='smart-search-state-toast-'+data.id;
            if (!data.id || sessionStorage.getItem(storageKey)) return;
            sessionStorage.setItem(storageKey,'1');
            var state=data.connection_state || 'offline';
            var icon=state==='online'?'bi-wifi':(state==='disconnected'?'bi-wifi-off':'bi-circle-fill');
            var item=document.createElement('div'); item.className='smart-state-toast is-action-'+clean(data.action_style || 'unlocked');
            item.innerHTML='<button type="button" class="smart-state-toast-close" aria-label="Fechar">&times;</button>'+
                '<span class="smart-state-toast-icon"><i class="'+clean(data.icon || 'bi bi-info-circle-fill')+'"></i></span><div class="smart-state-toast-content">'+
                '<div class="smart-state-identity"><span class="smart-state-toast-label">'+clean(data.label)+'</span><p class="smart-state-toast-title">'+clean(data.name)+'</p></div>'+
                '<div class="smart-state-context"><div class="smart-state-toast-meta"><span><i class="bi bi-person-badge"></i>'+clean(data.login)+'</span><span><i class="bi bi-clock"></i>'+clean(data.formatted_time)+'</span></div></div>'+
                '<div class="smart-state-connection is-'+clean(state)+'"><i class="bi '+icon+'"></i>'+clean(data.connection_label)+'</div></div>';
            stack.prepend(item);
            item.querySelector('.smart-state-toast-close').onclick=function(){item.remove();};
            window.setTimeout(function(){if(item.parentNode)item.remove();},9000);
        }
        function fetchStateEvents(){
            fetch('../dashboard/session_events.php',{credentials:'same-origin',cache:'no-store'}).then(function(response){return response.json();}).then(function(payload){
                if(!payload || payload.enabled!==true || !Array.isArray(payload.events))return;
                payload.events.slice().reverse().forEach(function(eventData){if(eventData.type==='client-state')showStateToast(eventData);});
            }).catch(function(){});
        }
        function hideLegacyNotice(root){
            if(!root || root.nodeType!==1)return; var selector='.notification,.toast,.toastify,.snackbar,.alert-info,[id*="snackbar"]'; var items=[];
            if(root.matches&&root.matches(selector))items.push(root); if(root.querySelectorAll)items=items.concat(Array.prototype.slice.call(root.querySelectorAll(selector)));
            items.forEach(function(item){var message=(item.textContent||'').replace(/\s+/g,' ').trim();if(/login\s+\S+\s+(?:des)?bloqueado\s+por/i.test(message))item.style.display='none';});
        }
        hideLegacyNotice(document.body); new MutationObserver(function(records){records.forEach(function(record){Array.prototype.forEach.call(record.addedNodes||[],hideLegacyNotice);});}).observe(document.body,{childList:true,subtree:true});
        fetchStateEvents(); window.setInterval(fetchStateEvents,10000);
    }());
    </script>

   
    <?php

    $create_table_busca_inteligente_cfg = mysqli_query($link, "CREATE TABLE IF NOT EXISTS busca_inteligente_cfg (
            id int NOT NULL AUTO_INCREMENT,
            num_conexoes INT NOT NULL,
            tempo_queda INT NOT NULL,
            porta_acesso INT NOT NULL,
            porta_acesso2 INT,
            porta_acesso3 INT,
            link_whats VARCHAR(255) DEFAULT 'https://api.whatsapp.com/send?phone=55',
            links_ext VARCHAR(10) DEFAULT 'hhvm',
            check_online VARCHAR(10) DEFAULT 'mkauth',
            PRIMARY KEY (id)
        )");


    $query = mysqli_query($link, "SHOW COLUMNS FROM busca_inteligente_cfg WHERE field = 'porta_acesso2'");

    if (mysqli_num_rows($query) == 0) {
        $query_alterar_table = mysqli_query($link, "ALTER TABLE busca_inteligente_cfg 
            ADD porta_acesso2 INT, 
            ADD porta_acesso3 INT, 
            ADD link_whats VARCHAR(255) DEFAULT 'https://api.whatsapp.com/send?phone=55',
            ADD links_ext VARCHAR(10) DEFAULT 'hhvm',
            ADD check_online VARCHAR(10) DEFAULT 'mkauth' 
            AFTER porta_acesso");

        if (!$query_alterar_table) {
            echo mysqli_error($link);
        }
    }

    $query2 = mysqli_query($link, "SHOW COLUMNS FROM busca_inteligente_cfg WHERE field = 'link_whats'");

    if (mysqli_num_rows($query2) == 0) {
        $query_alterar_table = mysqli_query($link, "ALTER TABLE busca_inteligente_cfg 
            ADD porta_acesso3 INT, 
            ADD link_whats VARCHAR(255) DEFAULT 'https://api.whatsapp.com/send?phone=55',
            ADD links_ext VARCHAR(10) DEFAULT 'hhvm',
            ADD check_online VARCHAR(10) DEFAULT 'mkauth' 
            AFTER porta_acesso2");

        if (!$query_alterar_table) {
            echo mysqli_error($link);
        }
    }

    $query3 = mysqli_query($link, "SHOW COLUMNS FROM busca_inteligente_cfg WHERE field = 'check_online'");

    if (mysqli_num_rows($query3) == 0) {
        $query_alterar_table = mysqli_query($link, "ALTER TABLE busca_inteligente_cfg 
            ADD check_online VARCHAR(10) DEFAULT 'mkauth' 
            AFTER links_ext");

        if (!$query_alterar_table) {
            echo mysqli_error($link);
        }
    }

    $query4 = mysqli_query($link, "SHOW COLUMNS FROM busca_inteligente_cfg WHERE field = 'porta_acesso3'");

    if (mysqli_num_rows($query4) == 0) {
        $query_alterar_table = mysqli_query($link, "ALTER TABLE busca_inteligente_cfg 
            ADD porta_acesso3 INT
            AFTER porta_acesso2");

        if (!$query_alterar_table) {
            echo mysqli_error($link);
        }
    }

    $verifica_tabela_vazia = mysqli_query($link, "SELECT * FROM busca_inteligente_cfg");
    if (mysqli_num_rows($verifica_tabela_vazia) == 0) {
        $ins_table_busca_inteligente_cfg = mysqli_query($link, "INSERT INTO busca_inteligente_cfg (id,num_conexoes,tempo_queda,porta_acesso,porta_acesso2,porta_acesso3,link_whats,links_ext,check_online) VALUES ('1', '50', '60', '80', '0', '0', 'https://api.whatsapp.com/send?phone=55', 'hhvm', 'mkauth')");
        if (!$ins_table_busca_inteligente_cfg) {
            echo mysqli_error($link);
        }
    }

    $query5 = mysqli_query($link, "SHOW COLUMNS FROM busca_inteligente_cfg WHERE field = 'contabilizar_bloq_offline'");

    if (mysqli_num_rows($query5) == 0) {
        $query_alterar_table = mysqli_query($link, "ALTER TABLE busca_inteligente_cfg 
            ADD contabilizar_bloq_offline VARCHAR(1) NOT NULL DEFAULT 's'
            AFTER check_online");

        if (!$query_alterar_table) {
            echo mysqli_error($link);
        }
    }

    $cond_offline = "";
    $suite_live_search = mka_suite_get_live_search($link);
    // Carrega as configuracoes do banco
    $ler_busca_inteligente_cfg = mysqli_query($link, "SELECT * FROM busca_inteligente_cfg");
    while ($cfg = mysqli_fetch_array($ler_busca_inteligente_cfg)) {
        $porta_acesso = $cfg['porta_acesso'];
        $porta_acesso2 = $cfg['porta_acesso2'];
        $porta_acesso3 = $cfg['porta_acesso3'];
        $link_whats = $cfg['link_whats'];
        $links_ext = $cfg['links_ext'];
        $check_online = $cfg['check_online'];
        $contabilizar_bloq_offline = $cfg['contabilizar_bloq_offline'];
        if ($contabilizar_bloq_offline == "n") {
            $cond_offline = " AND c.bloqueado = 'nao' ";
        }
    }

    $create_table_score_cliente_cfg = mysqli_query($link, "CREATE TABLE IF NOT EXISTS score_cliente_cfg (
            id int NOT NULL AUTO_INCREMENT,
            score_base INT NOT NULL,
            ano_fidelizacao INT NOT NULL,
            tit_venc_0 INT NOT NULL,
            tit_venc_1 INT NOT NULL,
            tit_venc_2 INT NOT NULL,
            tit_venc_3 INT NOT NULL,
            tit_venc_4 INT NOT NULL,
            tit_venc_5 INT NOT NULL,
            tit_venc_6 INT NOT NULL,
            tit_venc_7 INT NOT NULL,
            tit_apos_venc INT NOT NULL,
            tit_dia_venc INT NOT NULL,
            tit_antes_venc INT NOT NULL,
            PRIMARY KEY (id)
        )");

    $verifica_tabela_vazia = mysqli_query($link, "SELECT * FROM score_cliente_cfg");
    if (mysqli_num_rows($verifica_tabela_vazia) == 0) {
        $ins_table_score_cliente_cfg = mysqli_query($link, "INSERT INTO score_cliente_cfg 
            VALUES ('1', 
                    '100', '11', 
                    '10', '-5','-10','-15','-20','-25','-30','-50',
                    '-5','5','10')");

        if (!$ins_table_score_cliente_cfg) {
            echo mysqli_error($link);
        }
    }

    $query_atual_cfg = mysqli_query($link, "SELECT * FROM score_cliente_cfg ORDER BY id DESC LIMIT 1");
    while ($cfg = mysqli_fetch_array($query_atual_cfg)) {

        $score_base = $cfg['score_base'];
        $ano_fidelizacao = $cfg['ano_fidelizacao'];

        $tit_venc_0 = $cfg['tit_venc_0'];
        $tit_venc_1 = $cfg['tit_venc_1'];
        $tit_venc_2 = $cfg['tit_venc_2'];
        $tit_venc_3 = $cfg['tit_venc_3'];
        $tit_venc_4 = $cfg['tit_venc_4'];
        $tit_venc_5 = $cfg['tit_venc_5'];
        $tit_venc_6 = $cfg['tit_venc_6'];
        $tit_venc_7 = $cfg['tit_venc_7'];

        $tit_apos_venc = $cfg['tit_apos_venc'];
        $tit_dia_venc = $cfg['tit_dia_venc'];
        $tit_antes_venc = $cfg['tit_antes_venc'];
    }

    $max_score = $score_base + ($ano_fidelizacao * 5) + $tit_venc_0 + ($tit_antes_venc * 12);




    $busca = isset($_GET['busca']) == '' ? '' : $_GET['busca'];
    $organizar = isset($_GET['organizar']) == '' ? 'c.nome' : $_GET['organizar'];

    $filtro = isset($_GET['filtro']) == '' ? '' : $_GET['filtro'];

    $lista_organizar = array(
        "c.data_ins DESC" => "Inclusão Recente",
        "c.last_update DESC" => "Últimos Alterados",
        "c.tit_vencidos DESC" => "Títulos Vencidos",
        "c.data_bloq" => "Data Bloqueado",
        "c.nome" => "nome A-Z",
        "c.nome DESC" => "nome Z-A",
        "c.endereco"  => "endereco A-Z",
        "c.endereco DESC"  => "endereco Z-A",
        "c.bairro" => "bairro",
        "c.cidade"  => "cidade",
        "c.plano" => "plano",
        "c.venc" => "vencimento",
    );

    $lista_filtro = array(
        "" => "Nenhum",
        "avisos_financeiros" => "Com aviso financeiro",
        "pessoa = 'fisica' AND" => "Pessoa Física",
        "pessoa = 'juridica' AND" => "Pessoa Jurídica",
    );

    if(!is_string($filtro)||!array_key_exists($filtro,$lista_filtro))$filtro='';
    $financialNotesOnly=$filtro==='avisos_financeiros';
    $effectiveClientFilter=$financialNotesOnly?'':$filtro;
    $busca = trim($busca);
    $disabledScope = strtolower($busca) === 'desativado';
    $disabledSearchTerm = isset($_GET['disabled_q']) && is_string($_GET['disabled_q']) ? trim($_GET['disabled_q']) : '';
    if ($isMultiBusiness && preg_match('/^(on|off|sem con[^+]*|ramal)(\+.*)?$/i', $busca)) {
        $busca = '';
    }
    $palavras_buscas = str_replace(" ", "%", $busca);

    //$username_on = "";

    $partes = explode("+", $busca);
    $partes = array_pad($partes, 3, '');

    //sizeof($partes);
    if (isset($partes[0]) && isset($partes[1]) && isset($partes[2])) {
        $string_nome    = str_replace(" ", "%", $partes[0]);
        $string_end     = str_replace(" ", "%", $partes[1]);
        $string_add     = str_replace(" ", "%", $partes[2]);
    } else if (isset($partes[0]) && isset($partes[1])) {
        $string_nome    = str_replace(" ", "%", $partes[0]);
        $string_end     = str_replace(" ", "%", $partes[1]);
    } else if (isset($partes[0])) {
        $string_nome    = str_replace(" ", "%", $partes[0]);
    }


    // Reuse the authenticated, prepared group lookup; missing operators have no scope.
    require_once __DIR__.'/../shared/support_attendance.php';
    $grupos = '(' . mka_attendance_scope($link, (string)$usuario_logado) . ') AND ';

    //Paginaçço
    $registros_por_pagina = isset($_GET['num_registros']) == '' ? '25' : $_GET['num_registros'];
    $pagina = isset($_GET['pagina']) == '' ? $pc = "1" : $pc = $_GET['pagina'];

    $inicio = $pc - 1;
    $inicio = $inicio * $registros_por_pagina;
    ?>

    <datalist id="sugestoes">
        <?php if (!$isMultiBusiness) { ?>
        <option value="on">
        <option value="off">
        <option value="sem conexoes">
        <?php } ?>
        <option value="adicionais">
        <option value="bloqueado">
        <option value="atrasado">
        <option value="observacao">
        <option value="desativado">
        <option value="sem carne">
        <option value="sem titulo">
        <option value="sem telefone">
        <option value="venc+">
        <option value="conta+">
        <option value="parcelas abertas+">
            <?php
            $query_sugestoes = mysqli_query($link, "SELECT DISTINCT nome FROM sis_cliente WHERE cli_ativado LIKE 's' ORDER BY nome");
            while ($s = mysqli_fetch_array($query_sugestoes)) {
                $s_nome = $s['nome'];
                echo "<option value='$s_nome'>";
            }

            ?>
    </datalist>

    <?php include __DIR__ . '/search_stats.php'; ?>

    <form action="" method="get" class="no_print smart-search-form">
        <div class="row g-1">
            <div class="col-8 col-sm-6">
                <div class="form-floating">
                    <?php if ($disabledScope) { ?>
                    <input type="hidden" name="busca" value="desativado" />
                    <input type="search" enterkeyhint="search" class="form-control" id="busca" name="disabled_q" placeholder="Nome ou login do cliente desativado" value="<?= htmlspecialchars($disabledSearchTerm, ENT_QUOTES, 'UTF-8'); ?>" />
                    <label for="busca">Buscar clientes desativados — nome ou login</label>
                    <?php } else { ?>
                    <input type="search" enterkeyhint="search" class="form-control" id="busca" name="busca" placeholder="<?= $isMultiBusiness ? 'Busque por nome, documento, endereço, plano ou situação cadastral' : 'Busque por nome, login, endereço, plano, CPF, bloqueado, offline ou observação'; ?>" value="<?= htmlspecialchars($busca, ENT_QUOTES, 'UTF-8'); ?>" list="sugestoes" />
                    <label for="busca"> Digite o que procura:</label>
                    <?php } ?>
                </div>
            </div>
            <div class="col-4 col-sm-2">
                <div class="form-floating">
                    <select name="organizar" id="organizar" class="form-select">
                        <?php
                        foreach ($lista_organizar as $key => $value) {
                            $selected = ($organizar == $key) ? "selected=\"selected\"" : null;
                            echo "<option value=\"$key\" $selected >$value</option>";
                        }
                        ?>
                    </select>
                    <label for="organizar"> Organizar por:</label>
                </div>
            </div>
            <div class="col-4 col-sm-2">
                <div class="form-floating">
                    <select name="filtro" id="filtro" class="form-select">
                        <?php
                        foreach ($lista_filtro as $key => $value) {
                            $selected = ($filtro == $key) ? "selected=\"selected\"" : null;
                            echo "<option value=\"$key\" $selected >$value</option>";
                        }
                        ?>
                    </select>
                    <label for="filtro"> Filtro:</label>
                </div>
            </div>
            <div class="col-4 col-sm-1">
                <div class="form-floating">
                    <select name="num_registros" id="num_registros" class="form-select">
                        <?php
                        for ($i = 25; $i <= 500; $i += 25) {
                            if ($i > 100) {
                                $i += 25;
                            }
                            $selected = ($i == $registros_por_pagina) ? "selected=\"selected\"" : null;
                            echo "<option value='$i' $selected>$i</option>";
                        }
                        ?>
                    </select>
                    <label for="num_registros"> Items:</label>
                </div>
            </div>
            <div class="col-4 col-sm-1">
                <div class="form-floating d-grid h-100">
                    <input type="hidden" name="pagina" value="1" />
                    <button type="submit" name="submit" value="Buscar" class="btn btn-lg text-center smart-search-button"><i class="bi bi-search"></i> Buscar</button>
                </div>
            </div>


        </div>

    </form>

    <?php

    // Optional fields differ between MK-AUTH releases. Build this part from the
    // actual schema so one absent column never makes the whole client list fail.
    $client_optional_select = '';
    $has_tipobloq = false;
    foreach (array('conta', 'dias_corte', 'tipobloq', 'pool6') as $optional_client_column) {
        $optional_column_query = @mysqli_query($link, "SHOW COLUMNS FROM sis_cliente LIKE '" . $optional_client_column . "'");
        if ($optional_column_query && mysqli_num_rows($optional_column_query) > 0) {
            $client_optional_select .= ", c.`" . $optional_client_column . "`";
            if ($optional_client_column === 'tipobloq') $has_tipobloq = true;
        }
    }

    $query_base = "SELECT
            c.nome, 
            c.cpf_cnpj, 
            c.login, 
            c.ip, c.mac, c.autoip, c.automac,
            c.senha, 
            c.endereco, 
            c.numero, 
            c.bairro, 
            c.complemento,
            c.cidade,
            c.estado, 
            c.plano,
            c.fone,
            c.nome_res,  
            c.celular, 
            c.celular2, 
            c.tit_vencidos, 
            c.bloqueado, 
            c.data_bloq, 
            c.observacao, 
            c.rem_obs, 
            c.cli_ativado, 
            c.data_desativacao, 
            c.comodato, 
            c.equipamento,
            c.data_ins,
            c.last_update,
            cua.usuario AS last_update_user,
            cua.detalhes AS last_update_details,
            c.cep,
            c.uuid_cliente,
            c.switch,
            c.coordenadas,
            c.email,
            c.grupo,
            c.parc_abertas,
            c.venc,
            c.tit_abertos,
            c.codigo,
            c.caixa_herm,
            c.porta_splitter,
            c.cadastro
            $client_optional_select
            ";

    $audit_join = "
        LEFT JOIN dashboard_am_client_update_audit cua
        ON c.uuid_cliente = cua.uuid_cliente
        AND c.last_update <> cua.previous_last_update
        AND c.last_update BETWEEN DATE_SUB(cua.captured_at, INTERVAL 5 SECOND) AND DATE_ADD(cua.captured_at, INTERVAL 5 MINUTE)
    ";

    require_once __DIR__.'/../shared/online_rule.php';
    $onlineClientSql = mka_search_online_family_sql($link);
    require_once __DIR__.'/../shared/invoice_financial_notes.php';
    $financialNotePredicate=$financialNotesOnly?mka_invoice_note_filter_sql($link):'';
    if($financialNotesOnly){require_once __DIR__.'/../shared/support_attendance.php';$noteOperator=(string)(!empty($_SESSION['MKA_Usuario'])?$_SESSION['MKA_Usuario']:($_SESSION['MM_Usuario']??''));$financialNotePredicate='('.$financialNotePredicate.') AND ('.mka_attendance_scope($link,$noteOperator).')';}
    $query_default = "
            $query_base     
            FROM sis_cliente c

        LEFT JOIN sis_adicional c2
        ON c.login = c2.login
        $audit_join
        WHERE $effectiveClientFilter $grupos";

    // echo $query_default ."<br>";
    
    $group = "GROUP BY c.login";

    echo '<div id="mka-live-results">';

    if (startsWith($partes[0], 'adiciona')) {
        $query_ok = "$query_default
            c.cli_ativado LIKE 's' AND c2.login = c.login
            $group ORDER BY $organizar ";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        /*if(!$result || !$result_limit){
                echo mysqli_error()."<br>";
            }*/
        include('exibir_resultados.php');
    } else if (strtolower($partes[0]) == 'on' && strtolower($partes[1]) != '') {
        // echo "estou aqui! no onn";
        $query_ok = "$query_default
            c.cli_ativado LIKE 's' AND 
            c.ramal LIKE '$partes[1]' AND 
            $onlineClientSql
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if (strtolower($partes[0]) == 'off' && strtolower($partes[1]) != '') {
        //include('clientes_offline.php');
        // echo "estou aqui! no offf";
        $query_ok = "$query_default
            NOT $onlineClientSql
            AND c.cli_ativado LIKE 's' AND c.ramal LIKE '$partes[1]' 
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if (strtolower($partes[0]) == 'ramal' && strtolower($partes[1]) != '') {
        //include('clientes_offline.php');
        // echo "estou aqui! no offf";
        $query_ok = "$query_default
            c.cli_ativado LIKE 's' AND c.ramal LIKE '$partes[1]' 
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if (startsWith($partes[0], 'conta') && $partes[1] != '') {
        $query_ok = "$query_default
            c.cli_ativado LIKE 's' AND 
            c.conta = '$partes[1]'
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if (startsWith($partes[0], 'corte') && $partes[1] != '') {
        $query_ok = "$query_default
            c.cli_ativado LIKE 's' AND 
            c.dias_corte = '$partes[1]'
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if (startsWith($partes[0], 'sem con')) {
        $query_ok = "$query_default
            NOT EXISTS
            (SELECT LOWER(TRIM(username)) FROM radacct WHERE username = c.login)
            AND c.cli_ativado LIKE 's'  
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if (startsWith($partes[0], 'sem tit')) {
        $query_ok = "$query_default
            c.cli_ativado LIKE 's' AND 
            c.tit_abertos LIKE '0' AND 
            c.isento LIKE 'nao' AND 
            c.tipo_cob LIKE 'titulo'
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if (startsWith($partes[0], 'sem carn')) {
        $query_ok = "$query_default
            c.cli_ativado LIKE 's' AND 
            c.parc_abertas LIKE '0' AND 
            c.isento LIKE 'nao' AND 
            c.tipo_cob LIKE 'carne'
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if (startsWith($partes[0], 'sem telefone')) {
        $query_ok = "$query_default
            c.cli_ativado LIKE 's' AND 
            (c.fone IS NULL AND c.celular IS NULL AND c.celular2 IS NULL)
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');

        if (!$result) {
            echo mysqli_error($link);
        }
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if (startsWith($partes[0], 'bloq')) {

        $query_ok = "$query_default
            c.cli_ativado LIKE 's' AND 
            c.bloqueado LIKE 'sim'
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if ($partes[0] != '' && startsWith($partes[1], 'bloq')) {
        $query_ok = "$query_default
            c.cli_ativado LIKE 's' AND c.bloqueado LIKE 'sim' AND 
            (c.nome LIKE '%$string_nome%' OR
            c.endereco LIKE '%$string_nome%' OR
            c.cidade LIKE '%$string_nome%' OR
            c.bairro LIKE '%$string_nome%'OR
			c.plano LIKE '%$string_nome%')
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if (startsWith($partes[2], 'bloq')) {
        $query_ok = "$query_default
            c.nome LIKE '%$string_nome%' AND 
            c.cli_ativado LIKE 's' AND 
            c.bloqueado LIKE 'sim' AND
            (c.endereco LIKE '%$string_end%' OR
            c.cidade LIKE '%$string_end%' OR
            c.bairro LIKE '%$string_end%'OR
			c.plano LIKE '%$string_end%')
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if (startsWith($partes[0], "obs")) {

        $query_ok = "$query_default
            c.cli_ativado LIKE 's' AND 
            c.observacao LIKE 'sim'
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if (startsWith($partes[0], 'atrasado sem obs')) {
        $query_ok = "    $query_base
        , COUNT(l.id)
        FROM sis_cliente c
            LEFT JOIN sis_adicional c2
            ON c.login = c2.login
            LEFT JOIN sis_lanc l
            ON l.login = c.login
            $audit_join
        WHERE 
        c.cli_ativado LIKE 's' AND
        c.observacao LIKE 'nao' AND 
        l.status NOT LIKE 'pago' AND l.deltitulo = 0 AND l.datavenc <= '$now'
        $cond_offline 
        $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if (startsWith($partes[0], 'atrasado')) {
        $query_ok = "$query_base
        , COUNT(l.id)
        FROM sis_cliente c
            LEFT JOIN sis_adicional c2
            ON c.login = c2.login
            LEFT JOIN sis_lanc l
            ON l.login = c.login
            $audit_join
        WHERE 
        c.cli_ativado LIKE 's' AND
        l.status NOT LIKE 'pago' AND l.deltitulo = 0 AND l.datavenc <= '$now'
        $cond_offline 
        $group ORDER BY $organizar";
            
        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        // if(!$result || !$result_limit){
        //     echo mysqli_error($link);
        // }
        include('exibir_resultados.php');
    } else if (startsWith($partes[0], 'parcelas abertas') && $partes[1] != '') {

        $query_ok = "$query_default
            c.cli_ativado LIKE 's' AND 
            c.parc_abertas = '$partes[1]'
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if (strtolower($partes[0]) === "desativado") {
        $disabledSearchCondition = '';
        if ($disabledSearchTerm !== '') {
            $disabledLike = mysqli_real_escape_string($link, '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $disabledSearchTerm) . '%');
            $disabledSearchCondition = " AND (c.nome LIKE '$disabledLike' OR c.login LIKE '$disabledLike')";
        }

        $query_ok = "$query_default
            c.cli_ativado LIKE 'n' $disabledSearchCondition
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if ($partes[0] != '' && strtolower($partes[1]) === 'desativado') {
        $query_ok = "$query_default
            c.cli_ativado LIKE 'n' AND
            (c.nome LIKE '%$string_nome%' OR
            c.endereco LIKE '%$string_nome%' OR
            c.cidade LIKE '%$string_nome%' OR
            c.bairro LIKE '%$string_nome%'OR
			c.plano LIKE '%$string_nome%')
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if (strtolower($partes[2]) === 'desativado') {
        $query_ok = "$query_default
            c.nome LIKE '%$string_nome%' AND 
            c.cli_ativado LIKE 'n' AND
            (c.endereco LIKE '%$string_end%' OR
            c.cidade LIKE '%$string_end%' OR
            c.bairro LIKE '%$string_end%'OR
			c.plano LIKE '%$string_end%')
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if (startsWith($partes[0], 'venc') && $partes[1] != '') {
        $query_ok = "$query_default
            c.cli_ativado LIKE 's' AND 
            c.venc LIKE '%$string_end%'
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if ($partes[1] != '') {
        $query_ok = "$query_default
            c.cli_ativado LIKE 's' AND 
            (c.nome LIKE '%$string_nome%' OR 
            c.endereco LIKE '%$string_nome%') AND 
            (c.endereco LIKE '%$string_end%' OR
            c.cidade LIKE '%$string_end%' OR
            c.bairro LIKE '%$string_end%' OR
			c.plano LIKE '%$string_end%')
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if (strtolower($partes[0]) == 'on' || strtolower($partes[0]) == 'online') {
        $query_ok = "$query_default
            c.cli_ativado LIKE 's' AND 
            $onlineClientSql
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else if (strtolower($partes[0]) == 'off' || strtolower($partes[0]) == 'offline') {
        //include('clientes_offline.php');
        $query_ok = "$query_default
            NOT $onlineClientSql
            AND c.cli_ativado LIKE 's' $cond_offline  
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');
        include('exibir_resultados.php');
    } else {
        $query_ok = "$query_default
            c.cli_ativado LIKE 's' AND (
            c.nome LIKE '%$palavras_buscas%' OR
            c.login LIKE '%$palavras_buscas%' OR
            c.endereco LIKE '%$palavras_buscas%' OR
            c.complemento LIKE '%$palavras_buscas%' OR
            c.email LIKE '%$busca%' OR
            c.grupo LIKE '%$busca%' OR
            c.codigo LIKE '%$busca%' OR
            c.cidade LIKE '%$busca%' OR
            c.bairro LIKE '%$busca%' OR
            c.plano LIKE '%$busca%' OR
            c.plano15 LIKE '%$busca%' OR
            c.planodown LIKE '%$busca%' OR
            c.rg LIKE '%$busca%' OR
            c.nome_res LIKE '%$busca%' OR
            c.cpf_cnpj LIKE '%$busca%' OR
            c.fone LIKE '%$busca%' OR
            c.celular LIKE '%$busca%' OR
            c.celular2 LIKE '%$busca%' OR
            c.cep LIKE '%$busca%' OR
            c.ip LIKE '%$busca%' OR
            c.mac LIKE '%$busca%' OR
            c.contrato LIKE '%$busca%' OR
            c.porta_olt LIKE '%$busca%' OR
            c.caixa_herm LIKE '%$busca%' OR
            c.porta_splitter LIKE '%$busca%' OR
            c.onu_ont LIKE '%$busca%' OR
            c.switch LIKE '%$busca%' OR
            c.equipamento LIKE '%$busca%' OR
            c.mac_serial LIKE '%$busca%' OR
            c.armario_olt LIKE '%$busca%' OR
            c2.username LIKE '%$busca%')
            $group ORDER BY $organizar";

        if($financialNotesOnly)$query_ok=mka_invoice_note_filter_query($query_ok,$financialNotePredicate);
        $result = mka_perf_query($link, "$query_ok", 'list-total');
        $result_limit = mka_perf_query($link, "$query_ok LIMIT $inicio,$registros_por_pagina", 'list-page');

        // if(!$result || !$result_limit){
        //     echo mysqli_error($link);
        // }
        include('exibir_resultados.php');
    }

    echo '</div>';

    mysqli_close($link);

    ?>



    <link rel="stylesheet" href="../shared/support_attendance.css?v=20261015-15">
    <link rel="stylesheet" href="../shared/ticket_board.css?v=20261015-4">
    <script src="../shared/support_attendance.js?v=20261015-15"></script>
    <script src="../shared/ticket_native_modal.js?v=20261015-17"></script>
    <?php include('../../baixo.php'); ?>

    <script>
    (function(){
        var input=document.getElementById('busca');
        var form=input ? input.closest('form') : null;
        if(!input || !form)return;
        input.addEventListener('keydown',function(event){
            if(event.key!=='Enter' || event.isComposing || event.keyCode===229)return;
            event.preventDefault();
            event.stopPropagation();
            var button=form.querySelector('button[type="submit"]');
            input.blur();
            if(form.requestSubmit)form.requestSubmit(button);
            else if(button)button.click();
        },true);
    })();
    </script>
    <?php if ($suite_live_search === 's') { ?>
        <script>
            (function () {
                var input = document.getElementById('busca');
                var form = input ? input.closest('form') : null;
                var results = document.getElementById('mka-live-results');
                if (!input || !form || !results || typeof window.fetch !== 'function') return;

                var timer = null;
                var controller = null;

                function refreshResults() {
                    var params = new URLSearchParams(new FormData(form));
                    params.set('pagina', '1');

                    if (controller) controller.abort();
                    controller = typeof AbortController === 'function' ? new AbortController() : null;

                    fetch(window.location.pathname + '?' + params.toString(), {
                        credentials: 'same-origin',
                        signal: controller ? controller.signal : undefined,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                        .then(function (response) {
                            if (!response.ok) throw new Error('Falha ao atualizar a busca');
                            return response.text();
                        })
                        .then(function (html) {
                            var page = new DOMParser().parseFromString(html, 'text/html');
                            var updated = page.getElementById('mka-live-results');
                            if (updated) results.innerHTML = updated.innerHTML;
                        })
                        .catch(function (error) {
                            if (error && error.name !== 'AbortError') console.error(error);
                        });
                }

                form.addEventListener('submit', function () {
                    window.clearTimeout(timer);
                    if(controller)controller.abort();
                });

                input.addEventListener('input', function () {
                    window.clearTimeout(timer);
                    timer = window.setTimeout(refreshResults, 320);
                });
            }());
        </script>
    <?php } ?>

<script src="../shared/radius_modal.js?v=20261006"></script>
    <script src="../../menu.js.<?= $links_ext; ?>"></script>

<?php if (is_file(__DIR__.'/../../rodape.php')) include(__DIR__.'/../../rodape.php'); mka_perf_emit(); ?>
<link rel="stylesheet" href="../shared/map_monitor.css?v=20261202-1">
<script src="../shared/map_monitor.js?v=20261202-1"></script>
<script src="../shared/search_client_modals.js?v=20261014-12" data-report-url="../../relatorios_u.<?= htmlspecialchars($links_ext, ENT_QUOTES, 'UTF-8'); ?>"></script>
<script src="/admin/addons/shared/client_update_history.js?v=20261123-1" defer></script>
</body>

</html>

