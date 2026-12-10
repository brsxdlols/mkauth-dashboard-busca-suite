<?php
// Select only an existing native administrative cookie. Never create a fallback session.
function mka_admin_session_start() {
 if(session_status()===PHP_SESSION_ACTIVE)return true;
 $names=array();foreach(array_keys($_COOKIE) as $name)if(preg_match('/^_admin-[a-f0-9]{40}-MKA$/D',$name))$names[]=$name;
 if(count($names)===1)$name=$names[0];
 elseif(count($names)===0&&isset($_COOKIE['mka']))$name='mka';
 else return false;
 $id=$_COOKIE[$name];if(!is_string($id)||!preg_match('/^[A-Za-z0-9,-]{1,128}$/D',$id))return false;
 session_name($name);return session_start();
}
