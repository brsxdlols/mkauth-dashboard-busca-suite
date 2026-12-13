"""Upgrade only recognized suite journal blocks; never execute accounting."""
OLD_HEADER = '                $rollbackFile = \'/var/lib/mkauth_radius_ppp_reconcile/reopen-rollback-\' . date(\'Ymd\') . \'.jsonl\';\n                // Serialize then base64 to preserve latin1 database bytes without lossy JSON conversion.\n                $rollback = json_encode(array(\'saved_at\' => date(\'c\'), \'operation\' => \'reopen\', \'row_php_base64\' => base64_encode(serialize($stopped))));\n                if ($rollback === false || file_put_contents($rollbackFile, $rollback . "\\n", FILE_APPEND | LOCK_EX) === false) {\n                    throw new RuntimeException(\'Reopen rollback backup failed\');\n                }\n                chmod($rollbackFile, 0600);\n'
NEW_HEADER = "                $rollbackFile = '/var/lib/mkauth_radius_ppp_reconcile/reopen-rollback-' . date('Ymd') . '.jsonl';\n                // Serialize then base64 to preserve latin1 database bytes without lossy JSON conversion.\n                $rollback = json_encode(array('saved_at' => date('c'), 'operation' => 'reopen', 'row_php_base64' => base64_encode(serialize($stopped))));\n                $journal = mka_journal_prepare($rollbackFile, json_decode($rollback, true));\n"
LEGACY_HEADER = "                $rollbackFile = dirname($cfg['state_file']).'/reopen-rollback-'.date('Ymd').'.jsonl';\n                $rollback = json_encode(array('saved_at'=>date('c'),'operation'=>'reopen','row_php_base64'=>base64_encode(serialize($stopped))));\n                if ($rollback===false || file_put_contents($rollbackFile,$rollback.PHP_EOL,FILE_APPEND|LOCK_EX)===false) throw new RuntimeException('Reopen backup failed');\n                chmod($rollbackFile,0600);\n"
OLD_RESULT = "                } else {\n                    $stats['reopened']++;"
NEW_RESULT = "                } else {\n                    mka_journal_finish($journal, $stmt->affected_rows);\n                    if ($stmt->affected_rows === 1) $stats['reopened']++;"
ALT_RESULT = "                } elseif ($stmt->affected_rows === 1) {\n                    $stats['reopened']++;"
def patch_reconcile_journal(text):
    if 'mka_journal_prepare($rollbackFile' in text:
        if text.count('mka_journal_prepare($rollbackFile')!=1 or text.count(NEW_RESULT)!=1:
            raise ValueError('Incomplete/custom journal upgrade preserved')
        return text
    if OLD_RESULT not in text and text.count(ALT_RESULT)==1:
        text=text.replace(ALT_RESULT,OLD_RESULT,1)
    recognized=[header for header in (OLD_HEADER,LEGACY_HEADER) if text.count(header)==1]
    if len(recognized)!=1 or text.count(OLD_RESULT)!=1:
        raise ValueError('Unknown reopen journal preserved')
    replacement=NEW_HEADER
    if recognized[0]==LEGACY_HEADER:
        replacement=replacement.replace("'/var/lib/mkauth_radius_ppp_reconcile/reopen-rollback-' . date('Ymd')", "dirname($cfg['state_file']).'/reopen-rollback-' . date('Ymd')")
    return text.replace(recognized[0],replacement,1).replace(OLD_RESULT,NEW_RESULT,1)
