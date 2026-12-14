#!/bin/sh
set -eu

# Verify actual installed artifacts, not only a marker or a version string.
manifest=/var/lib/mkauth_radius_ppp_reconcile/installed.sha256
installer_id=$(sha256sum "$0" | cut -d ' ' -f 1)
configuration_id=$(printf '%s\n' "${MYSQL_HOST:-127.0.0.1}" "${MYSQL_USER:-root}" "${MYSQL_PASS:-vertrigo}" "${MYSQL_DB:-mkradius}" "${API_USER:-mkauth}" "${API_PORT:-8728}" "${FALLBACK_API_PASS:-123456}" "${PPP_SERVICES:-pppoe}" "${CRON_INTERVAL:-preserve-current}" | sha256sum | cut -d ' ' -f 1)
if [ -f "$manifest" ] && [ -f "$manifest.installer" ] &&
   [ "$(cat "$manifest.installer")" = "$installer_id" ] &&
   [ -f "$manifest.configuration" ] &&
   [ "$(cat "$manifest.configuration")" = "$configuration_id" ] &&
   [ ! -f /etc/cron.d/sistel-radius-ppp-reconcile ] &&
   sha256sum -c "$manifest" >/dev/null 2>&1; then
  echo 'Reconciliador, guarda, status e cron conferidos: jÃ¡ aplicados; instalaÃ§Ã£o ignorada.'
  exit 0
fi

# Install log protection before the database backup or the first reconcile run.
INSTALLER_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
test -f "$INSTALLER_DIR/radacct-maintenance.sh" || { echo 'Ferramenta de manutenÃ§Ã£o ausente.' >&2; exit 1; }
bash -n "$INSTALLER_DIR/radacct-maintenance.sh"
if [ ! -f "$INSTALLER_DIR/install-radius-log-cleanup.sh" ]; then
  echo "Erro: instalador de limpeza do log ausente." >&2
  exit 1
fi
sh "$INSTALLER_DIR/install-radius-log-cleanup.sh"

SCRIPT_DIR="/opt/mk-auth/scripts"
SCRIPT_FILE="$SCRIPT_DIR/mkauth_radius_ppp_reconcile.php"
CRON_FILE="/etc/cron.d/mkauth-radius-ppp-reconcile"
LEGACY_CRON_FILE="/etc/cron.d/sistel-radius-ppp-reconcile"
LEGACY_SCRIPT_FILE="$SCRIPT_DIR/sistel_radius_ppp_reconcile.php"
BACKUP_DIR="/root/mkauth_radius_reconcile_backup_$(date +%Y%m%d_%H%M%S)"
LOG_FILE="/var/log/mkauth_radius_ppp_reconcile.log"
STATE_DIR="/var/lib/mkauth_radius_ppp_reconcile"
STATE_FILE="$STATE_DIR/status.json"
ADMIN_DIR="/opt/mk-auth/admin"
DASHBOARD_DIR="$ADMIN_DIR/addons/dashboard"
DASHBOARD_INDEX="$DASHBOARD_DIR/index.php"
DASHBOARD_STATUS="$DASHBOARD_DIR/radius_status.php"

MYSQL_HOST="${MYSQL_HOST:-127.0.0.1}"
MYSQL_USER="${MYSQL_USER:-root}"
MYSQL_PASS="${MYSQL_PASS:-vertrigo}"
MYSQL_DB="${MYSQL_DB:-mkradius}"
API_USER="${API_USER:-mkauth}"
API_PORT="${API_PORT:-8728}"
FALLBACK_API_PASS="${FALLBACK_API_PASS:-123456}"
PPP_SERVICES="${PPP_SERVICES:-pppoe}"
# BEGIN MKA-CRON-PRESERVE
mka_reconcile_schedule() {
  schedule_file=$1
  if [ -n "${CRON_INTERVAL:-}" ]; then
    resolved_schedule=$CRON_INTERVAL
  elif [ -f "$schedule_file" ]; then
    # Preserve exactly one existing suite reconcile job. Never evaluate cron text.
    resolved_schedule=$(awk '$0 !~ /^[[:space:]]*#/ && $6 == "root" && /mkauth_radius_ppp_reconcile[.]php/ {print $1" "$2" "$3" "$4" "$5}' "$schedule_file")
    [ -n "$resolved_schedule" ] || { echo 'Agendamento existente desconhecido; preservado. Informe CRON_INTERVAL explicitamente.' >&2; return 1; }
  else
    # Stable local spread without DNS/network access. Only a new installation receives this default.
    schedule_seed=0
    if [ -r /etc/machine-id ]; then schedule_seed=$(cksum /etc/machine-id | awk '{print $1 % 10}'); fi
    resolved_schedule=$(awk -v start="$schedule_seed" 'BEGIN {for(i=start;i<60;i+=10)printf "%s%d",i==start?"":",",i;print " * * * *"}')
  fi
  printf '%s\n' "$resolved_schedule" | awk 'NF!=5 {exit 1} {for(i=1;i<=5;i++)if($i !~ /^[0-9*,\/-]+$/)exit 1} END {if(NR!=1)exit 1}' || {
    echo 'Agendamento invalido ou ambiguo; nenhum cron substituido.' >&2; return 1;
  }
  printf '%s\n' "$resolved_schedule"
}
# END MKA-CRON-PRESERVE
CRON_INTERVAL=$(mka_reconcile_schedule "$CRON_FILE")

mkdir -p "$SCRIPT_DIR" "$BACKUP_DIR" "$STATE_DIR" "$DASHBOARD_DIR"
chmod 755 "$STATE_DIR"
test ! -L "$SCRIPT_DIR/mkauth_radius_journal_sync.py" || { echo 'Helper de journal simbolico preservado.' >&2; exit 1; }
python3 -m py_compile "$INSTALLER_DIR/mkauth_radius_journal_sync.py"
if [ -f "$SCRIPT_DIR/mkauth_radius_journal_sync.py" ]; then cp -a "$SCRIPT_DIR/mkauth_radius_journal_sync.py" "$BACKUP_DIR/"; fi
install -m 0700 "$INSTALLER_DIR/mkauth_radius_journal_sync.py" "$SCRIPT_DIR/mkauth_radius_journal_sync.py"

if [ -f "$SCRIPT_FILE" ]; then
  cp -a "$SCRIPT_FILE" "$BACKUP_DIR/$(basename "$SCRIPT_FILE").bak"
fi
if [ -f "$CRON_FILE" ]; then
  cp -a "$CRON_FILE" "$BACKUP_DIR/$(basename "$CRON_FILE").bak"
fi
if [ -f "$LEGACY_CRON_FILE" ]; then
  cp -a "$LEGACY_CRON_FILE" "$BACKUP_DIR/$(basename "$LEGACY_CRON_FILE").legacy.bak"
fi
if [ -f "$LEGACY_SCRIPT_FILE" ]; then
  cp -a "$LEGACY_SCRIPT_FILE" "$BACKUP_DIR/$(basename "$LEGACY_SCRIPT_FILE").legacy.bak"
fi
if [ -f "$DASHBOARD_INDEX" ]; then
  cp -a "$DASHBOARD_INDEX" "$BACKUP_DIR/dashboard_index.php.bak"
fi
if [ -f "$DASHBOARD_STATUS" ]; then
  cp -a "$DASHBOARD_STATUS" "$BACKUP_DIR/radius_status.php.bak"
fi

chmod 700 "$BACKUP_DIR"
mysqldump -h"$MYSQL_HOST" -u"$MYSQL_USER" -p"$MYSQL_PASS" --single-transaction --skip-lock-tables "$MYSQL_DB" radacct nas > "$BACKUP_DIR/radacct_nas.sql"
gzip "$BACKUP_DIR/radacct_nas.sql"

# The standalone installer used the "sistel" names below. Disable that
# implementation before installing this suite version so two reconcilers can
# never update radacct concurrently.
pkill -f '[s]istel_radius_ppp_reconcile.php' 2>/dev/null || true
rm -f "$LEGACY_CRON_FILE" "$LEGACY_SCRIPT_FILE"

if [ -f "$SCRIPT_DIR/mkauth_radius_offline_guard.php" ]; then
  cp -a "$SCRIPT_DIR/mkauth_radius_offline_guard.php" "$BACKUP_DIR/"
fi
cat > "$SCRIPT_DIR/mkauth_radius_offline_guard.php.next" <<'GUARD_PHP'
<?php
function mka_reconcile_execute($statement) {
    if (!isset($GLOBALS['mka_reconcile_query_count'])) $GLOBALS['mka_reconcile_query_count'] = 0;
    $GLOBALS['mka_reconcile_query_count']++;
    return $statement->execute();
}
function mka_reconcile_query($db, $sql) {
    if (!isset($GLOBALS['mka_reconcile_query_count'])) $GLOBALS['mka_reconcile_query_count'] = 0;
    $GLOBALS['mka_reconcile_query_count']++;
    return $db->query($sql);
}
// mka-reconcile-owner-scope-v1: a shared NAS does not establish local ownership.
function mka_reconcile_scope_load($db, $names) {
    if (!isset($GLOBALS['mka_reconcile_scope_checked'])) $GLOBALS['mka_reconcile_scope_checked'] = array();
    if (!isset($GLOBALS['mka_reconcile_owned_scope'])) $GLOBALS['mka_reconcile_owned_scope'] = array();
    $pending = array();
    foreach ($names as $name) {
        $name = trim((string)$name); $key = strtolower($name);
        if ($key !== '' && !isset($GLOBALS['mka_reconcile_scope_checked'][$key])) {
            $pending[$name] = true; $pending[$key] = true;
        }
    }
    foreach (array_chunk(array_keys($pending), 500) as $chunk) {
        $placeholders = implode(',',array_fill(0,count($chunk),'?'));
        $queries = array(
            "SELECT login AS login_name FROM sis_cliente WHERE login IN (".$placeholders.")",
            "SELECT a.username AS login_name FROM sis_adicional a INNER JOIN sis_cliente c ON c.login=a.login WHERE a.username IN (".$placeholders.")"
        );
        $owned = array();
        foreach ($queries as $sql) {
            $statement = $db->prepare($sql);
            if (!$statement) throw new RuntimeException('Native subscriber scope unavailable; no unscoped correction allowed',7101);
            $bindings = array(str_repeat('s',count($chunk)));
            foreach (array_keys($chunk) as $index) $bindings[] =& $chunk[$index];
            if (!call_user_func_array(array($statement,'bind_param'),$bindings)) throw new RuntimeException('Native scope parameter binding failed',7102);
            if (!mka_reconcile_execute($statement)) throw new RuntimeException('Native subscriber scope read failed; correction refused',7103);
            $result = $statement->get_result();
            if ($result === false) throw new RuntimeException('Native subscriber scope result unavailable; code='.(int)$statement->errno,7104);
            while ($row = $result->fetch_assoc()) $owned[strtolower(trim($row['login_name']))] = true;
            $statement->close();
        }
        foreach ($chunk as $name) $GLOBALS['mka_reconcile_scope_checked'][strtolower(trim($name))] = true;
        foreach ($owned as $name => $value) $GLOBALS['mka_reconcile_owned_scope'][$name] = true;
    }
}
function mka_reconcile_is_owned($name) {
    $key = strtolower(trim((string)$name));
    return $key !== '' && isset($GLOBALS['mka_reconcile_owned_scope'][$key]);
}
// mka-reconcile-journal-v1: write-ahead recovery plus applied-only history.
function mka_journal_syncer($directory) {
    static $contexts = array();
    $root = realpath($directory);
    if ($root === false) throw new RuntimeException('Rollback directory unavailable');
    if (isset($contexts[$root])) return $contexts[$root];
    $helper = __DIR__.'/mkauth_radius_journal_sync.py';
    if (count($contexts) >= 4 || !function_exists('proc_open') || is_link($helper) || !is_file($helper)) throw new RuntimeException('Durable rollback service unavailable',7201);
    $pipes = array();
    $command = '/usr/bin/python3 -u '.escapeshellarg($helper).' --root '.escapeshellarg($root);
    $process = proc_open($command,array(0=>array('pipe','r'),1=>array('pipe','w'),2=>array('pipe','w')),$pipes);
    if (!is_resource($process)) throw new RuntimeException('Durable rollback service failed',7202);
    stream_set_timeout($pipes[1],5); stream_set_blocking($pipes[2],false);
    if (fgets($pipes[1],32) !== "READY\n") {
        foreach ($pipes as $pipe) fclose($pipe); proc_terminate($process); proc_close($process);
        throw new RuntimeException('Durable rollback readiness failed',7203);
    }
    $context = array('process'=>$process,'input'=>$pipes[0],'output'=>$pipes[1],'error'=>$pipes[2]);
    $contexts[$root] = $context;
    register_shutdown_function(function() use ($context) {
        fclose($context['input']); fclose($context['output']); fclose($context['error']); proc_close($context['process']);
    });
    return $context;
}
function mka_journal_sync_stream($stream) {
    $meta = stream_get_meta_data($stream); $path = $meta['uri'];
    $directory = dirname($path);
    if (basename($directory) === 'journal-pending') $directory = dirname($directory);
    $context = mka_journal_syncer($directory);
    $request = json_encode(array('path'=>$path))."\n";
    if (fwrite($context['input'],$request) !== strlen($request) || !fflush($context['input']) || fgets($context['output'],32) !== "OK\n") throw new RuntimeException('Durable rollback synchronization failed; recovery record preserved',7204);
}
function mka_journal_write_all($stream, $data) {
    $offset = 0; $length = strlen($data);
    while ($offset < $length) {
        $written = fwrite($stream, substr($data, $offset));
        if ($written === false || $written === 0) throw new RuntimeException('Rollback write failed');
        $offset += $written;
    }
    if (!fflush($stream)) throw new RuntimeException('Rollback flush failed');
    mka_journal_sync_stream($stream);
}
function mka_journal_min_free_bytes() {
    global $cfg;
    if (isset($cfg['rollback_min_free_bytes'])) {
        if (!is_int($cfg['rollback_min_free_bytes']) || $cfg['rollback_min_free_bytes'] < 33554432) throw new RuntimeException('Invalid rollback free-space reserve',7303);
        return $cfg['rollback_min_free_bytes'];
    }
    static $minimum = null;
    if ($minimum !== null) return $minimum;
    $value = 268435456; $path = '/etc/mkauth-suite-storage.json';
    if (file_exists($path) || is_link($path)) {
        $info = @stat($path);
        if (is_link($path) || !$info || ($info['mode'] & 0022) || $info['size'] > 65536) throw new RuntimeException('Unsafe storage policy; correction refused',7304);
        $policy = json_decode(file_get_contents($path), true);
        if (!is_array($policy)) throw new RuntimeException('Invalid storage policy; correction refused',7305);
        if (isset($policy['minimum_free_bytes'])) {
            if (!is_int($policy['minimum_free_bytes']) || $policy['minimum_free_bytes'] < 33554432) throw new RuntimeException('Invalid storage reserve; correction refused',7306);
            $value = $policy['minimum_free_bytes'];
        }
    }
    $minimum = $value; return $minimum;
}
function mka_reconcile_storage_ready($directory, $expected = 1048576) {
    $unresolved = glob($directory.'/journal-pending/*.json');
    if ($unresolved === false || count($unresolved)) throw new RuntimeException('Unresolved rollback recovery requires review; accounting correction refused',7301);
    $free = @disk_free_space($directory);
    if ($free === false || $free < mka_journal_min_free_bytes() + $expected) throw new RuntimeException('Insufficient rollback space; accounting correction refused',7302);
    mka_journal_syncer($directory);
}
function mka_journal_prepare($file, $record) {
    $directory = dirname($file) . '/journal-pending';
    if (is_link($directory) || is_link($file)) throw new RuntimeException('Symbolic rollback path refused');
    if (!is_dir($directory) && !mkdir($directory, 0700)) throw new RuntimeException('Pending rollback directory failed');
    $operation = isset($record['operation']) ? $record['operation'] : 'offline';
    $row = isset($record['row_php_base64']) ? $record['row_php_base64'] : base64_encode(serialize($record['row']));
    $id = hash('sha256', $operation . "\0" . $row);
    $record['operation_id'] = $id; $record['journal_version'] = 1;
    $encoded = json_encode($record);
    if ($encoded === false || strlen($encoded) > 4194304) throw new RuntimeException('Rollback encoding/size refused');
    mka_reconcile_storage_ready(dirname($file), 2*strlen($encoded)+8192);
    $pending = $directory . '/' . $id . '.json';
    $stream = @fopen($pending, 'xb');
    if (!$stream) throw new RuntimeException('Unresolved or unwritable pending rollback; operation preserved');
    chmod($pending, 0600);
    try { mka_journal_write_all($stream, $encoded . "\n"); }
    catch (Exception $error) { fclose($stream); unlink($pending); throw $error; }
    fclose($stream);
    return array('file'=>$file, 'pending'=>$pending, 'encoded'=>$encoded);
}
function mka_journal_finish($journal, $affected) {
    // An uncertain SQL result must retain its write-ahead recovery record.
    if ($affected === null) return;
    if ($affected === 0) {
        if (!unlink($journal['pending'])) throw new RuntimeException('No-op pending rollback cleanup failed');
        return;
    }
    if ($affected !== 1) throw new RuntimeException('Unexpected accounting update count; pending rollback preserved');
    $stream = @fopen($journal['file'], 'c+b');
    if (!$stream) throw new RuntimeException('Applied journal unavailable; pending recovery preserved');
    chmod($journal['file'],0600);
    if (!flock($stream,LOCK_EX)) { fclose($stream); throw new RuntimeException('Applied journal lock failed; pending recovery preserved'); }
    fseek($stream,0,SEEK_END); $before = ftell($stream);
    try { mka_journal_write_all($stream, $journal['encoded'] . "\n"); }
    catch (Exception $error) {
        ftruncate($stream,$before); fflush($stream); flock($stream,LOCK_UN); fclose($stream); throw $error;
    }
    flock($stream,LOCK_UN); fclose($stream);
    if (!unlink($journal['pending'])) throw new RuntimeException('Applied journal saved; pending recovery requires inspection');
}
function offline_guard_path($router) {
    global $cfg;
    return dirname($cfg['state_file']) . '/offline-' . md5($router) . '.json';
}
function offline_guard_reset($router, $apply) {
    if ($apply) file_put_contents(offline_guard_path($router), '{}', LOCK_EX);
}
function offline_guard_signature($row) {
    $fields = array($row['acctsessionid'], $row['acctstarttime'], $row['acctupdatetime'], $row['username']);
    $encoded = json_encode($fields);
    // Preserve existing signatures for valid UTF-8; retain exact bytes otherwise.
    return hash('sha256', $encoded === false ? "php-serialize-v1\0" . serialize($fields) : $encoded);
}
function offline_guard_confirmation_window($cronText = null) {
    // Derive only a bounded grace from a recognized root-owned frequent cron.
    // Unknown schedules retain the original conservative 600-second policy.
    if ($cronText === null) {
        $path = '/etc/cron.d/mkauth-radius-ppp-reconcile';
        if (is_link($path) || !is_file($path)) return 600;
        $info = stat($path);
        if (!$info || $info['uid'] !== 0 || ($info['mode'] & 0022) || $info['size'] > 65536) return 600;
        $cronText = file_get_contents($path);
        if (!is_string($cronText)) return 600;
    }
    $jobs = array();
    foreach (explode("\n", $cronText) as $line) {
        $line = trim(explode('#', $line, 2)[0]);
        if ($line === '' || strpos($line, 'mkauth_radius_ppp_reconcile.php') === false) continue;
        $parts = preg_split('/\s+/', $line, 7);
        if (count($parts) !== 7 || $parts[5] !== 'root' || array_slice($parts, 1, 4) !== array('*','*','*','*') || !preg_match('/(?:^|\s)(?:\/[^\s]+\/)?php[0-9.]*\s/', $parts[6]) || !preg_match('/(?:^|[\/"\s])mkauth_radius_ppp_reconcile\.php(?:["\s]|$)/', $parts[6]) || !preg_match('/(?:^|\s)--apply(?:\s|$)/', $parts[6])) return 600;
        $jobs[] = $parts[0];
    }
    if (count($jobs) !== 1) return 600;
    $field = $jobs[0]; $minutes = array();
    if ($field === '*') $minutes = range(0, 59);
    elseif (preg_match('/^\*\/([1-9]|[1-5][0-9])$/D', $field, $m)) $minutes = range(0, 59, (int)$m[1]);
    elseif (preg_match('/^[0-9]+(?:,[0-9]+)*$/D', $field)) {
        foreach (explode(',', $field) as $minute) { if ((int)$minute > 59) return 600; $minutes[] = (int)$minute; }
        $minutes = array_values(array_unique($minutes)); sort($minutes, SORT_NUMERIC);
    } else return 600;
    $maxGap = 0; $count = count($minutes);
    foreach ($minutes as $i => $minute) $maxGap = max($maxGap, ($i+1 < $count ? $minutes[$i+1] : $minutes[0]+60) - $minute);
    if ($maxGap > 15) return 600;
    return max(600, $maxGap * 60 + 120);
}
function offline_guard($db, $router, $active, $apply, $onlyLogin, &$stats) {
    global $cfg;
    $window = isset($cfg['offline_confirmation_window']) ? $cfg['offline_confirmation_window'] : offline_guard_confirmation_window();
    if (!is_int($window) || $window < 600 || $window > 1800) $window = 600;
    $stats['offline_confirmation_window_seconds'] = $window;
    $present = array();
    foreach ($active as $ppp) {
        if (!isset($ppp['name'], $ppp['service']) || trim($ppp['name']) === '') {
            offline_guard_reset($router, $apply);
            log_line("OFFLINE_SKIP router=$router reason=malformed_snapshot");
            return;
        }
        // Preserve any login present on the NAS, including other PPP services.
        $present[strtolower(trim($ppp['name']))] = true;
    }
    if (!$present) {
        offline_guard_reset($router, $apply);
        log_line("OFFLINE_SKIP router=$router reason=empty_snapshot");
        return;
    }
    $stmt = $db->prepare("SELECT * FROM radacct WHERE nasipaddress=? AND acctstoptime IS NULL AND framedprotocol='PPP' AND (nasporttype='Ethernet' OR nasportid='Clientes')");
    $stmt->bind_param('s', $router);
    mka_reconcile_execute($stmt);
    $result = $stmt->get_result();
    $rows = array(); $logins = array(); $absent = array(); $nativeRows = array(); $scopeNames = array();
    while ($row = $result->fetch_assoc()) { $nativeRows[] = $row; $scopeNames[] = $row['username']; }
    mka_reconcile_scope_load($db, $scopeNames);
    foreach ($nativeRows as $row) {
        if (!mka_reconcile_is_owned($row['username'])) continue;
        $login = strtolower(trim($row['username']));
        $logins[$login] = true;
        if (!isset($present[$login])) { $rows[] = $row; $absent[$login] = true; }
    }
    $stmt->close();
    if (count($absent) > max(20, (int)ceil(count($logins) * 0.10))) {
        offline_guard_reset($router, $apply);
        log_line("OFFLINE_SKIP router=$router reason=mass_absence absent=" . count($absent));
        return;
    }
    $path = offline_guard_path($router);
    $previous = is_file($path) ? json_decode(file_get_contents($path), true) : array();
    if (!is_array($previous)) $previous = array();
    $next = array(); $now = time();
    foreach ($rows as $row) {
        $login = strtolower(trim($row['username']));
        if ($onlyLogin !== null && $login !== $onlyLogin) continue;
        $last = $row['acctupdatetime'] ?: $row['acctstarttime'];
        $lastTime = strtotime($last);
        if (!$lastTime || $lastTime > $now - 180) continue;
        $key = (string)$row['radacctid'];
        $signature = offline_guard_signature($row);
        $prior = isset($previous[$key]) ? $previous[$key] : null;
        $validPrior = is_array($prior) && isset($prior['signature'],$prior['seen'],$prior['first']) && $prior['signature'] === $signature && is_int($prior['seen']) && is_int($prior['first']) && $prior['first'] > 0 && $prior['first'] <= $prior['seen'] && $prior['seen'] <= $now && $prior['seen'] >= $now - $window;
        $first = $validPrior ? $prior['first'] : $now;
        $next[$key] = array('signature' => $signature, 'first' => $first, 'seen' => $now);
        if (!$validPrior || $now - $first < 120) {
            log_line("OFFLINE_PENDING login=$login router=$router radacctid=$key");
            continue;
        }
        if (!$apply) { log_line("DRY_CLOSE login=$login router=$router radacctid=$key"); continue; }
        // Back up the exact row before its conditional update; never delete history.
        $backup = dirname($path) . '/offline-rollback-' . date('Ymd') . '.jsonl';
        $record = array('captured_at' => date('c'), 'row' => $row);
        $encoded = json_encode($record);
        if ($encoded === false) {
            // Same exact-byte format already used by the reopen rollback log.
            $encoded = json_encode(array('captured_at' => date('c'), 'row_php_base64' => base64_encode(serialize($row))));
        }
        $journal = mka_journal_prepare($backup, json_decode($encoded, true));
        $update = $db->prepare("UPDATE radacct SET acctstoptime=COALESCE(acctupdatetime,acctstarttime), acctterminatecause='Lost-Service' WHERE radacctid=? AND nasipaddress=? AND acctstoptime IS NULL AND acctsessionid=? AND acctupdatetime <=> ? AND acctstarttime <=> ?");
        $update->bind_param('sssss', $row['radacctid'], $router, $row['acctsessionid'], $row['acctupdatetime'], $row['acctstarttime']);
        $updated = mka_reconcile_execute($update);
        mka_journal_finish($journal, $updated ? $update->affected_rows : null);
        if (!$updated) throw new RuntimeException('Offline conditional update failed; pending recovery preserved');
        if ($update->affected_rows === 1) {
            if (!isset($stats['closed'])) $stats['closed'] = 0;
            $stats['closed']++;
            unset($next[$key]);
            log_line("CLOSE_ABSENT login=$login router=$router radacctid=$key last_update=$last");
        }
        $update->close();
    }
    if ($apply) {
        $temp = $path . '.tmp';
        if (file_put_contents($temp, json_encode($next), LOCK_EX) === false || !rename($temp, $path)) {
            throw new RuntimeException('Offline state save failed');
        }
        chmod($path, 0600);
    }
}
GUARD_PHP
php -l "$SCRIPT_DIR/mkauth_radius_offline_guard.php.next"
chmod 600 "$SCRIPT_DIR/mkauth_radius_offline_guard.php.next"
mv "$SCRIPT_DIR/mkauth_radius_offline_guard.php.next" "$SCRIPT_DIR/mkauth_radius_offline_guard.php"
cat > "$SCRIPT_FILE.next" <<'PHP'
#!/usr/bin/env php
<?php
error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);
ini_set('display_errors', '0');
umask(0077);
$mkaReconcileStarted = microtime(true);
$mka_reconcile_query_count = 0;

$cfg = array(
    'mysql_host' => getenv('MYSQL_HOST') ?: '127.0.0.1',
    'mysql_user' => getenv('MYSQL_USER') ?: 'root',
    'mysql_pass' => getenv('MYSQL_PASS') ?: 'vertrigo',
    'mysql_db' => getenv('MYSQL_DB') ?: 'mkradius',
    'api_user' => getenv('API_USER') ?: 'mkauth',
    'api_port' => (int)(getenv('API_PORT') ?: 8728),
    'fallback_api_pass' => getenv('FALLBACK_API_PASS') ?: '123456',
    'ppp_services' => getenv('PPP_SERVICES') ?: 'pppoe',
    'log_file' => getenv('RECONCILE_LOG') ?: '/var/log/mkauth_radius_ppp_reconcile.log',
    'state_file' => getenv('RECONCILE_STATE') ?: '/var/lib/mkauth_radius_ppp_reconcile/status.json',
    'timeout' => (int)(getenv('API_TIMEOUT') ?: 8),
);

$apply = in_array('--apply', $argv, true);
$runLock = fopen('/var/lib/mkauth_radius_ppp_reconcile/run.lock', 'c');
if (!$runLock || !flock($runLock, LOCK_EX | LOCK_NB)) exit(0);
require_once __DIR__ . '/mkauth_radius_offline_guard.php';
$onlyLogin = null;
$onlyRouter = null;
foreach ($argv as $arg) {
    if (strpos($arg, '--login=') === 0) $onlyLogin = strtolower(trim(substr($arg, 8)));
    if (strpos($arg, '--router=') === 0) $onlyRouter = trim(substr($arg, 9));
}

// mka-batch-open-v1: one open-accounting snapshot per NAS. Unusual bytes use the legacy SQL comparison.
function mka_reconcile_open_index($rows, $collationSafe = true) {
    $index = array(); $safe = (bool)$collationSafe;
    foreach ($rows as $row) {
        if ($row['username'] === null || $row['acctsessionid'] === null) continue;
        if (!preg_match('/^[0-9]+$/D', (string)$row['radacctid'])) { $safe = false; continue; }
        $user = (string)$row['username']; $session = (string)$row['acctsessionid'];
        if (preg_match('/[^\x20-\x7e]/', $user.$session)) { $safe = false; continue; }
        $user = strtolower(trim($user, " "));
        // SQL REPLACE is case-sensitive; preserve its semantics, including the uppercase 0X case.
        $session = rtrim(strtolower(str_replace('0x', '', $session)), " ");
        $key = strlen($user).':'.$user.$session;
        if (!isset($index[$key]) || mka_reconcile_id_after($row['radacctid'], $index[$key]['radacctid'])) $index[$key] = $row;
    }
    return array('safe'=>$safe, 'rows'=>$index);
}
function mka_reconcile_open_find($index, $user, $session) {
    if (!$index['safe'] || preg_match('/[^\x20-\x7e]/', $user.$session)) return false;
    $key = strlen($user).':'.$user.rtrim($session, " ");
    return isset($index['rows'][$key]) ? $index['rows'][$key] : null;
}

function mka_reconcile_id_after($candidate, $previous) {
    $candidate = ltrim((string)$candidate, '0'); $previous = ltrim((string)$previous, '0');
    return strlen($candidate) > strlen($previous) || (strlen($candidate) === strlen($previous) && strcmp($candidate, $previous) > 0);
}
function mka_reconcile_batch_collation($columns) {
    $allowed = array('latin1_swedish_ci','latin1_general_ci','latin1_bin','utf8_general_ci','utf8_unicode_ci','utf8_bin','utf8mb4_general_ci','utf8mb4_unicode_ci','utf8mb4_bin','ascii_general_ci','ascii_bin');
    foreach (array('username','acctsessionid') as $column) {
        if (!isset($columns[$column]) || !in_array($columns[$column], $allowed, true)) return false;
    }
    return true;
}

function log_line($msg) {
    global $cfg;
    $line = date('Y-m-d H:i:s') . ' ' . $msg . PHP_EOL;
    echo $line;
    file_put_contents($cfg['log_file'], $line, FILE_APPEND);
}

function uptime_to_seconds($uptime) {
    $total = 0;
    if (preg_match_all('/(\d+)(w|d|h|m|s)/', (string)$uptime, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $m) {
            $n = (int)$m[1];
            if ($m[2] === 'w') $total += $n * 604800;
            if ($m[2] === 'd') $total += $n * 86400;
            if ($m[2] === 'h') $total += $n * 3600;
            if ($m[2] === 'm') $total += $n * 60;
            if ($m[2] === 's') $total += $n;
        }
    }
    return $total;
}

function session_id_clean($sessionId) {
    $sessionId = strtolower(trim((string)$sessionId));
    if (strpos($sessionId, '0x') === 0) $sessionId = substr($sessionId, 2);
    return $sessionId;
}

function allowed_ppp_services($services) {
    $allowed = array();
    foreach (explode(',', strtolower((string)$services)) as $service) {
        $service = trim($service);
        if ($service !== '') $allowed[$service] = true;
    }
    return $allowed;
}

class RouterosMiniApi {
    private $socket = null;
    private $timeout;

    public function __construct($timeout = 8) {
        $this->timeout = $timeout;
    }

    public function connect($host, $user, $pass, $port = 8728) {
        $errno = 0;
        $errstr = '';
        $this->socket = @fsockopen($host, $port, $errno, $errstr, $this->timeout);
        if (!$this->socket) return false;
        stream_set_timeout($this->socket, $this->timeout);

        $this->writeSentence(array('/login', '=name=' . $user, '=password=' . $pass));
        $reply = $this->readReply();
        // mka-routeros-login-v2: a challenge !done is not authenticated yet.
        $challenge = $this->findRet($reply);
        if ($challenge !== '') {
            if (!preg_match('/^[a-fA-F0-9]{32}$/D', $challenge)) { $this->disconnect(); return false; }
            $response = '00' . md5(chr(0) . $pass . pack('H*', $challenge));
            $this->writeSentence(array('/login', '=name=' . $user, '=response=' . $response));
            $reply = $this->readReply();
        }
        if ($this->hasDone($reply)) return true;

        $this->disconnect();
        return false;
    }

    public function comm($command) {
        $this->writeSentence(array($command));
        $reply = $this->readReply();
        if (!$this->hasDone($reply)) return false;
        foreach ($reply as $sentence) {
            if (isset($sentence[0]) && ($sentence[0] === '!trap' || $sentence[0] === '!fatal')) return false;
        }
        $rows = array();
        foreach ($reply as $sentence) {
            if (!isset($sentence[0]) || $sentence[0] !== '!re') continue;
            $row = array();
            foreach ($sentence as $word) {
                if (strpos($word, '=') !== 0) continue;
                $parts = explode('=', substr($word, 1), 2);
                if (count($parts) === 2) $row[$parts[0]] = $parts[1];
            }
            $rows[] = $row;
        }
        return $rows;
    }

    public function disconnect() {
        if ($this->socket) fclose($this->socket);
        $this->socket = null;
    }

    private function hasDone($reply) {
        $done = false;
        foreach ($reply as $sentence) {
            if (isset($sentence[0]) && in_array($sentence[0], array('!trap','!fatal'), true)) return false;
            if (isset($sentence[0]) && $sentence[0] === '!done') $done = true;
        }
        return $done;
    }

    private function findRet($reply) {
        foreach ($reply as $sentence) {
            foreach ($sentence as $word) {
                if (strpos($word, '=ret=') === 0) return substr($word, 5);
            }
        }
        return '';
    }

    private function writeSentence($words) {
        foreach ($words as $word) $this->writeWord($word);
        $this->writeWord('');
    }

    private function writeWord($word) {
        $len = strlen($word);
        if ($len < 0x80) {
            fwrite($this->socket, chr($len));
        } elseif ($len < 0x4000) {
            fwrite($this->socket, chr(($len >> 8) | 0x80) . chr($len & 0xFF));
        } elseif ($len < 0x200000) {
            fwrite($this->socket, chr(($len >> 16) | 0xC0) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF));
        } else {
            fwrite($this->socket, chr(($len >> 24) | 0xE0) . chr(($len >> 16) & 0xFF) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF));
        }
        if ($len > 0) fwrite($this->socket, $word);
    }

    private function readReply() {
        $reply = array();
        $sentence = array();
        while (true) {
            $word = $this->readWord();
            if ($word === false) break;
            if ($word === '') {
                if ($sentence) {
                    $reply[] = $sentence;
                    if (isset($sentence[0]) && ($sentence[0] === '!done' || $sentence[0] === '!fatal')) break;
                    $sentence = array();
                }
                continue;
            }
            $sentence[] = $word;
        }
        return $reply;
    }

    private function readWord() {
        $len = $this->readLength();
        if ($len === false) return false;
        if ($len === 0) return '';
        $data = '';
        while (strlen($data) < $len) {
            $chunk = fread($this->socket, $len - strlen($data));
            if ($chunk === false || $chunk === '') return false;
            $data .= $chunk;
        }
        return $data;
    }

    private function readLength() {
        $c = fread($this->socket, 1);
        if ($c === false || $c === '') return false;
        $c = ord($c);
        if (($c & 0x80) === 0x00) return $c;
        if (($c & 0xC0) === 0x80) { $extra = 1; $value = $c & 0x3F; }
        elseif (($c & 0xE0) === 0xC0) { $extra = 2; $value = $c & 0x1F; }
        elseif (($c & 0xF0) === 0xE0) { $extra = 3; $value = $c & 0x0F; }
        else return false;
        for ($i = 0; $i < $extra; $i++) {
            $byte = fread($this->socket, 1);
            if ($byte === false || $byte === '') return false;
            $value = ($value << 8) | ord($byte);
        }
        return $value;
    }
}

$db = new mysqli($cfg['mysql_host'], $cfg['mysql_user'], $cfg['mysql_pass'], $cfg['mysql_db']);
if ($db->connect_error) {
    log_line('ERROR mysql_connect ' . $db->connect_error);
    exit(2);
}
$db->set_charset('latin1');

$nasRows = array();
$sql = "SELECT nasname, shortname, senha FROM nas WHERE nasname IS NOT NULL AND nasname <> '' ORDER BY nasname";
$res = mka_reconcile_query($db, $sql);
if (!$res) {
    log_line('ERROR nas_query ' . $db->error);
    exit(2);
}
while ($row = $res->fetch_assoc()) {
    if ($onlyRouter !== null && $row['nasname'] !== $onlyRouter) continue;
    $nasRows[] = $row;
}

$stats = array('routers_ok' => 0, 'routers_fail' => 0, 'active_seen' => 0, 'already_online' => 0, 'accounting_stale' => 0, 'reopened' => 0, 'inserted' => 0, 'errors' => 0, 'open_rows_loaded' => 0);
$failedRouters = array();
$allowedServices = allowed_ppp_services($cfg['ppp_services']);

$batchCollationRows = array();
try {
    $batchMetadata = mka_reconcile_query($db, "SELECT COLUMN_NAME,COLLATION_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='radacct' AND COLUMN_NAME IN ('username','acctsessionid')");
    if ($batchMetadata) while ($column = $batchMetadata->fetch_assoc()) $batchCollationRows[$column['COLUMN_NAME']] = $column['COLLATION_NAME'];
} catch (Throwable $error) { /* Preserve the legacy SQL path when metadata is unavailable. */ }
$batchCollationSafe = mka_reconcile_batch_collation($batchCollationRows);
$stats['batch_supported_collation'] = $batchCollationSafe;
$stats['batch_fallback_lookups'] = 0;
$stats['batch_missing_rechecks'] = 0;

foreach ($nasRows as $nas) {
    $router = $nas['nasname'];
    $routerName = $nas['shortname'];
    $password = trim((string)$nas['senha']) !== '' ? trim((string)$nas['senha']) : $cfg['fallback_api_pass'];
    $api = new RouterosMiniApi($cfg['timeout']);

    if (!$api->connect($router, $cfg['api_user'], $password, $cfg['api_port'])) {
        $pingOutput = array();
        $pingCode = 1;
        @exec('ping -c 1 -W 1 ' . escapeshellarg($router) . ' 2>&1', $pingOutput, $pingCode);
        if ($pingCode !== 0) {
            $reason = 'Sem ping atÃ© o IP';
        } else {
            $socketError = 0;
            $socketMessage = '';
            $socket = @fsockopen($router, (int)$cfg['api_port'], $socketError, $socketMessage, 2);
            if (!is_resource($socket)) {
                $reason = 'Porta ' . (int)$cfg['api_port'] . ' fechada ou indisponÃ­vel';
            } else {
                fclose($socket);
                $reason = 'UsuÃ¡rio ou senha da API invÃ¡lidos';
            }
        }
        $stats['routers_fail']++;
        $failedRouters[] = array('router' => $router, 'name' => $routerName, 'reason' => $reason);
        log_line("ROUTER_FAIL router=$router name=\"$routerName\" reason=\"$reason\"");
        offline_guard_reset($router, $apply);
        continue;
    }

    $active = $api->comm('/ppp/active/print');
    $api->disconnect();
    if (!is_array($active)) {
        $stats['routers_fail']++;
        $failedRouters[] = array('router' => $router, 'name' => $routerName, 'reason' => 'Consulta PPP incompleta ou recusada');
        offline_guard_reset($router, $apply);
        log_line("ROUTER_FAIL router=$router reason=invalid_ppp_reply");
        continue;
    }
    $stats['routers_ok']++;
    // mka-owner-snapshot-v1: validate main/additional subscribers in bounded batches.
    // mka-owner-guard-errors-v1: publish a safe failure status, never fall back unscoped.
    try {
        $scopeNames = array(); foreach ($active as $entry) if (isset($entry['name'])) $scopeNames[] = $entry['name'];
        mka_reconcile_scope_load($db, $scopeNames);
        if ($apply) mka_reconcile_storage_ready(dirname($cfg['state_file']));
        offline_guard($db, $router, $active, $apply, $onlyLogin, $stats);
    } catch (Exception $guardError) {
        $stats['errors']++; $stats['routers_ok']--; $stats['routers_fail']++;
        if (!isset($stats['guard_errors'])) $stats['guard_errors'] = 0;
        $stats['guard_errors']++;
        $failedRouters[] = array('router'=>$router,'name'=>$routerName,'reason'=>'Validacao local ou rollback indisponivel','reason_code'=>(int)$guardError->getCode());
        log_line('GUARD_REFUSED router='.$router.' error='.get_class($guardError).' code='.(int)$guardError->getCode());
        continue;
    }
    // END mka-owner-snapshot-v1
    $openStmt = $db->prepare("SELECT radacctid, username, acctsessionid, (COALESCE(acctupdatetime,acctstarttime) < DATE_SUB(NOW(),INTERVAL 3 MINUTE)) AS accounting_stale FROM radacct WHERE nasipaddress=? AND acctstoptime IS NULL");
    if (!$openStmt) throw new RuntimeException('Open accounting snapshot prepare failed');
    $openStmt->bind_param('s', $router);
    if (!mka_reconcile_execute($openStmt)) throw new RuntimeException('Open accounting snapshot failed');
    $openRows = array(); $openResult = $openStmt->get_result();
    while ($openRow = $openResult->fetch_assoc()) $openRows[] = $openRow;
    $stats['open_rows_loaded'] += count($openRows);
    $openStmt->close(); $openIndex = mka_reconcile_open_index($openRows, $batchCollationSafe); unset($openRows);


    foreach ($active as $ppp) {
        if (!isset($ppp['name'])) continue;
        $login = strtolower(trim($ppp['name']));
        if ($onlyLogin !== null && $login !== $onlyLogin) continue;
        $service = isset($ppp['service']) ? strtolower(trim((string)$ppp['service'])) : '';
        if ($allowedServices && !isset($allowedServices[$service])) continue;
        if (isset($ppp['radius']) && (string)$ppp['radius'] !== 'true') continue;

        if (!mka_reconcile_is_owned($login)) {
            if (!isset($stats['scope_ignored_active'])) $stats['scope_ignored_active'] = 0;
            $stats['scope_ignored_active']++; continue;
        }
        $stats['active_seen']++;
        $address = isset($ppp['address']) ? $ppp['address'] : '';
        $caller = isset($ppp['caller-id']) ? $ppp['caller-id'] : '';
        $session = isset($ppp['session-id']) ? session_id_clean($ppp['session-id']) : '';
        $uptime = isset($ppp['uptime']) ? $ppp['uptime'] : '';
        $sessionSeconds = uptime_to_seconds($uptime);
        $startTime = date('Y-m-d H:i:s', time() - $sessionSeconds);

        // mka-session-identity-v1: old NAS/session records do not prove this session is online.
        if ($session === '') { log_line("SKIP_MISSING_SESSION login=$login router=$router"); continue; }
        $online = mka_reconcile_open_find($openIndex, $login, $session);
        // Recheck a snapshot miss immediately: accounting may have arrived after the batch read.
        if ($online === false || $online === null) {
            if ($online === false) $stats['batch_fallback_lookups']++;
            else $stats['batch_missing_rechecks']++;
        $stmt = $db->prepare("SELECT radacctid, (COALESCE(acctupdatetime,acctstarttime) < DATE_SUB(NOW(),INTERVAL 3 MINUTE)) AS accounting_stale FROM radacct WHERE LOWER(TRIM(username)) = ? AND nasipaddress = ? AND LOWER(REPLACE(acctsessionid,'0x','')) = ? AND acctstoptime IS NULL ORDER BY radacctid DESC LIMIT 1");
        $stmt->bind_param('sss', $login, $router, $session);
        mka_reconcile_execute($stmt);
        $online = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        }
        if ($online) {
            $stats['already_online']++;
            // Stale accounting is diagnostic; it does not make an open session closed.
            if (!empty($online['accounting_stale'])) $stats['accounting_stale']++;
            if (getenv('RECONCILE_VERBOSE') === '1' || !empty($online['accounting_stale'])) log_line("ONLINE_OK login=$login router=$router radacctid={$online['radacctid']}");
            continue;
        }

        $stopped = null;
        if ($session !== '') {
            $stmt = $db->prepare("SELECT * FROM radacct WHERE LOWER(TRIM(username)) = ? AND nasipaddress = ? AND LOWER(REPLACE(acctsessionid,'0x','')) = ? AND acctstoptime IS NOT NULL ORDER BY radacctid DESC LIMIT 1");
            $stmt->bind_param('sss', $login, $router, $session);
            mka_reconcile_execute($stmt);
            $stopped = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }
        // Reopen only the same session; preserve other session history.

        if ($stopped) {
            log_line(($apply ? 'REOPEN' : 'DRY_REOPEN') . " login=$login router=$router radacctid={$stopped['radacctid']} session=$session ip=$address caller=\"$caller\" uptime=$uptime stopped=\"{$stopped['acctstoptime']}\"");
            if ($apply) {
                $rollbackFile = '/var/lib/mkauth_radius_ppp_reconcile/reopen-rollback-' . date('Ymd') . '.jsonl';
                // Serialize then base64 to preserve latin1 database bytes without lossy JSON conversion.
                $rollback = json_encode(array('saved_at' => date('c'), 'operation' => 'reopen', 'row_php_base64' => base64_encode(serialize($stopped))));
                $journal = mka_journal_prepare($rollbackFile, json_decode($rollback, true));
                $stmt = $db->prepare("UPDATE radacct SET acctstoptime = NULL, acctterminatecause = NULL, acctupdatetime = NOW(), acctsessiontime = ?, framedipaddress = ?, callingstationid = ?, acctsessionid = IF(? <> '', ?, acctsessionid) WHERE radacctid = ? AND acctstoptime IS NOT NULL AND acctstoptime <=> ? AND acctupdatetime <=> ?");
                $stmt->bind_param('issssiss', $sessionSeconds, $address, $caller, $session, $session, $stopped['radacctid'], $stopped['acctstoptime'], $stopped['acctupdatetime']);
                if (!mka_reconcile_execute($stmt)) {
                    $stats['errors']++;
                    log_line("ERROR_REOPEN login=$login radacctid={$stopped['radacctid']} error={$stmt->error}");
                } else {
                    mka_journal_finish($journal, $stmt->affected_rows);
                    if ($stmt->affected_rows === 1) $stats['reopened']++;
                }
                $stmt->close();
            }
        } else {
            // Accounting timestamps use the database clock, without changing server timezone.
            $clock = mka_reconcile_query($db, 'SELECT DATE_SUB(NOW(),INTERVAL '.(int)$sessionSeconds.' SECOND) AS started')->fetch_assoc();
            $startTime = $clock['started'];
            $unique = md5($router . '|' . $session . '|' . $login . '|' . $startTime);
            log_line(($apply ? 'INSERT' : 'DRY_INSERT') . " login=$login router=$router session=$session ip=$address caller=\"$caller\" uptime=$uptime start=\"$startTime\"");
            if ($apply) {
                $stmt = $db->prepare("INSERT INTO radacct (acctsessionid, acctuniqueid, username, nasipaddress, nasportid, acctstarttime, acctupdatetime, acctsessiontime, acctauthentic, acctinputoctets, acctoutputoctets, callingstationid, servicetype, framedprotocol, framedipaddress) VALUES (?, ?, ?, ?, 'Clientes', ?, NOW(), ?, 'RADIUS', 0, 0, ?, 'Framed-User', 'PPP', ?)");
                $stmt->bind_param('ssssssss', $session, $unique, $login, $router, $startTime, $sessionSeconds, $caller, $address);
                if (!mka_reconcile_execute($stmt)) {
                    $stats['errors']++;
                    log_line("ERROR_INSERT login=$login error={$stmt->error}");
                } else {
                    $stats['inserted']++;
                }
                $stmt->close();
            }
        }
    }
}

$stats['duration_seconds'] = round(microtime(true) - $mkaReconcileStarted, 3);
$stats['sql_statements_attempted'] = $mka_reconcile_query_count;
$stats['records_corrected'] = $stats['inserted'] + $stats['reopened'] + (isset($stats['closed']) ? $stats['closed'] : 0);
$status = array(
    'generated_at' => date('Y-m-d H:i:s'),
    'apply' => $apply,
    'only_login' => $onlyLogin ?: 'all',
    'only_router' => $onlyRouter ?: 'all',
    'stats' => $stats,
    'failed_routers' => $failedRouters,
);
@file_put_contents($cfg['state_file'], json_encode($status, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
@chmod($cfg['state_file'], 0644);

if ($failedRouters) {
    log_line('FAILED_ROUTERS ' . json_encode($failedRouters, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}
log_line("SUMMARY apply=" . ($apply ? 'yes' : 'no') . " only_login=" . ($onlyLogin ?: 'all') . " only_router=" . ($onlyRouter ?: 'all') . " " . json_encode($stats));
$db->close();
exit(($stats['errors'] > 0 || $stats['routers_fail'] > 0) ? 2 : 0);
PHP

php -l "$SCRIPT_FILE.next"
chmod 700 "$SCRIPT_FILE.next"
mv "$SCRIPT_FILE.next" "$SCRIPT_FILE"

cat > "$DASHBOARD_STATUS" <<'PHP'
<?php
define('MKA_ADMIN_LIGHTWEIGHT_API', true);
$bootstrap=__DIR__.'/../shared/notification_bootstrap.php';
if(!is_file($bootstrap))$bootstrap=__DIR__.'/addons/shared/notification_bootstrap.php';
if(!is_file($bootstrap)){http_response_code(503);header('Content-Type: application/json; charset=utf-8');echo '{"ok":false,"error":"Administrative bootstrap unavailable"}';exit;}
require $bootstrap;
header('Content-Type: application/json; charset=utf-8');
$file = '/var/lib/mkauth_radius_ppp_reconcile/status.json';
if (!is_file($file)) {
    echo json_encode(array('ok' => true, 'message' => 'Sem status gerado ainda', 'failed_routers' => array()));
    exit;
}
$raw = file_get_contents($file);
$data = json_decode($raw, true);
if (!is_array($data)) {
    echo json_encode(array('ok' => false, 'message' => 'Status invalido', 'failed_routers' => array()));
    exit;
}
$data['ok'] = empty($data['failed_routers']);
echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
PHP
chmod 644 "$DASHBOARD_STATUS"
if [ -d "$ADMIN_DIR" ]; then
  cp -a "$DASHBOARD_STATUS" "$ADMIN_DIR/radius_status.php"
  chmod 644 "$ADMIN_DIR/radius_status.php"
fi

# The suite dashboard renders its own compact Radius notification.  Do not
# inject the legacy alert into dashboard files managed by this package.
if false; then
for DASHBOARD_INDEX in "$DASHBOARD_DIR/index.php" "$ADMIN_DIR/index.php" "$ADMIN_DIR/index.hhvm" "$ADMIN_DIR/indexnovo.hhvm"; do
if [ -f "$DASHBOARD_INDEX" ] && ! grep -q "mkauth-radius-alert-start" "$DASHBOARD_INDEX"; then
  tmp_file="/tmp/mkauth_dashboard_index.$$"
  snippet_file="/tmp/mkauth_radius_alert_snippet.$$"
  cat > "$snippet_file" <<'HTML'
<!-- mkauth-radius-alert-start -->
<style>
#mkauth-radius-alert{display:none;position:fixed;right:18px;bottom:18px;z-index:99999;max-width:460px;background:#fff3cd;color:#664d03;border:1px solid #ffda6a;border-left:6px solid #ffc107;border-radius:6px;box-shadow:0 8px 24px rgba(0,0,0,.2);font-family:Arial,sans-serif;font-size:14px}
#mkauth-radius-alert .mra-head{font-weight:700;padding:10px 12px;border-bottom:1px solid rgba(0,0,0,.08)}
#mkauth-radius-alert .mra-body{padding:10px 12px;line-height:1.35}
#mkauth-radius-alert .mra-close{float:right;border:0;background:transparent;font-size:20px;line-height:16px;cursor:pointer;color:#664d03}
#mkauth-radius-alert ul{margin:8px 0 0 18px;padding:0}
</style>
<div id="mkauth-radius-alert">
  <div class="mra-head">
    <button class="mra-close" onclick="document.getElementById('mkauth-radius-alert').style.display='none'">&times;</button>
    Alerta de integracao Radius
  </div>
  <div class="mra-body" id="mkauth-radius-alert-body"></div>
</div>
<script>
(function(){
  function esc(s){
    return String(s || '').replace(/[&<>"']/g, function(c){
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
    });
  }
  function loadRadiusAlert(){
    fetch('radius_status.php?ts=' + Date.now(), {cache:'no-store'})
      .then(function(r){ return r.json(); })
      .then(function(d){
        if (!d || !d.failed_routers || !d.failed_routers.length) return;
        var html = '<div>Existe ramal/NAS com falha na API do MikroTik. Verifique usuario mkauth, senha do ramal, porta 8728 ou rota VPN.</div><ul>';
        d.failed_routers.forEach(function(x){
          html += '<li><strong>' + esc(x.name || 'Sem nome') + '</strong> - ' + esc(x.router) + '</li>';
        });
        html += '</ul><div style="margin-top:6px;font-size:12px">Ultima verificacao: ' + esc(d.generated_at) + '</div>';
        document.getElementById('mkauth-radius-alert-body').innerHTML = html;
        document.getElementById('mkauth-radius-alert').style.display = 'block';
      })
      .catch(function(){});
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', loadRadiusAlert);
  } else {
    loadRadiusAlert();
  }
  setInterval(loadRadiusAlert, 120000);
})();
</script>
<!-- mkauth-radius-alert-end -->
HTML
  awk 'FNR==NR { snippet = snippet $0 ORS; next } /<\/body>/ && !done { printf "%s", snippet; done=1 } { print }' "$snippet_file" "$DASHBOARD_INDEX" > "$tmp_file"
  cat "$tmp_file" > "$DASHBOARD_INDEX"
  rm -f "$tmp_file" "$snippet_file"
fi
done
fi

echo "Backup criado em: $BACKUP_DIR"
echo "O reconciliador possui trava de execucao para evitar concorrencia."

cat > "$CRON_FILE" <<EOF
SHELL=/bin/sh
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
$CRON_INTERVAL root MYSQL_HOST="$MYSQL_HOST" MYSQL_USER="$MYSQL_USER" MYSQL_PASS="$MYSQL_PASS" MYSQL_DB="$MYSQL_DB" API_USER="$API_USER" API_PORT="$API_PORT" FALLBACK_API_PASS="$FALLBACK_API_PASS" PPP_SERVICES="$PPP_SERVICES" /usr/bin/php "$SCRIPT_FILE" --apply >/dev/null 2>&1
EOF
chmod 600 "$CRON_FILE"
service cron reload 2>/dev/null || service crond reload 2>/dev/null || /etc/init.d/cron reload 2>/dev/null || true

echo "Instalado: $SCRIPT_FILE"
echo "Cron ativo: $CRON_FILE"
echo "Log: $LOG_FILE"
echo "Status: $STATE_FILE"
echo "Dashboard status: $DASHBOARD_STATUS"
if [ -f "$SCRIPT_DIR/mkauth-radacct-maintenance.sh" ]; then
  cp -a "$SCRIPT_DIR/mkauth-radacct-maintenance.sh" "$BACKUP_DIR/"
fi
cp "$INSTALLER_DIR/radacct-maintenance.sh" "$SCRIPT_DIR/mkauth-radacct-maintenance.sh"
chmod 700 "$SCRIPT_DIR/mkauth-radacct-maintenance.sh"
echo "ManutenÃ§Ã£o opcional instalada, nÃ£o executada: $SCRIPT_DIR/mkauth-radacct-maintenance.sh --check"
echo "Rodando aplicacao imediata..."
if php "$SCRIPT_FILE" --apply > "$BACKUP_DIR/initial-run.log" 2>&1; then
  tail -n 25 "$BACKUP_DIR/initial-run.log"
else
  tail -n 25 "$BACKUP_DIR/initial-run.log" >&2
  echo 'Falha na execuÃ§Ã£o inicial; instalaÃ§Ã£o nÃ£o marcada como concluÃ­da. Consulte o backup e o status.' >&2
  exit 1
fi
echo "Para testar manual: php $SCRIPT_FILE"
echo "Para aplicar manual: php $SCRIPT_FILE --apply"
echo "Para um login: php $SCRIPT_FILE --login=LOGIN --apply"
sha256sum "$SCRIPT_FILE" "$SCRIPT_DIR/mkauth_radius_offline_guard.php" "$SCRIPT_DIR/mkauth_radius_journal_sync.py" "$SCRIPT_DIR/mkauth-radacct-maintenance.sh" "$CRON_FILE" "$DASHBOARD_STATUS" > "$manifest"
printf '%s\n' "$installer_id" > "$manifest.installer"
printf '%s\n' "$configuration_id" > "$manifest.configuration"
chmod 600 "$manifest" "$manifest.installer" "$manifest.configuration"
