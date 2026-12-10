<?php
require_once __DIR__.'/admin_session.php';
mka_admin_session_preflight();

// Reuse the installation's admin session, including older addon configurations.
$notificationCwd = getcwd();
chdir(__DIR__.'/../dashboard');
ob_start();
http_response_code(403);
require_once 'addons.class.php';
if (!mka_admin_session_start()) {
    ob_end_clean(); http_response_code(403); exit('Sessão administrativa necessária.');
}
if (empty($_SESSION['MKA_Logado']) && empty($_SESSION['MM_Usuario'])) {
    ob_end_clean(); http_response_code(403); exit('Acesso negado.');
}
require __DIR__.'/../dashboard/config.php';
ob_end_clean();
http_response_code(200);
chdir($notificationCwd);
