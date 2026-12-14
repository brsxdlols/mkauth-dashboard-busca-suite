"""Apply the local subscriber boundary only at known suite runtime anchors."""
OLD_SCOPE = "    // mka-owner-snapshot-v1: validate main/additional subscribers in bounded batches.\n    $scopeNames = array(); foreach ($active as $entry) if (isset($entry['name'])) $scopeNames[] = $entry['name'];\n    mka_reconcile_scope_load($db, $scopeNames);\n    offline_guard($db, $router, $active, $apply, $onlyLogin, $stats);"
def patch_reconcile_scope(text, installer):
    marker='    // mka-owner-snapshot-v1:'
    end_marker='    // END mka-owner-snapshot-v1'
    start=installer.index(marker);end=installer.index(end_marker,start)+len(end_marker)
    block=installer[start:end]
    if marker in text:
        if text.count(OLD_SCOPE)==1 and 'mka-owner-guard-errors-v1' not in text:
            text=text.replace(OLD_SCOPE,block,1)
        if text.count(marker)!=1 or text.count('if (!mka_reconcile_is_owned($login))')!=1 or text.count(block)!=1:
            raise ValueError('Incomplete subscriber scope; custom runtime preserved')
        return text
    anchor='    offline_guard($db, $router, $active, $apply, $onlyLogin, $stats);'
    compact='    offline_guard($db,$router,$active,$apply,$onlyLogin,$stats);'
    if text.count(anchor)==0 and text.count(compact)==1:text=text.replace(compact,anchor,1)
    stats="        $stats['active_seen']++;"
    if text.count(anchor)!=1 or text.count(stats)!=1:raise ValueError('Unknown ownership scope anchors; preserved')
    text=text.replace(anchor,block,1)
    start=installer.index('        if (!mka_reconcile_is_owned($login))');end=installer.index(stats,start)
    return text.replace(stats,installer[start:end]+stats,1)
