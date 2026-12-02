<?php
// Read-only preview of the assigned model. Never consult or replace signed files.
ob_start();
require __DIR__ . '/config.php';
ob_end_clean();
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, private');
$previewNonce=base64_encode(random_bytes(24));
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data: https:; script-src 'nonce-".$previewNonce."'; base-uri 'none'; form-action 'none'; frame-ancestors 'self'");
require_once __DIR__ . '/../shared/client_action_access.php';
require_once __DIR__ . '/../shared/native_contract_renderer.php';
require_once __DIR__ . '/../shared/contract_preview_pdf.php';
$uuids = isset($_GET['uuid']) ? $_GET['uuid'] : array();
if (!is_array($uuids)) $uuids = array($uuids);
if (!$uuids || count($uuids) > 100) { http_response_code(422); exit('Selecione entre 1 e 100 clientes.'); }
$documents = array();
try {
    foreach (array_unique($uuids, SORT_REGULAR) as $uuid) {
        if (!is_string($uuid)) { http_response_code(422); exit('Cliente inválido.'); }
        $client = mka_action_client($link, $uuid, !empty($acesso_permitido));
        $models = mka_native_contract_rows($link, 'SELECT c.texto,c.nome FROM sis_cliente a JOIN sis_contrato c ON c.codigo=a.contrato WHERE a.login=? LIMIT 1', $client['login']);
        $model = $models ? $models[0] : null;
        $documents[] = array('client'=>$client, 'model'=>$model, 'html'=>$model && trim($model['texto']) !== '' ? mka_native_contract_render($link, $client['login'], $model['texto']) : null);
    }
} catch (Throwable $error) {
    http_response_code(422);
    exit('<p>'.mka_native_contract_escape('Não foi possível preparar a prévia. '.$error->getMessage()).'</p>');
}

$previewModelNames = array();
foreach ($documents as $document) {
    $name = $document['model'] ? mka_native_contract_utf8($document['model']['nome']) : 'Sem modelo vinculado';
    if (!in_array($name, $previewModelNames, true)) $previewModelNames[] = $name;
}
$previewTitle = (count($documents) === 1 ? 'Prévia do contrato' : 'Prévia dos contratos').' — '.implode(' / ', array_slice($previewModelNames, 0, 3));
if (count($previewModelNames) > 3) $previewTitle .= ' (+'.(count($previewModelNames)-3).' modelos)';
$previewDownloadUrl='contract_preview.php?'.http_build_query(array('uuid'=>$uuids,'download'=>'1'));
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
ob_start();
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= mka_native_contract_escape(mka_contract_export_name($documents)); ?></title>
<style>body{margin:0;padding:20px;font:14px Arial,sans-serif;color:#172b3a;background:#fff}.preview-info{padding:12px 0 16px;margin-bottom:20px;border-bottom:1px solid #dbe2eb;color:#43566b}.preview-info h1{font-size:18px;margin:0 0 8px}.preview-info p{margin:5px 0}.preview-document{margin-bottom:32px;overflow-wrap:anywhere}.preview-document img{max-width:100%;height:auto}.preview-document table{max-width:100%}.preview-actions{display:flex;gap:10px;position:sticky;top:0;background:#fff;padding:0 0 14px;z-index:1}.preview-actions a,.preview-actions button{display:inline-block;border:1px solid #b5c9e8;border-radius:7px;background:#f5f8ff;color:#1254ad;padding:10px 14px;font:14px Arial;text-decoration:none;cursor:pointer}.preview-disclaimer{font-size:11px;color:#526276}@media print{.preview-info,.preview-actions,.preview-disclaimer{display:none!important}.preview-document{break-after:page}.preview-document:last-child{break-after:auto}}</style></head><body>
<nav class="preview-actions" aria-label="Exportar prévia"><a href="<?= mka_native_contract_escape($previewDownloadUrl); ?>" download>Baixar PDF</a><button type="button" id="preview-print">Imprimir / Salvar PDF</button></nav>
<?php foreach ($documents as $document) { ?>
<article class="preview-document"><p class="preview-disclaimer">PRÉVIA DO CONTRATO — modelo e dados atuais; documento não assinado.</p><header class="preview-info"><h1>Prévia do contrato<?= $document['model'] ? ' — '.mka_native_contract_escape($document['model']['nome']) : ''; ?></h1><p><?= mka_native_contract_escape($document['client']['nome']); ?> — <?= mka_native_contract_escape($document['client']['login']); ?></p><p><?= $document['model'] ? mka_native_contract_escape($document['model']['nome']) : 'Nenhum modelo de contrato vinculado ao cadastro.'; ?></p><p>Modelo e dados atuais do cadastro. Esta prévia não é um documento assinado.</p></header>
<?= $document['html'] !== null ? $document['html'] : '<p>Vincule um modelo de contrato ao cadastro do cliente para visualizar a prévia.</p>'; ?>
</article>
<?php } ?><script nonce="<?= mka_native_contract_escape($previewNonce); ?>">document.getElementById('preview-print').addEventListener('click',function(){window.print();});</script></body></html>
<?php
$previewHtml=ob_get_clean();
if(($_GET['download']??'')==='1'){
    try{
        require_once __DIR__.'/../shared/contract_preview_pdf.php';
        $pdf=mka_contract_preview_pdf(mka_contract_export_html($documents));
        header('Content-Type: application/pdf');
        $downloadName=mka_contract_export_name($documents);
        $asciiName=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$downloadName);
        $asciiName=preg_replace('/[^A-Za-z0-9 ._-]/','_', $asciiName?:'Contrato.pdf');
        header('Content-Disposition: attachment; filename="'.$asciiName.'"; filename*=UTF-8\'\''.rawurlencode($downloadName));
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: '.strlen($pdf));
        echo $pdf;
    }catch(Throwable $error){http_response_code(503);echo '<p>'.mka_native_contract_escape($error->getMessage()).'</p>';}
    exit;
}
echo $previewHtml;

