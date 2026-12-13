"""Apply the local subscriber boundary only at known suite runtime anchors."""
def patch_reconcile_scope(text, installer):
    marker='    // mka-owner-snapshot-v1:'
    if marker in text:
        if text.count(marker)!=1 or text.count('if (!mka_reconcile_is_owned($login))')!=1:
            raise ValueError('Incomplete subscriber scope; custom runtime preserved')
        return text
    anchor='    offline_guard($db, $router, $active, $apply, $onlyLogin, $stats);'
    # Known old surgical upgrades use this equivalent compact call.
    compact='    offline_guard($db,$router,$active,$apply,$onlyLogin,$stats);'
    if text.count(anchor)==0 and text.count(compact)==1:text=text.replace(compact,anchor,1)
    stats="        $stats['active_seen']++;"
    if text.count(anchor)!=1 or text.count(stats)!=1:raise ValueError('Unknown ownership scope anchors; preserved')
    start=installer.index(marker);end=installer.index(anchor,start)
    text=text.replace(anchor,installer[start:end]+anchor,1)
    start=installer.index('        if (!mka_reconcile_is_owned($login))')
    end=installer.index(stats,start)
    return text.replace(stats,installer[start:end]+stats,1)
