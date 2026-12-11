<?php
require __DIR__.'/../addons/shared/private_cache.php';
function cache_check($ok,$text){if(!$ok)throw new RuntimeException($text);}
$name='fixture-'.bin2hex(random_bytes(5));$builds=0;
$build=function()use(&$builds){$builds++;return array('derived'=>42);};
for($i=0;$i<100;$i++)cache_check(mka_private_cache($name,'key',15,$build)===array('derived'=>42),'Indicator changed');
cache_check($builds===1,'Cache did not prevent repeated scans');
mka_private_cache($name,'other-actor',15,$build);cache_check($builds===2,'Different scope reused data');
mka_private_cache($name,'key',0,$build);cache_check($builds===3,'Explicit refresh ignored');
try{mka_private_cache('../unsafe','key',15,$build);throw new Exception('Unsafe namespace accepted');}catch(InvalidArgumentException $expected){}
$dir=mka_private_cache_directory();
foreach(glob($dir.'/'.$name.'-*')?:array() as $file)unlink($file);
echo "PASS private derived cache, expiration bypass, scope and safe namespace\n";
