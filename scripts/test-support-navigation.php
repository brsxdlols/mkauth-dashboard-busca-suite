<?php
if(PHP_SAPI!=='cli')exit(1);
require $argv[1];
class NavResult{private $allowed;function __construct($allowed){$this->allowed=$allowed;}function fetch_row(){return $this->allowed?array(1):null;}}
class NavStatement{private $db;private $permission;function __construct($db){$this->db=$db;}function bind_param($types,&$operator,&$permission){$this->permission=$permission;}function execute(){}function get_result(){return new NavResult(in_array($this->permission,$this->db->allowed,true));}}
class NavDb{public $allowed;function __construct($allowed){$this->allowed=$allowed;}function prepare($sql){return new NavStatement($this);}}
foreach(array(false,true)as$allowed){
 ob_start();mka_support_navigation(new NavDb($allowed?array('perm_relFat'):array()),null,'fixture','home');$html=ob_get_clean();
 if((strpos($html,'href="/admin/addons/rel_clientes/"')!==false)!==$allowed)throw new RuntimeException('Activation shortcut permission');
 if(strpos($html,'href="/admin/addons/contratos/index.php"')===false)throw new RuntimeException('Canonical contract shortcut missing');
 if(strpos($html,'cli_conn_alerta.php')!==false)throw new RuntimeException('Old alerts shortcut retained');
 if($allowed&&strpos($html,'Ativações')===false)throw new RuntimeException('Activation label missing');
}
echo "PASS activation shortcut, report permissions and removal of alerts shortcut\n";
