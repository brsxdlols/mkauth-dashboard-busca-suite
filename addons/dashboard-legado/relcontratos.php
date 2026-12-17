<?php
require_once __DIR__.'/config.php';
require_once __DIR__.'/../shared/contract_navigation.php';
if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', array('GET','HEAD'), true)) {
    http_response_code(405); header('Allow: GET, HEAD'); exit;
}
$client = trim((string) ($_GET['client'] ?? ''));
header('Cache-Control: no-store, private');
header('Location: '.mka_contract_control_url($client, !empty($_GET['attach'])), true, 302);
exit;
