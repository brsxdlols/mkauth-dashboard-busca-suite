<?php
// Dashboard-owned timestamps. Existing requests remain unknown when no date was stored.
function mka_website_request_install(mysqli $db) {
    $db->query("CREATE TABLE IF NOT EXISTS suite_website_request_dates (uuid_solic VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, created_at DATETIME NULL) ENGINE=InnoDB");
    $db->query("INSERT IGNORE INTO suite_website_request_dates (uuid_solic,created_at) SELECT uuid_solic,NULL FROM sis_solic WHERE uuid_solic IS NOT NULL AND uuid_solic<>''");
    $body="BEGIN IF NEW.uuid_solic IS NOT NULL AND NEW.uuid_solic<>'' THEN INSERT IGNORE INTO suite_website_request_dates (uuid_solic,created_at) VALUES (NEW.uuid_solic,NOW()); END IF; END";
    $q=$db->query("SHOW TRIGGERS WHERE `Trigger`='mka_suite_website_created'");
    if($r=$q->fetch_assoc()) {
        if($r['Table']!=='sis_solic'||$r['Timing']!=='AFTER'||$r['Event']!=='INSERT'||trim($r['Statement'])!==$body)throw new RuntimeException('Existing timestamp trigger differs; preserved.');
    } else $db->query('CREATE TRIGGER mka_suite_website_created AFTER INSERT ON sis_solic FOR EACH ROW '.$body);
}
function mka_website_request_date(mysqli $db, $uuid, $native=null) {
    static $maps=[];
    $key=spl_object_hash($db);
    if(!isset($maps[$key])) {
        $maps[$key]=[];
        try {
            $q=$db->query("SELECT d.uuid_solic,d.created_at FROM suite_website_request_dates d INNER JOIN sis_solic s ON s.uuid_solic=d.uuid_solic WHERE s.status='aberto' AND d.created_at IS NOT NULL");
            if($q)while($row=$q->fetch_assoc())$maps[$key][(string)$row['uuid_solic']]=$row['created_at'];
        } catch(Throwable $e) { /* Older installations still render native dates. */ }
    }
    $value=$maps[$key][(string)$uuid]??$native;
    if(!is_string($value)||!preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}(?: [0-9]{2}:[0-9]{2}:[0-9]{2})?$/D',$value))return '';
    $format=strlen($value)===10?'Y-m-d':'Y-m-d H:i:s';
    $date=DateTimeImmutable::createFromFormat('!'.$format,$value);
    if(!$date||$date->format($format)!==$value)return '';
    return $date->format(strlen($value)===10?'d/m/Y':'d/m/Y H:i:s');
}
