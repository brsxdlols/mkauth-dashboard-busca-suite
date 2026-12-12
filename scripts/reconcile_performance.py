"""Surgical reconciler optimization. Refuse unknown online SQL; never replace provider cfg."""
import re, hashlib
LEGACY_ONLINE = '        $stmt = $db->prepare("SELECT radacctid, (COALESCE(acctupdatetime,acctstarttime) < DATE_SUB(NOW(),INTERVAL 3 MINUTE)) AS accounting_stale FROM radacct WHERE LOWER(TRIM(username)) = ? AND nasipaddress = ? AND LOWER(REPLACE(acctsessionid,\'0x\',\'\')) = ? AND acctstoptime IS NULL ORDER BY radacctid DESC LIMIT 1");\n        $stmt->bind_param(\'sss\', $login, $router, $session);\n        $stmt->execute();\n        $online = $stmt->get_result()->fetch_assoc();\n        $stmt->close();\n'
# Exact output of the suite's earlier patch_session_identity(). That public
# upgrade predates accounting_stale being a diagnostic rather than eligibility.
IDENTITY_V1_ONLINE = LEGACY_ONLINE.replace(
    'SELECT radacctid, (COALESCE(acctupdatetime,acctstarttime) < DATE_SUB(NOW(),INTERVAL 3 MINUTE)) AS accounting_stale',
    'SELECT radacctid'
).replace('acctstoptime IS NULL ORDER BY', 'acctstoptime IS NULL AND COALESCE(acctupdatetime,acctstarttime) >= DATE_SUB(NOW(),INTERVAL 3 MINUTE) ORDER BY')

def patch_reconcile_performance(text, installer):
    if text.count(IDENTITY_V1_ONLINE) == 1:
        text = text.replace(IDENTITY_V1_ONLINE, LEGACY_ONLINE, 1)
    # A verified provider V2.5 patch adds an indexed SELECT before the legacy
    # fallback. Replace the complete recognized lookup, not just its fallback.
    marker = '        // BF-RADIUS-PERFORMANCE-V2.5'
    if marker in text:
        if text.count(marker) != 1:
            raise ValueError('Ambiguous provider lookup marker')
        end = text.find('        if ($online) {', text.index(marker))
        if end < 0:
            raise ValueError('Provider lookup boundary missing')
        block = text[text.index(marker):end]
        if hashlib.sha256(block.encode('utf-8')).hexdigest() != '737d09e408636184a8e367afafaea209d7821d4da92a1748883d5ff4b9e9ea42':
            raise ValueError('Unknown provider lookup preserved')
        text = text.replace(block, LEGACY_ONLINE, 1)
    match = re.search(r"<<'PHP'\n(.*?)\nPHP\n", installer, re.S)
    if not match:
        raise ValueError('Missing reconciler template')
    template = match.group(1)
    for start, end, legacy_hash in (
        ('    public function connect(', '    public function comm(', 'f534db36fd0cba7b58ee8ce774bce0f0826b5d294e486b7f0b560e21b180fd25'),
        ('    private function hasDone(', '    private function findRet(', '847c9c8cf1ab19e9703a959deec4afc1132a9fc3a7adbb004882fc9e2312b308'),
    ):
        if text.count(start) != 1 or text.count(end) != 1:
            raise ValueError('Unknown RouterOS API method boundaries')
        old = text[text.index(start):text.index(end)]
        new = template[template.index(start):template.index(end)]
        if old != new:
            if hashlib.sha256(old.encode('utf-8')).hexdigest() != legacy_hash:
                raise ValueError('Customized RouterOS authentication preserved')
            text = text.replace(old, new, 1)
    if '// mka-batch-open-v1' in text:
        return text
    if text.count(LEGACY_ONLINE) != 1 or text.count('function log_line($msg) {') != 1:
        raise ValueError('Unknown online lookup or logger; existing worker preserved')
    match = re.search(r"<<'PHP'\n(.*?)\nPHP\n", installer, re.S)
    if not match:
        raise ValueError('Missing reconciler template')
    template = match.group(1)
    a = template.index('// mka-batch-open-v1')
    b = template.index('function log_line($msg) {', a)
    text = text.replace('function log_line($msg) {', template[a:b] + 'function log_line($msg) {', 1)
    a = template.index('    $openStmt = $db->prepare(')
    b = template.index('    foreach ($active as $ppp) {', a)
    snapshot = template[a:b]
    pattern = r'offline_guard\(\$db,\s*\$router,\s*\$active,\s*\$apply,\s*\$onlyLogin,\s*\$stats\);'
    if len(re.findall(pattern, text)) != 1:
        raise ValueError('Unknown offline guard placement')
    text = re.sub(pattern, lambda m: m.group(0)+'\n'+snapshot, text, count=1)
    a = template.index('        $online = mka_reconcile_open_find(')
    b = template.index('        if ($online) {', a)
    text = text.replace(LEGACY_ONLINE, template[a:b], 1)
    online_log = '            log_line("ONLINE_OK login=$login router=$router radacctid={$online[\'radacctid\']}");'
    optimized_log = '            if (getenv(\'RECONCILE_VERBOSE\') === \'1\' || !empty($online[\'accounting_stale\'])) log_line("ONLINE_OK login=$login router=$router radacctid={$online[\'radacctid\']}");'
    text = text.replace(online_log, optimized_log, 1)
    a = template.index('$batchCollationRows = array();')
    b = template.index('foreach ($nasRows as $nas) {', a)
    if text.count('foreach ($nasRows as $nas) {') != 1:
        raise ValueError('Unknown NAS iteration')
    text = text.replace('foreach ($nasRows as $nas) {', template[a:b]+'foreach ($nasRows as $nas) {', 1)
    legacy_header = "#!/usr/bin/env php\n<?php\nerror_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);\nini_set('display_errors', '0');\n\n"
    if 'umask(' not in text and text.startswith(legacy_header):
        text = text.replace(legacy_header, legacy_header.rstrip('\n')+'\numask(0077);\n\n', 1)
    if text.count('umask(0077);') != 1 or text.count('$status = array(') != 1:
        raise ValueError('Unknown runtime or status initialization')
    text = text.replace('umask(0077);', 'umask(0077);\n$mkaReconcileStarted = microtime(true);\n$mka_reconcile_query_count = 0;', 1)
    text = text.replace('$stmt->execute()', 'mka_reconcile_execute($stmt)').replace('$db->query(', 'mka_reconcile_query($db, ')
    # The template snapshot already invokes the metrics-aware executor.
    text = text.replace("'errors' => 0);", "'errors' => 0, 'open_rows_loaded' => 0);", 1)
    a = template.index("$stats['duration_seconds'] =")
    b = template.index('$status = array(', a)
    return text.replace('$status = array(', template[a:b]+'$status = array(', 1)
