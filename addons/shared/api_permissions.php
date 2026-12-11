<?php
// Request-local exact permissions, shared without caching authentication across requests.
function mka_api_permission($db,$actor,$permission){
 static $cache=array(),$connections=array();if(!is_object($db))return false;$dbKey=spl_object_hash($db);$connections[$dbKey]=$db;$key=$dbKey.'|'.$actor.'|'.$permission;
 if(isset($cache[$key]))return $cache[$key];
 if($actor===''||!is_string($permission)||!preg_match('/^perm_[A-Za-z0-9_]+$/D',$permission))return false;
 try{$q=$db->prepare("SELECT 1 FROM sis_perm WHERE usuario=? AND nome=? AND permissao='sim' LIMIT 1");if(!$q)return false;$q->bind_param('ss',$actor,$permission);if(!$q->execute())return false;$ok=(bool)$q->get_result()->fetch_row();$q->close();return $cache[$key]=$ok;}catch(Throwable $e){return false;}
}
