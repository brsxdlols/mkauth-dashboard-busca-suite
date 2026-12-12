<?php
require_once __DIR__.'/automatic_request_gate.php';
mka_auto_request_enter();
if(!defined('KEY2PROVEDOR')&&is_file('/opt/mk-auth/include/configure.php'))require_once '/opt/mk-auth/include/configure.php';
if(!defined('MKA_ADMIN_JSON_REQUEST'))define('MKA_ADMIN_JSON_REQUEST',true);
require_once __DIR__.'/admin_session.php';
mka_admin_session_preflight();

// Reuse the installation's admin session, including older addon configurations.
$notificationCwd = getcwd();
chdir(__DIR__.'/../dashboard');
ob_start();
http_response_code(403);
mka_admin_session_begin_native();
// Use the installed Dashboard loader; shared has no native addons.class.php.
require_once __DIR__.'/../dashboard/addons.class.php';
mka_admin_session_end_native();
if (!mka_admin_session_start()) {
    ob_end_clean(); mka_admin_session_failure('native_session_unavailable');
}
if (empty($_SESSION['MKA_Logado']) && empty($_SESSION['MM_Usuario'])) {
    ob_end_clean(); mka_admin_session_failure('native_auth_missing');
}
if(defined('MKA_ADMIN_LIGHTWEIGHT_API')&&MKA_ADMIN_LIGHTWEIGHT_API){if(!defined('MKA_ADMIN_NATIVE_API_AUTHENTICATED'))define('MKA_ADMIN_NATIVE_API_AUTHENTICATED',true);require_once __DIR__.'/api_session.php';mka_api_session_finalize();require __DIR__.'/api_database.php';}
else require __DIR__.'/../dashboard/config.php';
ob_end_clean();
http_response_code(200);
chdir($notificationCwd);
