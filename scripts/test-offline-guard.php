<?php
// Fixture tests only: fake database and temporary state, no NAS or production DB.
if (PHP_SAPI !== 'cli') exit(1);
$source=file_get_contents(__DIR__.'/install-radius-reconcile.sh');
if(!preg_match("/<<'GUARD_PHP'\n(.*?)\nGUARD_PHP/s",str_replace("\r\n","\n",$source),$m))exit(1);
eval(substr($m[1],5));
function log_line($message) {}
class ResultFixture {public $rows;function __construct($rows){$this->rows=$rows;}function fetch_assoc(){return array_shift($this->rows);}}
class StatementFixture {
 public $db,$sql,$affected_rows=0;
 function __construct($db,$sql){$this->db=$db;$this->sql=$sql;}
 function bind_param($types,&...$args){}
 function execute(){if(strpos($this->sql,'UPDATE')===0){$this->db->closed++;$this->affected_rows=1;}return true;}
 function get_result(){if(strpos($this->sql,' AS login_name ')!==false){$rows=array();if($this->db->owned)foreach($this->db->rows as $r)$rows[]=array('login_name'=>$r['username']);return new ResultFixture($rows);}return new ResultFixture($this->db->rows);}
 function close(){}
}
class DatabaseFixture {public $rows=array(),$closed=0,$owned=true;function prepare($sql){return new StatementFixture($this,$sql);}}
$dir=sys_get_temp_dir().'/mka-guard-test-'.bin2hex(random_bytes(8));mkdir($dir,0700);
$cfg=array('state_file'=>$dir.'/status.json','offline_confirmation_window'=>600);
$row=array('radacctid'=>1,'username'=>' Cliente ','acctsessionid'=>'session1','acctstarttime'=>date('Y-m-d H:i:s',time()-3600),'acctupdatetime'=>date('Y-m-d H:i:s',time()-700));
$tests=0;
function check_case($name,$rows,$active,$prior,$expected,$owned=true){
 global $tests;
 unset($GLOBALS['mka_reconcile_scope_checked'],$GLOBALS['mka_reconcile_owned_scope']);
 $db=new DatabaseFixture();$db->owned=$owned;$db->rows=$rows;$stats=array();$router='192.0.2.1';
 file_put_contents(offline_guard_path($router),json_encode($prior));
 offline_guard($db,$router,$active,true,null,$stats);
 if($db->closed!==$expected)throw new RuntimeException($name.' failed');
 $tests++;echo "OK $name\n";
}
$signature=hash('sha256',json_encode(array($row['acctsessionid'],$row['acctstarttime'],$row['acctupdatetime'],$row['username'])));
$prior=array('1'=>array('signature'=>$signature,'first'=>time()-121,'seen'=>time()-121));
$other=array(array('name'=>'other','service'=>'pppoe'));
try{
 $cron='3,13,23,33,43,53 * * * * root /usr/bin/php /opt/mk-auth/scripts/mkauth_radius_ppp_reconcile.php --apply';
 if(offline_guard_confirmation_window($cron)!==720)throw new RuntimeException('Ten-minute cadence grace incorrect');
 if(offline_guard_confirmation_window(str_replace('3,13,23,33,43,53','*/2',$cron))!==600)throw new RuntimeException('Frequent cron policy changed');
 if(offline_guard_confirmation_window(str_replace('3,13,23,33,43,53','*/15',$cron))!==1020)throw new RuntimeException('Fifteen-minute cadence incorrect');
 if(offline_guard_confirmation_window(str_replace('3,13,23,33,43,53','*/20',$cron))!==600)throw new RuntimeException('Long custom cadence silently widened');
 if(offline_guard_confirmation_window($cron."\n".$cron)!==600||offline_guard_confirmation_window(str_replace(' root ',' www-data ',$cron))!==600)throw new RuntimeException('Ambiguous cron accepted');
 $cfg['offline_confirmation_window']=720;
 $late=$prior;$late[1]['first']=time()-615;$late[1]['seen']=time()-615;
 check_case('ten-minute cadence with bounded scheduler delay',array($row),$other,$late,1);
 $missed=$prior;$missed[1]['first']=time()-1200;$missed[1]['seen']=time()-1200;
 check_case('missed ten-minute cycle requires new observation',array($row),$other,$missed,0);
 $future=$prior;$future[1]['seen']=time()+60;
 check_case('future observation rejected',array($row),$other,$future,0);
 $cfg['offline_confirmation_window']=600;
 check_case('first observation',array($row),$other,array(),0);
 check_case('second observation',array($row),$other,$prior,1);
 check_case('foreign NAS session is never closed',array($row),$other,$prior,0,false);
 check_case('present normalized',array($row),array(array('name'=>'CLIENTE','service'=>'pppoe')),$prior,0);
 check_case('empty snapshot',array($row),array(),$prior,0);
 check_case('malformed snapshot',array($row),array(array('name'=>'other')),$prior,0);
 $recent=$row;$recent['acctupdatetime']=date('Y-m-d H:i:s',time()-60);
 check_case('recent accounting',array($recent),$other,$prior,0);
 $short=$prior;$short[1]['first']=time()-60;
 check_case('less than 120 seconds',array($row),$other,$short,0);
 $changed=$row;$changed['acctsessionid']='different';
 check_case('changed session',array($changed),$other,$prior,0);
 $expired=$prior;$expired[1]['seen']=time()-601;
 check_case('confirmation older than 600 seconds rejected',array($row),$other,$expired,0);
 $binary=$row;$binary['username']="cliente\xe9";
 $binaryOther=$binary;$binaryOther['username']="cliente\xe8";
 if(offline_guard_signature($binary)===offline_guard_signature($binaryOther))throw new RuntimeException('Invalid UTF8 signature collision');
 $binaryPrior=array('1'=>array('signature'=>offline_guard_signature($binary),'first'=>time()-121,'seen'=>time()-121));
 check_case('non UTF8 exact-byte backup',array($binary),$other,$binaryPrior,1);
 $lines=file(dirname(offline_guard_path('192.0.2.1')).'/offline-rollback-'.date('Ymd').'.jsonl',FILE_IGNORE_NEW_LINES);
 $saved=json_decode(end($lines),true);
 if(!isset($saved['row_php_base64'])||unserialize(base64_decode($saved['row_php_base64']),array('allowed_classes'=>false))!==$binary)throw new RuntimeException('Exact row backup changed bytes');
 $many=array();for($i=1;$i<=30;$i++){$r=$row;$r['radacctid']=$i;$r['username']='absent'.$i;$many[]=$r;}
 check_case('mass absence', $many,$other,$prior,0);
 echo "$tests guard tests passed\n";
}finally{foreach(glob($dir.'/journal-pending/*') as $file)unlink($file);if(is_dir($dir.'/journal-pending'))rmdir($dir.'/journal-pending');foreach(glob($dir.'/*') as $file)unlink($file);rmdir($dir);}
