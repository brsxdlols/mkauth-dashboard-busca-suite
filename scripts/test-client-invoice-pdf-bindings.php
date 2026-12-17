<?php
$families=array(
array('FMTMAMMMMKTKAMMMTAUKHAMKUMHMTMTKH','MKAKUKTAMKTAUKTAUKTAKAHAUMAAUMAKUMT','MKAMMAUATAKMHMHMMMTAKMMAHAUKMKHKAAU','MKAMAATAHATMUMHKUAKATMKMHKUKAMUKAKA'),
array('FKUMMAKMAAHKUKHMTAMKTMUAKKTAUAKAH','MKAAKKMMHMAMUMUMKATMMMTAMKHAHKTKHAT','MKAKTMTKMKTAMAMAKATAKKAAUMMMHAHMHAU','MKAMHMMMTMHMHAKMHAMKUMMAHKMKMKTMKKA'),
array('FKHAHAKAKKAMTKHMHKTKTMUMTAUAUAMMU','MKAMMKUMTKMMKMUMAKUMMAHMHMHMKAMMAMA','MKAAKAMATMHAMKUKAKTAUKTMAMHAHMKMHKU','MKAAKMUMAAKMKMAKTKTMAMMMMKMMMKUAKMT'));
$family=isset($families[(int)$argv[2]])?$families[(int)$argv[2]]:null;
if(!$family)throw new RuntimeException('Invalid fixture');
$code='class MKAC_PDF { public $'.$family[1].',$'.$family[2].',$'.$family[3].';public static $calls=0;public function '.$family[0].'(){if($this->'.$family[1].'!=="boleto"||$this->'.$family[2].'["titulo"]!==1)throw new RuntimeException("Wrong native parameters");self::$calls++;file_put_contents($this->'.$family[3].',"%PDF-1.4\nFixture only\n%%EOF\n");}}';eval($code);
class PdfResult{private $row;function __construct($row){$this->row=$row;}function fetch_assoc(){return $this->row;}}
class PdfStatement{private $db,$sql;function __construct($db,$sql){$this->db=$db;$this->sql=$sql;}function bind_param($types,&$uuid,&$id){}function execute(){}function get_result(){return new PdfResult($this->db->allowed&&strpos($this->sql,'1=0')===false?array('uuid_lanc'=>'11111111-bbbb-cccc-dddd-eeeeeeeeeeee'):null);}}
class PdfDb{public $allowed=true;function prepare($sql){if(strpos($sql,"l.status IN ('aberto','vencido')")===false||strpos($sql,'COALESCE(l.deltitulo,0)=0')===false)throw new RuntimeException('Invoice restrictions missing');return new PdfStatement($this,$sql);}}
require $argv[1];$db=new PdfDb();$directory=sys_get_temp_dir().'/invoice-pdf-family-'.bin2hex(random_bytes(8));mkdir($directory,0700);$path=null;
try{
    try{mka_client_invoice_pdf($db,'client','1=0',1,$directory);throw new RuntimeException('Scope bypass');}catch(DomainException$expected){}
    $path=mka_client_invoice_pdf($db,'client','1=1',1,$directory);
    if(file_get_contents($path)!=="%PDF-1.4\nFixture only\n%%EOF\n"||MKAC_PDF::$calls!==1)throw new RuntimeException('PDF binding failed');
    mka_client_invoice_pdf($db,'client','1=1',1,$directory);if(MKAC_PDF::$calls!==1)throw new RuntimeException('Fresh PDF regenerated');
    $db->allowed=false;try{mka_client_invoice_pdf($db,'client','1=1',1,$directory);throw new RuntimeException('Foreign invoice allowed');}catch(DomainException$expected){}
    echo 'PASS native PDF family '.((int)$argv[2]+1).": layout/title/output parameters, complete PDF, authorization and cache\n";
}finally{foreach(glob($directory.'/*')as$file)unlink($file);rmdir($directory);}
