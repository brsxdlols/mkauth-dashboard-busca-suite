<?php
if(PHP_SAPI!=='cli')exit(2);
$source=file_get_contents(__DIR__.'/install-radius-reconcile.sh');preg_match("/<<'GUARD_PHP'\n(.*?)\nGUARD_PHP/s",$source,$guard);eval(substr($guard[1],5));
class ScopeResult {private $rows;function __construct($rows){$this->rows=$rows;}function fetch_assoc(){return array_shift($this->rows);}}
class ScopeStatement {private $db,$sql,$names;function __construct($db,$sql){$this->db=$db;$this->sql=$sql;}function bind_param(){$this->names=array_slice(func_get_args(),1);return true;}function execute(){$this->db->queries++;if($this->db->fail)return false;return true;}function get_result(){$rows=array();$set=strpos($this->sql,'sis_adicional')!==false?$this->db->additional:$this->db->main;foreach($this->names as $name)if(isset($set[$name]))$rows[]=array('login_name'=>$name);return new ScopeResult($rows);}function close(){}}
class ScopeDatabase {public $main=array('local'=>true),$additional=array('child'=>true),$queries=0,$fail=false;function prepare($sql){return new ScopeStatement($this,$sql);}}
$db=new ScopeDatabase();mka_reconcile_scope_load($db,array('local','child','foreign','local'));
if(!mka_reconcile_is_owned(' LOCAL ')||!mka_reconcile_is_owned('child')||mka_reconcile_is_owned('foreign'))throw new RuntimeException('Native ownership boundary failed');
$queries=$db->queries;mka_reconcile_scope_load($db,array('foreign','local'));if($db->queries!==$queries)throw new RuntimeException('Repeated scope query');
$db->fail=true;$failed=false;try{mka_reconcile_scope_load($db,array('unknown'));}catch(Exception $error){$failed=true;}if(!$failed||mka_reconcile_is_owned('unknown'))throw new RuntimeException('Failed scope accepted');
$db->fail=false;$before=$db->queries;$names=array();for($i=0;$i<1200;$i++)$names[]='x'.$i;mka_reconcile_scope_load($db,$names);if($db->queries-$before!==6)throw new RuntimeException('Scope is not bounded in batches');
$a=strpos($source,'        if (!mka_reconcile_is_owned($login))');$b=strpos($source,"        $"."stats['active_seen']++;",$a);$block=substr($source,$a,$b-$a);$stats=array();$writes=0;eval('foreach(array(\'foreign\',\'local\',\'child\')as $login){'.$block.'$writes++;}');if($writes!==2||$stats['scope_ignored_active']!==1)throw new RuntimeException('Foreign active session reached accounting corrections');
function log_line($message) {if(strpos($message,'GUARD_REFUSED ')!==0)throw new RuntimeException('Unexpected guard log');}
$a=strpos($source,'    // mka-owner-snapshot-v1:');$end='    // END mka-owner-snapshot-v1';$b=strpos($source,$end,$a)+strlen($end);$guardBlock=substr($source,$a,$b-$a);
$db->fail=true;$active=array(array('name'=>'new_failure'));$router='192.0.2.1';$routerName='fixture';$apply=false;$stats=array('errors'=>0,'routers_ok'=>1,'routers_fail'=>0);$failedRouters=array();$passed=0;
eval('foreach(array(1)as $_){'.$guardBlock."\n".'$passed++;}');
if($passed!==0||$stats['errors']!==1||$stats['guard_errors']!==1||$stats['routers_fail']!==1||count($failedRouters)!==1)throw new RuntimeException('Native scope failure did not publish a safe refusal');
echo "PASS native main/additional ownership, foreign session exclusion, caching, batching failed lookup refusal and safe error status\n";
