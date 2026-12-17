<?php
require __DIR__.'/../addons/shared/contract_helper.php';
function assertContractLink($ok,$label){if(!$ok)throw new RuntimeException($label);}
$uuid='fixture-installation-4';
assertContractLink(mka_contract_control_url($uuid)==='/admin/addons/contratos/index.php?client='.$uuid,'Focused canonical controller');
assertContractLink(mka_contract_control_url($uuid,true)==='/admin/addons/contratos/anexar_contrato.php?uuid='.$uuid,'Canonical manual attachment');
assertContractLink(mka_contract_control_url('../foreign')==='/admin/addons/contratos/index.php','Unsafe identifier rejected');
$status=mka_contract_build_status(array('start_date'=>'2026-01-01','end_date'=>'2030-01-01','duration_months'=>48));
$badge=mka_contract_render_inline($status,$uuid);
assertContractLink(strpos($badge,'href="/admin/addons/contratos/index.php?client='.$uuid.'"')!==false,'Active badge opens selected installation');
$documentStatus=mka_contract_build_status(array('start_date'=>'2026-01-01','end_date'=>'2030-01-01','duration_months'=>48,'pdf_url'=>'/admin/arquivos/fixture-installation-4/contrato.pdf','native_signed'=>true));
$preview=mka_contract_render_inline($documentStatus,$uuid);
assertContractLink(strpos($preview,'data-contract-preview')!==false&&strpos($preview,'visualizar.php?uuid='.$uuid)!==false,'Existing document opens protected modal viewer');
assertContractLink(strpos($preview,'contract_document_modal.js')!==false,'Preview assets included');
$again=mka_contract_render_inline($documentStatus,$uuid);
assertContractLink(strpos($again,'contract_document_modal.js')===false,'Preview assets included once');
$manual=mka_contract_from_catalog_item(array('caminho_arquivo'=>'/fixture/manual.png','anexado'=>true,'data_criacao_formatada'=>'01/02/2020','data_expiracao_formatada'=>'--'));
assertContractLink($manual['manual_attachment']&&$manual['start_date']==='2020-02-01'&&$manual['end_date']==='','Canonical manual dates unchanged');
assertContractLink(mka_contract_build_status(array('read_unavailable'=>true))['status']==='unknown','Catalogue failure must not claim contract absent');
foreach(array('dashboard','dashboard-legado','busca_inteligente','busca_inteligente-legado')as$folder){
 $source=file_get_contents(__DIR__.'/../addons/'.$folder.'/relcontratos.php');
 assertContractLink(strpos($source,'mka_contract_control_url')!==false,'Legacy canonical redirect');
 assertContractLink(strpos($source,'SELECT')===false,'Legacy full table loading removed');
 assertContractLink(strpos($source,"require_once __DIR__.'/config.php'")<strpos($source,"header('Location:"),'Authenticated redirect');
}
echo "PASS canonical contract navigation, selected-client badge, manual attachment and authenticated legacy routes\n";
