<?php
// Dashboard-owned policy. No MySQL Guardian files, tables or services are used.
function mka_dashboard_pg_native_predicate() {
    // Same native visibility choice as cliente_ins/cliente_alt. Missing or
    // ambiguous settings fail closed; the Dashboard never enables blocking.
    return "EXISTS(SELECT 1 FROM sis_opcao WHERE nome='pgcorte' GROUP BY nome HAVING COUNT(*)=1 AND MAX(LOWER(TRIM(valor))) NOT IN ('','nao'))";
}
function mka_dashboard_pg_native_state($db) {
    $rows=$db->query("SELECT valor FROM sis_opcao WHERE nome='pgcorte'")->fetch_all(MYSQLI_ASSOC);
    $mode=count($rows)===1?strtolower(trim((string)$rows[0]['valor'])):'';
    return array('applicable'=>$mode!==''&&$mode!=='nao','native_mode'=>$mode);
}
function mka_dashboard_pg_legacy_trigger() {
    return "BEGIN IF COALESCE(@mka_dashboard_pg_rollback,0) <> 1 AND (NOT (NEW.pgcorte <=> 'sim') OR NOT (NEW.pgaviso <=> 'sim')) AND EXISTS(SELECT 1 FROM suite_dashboard_pg_settings WHERE id=1 AND enabled=1) THEN SET NEW.pgcorte='sim', NEW.pgaviso='sim'; END IF; END";
}
function mka_dashboard_pg_trigger($event) {
    if(!in_array($event,array('INSERT','UPDATE'),true))throw new InvalidArgumentException('Evento inválido.');
    return "BEGIN IF COALESCE(@mka_dashboard_pg_rollback,0) <> 1 AND (NOT (NEW.pgcorte <=> 'sim') OR NOT (NEW.pgaviso <=> 'sim')) AND EXISTS(SELECT 1 FROM suite_dashboard_pg_settings WHERE id=1 AND enabled=1) AND ".mka_dashboard_pg_native_predicate()." THEN SET NEW.pgcorte='sim', NEW.pgaviso='sim'; END IF; END";
}
function mka_dashboard_pg_install($db) {
    $columns=array();$q=$db->query("SHOW COLUMNS FROM sis_cliente WHERE Field IN ('id','uuid_cliente','pgcorte','pgaviso')");
    while($r=$q->fetch_assoc())$columns[$r['Field']]=$r;
    if(count($columns)!==4)throw new RuntimeException('Campos nativos PGCORTE/PGAVISO indisponíveis.');
    $db->query("CREATE TABLE IF NOT EXISTS suite_dashboard_pg_settings(id TINYINT PRIMARY KEY,enabled TINYINT NOT NULL DEFAULT 1,revision INT NOT NULL DEFAULT 1,updated_by VARCHAR(64) NOT NULL DEFAULT '',updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->query("INSERT IGNORE INTO suite_dashboard_pg_settings(id,enabled) VALUES(1,1)");
    $db->query("CREATE TABLE IF NOT EXISTS suite_dashboard_pg_batches(batch CHAR(32) PRIMARY KEY,operator VARCHAR(64) NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,changed_count INT NOT NULL DEFAULT 0,status VARCHAR(16) NOT NULL DEFAULT 'applied',rollback_by VARCHAR(64) NULL,rollback_at DATETIME NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->query("CREATE TABLE IF NOT EXISTS suite_dashboard_pg_rows(batch CHAR(32) NOT NULL,client_id BIGINT NOT NULL,client_uuid VARCHAR(64) NULL,before_pgcorte VARCHAR(8) NULL,before_pgaviso VARCHAR(8) NULL,restored TINYINT NOT NULL DEFAULT 0,PRIMARY KEY(batch,client_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // Validate the native option before installing triggers that reference it.
    mka_dashboard_pg_native_state($db);
    $db->query("CREATE TABLE IF NOT EXISTS suite_dashboard_pg_trigger_backup(trigger_name VARCHAR(64) PRIMARY KEY,event_name VARCHAR(8) NOT NULL,body LONGTEXT NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    foreach(array('INSERT','UPDATE') as $event){
        $name='mka_dashboard_pg_'.strtolower($event);
        $q=$db->prepare('SELECT ACTION_STATEMENT,ACTION_TIMING,EVENT_MANIPULATION FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND TRIGGER_NAME=?');$q->bind_param('s',$name);$q->execute();$old=$q->get_result()->fetch_assoc();
        $body=mka_dashboard_pg_trigger($event);
        if($old){
            if($old['ACTION_TIMING']!=='BEFORE'||$old['EVENT_MANIPULATION']!==$event)throw new RuntimeException('Trigger homônimo personalizado preservado: '.$name);
            if(trim($old['ACTION_STATEMENT'])===$body)continue;
            if(trim($old['ACTION_STATEMENT'])!==mka_dashboard_pg_legacy_trigger())throw new RuntimeException('Trigger homônimo personalizado preservado: '.$name);
            $saved=$old['ACTION_STATEMENT'];
            $q=$db->prepare('INSERT IGNORE INTO suite_dashboard_pg_trigger_backup(trigger_name,event_name,body) VALUES(?,?,?)');$q->bind_param('sss',$name,$event,$saved);$q->execute();
            $db->query('DROP TRIGGER '.$name);
            try{$db->query('CREATE TRIGGER '.$name.' BEFORE '.$event.' ON sis_cliente FOR EACH ROW '.$body);}
            catch(Throwable $error){$db->query('CREATE TRIGGER '.$name.' BEFORE '.$event.' ON sis_cliente FOR EACH ROW '.$saved);throw $error;}
        }else $db->query('CREATE TRIGGER '.$name.' BEFORE '.$event.' ON sis_cliente FOR EACH ROW '.$body);
    }
}
function mka_dashboard_pg_status($db) {
    mka_dashboard_pg_assert_enforcement($db);
    $row=$db->query('SELECT enabled,revision,updated_by,updated_at FROM suite_dashboard_pg_settings WHERE id=1')->fetch_assoc();
    if(!$row)throw new RuntimeException('Configuração PGCORTE/PGAVISO não instalada.');
    $row['enabled']=(bool)$row['enabled'];$row['revision']=(int)$row['revision'];
    $row=array_merge($row,mka_dashboard_pg_native_state($db));
    $row['effective']=$row['enabled']&&$row['applicable'];
    $row['pending']=(int)$db->query("SELECT COUNT(*) FROM sis_cliente WHERE NOT(pgcorte <=> 'sim') OR NOT(pgaviso <=> 'sim')")->fetch_row()[0];
    $row['batches']=$db->query('SELECT batch,operator,created_at,changed_count,status,rollback_by,rollback_at FROM suite_dashboard_pg_batches ORDER BY created_at DESC,batch DESC LIMIT 20')->fetch_all(MYSQLI_ASSOC);
    return $row;
}
function mka_dashboard_pg_transactional($db) {
    $q=$db->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sis_cliente'");$row=$q->fetch_assoc();
    if(!$row||!in_array(strtolower($row['ENGINE']),array('innodb','tokudb'),true))throw new RuntimeException('Aplicação em lote requer tabela de clientes transacional.');
}
function mka_dashboard_pg_save($db,$operator,$enabled,$revision) {
    mka_dashboard_pg_assert_enforcement($db);
    if(!in_array($enabled,array('sim','nao'),true)||!ctype_digit((string)$revision))throw new InvalidArgumentException('Configuração inválida.');
    $value=$enabled==='sim'?1:0;$revision=(int)$revision;
    $q=$db->prepare('UPDATE suite_dashboard_pg_settings SET enabled=?,revision=revision+1,updated_by=?,updated_at=NOW() WHERE id=1 AND revision=?');$q->bind_param('isi',$value,$operator,$revision);$q->execute();
    if($q->affected_rows!==1)throw new UnexpectedValueException('Configuração alterada por outro operador. Atualize a página.');
}
function mka_dashboard_pg_assert_enforcement($db) {
    foreach(array('INSERT','UPDATE') as $event){
        $name='mka_dashboard_pg_'.strtolower($event);
        $q=$db->prepare('SELECT ACTION_STATEMENT,ACTION_TIMING,EVENT_MANIPULATION FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND TRIGGER_NAME=?');$q->bind_param('s',$name);$q->execute();$row=$q->get_result()->fetch_assoc();
        if(!$row||trim($row['ACTION_STATEMENT'])!==mka_dashboard_pg_trigger($event)||$row['ACTION_TIMING']!=='BEFORE'||$row['EVENT_MANIPULATION']!==$event)throw new RuntimeException('Garantia no servidor indisponível. Verifique a instalação de PGCORTE/PGAVISO no Dashboard.');
    }
}
function mka_dashboard_pg_apply($db,$operator,$expected) {
    mka_dashboard_pg_transactional($db);mka_dashboard_pg_assert_enforcement($db);
    if(!mka_dashboard_pg_native_state($db)['applicable'])throw new DomainException('O bloqueio nativo está como não exibir ou indisponível. Nenhum cliente foi alterado.');
    $batch=bin2hex(random_bytes(16));$db->begin_transaction();
    try{
        $db->query('SELECT id FROM suite_dashboard_pg_settings WHERE id=1 FOR UPDATE');
        $q=$db->prepare('INSERT INTO suite_dashboard_pg_batches(batch,operator) VALUES(?,?)');$q->bind_param('ss',$batch,$operator);$q->execute();
        $q=$db->prepare("INSERT INTO suite_dashboard_pg_rows(batch,client_id,client_uuid,before_pgcorte,before_pgaviso) SELECT ?,id,uuid_cliente,pgcorte,pgaviso FROM sis_cliente WHERE NOT(pgcorte <=> 'sim') OR NOT(pgaviso <=> 'sim') FOR UPDATE");$q->bind_param('s',$batch);$q->execute();$count=$q->affected_rows;
        if($count!==(int)$expected)throw new UnexpectedValueException('A quantidade de clientes mudou. Confira a contagem antes de aplicar.');
        $q=$db->prepare("UPDATE sis_cliente c INNER JOIN suite_dashboard_pg_rows r ON r.client_id=c.id AND r.client_uuid <=> c.uuid_cliente SET c.pgcorte='sim',c.pgaviso='sim' WHERE r.batch=? AND c.pgcorte <=> r.before_pgcorte AND c.pgaviso <=> r.before_pgaviso AND ".mka_dashboard_pg_native_predicate());$q->bind_param('s',$batch);$q->execute();
        if($q->affected_rows!==$count)throw new UnexpectedValueException('Clientes alterados durante a aplicação. Operação cancelada.');
        $q=$db->prepare('UPDATE suite_dashboard_pg_batches SET changed_count=? WHERE batch=?');$q->bind_param('is',$count,$batch);$q->execute();
        $db->commit();return array('batch'=>$batch,'changed'=>$count);
    }catch(Throwable $error){$db->rollback();throw $error;}
}
function mka_dashboard_pg_rollback($db,$operator,$batch) {
    if(!is_string($batch)||!preg_match('/^[a-f0-9]{32}$/D',$batch))throw new InvalidArgumentException('Lote inválido.');
    mka_dashboard_pg_transactional($db);$db->begin_transaction();
    try{
        $policy=$db->query('SELECT enabled FROM suite_dashboard_pg_settings WHERE id=1 FOR UPDATE')->fetch_assoc();
        if($policy && (int)$policy['enabled']===1)throw new DomainException('Desative a manutenção automática antes de restaurar um lote.');
        $q=$db->prepare("SELECT batch FROM suite_dashboard_pg_batches WHERE batch=? AND status IN ('applied','partial') FOR UPDATE");$q->bind_param('s',$batch);$q->execute();
        if(!$q->get_result()->fetch_assoc())throw new InvalidArgumentException('Lote indisponível para rollback.');
        $db->query('SET @mka_dashboard_pg_rollback=1');
        $q=$db->prepare("SELECT c.id FROM sis_cliente c INNER JOIN suite_dashboard_pg_rows r ON r.client_id=c.id AND r.client_uuid <=> c.uuid_cliente WHERE r.batch=? AND r.restored=0 AND c.pgcorte='sim' AND c.pgaviso='sim' FOR UPDATE");$q->bind_param('s',$batch);$q->execute();$eligible=$q->get_result()->num_rows;
        $q=$db->prepare("UPDATE sis_cliente c INNER JOIN suite_dashboard_pg_rows r ON r.client_id=c.id AND r.client_uuid <=> c.uuid_cliente SET c.pgcorte=r.before_pgcorte,c.pgaviso=r.before_pgaviso,r.restored=1 WHERE r.batch=? AND r.restored=0 AND c.pgcorte='sim' AND c.pgaviso='sim'");$q->bind_param('s',$batch);$q->execute();
        $q=$db->prepare('SELECT COUNT(*) FROM suite_dashboard_pg_rows WHERE batch=? AND restored=0');$q->bind_param('s',$batch);$q->execute();$skipped=(int)$q->get_result()->fetch_row()[0];$status=$skipped?'partial':'rolled_back';
        $q=$db->prepare('UPDATE suite_dashboard_pg_batches SET status=?,rollback_by=?,rollback_at=NOW() WHERE batch=?');$q->bind_param('sss',$status,$operator,$batch);$q->execute();
        $db->commit();return array('restored'=>$eligible,'preserved'=>$skipped);
    }catch(Throwable $error){$db->rollback();throw $error;}
    finally{$db->query('SET @mka_dashboard_pg_rollback=0');}
}
