<?php require_once __DIR__.'/../shared/visit_windows.php'; include('nav/header.php'); require_once __DIR__.'/../shared/ticket_board.php'; require_once __DIR__.'/../shared/support_attendance.php'; require_once __DIR__.'/../shared/installations.php'; ?>

<body class="">

    <?php include('../../topo.php'); ?>
    <?php require_once __DIR__ . '/../shared/layout_mode.php'; mka_suite_render_top_spacing_style($link); ?>

    <style>
        .ticket-toolbar { display:flex; align-items:center; justify-content:center; flex-wrap:wrap; gap:8px; margin:10px 15px 18px; padding:10px; border:1px solid #dbe5f0; border-radius:16px; background:#fff; box-shadow:0 10px 28px rgba(15,23,42,.06); }
        .ticket-toolbar a { display:inline-flex; align-items:center; gap:7px; padding:9px 12px; border-radius:11px; color:#36506c; text-decoration:none; font-size:13px; font-weight:700; transition:background .18s ease,color .18s ease,transform .18s ease; }
        .ticket-toolbar a:hover { background:#edf5ff; color:#1268db; transform:translateY(-1px); }
        .ticket-toolbar a.is-active { background:#1268db; color:#fff; }
        .ticket-toolbar i { font-size:16px; }
        .ticket-search { display:grid; grid-template-columns:minmax(260px,2fr) minmax(170px,1fr) minmax(170px,1fr) minmax(170px,.8fr) auto; gap:10px; margin:0 15px 12px; padding:14px; border:1px solid #dbe5f0; border-radius:16px; background:#fff; box-shadow:0 8px 22px rgba(15,23,42,.04); }
        .ticket-search label { margin:0; color:#334155; font-size:12px; font-weight:700; }
        .ticket-search input,.ticket-search select { display:block; width:100%; height:42px; margin-top:6px; padding:8px 11px; border:1px solid #cbd8e8; border-radius:10px; background:#fff; box-sizing:border-box; }
        .ticket-search button { align-self:end; height:42px; padding:0 20px; border:0; border-radius:11px; background:#1268db; color:#fff; font-weight:700; cursor:pointer; }
        .ticket-count { margin:0 15px 10px; color:#334155; font-weight:700; }
        .ticket-list { display:grid; gap:10px; margin:0 15px 18px; }
        .ticket-item { border:1px solid #dbe5f0; border-radius:16px; background:#fff; box-shadow:0 8px 22px rgba(15,23,42,.05); overflow:hidden; }
        .ticket-item summary { display:grid; grid-template-columns:minmax(190px,1.1fr) minmax(240px,1.6fr) minmax(150px,.8fr) minmax(145px,.75fr) minmax(145px,.75fr) 26px; gap:14px; align-items:center; padding:15px 18px; cursor:pointer; list-style:none; }
        .ticket-item summary::-webkit-details-marker { display:none; }
        .ticket-item summary:hover { background:#f5f9ff; }
        .ticket-summary-cell { min-width:0; }
        .ticket-summary-cell small { display:block; margin-bottom:4px; color:#718096; font-size:10px; font-weight:800; letter-spacing:.07em; text-transform:uppercase; }
        .ticket-summary-cell strong,.ticket-summary-cell span { display:block; overflow:hidden; color:#23364d; text-overflow:ellipsis; white-space:nowrap; }
        .ticket-client { color:#1268db !important; text-decoration:none; }
        .ticket-sla { display:inline-flex!important; width:max-content; max-width:100%; padding:6px 10px; border-radius:999px; font-size:12px; font-weight:800; }
        .ticket-sla.is-green { background:#e7f7ee; color:#16794a; }.ticket-sla.is-orange { background:#fff1d6; color:#a85c00; }.ticket-sla.is-red { background:#fde7ea; color:#b42336; }.ticket-sla.is-neutral { background:#edf2f7; color:#64748b; }
        .ticket-chevron { color:#1268db; transition:transform .2s ease; }
        .ticket-item[open] .ticket-chevron { transform:rotate(180deg); }
        .ticket-details { padding:0 18px 18px; border-top:1px solid #e6edf5; }
        .ticket-detail-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:10px; padding:14px 0; }
        .ticket-detail { padding:12px; border:1px solid #e1e9f3; border-radius:12px; background:#f8fafc; }
        .ticket-detail small { display:block; margin-bottom:5px; color:#718096; font-size:10px; font-weight:800; text-transform:uppercase; }
        .ticket-reports { padding:14px; border-radius:12px; background:#f4f6f9; }
        .ticket-report { margin:8px 0 0; padding-top:8px; border-top:1px solid #dce3ec; line-height:1.45; }
        .ticket-signature { margin-top:10px; padding:12px 14px; border-radius:12px; background:#eef9fb; }
        .ticket-actions { display:flex; justify-content:flex-end; gap:10px; margin-top:12px; }
        .ticket-close { display:inline-flex; align-items:center; gap:7px; padding:10px 14px; border-radius:11px; background:#dc3545; color:#fff; text-decoration:none; font-weight:700; }
        @media(max-width:1100px) { .ticket-search { grid-template-columns:repeat(2,minmax(0,1fr)); } .ticket-search button { width:100%; } .ticket-item summary { grid-template-columns:1fr 1fr 1fr 26px; } .ticket-summary-date { display:none; } .ticket-detail-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
        @media(max-width:600px) { .ticket-toolbar span { display:none; } .ticket-search { grid-template-columns:1fr; margin-inline:8px; } .ticket-list,.ticket-count { margin-inline:8px; } .ticket-item summary { grid-template-columns:1fr 26px; } .ticket-summary-address,.ticket-summary-tech { display:none; } .ticket-detail-grid { grid-template-columns:1fr; } }
    </style>

    <link rel="stylesheet" href="../shared/ticket_board.css?v=20261015-4">
    <link rel="stylesheet" href="../shared/support_attendance.css?v=20261015-15">
    <main class="ticket-board">
    <?php require_once __DIR__.'/../shared/support_navigation.php';mka_support_navigation($link,$Manifest,(string)$usuario_logado,'tickets'); ?>

    <?php

    $busca = isset($_GET['busca']) ? $_GET['busca'] : '';

    $busca=trim($busca);
    $busca = str_replace(" ","%", $busca);

    $organizar = isset($_GET['organizar']) ? $_GET['organizar'] : 'endereco';

    $lista_organizar = array(
            "endereco"  => "endereco A-Z",
            "endereco DESC"  => "endereco Z-A",
            "nome" => "nome A-Z",
            "nome DESC" => "nome Z-A"
    );
    if (!isset($lista_organizar[$organizar])) {
        $organizar = 'endereco';
    }


    $query_motivo_chamado = mysqli_query($link, "SELECT DISTINCT assunto FROM sis_suporte ORDER BY assunto");
    $motivo_chamado["%"] = "TODOS";
    while ($row2 = mysqli_fetch_array($query_motivo_chamado)){
        $motivo_chamado[$row2['assunto']] = $row2['assunto'];
    }

    $assunto_get = isset($_GET['assunto']) ? $_GET['assunto'] : '';
    if ($assunto_get == "TODOS" || $assunto_get == ""){
        $assunto = "%";
    }else{
        $assunto = $assunto_get;
    }

    $query_tecnico_chamado = mysqli_query($link, "SELECT id, nome FROM sis_func ORDER BY nome");
    $tecnico_chamado["%"] = "TODOS";
    while ($row3 = mysqli_fetch_array($query_tecnico_chamado)){
        $tecnico_chamado[$row3['id']] = $row3['nome'];
    }

    $tecnico_get = isset($_GET['tecnico']) ? $_GET['tecnico'] : '';
    if ($tecnico_get == "TODOS" || $tecnico_get == ""){
        $tecnico = "%";
    }else{
        $tecnico = $tecnico_get;
    }

    ?>

    <header class="ticket-page-heading">
        <div><h1>Central de chamados</h1><p>Selecione um card para filtrar os chamados. Abra os detalhes para consultar os relatos.</p></div>
        <div class="ticket-heading-actions"><button type="button" class="ticket-settings-icon" data-support-settings="ticket" aria-label="Configurações dos chamados" title="Configurações dos chamados"><i class="bi bi-gear-fill" aria-hidden="true"></i></button>
        <button type="button" class="ticket-create" data-open-viability style="background:#087f8c"><i class="bi bi-geo-alt" aria-hidden="true"></i> Viabilidade</button>
        <a class="ticket-create" data-open-native-ticket href="../../suporte_ins<?= htmlspecialchars($ext_mk, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><i class="bi bi-plus-circle" aria-hidden="true"></i> Abrir chamado</a></div>
    </header>
    <form action="" method="get" id="form_pesquisa" class="no_print ticket-search"><?php if(($_GET['hoje']??'')==='1'){ ?><input type="hidden" name="hoje" value="1"><p>Agendados para hoje · <a href="chamados_abertos.php">Ver todos</a></p><?php } ?>
<?php if(is_string($_GET['cliente_login']??null)&&$_GET['cliente_login']!==''){?><input type="hidden" name="cliente_login" value="<?=htmlspecialchars($_GET['cliente_login'],ENT_QUOTES,'UTF-8')?>"><p style="grid-column:1/-1">Chamados do cliente: <strong><?=htmlspecialchars($_GET['cliente_login'],ENT_QUOTES,'UTF-8')?></strong> · <a href="chamados_abertos.php">Ver todos</a></p><?php } ?>
            <label>Pesquisar
                <input type="search" name="busca" placeholder="Busque por nome ou endereço" value="<?php echo htmlspecialchars(str_replace('%', ' ', $busca), ENT_QUOTES, 'UTF-8'); ?>">
            </label>
            <label>Assunto
                <select name="assunto">
                    <?php
                        foreach ($motivo_chamado as $key => $value) {
                            $selected = ($assunto == $key) ? "selected=\"selected\"" : null;
                            echo "<option value=\"$key\" $selected >$value</option>";
                    }
                    ?>
                </select>
            </label>
            <label>Técnico
                <select name="tecnico">
                    <?php
                        foreach ($tecnico_chamado as $key => $value) {
                            $selected = ($tecnico == $key) ? "selected=\"selected\"" : null;
                            echo "<option value=\"$key\" $selected >$value</option>";
                    }
                    ?>
                </select>
            </label>
            <label>Organizar por
            <select name="organizar">
            <?php
                foreach ($lista_organizar as $key => $value) {
                    $selected = ($organizar == $key) ? "selected=\"selected\"" : null;
                    echo "<option value=\"$key\" $selected >$value</option>";
            }
            ?>
            </select></label>
            <button type="submit" name="submit" value="Buscar"><i class="bi bi-search"></i> Buscar</button>
    </form>


    <?php

    /*$key = "-i /root/.ssh/id_rsa";
    $ssh = shell_exec("sudo ssh -l mkauth@10.10.150.1 -p 22");
    if($ssh){
        echo "foi!";
    }else{
        echo "error!";
    }*/
    //echo $comando;  'ip firewall address-list add address=10.10.150.3 list=test3
  // \"ipv6 firewall address-list add list=BloqV6 comment=$usuario address=[/ipv6 pool used get [find info=$usuario] prefix]\"
?>


    <?php
        //$lista_chamados = mysqli_query($link, "SELECT * FROM sis_suporte WHERE status = 'aberto' AND login IN (SELECT login FROM sis_cliente WHERE cli_ativado = 's' ORDER BY endereco)");



        // Carrega as configuracoes do banco
        $ler_busca_inteligente_cfg = mysqli_query($link, "SELECT * FROM busca_inteligente_cfg");
        while($cfg = mysqli_fetch_array($ler_busca_inteligente_cfg)){
            $links_ext = $cfg['links_ext'];
        }

        function mascara($mascara,$string){
            $del_chars = array (' ', '(', ')', '-');
            $string = str_replace($del_chars,"",$string);
            for($i=0;$i<strlen($string);$i++){
                $mascara[strpos($mascara,"#")] = $string[$i];
            }
            return $mascara;
        }

        $ticket_user=(string)(!empty($_SESSION['MKA_Usuario'])?$_SESSION['MKA_Usuario']:($_SESSION['MM_Usuario']??''));
        $ticket_scope=mka_attendance_scope($link,$ticket_user);
        if(($_GET['hoje']??'')==='1')$ticket_scope.=" AND sup.visita>='".date('Y-m-d')." 00:00:00' AND sup.visita<'".date('Y-m-d',strtotime('tomorrow'))." 00:00:00'";
        $busca_sql = mysqli_real_escape_string($link, $busca);
        $assunto_sql = mysqli_real_escape_string($link, $assunto);
        $tecnico_sql = mysqli_real_escape_string($link, $tecnico);
        $lista_chamados = mysqli_query($link, "
            SELECT c.endereco, c.numero, c.bairro, c.cidade, c.complemento, c.estado,
                   c.plano, c.login, c.senha, c.celular, c.celular2,
                   sup.id AS ticket_id, sup.nome, sup.assunto, sup.abertura, sup.prioridade, sup.chamado, sup.visita, sup.tecnico,
                   func.nome AS tecnico_nome
            FROM sis_cliente c
            LEFT JOIN sis_suporte sup ON c.login = sup.login
            LEFT JOIN sis_func func ON func.id = sup.tecnico
            WHERE ($ticket_scope) AND c.cli_ativado = 's'
              AND (c.nome LIKE '%$busca_sql%'
                   OR c.endereco LIKE '%$busca_sql%'
                   OR c.bairro LIKE '%$busca_sql%'
                   OR c.cidade LIKE '%$busca_sql%')
              AND sup.status = 'aberto'
              AND sup.assunto LIKE '$assunto_sql'
              AND (sup.tecnico LIKE '$tecnico_sql' OR sup.tecnico IS NULL)
            ORDER BY $organizar
        ");

        $ticket_rows=$lista_chamados ? mysqli_fetch_all($lista_chamados,MYSQLI_ASSOC) : array();
        require_once __DIR__.'/../shared/ticket_viability.php';mka_viability_schema($link);$owner=mka_viability_scope($link,'sup',$ticket_user);
        $vq=$link->query("SELECT sup.id AS ticket_id,sup.nome,sup.assunto,sup.abertura,sup.prioridade,sup.chamado,sup.visita,sup.tecnico,func.nome AS tecnico_nome,v.details FROM sis_suporte sup INNER JOIN suite_ticket_viability v ON v.ticket_id=sup.id LEFT JOIN sis_func func ON func.id=sup.tecnico WHERE ($owner) AND sup.status='aberto' AND sup.assunto LIKE '$assunto_sql' AND (sup.tecnico LIKE '$tecnico_sql' OR sup.tecnico IS NULL)");
        if($vq)foreach($vq->fetch_all(MYSQLI_ASSOC) as $vr){$d=json_decode($vr['details'],true)?:array();$needle=str_replace('%',' ',trim($busca));if($needle!==''&&stripos($vr['nome'].' '.implode(' ',$d),$needle)===false)continue;$vr+=array('endereco'=>$d['address']??'','numero'=>'','bairro'=>$d['district']??'','cidade'=>$d['city']??'','complemento'=>$d['complement']??'','estado'=>'','plano'=>'Viabilidade','login'=>'','senha'=>'','celular'=>$d['contact']??'','celular2'=>'');$vr['_viability']=true;$ticket_rows[]=$vr;}

        $clientLoginFilter=is_string($_GET['cliente_login']??null)?trim($_GET['cliente_login']):'';
        if($clientLoginFilter!=='')$ticket_rows=array_values(array_filter($ticket_rows,function($ticket)use($clientLoginFilter){return isset($ticket['login'])&&strcasecmp((string)$ticket['login'],$clientLoginFilter)===0;}));
        $tot_chamados_abertos=count($ticket_rows);
        $ticket_counts=array('all'=>$tot_chamados_abertos,'late'=>0,'upcoming'=>0,'unscheduled'=>0,'unassigned'=>0);
        $ticket_now=time();
        foreach($ticket_rows as &$ticket_row){
            $ticket_row['_period']=mka_visit_period($link,$ticket_row['chamado'],$ticket_row['visita']);
            $effective=$ticket_row['_period']?substr($ticket_row['visita'],0,10).($ticket_row['_period']==='manha'?' 11:59:59':' 18:00:00'):$ticket_row['visita'];
            $ticket_row['_timing']=mka_ticket_timing($effective,$ticket_now);
            $state=$ticket_row['_timing']['state'];
            if(isset($ticket_counts[$state]))$ticket_counts[$state]++;
            if(empty($ticket_row['tecnico']))$ticket_counts['unassigned']++;
        }
        unset($ticket_row);
        ?>
        <nav class="ticket-overview no_print" aria-label="Filtrar chamados por atenção necessária">
        <?php foreach(array('all'=>'Todos abertos','late'=>'Atrasados','upcoming'=>'Próximas 24h','unscheduled'=>'Sem agendamento','unassigned'=>'Sem técnico') as $filter=>$label){ ?>
            <button type="button" data-ticket-filter="<?= $filter; ?>" data-label="<?= $label; ?>" aria-pressed="<?= $filter==='all'?'true':'false'; ?>"><span><?= $label; ?></span><strong><?= $ticket_counts[$filter]; ?></strong></button>
        <?php } ?>
        </nav>
        <div class="ticket-count no_print" id="ticket-filter-status" role="status"><?= $tot_chamados_abertos; ?> chamados · Todos abertos</div>
        <div class="ticket-view-controls no_print"><button type="button" data-ticket-view="list" aria-pressed="true">Lista de chamados</button><button type="button" data-ticket-view="calendar" aria-pressed="false">Calendário de visitas</button></div>
        <p id="ticket-calendar-notice" role="status"></p>
        <section id="ticket-calendar" class="ticket-calendar" hidden aria-label="Calendário de visitas"><div class="ticket-calendar-toolbar"><button type="button" data-calendar-step="-1">Anterior</button><button type="button" data-calendar-step="0">Hoje</button><button type="button" data-calendar-step="1">Próximo</button><strong id="ticket-calendar-range" role="status"></strong></div><p>Arraste uma visita para escolher o novo dia e horário, ou clique para editar o agendamento.</p><div id="ticket-calendar-grid" class="ticket-calendar-grid"></div></section>
        <div class="ticket-list">
        <?php
        if (!$lista_chamados) {
            echo '<div class="alert alert-danger">Não foi possível carregar os chamados.</div>';
        }

        foreach ($ticket_rows as $row_cli) {
            $login = (string) $row_cli['login'];
            $pass_cli = (string) $row_cli['senha'];
            $plano_cli = (string) $row_cli['plano'];
            $end_cli = trim((string) $row_cli['endereco'] . ' nº ' . (string) $row_cli['numero'] . ' ' . (string) $row_cli['complemento']);
            $local_cli = trim((string) $row_cli['bairro'] . ' - ' . (string) $row_cli['cidade'] . ' / ' . (string) $row_cli['estado'], ' -/');
            $fone_cli = trim((string) $row_cli['celular']);
            $fone2_cli = trim((string) $row_cli['celular2']);
            $assunto_ticket = (string) $row_cli['assunto'];
            $chamado = (string) $row_cli['chamado'];
            $nome = (string) $row_cli['nome'];
            $tecnico_nome = trim((string) $row_cli['tecnico_nome']);
            if ($tecnico_nome === '') {
                $tecnico_nome = empty($row_cli['tecnico']) ? 'Não definido' : 'Técnico #' . $row_cli['tecnico'];
            }
            $abertura = !empty($row_cli['abertura']) ? date('d/m/Y H:i', strtotime($row_cli['abertura'])) : '--';
            $prioridade = trim((string)($row_cli['prioridade'] ?? ''));
            if ($prioridade === '') $prioridade = 'Não informada';
            $priority_class = in_array(strtolower($prioridade), array('baixa','normal','alta','urgente'), true) ? strtolower($prioridade) : 'other';
            $visita = !empty($row_cli['visita']) ? date('d/m/Y H:i', strtotime($row_cli['visita'])) : 'Não agendada';
            if($row_cli['_period'])$visita=date('d/m/Y',strtotime($row_cli['visita'])).' · '.($row_cli['_period']==='manha'?'Manhã':'Tarde').' · Sem horário definido';
            $timing=$row_cli['_timing'];
            $sla_class=$timing['class'];$sla_text=$timing['text'];
            if($timing['state']==='unscheduled')$visita='Não agendada';
            $chamado_sql = mysqli_real_escape_string($link, $chamado);
            $query_texto_chamado = mysqli_query($link, "SELECT msg, msg_data FROM sis_msg WHERE chamado = '$chamado_sql' ORDER BY msg_data");
            ?>
            <details data-period="<?= htmlspecialchars($row_cli['_period'],ENT_QUOTES,'UTF-8'); ?>" class="ticket-item" data-ticket-id="<?= (int)$row_cli['ticket_id']; ?>" data-ticket-state="<?= $timing['state']; ?>" data-unassigned="<?= empty($row_cli['tecnico'])?'1':'0'; ?>" data-visit="<?= $timing['state']==='unscheduled'?'':htmlspecialchars((string)$row_cli['visita'],ENT_QUOTES,'UTF-8'); ?>" data-client="<?= htmlspecialchars($nome,ENT_QUOTES,'UTF-8'); ?>" data-subject="<?= htmlspecialchars($assunto_ticket,ENT_QUOTES,'UTF-8'); ?>" data-priority="<?= htmlspecialchars($prioridade,ENT_QUOTES,'UTF-8'); ?>" data-opening="<?= htmlspecialchars($abertura,ENT_QUOTES,'UTF-8'); ?>">
                <summary>
                    <div class="ticket-summary-cell">
                        <small>Cliente</small>
                        <a class="ticket-client" href="index.php?busca=<?= urlencode($nome); ?>" onclick="event.stopPropagation();"><?= htmlspecialchars($nome, ENT_QUOTES, 'UTF-8'); ?></a>
                    </div>
                    <div class="ticket-summary-cell ticket-summary-address">
                        <small>Chamado / assunto</small>
                        <strong>#<?= htmlspecialchars($chamado, ENT_QUOTES, 'UTF-8'); ?> · <?= htmlspecialchars($assunto_ticket, ENT_QUOTES, 'UTF-8'); ?></strong>
                        <span class="ticket-opening">Aberto em <?= htmlspecialchars($abertura,ENT_QUOTES,'UTF-8'); ?></span>
                        <span class="ticket-priority priority-<?= $priority_class; ?>">Prioridade: <?= htmlspecialchars($prioridade,ENT_QUOTES,'UTF-8'); ?></span>
                    </div>
                    <div class="ticket-summary-cell ticket-summary-tech">
                        <small>Técnico</small>
                        <span><?= htmlspecialchars($tecnico_nome, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <div class="ticket-summary-cell ticket-summary-date">
                        <small>Visita</small>
                        <span data-ticket-visit-label><?= htmlspecialchars($visita, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <div class="ticket-summary-cell ticket-summary-sla"><small>Prazo da visita</small><span class="ticket-sla <?= $sla_class; ?>"><?= htmlspecialchars($sla_text, ENT_QUOTES, 'UTF-8'); ?></span></div>
                    <i class="bi bi-chevron-down ticket-chevron" aria-hidden="true"></i><span class="visually-hidden">Ver detalhes do chamado</span>
                </summary>
                <div class="ticket-details">
                    <div class="ticket-detail-grid">
                        <div class="ticket-detail"><small>Endereço</small><span><?= htmlspecialchars($end_cli, ENT_QUOTES, 'UTF-8'); ?><br><?= htmlspecialchars($local_cli, ENT_QUOTES, 'UTF-8'); ?></span></div>
                        <div class="ticket-detail"><small>Registro / visita</small><span><?= htmlspecialchars($abertura, ENT_QUOTES, 'UTF-8'); ?><br><span data-ticket-visit-label><?= htmlspecialchars($visita, ENT_QUOTES, 'UTF-8'); ?></span></span></div>
                        <div class="ticket-detail"><small>Login / senha</small><span><?= htmlspecialchars($login, ENT_QUOTES, 'UTF-8'); ?> / <?= htmlspecialchars($pass_cli, ENT_QUOTES, 'UTF-8'); ?></span></div>
                        <div class="ticket-detail"><small>Contato / plano</small><span><?= htmlspecialchars(trim($fone_cli . ' ' . $fone2_cli), ENT_QUOTES, 'UTF-8'); ?><br><?= htmlspecialchars($plano_cli, ENT_QUOTES, 'UTF-8'); ?></span></div>
                    </div>
                    <div class="ticket-reports">
                        <strong>Relatos</strong>
                        <?php if ($query_texto_chamado && mysqli_num_rows($query_texto_chamado) > 0) { ?>
                            <?php while ($row_msg = mysqli_fetch_assoc($query_texto_chamado)) {
                                $data_msg = !empty($row_msg['msg_data']) ? date('d/m/Y H:i', strtotime($row_msg['msg_data'])) : '--';
                            ?>
                                <div class="ticket-report"><strong><?= htmlspecialchars($data_msg, ENT_QUOTES, 'UTF-8'); ?></strong> — <?= nl2br(htmlspecialchars((string) $row_msg['msg'], ENT_QUOTES, 'UTF-8')); ?></div>
                            <?php } ?>
                        <?php } else { ?>
                            <div class="ticket-report">Nenhum relato registrado.</div>
                        <?php } ?>
                    </div>
                    <div class="ticket-signature"><strong>Assinatura:</strong> ______________________________________________</div>
                    <div class="ticket-actions no_print">
                        <button type="button" class="ticket-create" data-edit-ticket>Editar agendamento</button><button type="button" class="ticket-create" data-ticket-note="<?= (int)$row_cli['ticket_id']; ?>">Incluir registro</button>
                        <?php if(!empty($row_cli['_viability'])){ ?><button type="button" class="ticket-close" data-close-viability="<?= (int)$row_cli['ticket_id']; ?>">Fechar chamado de viabilidade</button><?php }else{ ?>                        <a class="ticket-close" href="../../suporte_fechar.<?= htmlspecialchars($links_ext, ENT_QUOTES, 'UTF-8'); ?>?chamado=<?= urlencode($chamado); ?>" target="_blank"><i class="bi bi-check-circle-fill"></i> Fechar chamado #<?= htmlspecialchars($chamado, ENT_QUOTES, 'UTF-8'); ?></a><?php } ?>
                    </div>
                </div>
            </details>
        <?php } ?>
        <p id="ticket-empty" class="ticket-empty" <?= $tot_chamados_abertos>0?'hidden':''; ?>>Nenhum chamado encontrado neste filtro.</p>
        </div>
        <?php
        mysqli_close($link);
        ?>



    </main>
    <script src="../shared/ticket_notes.js?v=20261015-23"></script>
    <script src="../shared/ticket_board.js?v=20261015-24"></script>
    <script src="../shared/support_attendance.js?v=20261015-15"></script>
    <script src="../shared/ticket_native_modal.js?v=20261015-17"></script>
<?php include('../../baixo.php'); ?>

        <script src="../../menu.js.php"></script>
<?php include('../../rodape.php'); ?>
    </body>
</html>

<script src="/admin/addons/shared/ticket_viability.js?v=20261016-2"></script>
