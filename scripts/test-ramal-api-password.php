<?php
define('MKA_RAMAL_PASSWORD_TEST',true);require $argv[1].'/native_ramal_password.php';require $argv[1].'/ramal_api_access.php';
class MKAC_CRYPT{static function fixture_verify($password,$stored){return password_verify($password,$stored);}}
class RamalResult{public $num_rows;private $row;function __construct($row){$this->row=$row;$this->num_rows=$row?1:0;}function fetch_assoc(){return $this->row;}}
class RamalStatement{private $db,$sql,$args;function __construct($db,$sql){$this->db=$db;$this->sql=$sql;}function bind_param($types,&...$args){$this->args=$args;}function execute(){return true;}function close(){}function get_result(){if(strpos($this->sql,'sis_perm')!==false)return new RamalResult(!empty($this->db->permissions[$this->args[1]])?array(1):null);if(strpos($this->sql,'sis_acesso')!==false){$this->db->verifiedActor=$this->args[0];return new RamalResult($this->db->user);}if(strpos($this->sql,'SELECT senha')!==false){$this->db->secretReads++;return new RamalResult(array('senha'=>'fixture-api-secret','nasname'=>'192.0.2.10'));}throw new Exception('Unexpected SQL');}}
class RamalDb{public $permissions=array('perm_servidor'=>true,'perm_usuarios'=>true),$user,$secretReads=0,$verifiedActor;function prepare($sql){return new RamalStatement($this,$sql);}}
function check($value,$message){if(!$value)throw new Exception($message);}function refuses($call){try{$call();}catch(RuntimeException $e){return;}throw new Exception('Unexpected authorization');}
$db=new RamalDb();$db->user=array('sha'=>password_hash(hash('sha256','fixture-operator'),PASSWORD_BCRYPT),'ativo'=>'sim','validade'=>'2099-01-01');$id='01234567-1234-1234-1234-0123456789ab';
$db->permissions['perm_usuarios']=false;refuses(function()use($db,$id){mka_ramal_reveal($db,'operator',$id,'fixture-operator','fixture_verify',true);});check($db->secretReads===0,'Missing permission leaked secret');
$db->permissions['perm_usuarios']=true;refuses(function()use($db,$id){mka_ramal_reveal($db,'operator',$id,'wrong','fixture_verify',true);});check($db->secretReads===0,'Wrong password read secret');
$result=mka_ramal_reveal($db,'operator',$id,'fixture-operator','fixture_verify',true);check($result['password']==='fixture-api-secret'&&$db->verifiedActor==='operator','Wrong identity or result');$count=$db->secretReads;mka_ramal_reveal($db,'operator',$id,'fixture-operator','fixture_verify',false);check($db->secretReads===$count,'Unsaved password unnecessarily fetched stored secret');
check(!mka_ramal_verify_operator_password($db->user['sha'],$db->user['sha'],'fixture_verify'),'Hash accepted as password');
$_SESSION=array('MKA_Usuario'=>'operator');$token=mka_ramal_password_placeholder(array('uuid_nas'=>$id,'senha'=>'fixture-api-secret'),$id);check(strpos($token,'fixture-api-secret')===false,'HTML marker leaked password');$_SERVER['REQUEST_METHOD']='POST';$_GET['acao']='alt.ramal';$_POST=array('uuid'=>$id,'senha'=>$token);mka_ramal_password_preserve_post($db);check($_POST['senha']==='fixture-api-secret','Save failed to preserve original');
$_POST['senha']='new-password';$count=$db->secretReads;mka_ramal_password_preserve_post($db);check($_POST['senha']==='new-password'&&$db->secretReads===$count,'New typed password changed');
$_POST['senha']=$token;$_SESSION['MKA_Usuario']='different';refuses(function()use($db){mka_ramal_password_preserve_post($db);});
$_SESSION['MKA_Usuario']='operator';$_POST=array('idramal'=>$id,'senha'=>$token,'ramal'=>'192.0.2.10');mka_ramal_password_preserve_post($db);check($_POST['senha']==='fixture-api-secret','Legacy idramal failed');$_POST['senha']=$token;$_POST['ramal']='192.0.2.11';refuses(function()use($db){mka_ramal_password_preserve_post($db);});
// A visual mask must never become the saved credential, even via native submit().
$_SESSION['MKA_Usuario']='operator';$_POST=array('uuid'=>$id,'senha'=>'********','ramal'=>'192.0.2.10');
mka_ramal_password_preserve_post($db);check($_POST['senha']==='fixture-api-secret','Display mask replaced saved password');
$_POST['senha']='********';$_SESSION['MKA_Usuario']='different';$count=$db->secretReads;refuses(function()use($db){mka_ramal_password_preserve_post($db);});check($db->secretReads===$count,'Foreign actor mask read secret');
$_SESSION['MKA_Usuario']='operator';$_SESSION['suite_ramal_password_keep'][$id][$token]['expires']=time()-1;
refuses(function()use($db){mka_ramal_password_preserve_post($db);});
$_SESSION['suite_ramal_password_keep'][$id][$token]['expires']=time()+60;$_POST['ramal']='192.0.2.11';refuses(function()use($db){mka_ramal_password_preserve_post($db);});
$_POST=array('uuid'=>'01234567-1234-1234-1234-0123456789ac','senha'=>'********');refuses(function()use($db){mka_ramal_password_preserve_post($db);});
$_SESSION['suite_ramal_password_keep']=array();$_POST=array('uuid'=>$id,'senha'=>'********');$count=$db->secretReads;refuses(function()use($db){mka_ramal_password_preserve_post($db);});check($db->secretReads===$count,'Unbound mask read secret');
$directory=sys_get_temp_dir().'/ramal-rate-fixture-'.bin2hex(random_bytes(5));mkdir($directory);
try{for($i=0;$i<5;$i++)mka_ramal_rate_end(mka_ramal_rate_begin($directory,'operator'),false);refuses(function()use($directory){mka_ramal_rate_begin($directory,'operator');});}finally{foreach(glob($directory.'/*')as$file)unlink($file);rmdir($directory);}
check(strpos(mka_ramal_password_patch("include('sessao_admin.hhvm');echo \$row['senha'];",'form'),'mka_ramal_password_placeholder')!==false,'Native form not masked');refuses(function(){mka_ramal_password_patch('unknown form','form');});
echo 'PASS Users permission, operator password, no early disclosure, same-actor save preservation, new password, hash refusal and rate limit'.PHP_EOL;
