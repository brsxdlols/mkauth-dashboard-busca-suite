<?php
if(PHP_SAPI!=='cli')exit(1);
define('MKA_SUITE_SCHEMA_MIGRATION',true);require $argv[1];
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$password=getenv('MK_TEST_DB_PASSWORD');$admin=new mysqli('127.0.0.1','root',$password!==false?$password:'vertrigo');
$schema='suite_card_pref_'.bin2hex(random_bytes(6));$admin->query('CREATE DATABASE '.$schema);
function card_check($ok,$message){if(!$ok)throw new RuntimeException($message);}
try{
 $admin->select_db($schema);mka_suite_ensure_layout_column($admin);
 card_check(mka_suite_get_search_disabled_card($admin)==='s','Default visibility');
 card_check(mka_suite_set_search_disabled_card($admin,'n'),'Save hidden');
 card_check(mka_suite_get_search_disabled_card($admin)==='n','Hidden preference not retained');
 mka_suite_ensure_layout_column($admin);card_check(mka_suite_get_search_disabled_card($admin)==='n','Migration overwrote preference');
 card_check(mka_suite_set_search_disabled_card($admin,'s'),'Re-enable');
 card_check(mka_suite_get_search_disabled_card($admin)==='s','Re-enable not retained');
 card_check(mka_suite_normalize_search_disabled_card(array())==='s','Invalid preference');
}finally{$admin->query('DROP DATABASE '.$schema);}
echo "PASS disabled-card preference: default, hide, show, safe normalization and migration preservation\n";
