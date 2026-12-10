<?php
require $argv[1];
if($argv[2]==='absent'){$_COOKIE=array();if(mka_admin_session_start()||session_status()===PHP_SESSION_ACTIVE)exit(1);}
elseif($argv[2]==='ambiguous'){$_COOKIE=array('_admin-'.str_repeat('a',40).'-MKA'=>'abc','_admin-'.str_repeat('b',40).'-MKA'=>'def');if(mka_admin_session_start())exit(2);}
elseif($argv[2]==='subscriber'){$_COOKIE=array('PHPSESSID'=>'abc');if(mka_admin_session_start())exit(3);}
elseif($argv[2]==='invalid'){$_COOKIE=array('mka'=>'../bad');if(mka_admin_session_start())exit(4);}
elseif($argv[2]==='valid_preflight'){$_COOKIE=array('_admin-'.str_repeat('a',40).'-MKA'=>str_repeat('b',26));mka_admin_session_preflight();if(session_status()===PHP_SESSION_ACTIVE)exit(5);}
echo "Session cookie isolation OK\n";
