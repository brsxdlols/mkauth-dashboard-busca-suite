<?php
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../addons/shared/client_finance_report.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
if(isset($argv[1])){require $argv[1];$db=$LOADMYSQL;}else $db=new mysqli('127.0.0.1','root',(string)getenv('MK_TEST_DB_PASSWORD'));
function cf_check($ok,$message){if(!$ok)throw new RuntimeException($message);}
$schema='suite_finance_fixture_'.bin2hex(random_bytes(6));$db->query('CREATE DATABASE '.$schema);
try{
 $db->select_db($schema);
 $db->query("CREATE TABLE sis_cliente(uuid_cliente VARCHAR(48),nome VARCHAR(255),login VARCHAR(64) PRIMARY KEY,tipo_cob VARCHAR(16),cli_ativado CHAR(1) DEFAULT 's',isento VARCHAR(3) DEFAULT 'nao',grupo VARCHAR(30) DEFAULT 'allowed',data_ins DATETIME DEFAULT '2026-01-01') ENGINE=InnoDB");
 $db->query("CREATE TABLE sis_lanc(id INT AUTO_INCREMENT PRIMARY KEY,login VARCHAR(64),tipo VARCHAR(40) DEFAULT 'mensalidade',deltitulo INT DEFAULT 0,status VARCHAR(20) DEFAULT 'aberto',datavenc DATETIME,referencia VARCHAR(8),recibo VARCHAR(32),valor DECIMAL(10,2) DEFAULT 100,tipocob VARCHAR(3) DEFAULT 'fat',codigo_carne VARCHAR(32),KEY(login),KEY(datavenc)) ENGINE=InnoDB");
 foreach(array('a','b','c','d','e','f','g','h','i','j') as $login)$db->query("INSERT INTO sis_cliente(uuid_cliente,nome,login,tipo_cob) VALUES('$login','Client $login','$login','titulo')");
 $db->query("UPDATE sis_cliente SET data_ins='2027-01-15' WHERE login='d'");$db->query("UPDATE sis_cliente SET cli_ativado='n' WHERE login='e'");$db->query("UPDATE sis_cliente SET isento='sim' WHERE login='f'");$db->query("UPDATE sis_cliente SET grupo='other' WHERE login='g'");$db->query("UPDATE sis_cliente SET tipo_cob='carne' WHERE login='h'");
 $db->query("INSERT INTO sis_lanc(login,datavenc,referencia,status) VALUES('a','2026-12-10','DEZ/2026','pago'),('a','2027-01-10','JAN/2027','aberto'),('b','2026-12-10','DEZ/2026','vencido'),('c','2026-12-10','DEZ/2026','aberto'),('c','2027-01-10','JAN/2027','cancelado'),('h','2026-12-10','DEZ/2026','pago'),('h','2027-02-10','FEV/2027','aberto'),('i','2027-01-10','JAN/2027','aberto'),('i','2027-01-10','JAN/2027','pago'),('j','2027-02-10','JAN/2027','aberto')");
 $db->query("UPDATE sis_lanc SET deltitulo=1 WHERE login='c' AND referencia='DEZ/2026'");$db->query("INSERT INTO sis_lanc(login,datavenc,referencia,tipo) VALUES('b','2027-01-10','JAN/2027','avulso')");
 $before=hash('sha256',json_encode($db->query('SELECT * FROM sis_lanc ORDER BY id')->fetch_all(MYSQLI_ASSOC)));
 $f=mka_finance_filters(array('from'=>'2026-12','to'=>'2027-01'));$scope="c.grupo='allowed'";
 $r=mka_finance_report($db,$f,$scope);$rows=array_column($r['rows'],null,'login');
 cf_check(!isset($rows['a']),'Paid monthly charge reported missing');cf_check(isset($rows['b'])&&(int)$rows['b']['m0']===1&&(int)$rows['b']['m1']===0,'Avulsa counted as monthly');
 cf_check(isset($rows['c'])&&(int)$rows['c']['m0']===0&&(int)$rows['c']['m1']===0,'Deleted/cancelled charges counted');
 cf_check(isset($rows['d'])&&$rows['d']['m0']===null,'Pre-registration month reported missing');
 foreach(array('e','f','g') as $login)cf_check(!isset($rows[$login]),'Inactive/exempt/out-of-scope client exposed');
 cf_check(isset($rows['i'])&&(int)$rows['i']['m1']===1,'Duplicate titles counted incorrectly');
 $all=$f;$all['match']='all';$r=mka_finance_report($db,$all,$scope);$logins=array_column($r['rows'],'login');cf_check(in_array('c',$logins,true)&&!in_array('b',$logins,true)&&!in_array('d',$logins,true),'Any/all month distinction failed');
 $ref=$f;$ref['basis']='reference';$ref['from']='2027-01';$ref['months']=array('2027-01');$r=mka_finance_report($db,$ref,$scope);cf_check(!in_array('j',array_column($r['rows'],'login'),true),'Reference month ignored');
 $end=$f;$end['mode']='ending';$r=mka_finance_report($db,$end,$scope);$logins=array_column($r['rows'],'login');cf_check(in_array('a',$logins,true)&&in_array('b',$logins,true)&&!in_array('h',$logins,true)&&!in_array('j',$logins,true),'Future monthly charge did not prevent ending alert');
 $titles=$f;$titles['mode']='titles';$titles['status']='paid';$r=mka_finance_report($db,$titles,$scope);foreach($r['rows'] as $row)cf_check($row['status']==='pago','Paid filter failed');
 $query=$f;$query['search']="' OR 1=1 --";cf_check(mka_finance_report($db,$query,$scope)['total']===0,'Search SQL injection');
 cf_check(mka_finance_report($db,$f,'1=0',true)['total']===0,'Export bypassed group scope');
 $carne=$f;$carne['billing']='carne';$r=mka_finance_report($db,$carne,$scope);cf_check(array_column($r['rows'],'login')===array('h'),'Booklet filter failed');
 foreach(array(array('from'=>'2026-13'),array('from'=>'2027-01','to'=>'2026-12'),array('from'=>'2026-01','to'=>'2027-01'),array('mode'=>'unsafe'),array('search'=>array('x'))) as $bad){try{mka_finance_filters($bad);throw new LogicException('Invalid filter accepted');}catch(InvalidArgumentException $expected){}}
 cf_check(mka_finance_csv_value('=SUM(A1)')==="'=SUM(A1)"&&mka_finance_csv_value("\t@formula")==="'\t@formula",'CSV formula unsafe');
 cf_check(hash('sha256',json_encode($db->query('SELECT * FROM sis_lanc ORDER BY id')->fetch_all(MYSQLI_ASSOC)))===$before,'Report mutated billing rows');
 echo 'PASS monthly audit: Dec/Jan, paid/deleted/cancelled/avulsa, enrollment dates, any/all, reference, ending with future charges, group scope, export, injection, filters and read-only invariants'.PHP_EOL;
}finally{$db->query('DROP DATABASE '.$schema);}
