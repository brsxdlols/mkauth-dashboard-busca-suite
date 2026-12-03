<?php
if(PHP_SAPI!=='cli')exit(1);
require_once __DIR__.'/installer-database.php';
require_once __DIR__.'/../addons/dashboard/pg_flags.php';
require_once __DIR__.'/../addons/dashboard/registration_defaults.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$db=mka_installer_database_connect();
mka_dashboard_pg_install($db);
mka_registration_install($db);
echo '[dashboard] PGCORTE/PGAVISO: opção instalada; configuração anterior e clientes preservados.'.PHP_EOL;
