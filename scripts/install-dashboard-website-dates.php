<?php
if(PHP_SAPI!=='cli')exit(1);
require_once __DIR__.'/installer-database.php';
require_once __DIR__.'/../addons/dashboard/website_request_dates.php';
mka_website_request_install(mka_installer_database_connect());
echo '[dashboard] Data e hora de novos cadastros pelo site: registro instalado; solicitações existentes preservadas.'.PHP_EOL;
