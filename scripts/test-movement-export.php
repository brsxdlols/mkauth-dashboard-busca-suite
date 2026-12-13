<?php
if(PHP_SAPI!=='cli')exit(1);
require $argv[1];
function export_check($ok,$message){if(!$ok)throw new RuntimeException($message);}
if(!defined('MYSQLI_ASSOC'))define('MYSQLI_ASSOC',1);
class MovementResult{private $rows;function __construct($rows){$this->rows=$rows;}function fetch_all($mode){return $this->rows;}}
class MovementStatement{
 private $db;private $sql;public $params=array();
 function __construct($db,$sql){$this->db=$db;$this->sql=$sql;}
 function bind_param($types,&...$values){$this->params=$values;}
 function execute(){$this->db->calls[]=array($this->sql,$this->params);return true;}
 function close(){}
 function get_result(){return new MovementResult($this->db->rows($this->sql,$this->params));}
}
class MovementDb{
 public $calls=array();
 function prepare($sql){return new MovementStatement($this,$sql);}
 function customer($id){return array('nome'=>'Fixture <unsafe> '.$id,'login'=>'fixture'.$id,'uuid_cliente'=>'uuid-'.$id,'cli_ativado'=>'s','segment'=>'Centro','cidade'=>'Cidade','endereco'=>'Rua exemplo','numero'=>'1','cpf_cnpj'=>'fixture','event_date'=>'2026-12-13 12:00:00','adesao'=>'0','plan_price'=>'100','desconto'=>'0','acrescimo'=>'0','tecnologia'=>'H');}
 function rows($sql,$params){
  if(strpos($sql,'c.uuid_cliente IN (')!==false){$out=array();foreach($params as$uuid)$out[]=$this->customer((int)substr($uuid,5));return $out;}
  if(strpos($sql,'c.`data_ins`')!==false){$out=array();for($i=1;$i<=61;$i++)$out[]=$this->customer($i);return $out;}
  if(strpos($sql,'c.`data_desativacao`')!==false)return array($this->customer(80));
  if(strpos($sql,'MAX(STR_TO_DATE')!==false)return array($this->customer(90));
  $r=$this->customer(100);$r['event_date']='13/12/2026 11:00:00';$r['detail']='inseriu o adicional: fixture';return array($r);
 }
}
$period=rc_period(array('ano'=>2026,'mes'=>12));
foreach(array('todos'=>64,'instalacao'=>61,'ativacoes'=>62,'instalacoes_reativacoes'=>62,'cancelamento'=>1,'reativacao'=>1,'adicional'=>1)as$kind=>$count){
 $db=new MovementDb;$rows=rc_export_rows($db,"c.grupo='allowed'",$period,"D'Fixture",'cidade','Cidade',$kind);
 export_check(count($rows)===$count,'Incomplete or wrong category: '.$kind);
 foreach($rows as$row)export_check($kind==='todos'||($kind==='instalacoes_reativacoes'?in_array($row['event_kind'],array('instalacao','reativacao'),true):($kind==='ativacoes'?in_array($row['event_kind'],array('instalacao','adicional'),true):$row['event_kind']===$kind)),'Category mixed');
 foreach($db->calls as$call){export_check(strpos($call[0],"c.grupo='allowed'")!==false,'Scope lost');export_check(strpos($call[0],"D'Fixture")===false,'Search interpolated');export_check(strpos($call[0],'LIMIT')===false,'Export paginated');}
 export_check($db->calls[0][1]===array('Cidade',"D'Fixture","D'Fixture",'2026-12-01','2027-01-01'),'Period/search/region not preserved');
 $html=rc_export_html($rows,array('nome'=>'Fixture provider','razao'=>'','cnpj'=>'fixture'),$period,$kind);
 export_check(strpos($html,'&lt;unsafe&gt;')!==false&&strpos($html,'<unsafe>')===false,'Unsafe HTML');
 export_check(strpos($html,'Total: '.$count)!==false,'PDF total mismatch');
 export_check(strpos($html,'ART / TRT')===false,'Old title');
}
export_check(rc_export_kind(array('todos'))==='todos'&&rc_export_kind('unknown')==='todos','Invalid kind');
export_check(strpos(rc_export_html(array(),array(),$period),'Nenhuma movimentação')!==false,'Empty report');
try{rc_export_rows(new MovementDb,'1=1',$period,'','bad identifier');throw new RuntimeException('Unsafe dimension');}catch(InvalidArgumentException $expected){}
echo "PASS movement exports: all pages, per-kind isolation, additions, scope, filters, dates, totals, escaping and empty results\n";
