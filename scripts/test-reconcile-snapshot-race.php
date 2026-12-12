<?php
// Exercise the actual generated lookup flow against a deterministic concurrent-arrival fixture.
$source=file_get_contents(__DIR__.'/install-radius-reconcile.sh');
preg_match("/<<'GUARD_PHP'\n(.*?)\nGUARD_PHP/s",$source,$guard);eval(substr($guard[1],5));
$a=strpos($source,'function mka_reconcile_open_index(');$b=strpos($source,'function log_line(',$a);eval(substr($source,$a,$b-$a));
$a=strpos($source,'        $online = mka_reconcile_open_find(');$b=strpos($source,'        if ($online) {',$a);$lookup=substr($source,$a,$b-$a);
class RaceResult {private $row;function __construct($row){$this->row=$row;}function fetch_assoc(){return $this->row;}}
class RaceStatement {private $db;function __construct($db){$this->db=$db;}function bind_param($type,&...$values){}function execute(){$this->db->queries++;return true;}function get_result(){return new RaceResult($this->db->row);}function close(){}}
class RaceDatabase {public $row,$queries=0;function __construct($row){$this->row=$row;}function prepare($sql){return new RaceStatement($this);}}
$login='user';$router='nas-a';$session='abc';
$row=array('radacctid'=>'9','username'=>'user','acctsessionid'=>'abc','accounting_stale'=>0);
foreach(array(array(array($row),true,$row,0),array(array(),true,$row,1),array(array(),false,$row,1),array(array(),true,null,1)) as $case){
 $openIndex=mka_reconcile_open_index($case[0],$case[1]);$db=new RaceDatabase($case[2]);$stats=array('batch_fallback_lookups'=>0,'batch_missing_rechecks'=>0);
 eval($lookup);
 if($online!==$case[2]||$db->queries!==$case[3])throw new RuntimeException('Concurrent accounting/snapshot handling changed');
}
echo 'PASS snapshot hit avoids SQL; missing/unsafe identity rechecks current accounting before correction'.PHP_EOL;
