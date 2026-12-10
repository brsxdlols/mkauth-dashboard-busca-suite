<?php
// PHP 7.1 fallback matching the native JSON UTF-8 substitution decoder.
function mka_json_utf8($text) {
 $out='';$len=strlen($text);
 for($i=0;$i<$len;){
  $a=ord($text[$i]);if($a<128){$out.=$text[$i++];continue;}
  $n=($a>=194&&$a<=223)?2:(($a>=224&&$a<=239)?3:(($a>=240&&$a<=244)?4:0));
  if(!$n){$out.="\xEF\xBF\xBD";$i++;continue;}
  $taken=1;$continuations=true;
  for($j=1;$j<$n&&$i+$j<$len;$j++){
   $b=ord($text[$i+$j]);
   if($b<128||($b>=194&&$b<=244))break;if($b>191)$continuations=false;$taken++;
  }
  $b=$taken>1?ord($text[$i+1]):0;
  $valid=$continuations&&$taken===$n&&!($a===224&&$b<160)&&!($a===237&&$b>159)&&!($a===240&&$b<144)&&!($a===244&&$b>143);
  if($valid)$out.=substr($text,$i,$n);else $out.="\xEF\xBF\xBD";
  $i+=$taken;
 }
 return $out;
}
function mka_json_repair($value,$depth,&$budget=null) {
 if($budget===null)$budget=100000;
 if(--$budget<0)throw new RuntimeException('JSON repair limit exceeded');
 if($depth<0)throw new RuntimeException('JSON depth exceeded');
 if(is_string($value))return mka_json_utf8($value);
 if(is_array($value)){$out=array();foreach($value as $key=>$item)$out[is_string($key)?mka_json_utf8($key):$key]=mka_json_repair($item,$depth-1,$budget);return $out;}
 if(is_object($value)){
  if($value instanceof JsonSerializable)return mka_json_repair($value->jsonSerialize(),$depth-1,$budget);
  $out=new stdClass();foreach(get_object_vars($value) as $key=>$item)$out->{mka_json_utf8($key)}=mka_json_repair($item,$depth-1,$budget);return $out;
 }
 return $value;
}
function mka_json_utf8_flag(){return defined('JSON_INVALID_UTF8_SUBSTITUTE')?constant('JSON_INVALID_UTF8_SUBSTITUTE'):0;}
function mka_json_encode($value,$flags=0,$depth=512) {
 // Repair only after native encoding reports invalid UTF-8. Other failures remain failures.
 $encoded=json_encode($value,$flags|mka_json_utf8_flag(),$depth);
 if($encoded!==false||json_last_error()!==JSON_ERROR_UTF8||defined('JSON_INVALID_UTF8_SUBSTITUTE'))return $encoded;
 try{return json_encode(mka_json_repair($value,$depth),$flags,$depth);}catch(Throwable $e){return false;}
}
function mka_json_response($value,$flags=0,$depth=512) {
 $json=mka_json_encode($value,$flags,$depth);
 if($json===false){http_response_code(500);error_log('[mka-json] Encoding failed: '.json_last_error_msg());return '{"error":"Falha na codificacao JSON."}';}
 return $json;
}

function mka_json_required($value,$flags=0,$depth=512) {
 $json=mka_json_encode($value,$flags,$depth);
 if($json===false)throw new RuntimeException('Falha na codificacao do snapshot JSON.');
 return $json;
}
