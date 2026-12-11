<?php
require __DIR__.'/../addons/shared/api_permissions.php';
class PermissionResult{private $ok;function __construct($ok){$this->ok=$ok;}function fetch_row(){return $this->ok?array(1):null;}}
class PermissionStatement{public $actor,$permission;private $db;function __construct($db){$this->db=$db;}function bind_param($types,&$actor,&$permission){$this->actor=$actor;$this->permission=$permission;}function execute(){return true;}function get_result(){return new PermissionResult(!empty($this->db->roles[$this->actor][$this->permission]));}function close(){}}
class PermissionDb{public $calls=0,$roles=array(),$sql;function prepare($sql){$this->calls++;$this->sql=$sql;return new PermissionStatement($this);}}
function permission_check($ok,$text){if(!$ok)throw new RuntimeException($text);}
$db=new PermissionDb;$db->roles=array('alice'=>array('perm_clientes'=>true));
for($i=0;$i<100;$i++)permission_check(mka_api_permission($db,'alice','perm_clientes'),'Allowed role lost');
permission_check($db->calls===1,'Repeated permission query');
permission_check(!mka_api_permission($db,'bob','perm_clientes'),'Foreign actor permitted');
permission_check(!mka_api_permission($db,'ali_e','perm_clientes'),'Wildcard actor permitted');
permission_check(strpos($db->sql,' LIKE ')===false&&strpos($db->sql,'usuario=?')!==false,'Permissions are not exact and parameterized');
$other=new PermissionDb;permission_check(!mka_api_permission($other,'alice','perm_clientes'),'Cache leaked across database connections');
permission_check(!mka_api_permission($db,'alice',"perm_clientes' OR 1=1"),'Invalid permission permitted');
echo "PASS exact permission checks, request cache, actor/database isolation and no wildcard grants\n";
