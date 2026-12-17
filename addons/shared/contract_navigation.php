<?php
// One administrative contract controller, including legacy bookmarked routes.
function mka_contract_control_url($uuid = '', $attach = false) {
    $uuid = trim((string) $uuid);
    if ($uuid !== '' && !preg_match('/^[A-Za-z0-9_-]{1,80}$/D', $uuid)) return '/admin/addons/contratos/index.php';
    if ($attach && $uuid !== '') return '/admin/addons/contratos/anexar_contrato.php?uuid='.rawurlencode($uuid);
    return '/admin/addons/contratos/index.php'.($uuid !== '' ? '?client='.rawurlencode($uuid) : '');
}
