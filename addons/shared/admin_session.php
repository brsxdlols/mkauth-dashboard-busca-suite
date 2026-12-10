<?php
// Select only an existing native administrative cookie. Never create a fallback session.
function mka_admin_session_cookie_name() {
 $names=array();foreach(array_keys($_COOKIE) as $name)if(preg_match('/^_admin-[a-f0-9]{40}-MKA$/D',$name))$names[]=$name;
 if(count($names)===1)$name=$names[0];
 elseif(count($names)===0&&isset($_COOKIE['mka']))$name='mka';
 else return null;
 $id=$_COOKIE[$name];if(!is_string($id)||!preg_match('/^[A-Za-z0-9,-]{1,128}$/D',$id))return null;
 return $name;
}
function mka_admin_session_start() {
 if(session_status()===PHP_SESSION_ACTIVE)return true;
 $name=mka_admin_session_cookie_name();if($name===null)return false;
 session_name($name);return session_start();
}

function mka_admin_session_preflight() {
 if(session_status()===PHP_SESSION_ACTIVE||mka_admin_session_cookie_name()!==null)return;
 http_response_code(403);exit('Sessao administrativa necessaria.');
}
