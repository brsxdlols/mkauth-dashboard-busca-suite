<?php
// Optional new-client policy. Never enforced on UPDATE or existing clients.
function mka_registration_trigger() {
    return "BEGIN IF EXISTS(SELECT 1 FROM suite_dashboard_registration_settings WHERE id=1 AND simultaneous=1) THEN SET NEW.simultaneo='sim'; END IF; END";
}
function mka_registration_assert($db) {
    $r=$db->query("SELECT ACTION_STATEMENT,ACTION_TIMING,EVENT_MANIPULATION FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND TRIGGER_NAME='mka_dashboard_simultaneous_insert'")->fetch_assoc();
    if(!$r||trim($r['ACTION_STATEMENT'])!==mka_registration_trigger()||$r['ACTION_TIMING']!=='BEFORE'||$r['EVENT_MANIPULATION']!=='INSERT')throw new RuntimeException('Política de novos cadastros indisponível no servidor. Confira a instalação.');
}
function mka_registration_install($db) {
    if($db->query("SHOW COLUMNS FROM sis_cliente LIKE 'simultaneo'")->num_rows!==1)throw new RuntimeException('Campo nativo de acessos simultâneos indisponível.');
    $db->query("CREATE TABLE IF NOT EXISTS suite_dashboard_registration_settings(id TINYINT PRIMARY KEY,simultaneous TINYINT NOT NULL DEFAULT 0,revision INT NOT NULL DEFAULT 1,updated_by VARCHAR(64) NOT NULL DEFAULT '',updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // Every fresh installation is opt-in. Reinstallation preserves the saved choice.
    $db->query('INSERT IGNORE INTO suite_dashboard_registration_settings(id,simultaneous) VALUES(1,0)');
    $old=$db->query("SELECT 1 FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND TRIGGER_NAME='mka_dashboard_simultaneous_insert'")->num_rows;
    if(!$old)$db->query('CREATE TRIGGER mka_dashboard_simultaneous_insert BEFORE INSERT ON sis_cliente FOR EACH ROW '.mka_registration_trigger());
    mka_registration_assert($db);
}
function mka_registration_state($db) {
    $r=$db->query('SELECT simultaneous,revision,updated_by,updated_at FROM suite_dashboard_registration_settings WHERE id=1')->fetch_assoc();
    if(!$r)throw new RuntimeException('Padrões de cadastro não instalados.');
    $r['simultaneous']=(bool)$r['simultaneous'];$r['revision']=(int)$r['revision'];return $r;
}
function mka_registration_save($db,$operator,$value,$revision) {
    if(!in_array($value,array('sim','nao'),true)||!ctype_digit((string)$revision))throw new InvalidArgumentException('Configuração inválida.');
    mka_registration_assert($db);$enabled=$value==='sim'?1:0;$revision=(int)$revision;
    $q=$db->prepare('UPDATE suite_dashboard_registration_settings SET simultaneous=?,revision=revision+1,updated_by=?,updated_at=NOW() WHERE id=1 AND revision=?');$q->bind_param('isi',$enabled,$operator,$revision);$q->execute();
    if($q->affected_rows!==1)throw new UnexpectedValueException('Outro operador alterou a configuração. Atualize a página.');
}
