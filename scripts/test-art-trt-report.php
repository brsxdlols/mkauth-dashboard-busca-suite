<?php
require __DIR__.'/../addons/rel_clientes/art_trt_model.php';
function art_check($ok,$message){if(!$ok)throw new RuntimeException($message);}
art_check(rc_art_number('1.234,56')===1234.56&&rc_art_number('110.00')===110.0,'Valores BR e SQL');
art_check(rc_art_number('')===null&&rc_art_number('invalid')===null,'Ausência não deve virar zero');
art_check(rc_art_technology('H')==='Fibra óptica'&&rc_art_technology('custom')==='custom','Tecnologia nativa');
$r=array('nome'=>'D’Ávila <script> & Filhos','cpf_cnpj'=>'000.000.000-00','endereco'=>'Cobrança','endereco_res'=>'Rua da instalação','numero_res'=>'42','bairro_res'=>'Centro','cidade_res'=>'São Paulo','cep_res'=>'00000-000','estado_res'=>'SP','data_ins'=>'2026-10-15','adesao'=>'150.00','plan_price'=>'110.00','desconto'=>'10.00','acrescimo'=>'5.00','tecnologia'=>'H');
$a=rc_art_address($r);art_check($a[0]==='Rua da instalação, 42, Centro, São Paulo'&&$a[2]==='SP','Endereço da instalação');
$period=rc_period(array('ano'=>'2026','mes'=>'10'));
$html=rc_art_html(array($r),array('nome'=>'Provedor <teste>','razao'=>'','cnpj'=>'00'),$period);
art_check(strpos($html,'<script>')===false&&strpos($html,'&lt;script&gt;')!==false,'Escaping de dados');
art_check(strpos($html,'105,00')!==false&&strpos($html,'150,00')!==false&&strpos($html,'Fibra óptica')!==false,'Valores e tecnologia no PDF');
art_check(strpos(rc_art_html(array(),array('nome'=>'Demo','razao'=>''),$period),'Nenhuma instalação')!==false,'Período vazio');
class ArtResult{function fetch_all($mode){return array();}}
class ArtStatement{public $params;function bind_param($types,&...$values){$this->params=$values;}function execute(){return true;}function get_result(){return new ArtResult;}function close(){}}
class ArtDb{public $sql;public $statement;function prepare($sql){$this->sql=$sql;return $this->statement=new ArtStatement;}}
if(!defined('MYSQLI_ASSOC'))define('MYSQLI_ASSOC',1);
$db=new ArtDb;rc_art_rows($db,"c.grupo='permitido'",$period,"D'Ávila",'cidade','São Paulo');
art_check(strpos($db->sql,"c.grupo='permitido'")!==false&&strpos($db->sql,'c.data_ins>=? AND c.data_ins<?')!==false,'Grupos e limites do período');
art_check(strpos($db->sql,"D'Ávila")===false&&$db->statement->params===array('2026-10-01','2026-11-01',"D'Ávila","D'Ávila",'São Paulo'),'Filtros parametrizados');
art_check(strpos($db->sql,'LIMIT')===false&&strpos($db->sql,'cli_ativado=')===false,'Exportar todas as instalações, mesmo posteriormente desativadas');
try{rc_art_rows($db,'1=1',$period,'','invalid column','x');throw new RuntimeException('Identificador não validado');}catch(InvalidArgumentException $expected){}
echo "PASS ART/TRT: período, escopo, filtros, valores, endereço, tecnologia e escaping\n";
