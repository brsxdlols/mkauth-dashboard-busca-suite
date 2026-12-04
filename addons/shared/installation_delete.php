<?php
function mka_installation_delete_selection($input){
 $ids=$input['idinst']??null;$uuids=$input['post_uuid']??null;
 if(!is_array($ids)||count($ids)!==1||!is_array($uuids))throw new RuntimeException('Selecione uma solicitação.');
 $id=reset($ids);if(!is_scalar($id)||!ctype_digit((string)$id)||(int)$id<1)throw new RuntimeException('Solicitação inválida.');
 $uuid=$uuids[(int)$id]??null;if(!is_string($uuid)||!preg_match('/^[a-f0-9-]{36}$/Di',$uuid))throw new RuntimeException('Solicitação inválida.');
 return array((int)$id,$uuid);
}
function mka_installation_delete_consume(&$session,$actor,$input,$now){
 $token=$input['installation_delete_grant']??null;if(!is_string($token)||!preg_match('/^[a-f0-9]{64}$/D',$token))return false;
 $key=hash('sha256',$token);$grant=$session['installation_delete_grants'][$key]??null;
 try{$selection=mka_installation_delete_selection($input);}catch(Throwable $e){return false;}
 if(!is_array($grant)||($grant['actor']??'')!==$actor||($grant['expires']??0)<$now||($grant['selection']??null)!==$selection)return false;
 unset($session['installation_delete_grants'][$key]);return true;
}
