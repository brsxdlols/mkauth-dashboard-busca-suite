<?php
require $argv[1];
function check($ok,$name){if(!$ok)throw new RuntimeException($name);}
$cases=array("ação", "\x80", "\xE2\x82", "\xE2x", "\xED\xA0\x80", "\xF4\x90\x80\x80", "\xF0\x9F\x92\xA9", "a\xC0\xAFz");
for($a=128;$a<256;$a++){$cases[]=chr($a);for($b=128;$b<256;$b++)$cases[]=chr($a).chr($b);}
mt_srand(41);for($i=0;$i<10000;$i++){$v='';for($j=0;$j<5;$j++)$v.=chr(mt_rand(0,255));$cases[]=$v;}
foreach($cases as $v){$fixed=mka_json_utf8($v);check(json_encode($fixed)!==false,'repair validity');if(defined('JSON_INVALID_UTF8_SUBSTITUTE'))check(json_encode($fixed)===json_encode($v,constant('JSON_INVALID_UTF8_SUBSTITUTE')),'native replacement parity '.bin2hex($v));}
check(mka_json_encode(array('texto'=>"ação"),JSON_UNESCAPED_UNICODE)==='{"texto":"ação"}','unicode');
check(mka_json_encode(array('x'=>"\xE2\x82"),JSON_UNESCAPED_UNICODE)==='{"x":"�"}','legacy substitute');
check(mka_json_encode((object)array('x'=>"\x80"))!==false,'object');
check(mka_json_encode(array('a'=>array('b'=>1)),0,1)===false,'depth');
$a=array();$a['cycle']=&$a;check(mka_json_encode($a)===false,'recursion');
check(mka_json_encode(INF)===false,'non-finite');
check(mka_json_encode('<script>',JSON_HEX_TAG)==='"\\u003Cscript\\u003E"','html escaping');
http_response_code(403);check(mka_json_response(array('ok'=>false))==='{"ok":false}'&&http_response_code()===403,'status preserved');
check(mka_json_response(INF)==='{"error":"Falha na codificacao JSON."}'&&http_response_code()===500,'controlled failure');
echo "JSON compatibility OK\n";
