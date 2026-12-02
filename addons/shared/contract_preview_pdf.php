<?php
// Export only the already-authorized current preview. No signed-document storage is used.
function mka_contract_export_name($documents) {
    $names=array();
    foreach($documents as $document)$names[]=mka_native_contract_utf8($document['client']['nome']);
    $name=(count($names)===1?'Contrato - ':'Contratos - ').implode(' - ',$names);
    $name=preg_replace('/[\p{C}\\\\\/:*?"<>|]+/u',' ',$name);
    $name=trim(preg_replace('/\s+/u',' ',$name));
    preg_match('/^.{1,140}/us',$name,$short);
    return ($short?$short[0]:'Contrato').'.pdf';
}
function mka_contract_export_html($documents) {
    $title=htmlspecialchars(mka_contract_export_name($documents),ENT_QUOTES,'UTF-8');
    $html='<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><title>'.$title.'</title><style>body{margin:0;font:14px Arial,sans-serif;color:#172b3a;background:#fff}.contract-document{overflow-wrap:anywhere;page-break-after:always}.contract-document:last-child{page-break-after:auto}.contract-document img{max-width:100%;height:auto}.contract-document table{max-width:100%}</style></head><body>';
    foreach($documents as $document){
        if($document['html']===null)throw new RuntimeException('Vincule um modelo de contrato antes de baixar o PDF.');
        $html.='<article class="contract-document">'.$document['html'].'</article>';
    }
    return $html.'</body></html>';
}
function mka_contract_preview_pdf($html) {
    if (!is_executable('/usr/bin/wkhtmltopdf') || !is_executable('/usr/bin/timeout') || !is_callable('exec')) {
        throw new RuntimeException('Exportação de PDF indisponível. Use Imprimir / Salvar PDF.');
    }
    $directory=rtrim(sys_get_temp_dir(),DIRECTORY_SEPARATOR).'/mkauth-contract-preview-'.bin2hex(random_bytes(16));
    if (!mkdir($directory,0700)) throw new RuntimeException('Não foi possível preparar o PDF.');
    $input=$directory.'/preview.html';$output=$directory.'/preview.pdf';
    try {
        if (file_put_contents($input,$html)===false) throw new RuntimeException('Não foi possível preparar o PDF.');
        chmod($input,0600);
        $command='/usr/bin/timeout 45s /usr/bin/wkhtmltopdf --quiet --encoding UTF-8 --disable-javascript --disable-local-file-access --page-size A4 --margin-top 10mm --margin-right 10mm --margin-bottom 10mm --margin-left 10mm '.escapeshellarg($input).' '.escapeshellarg($output).' 2>&1';
        exec($command,$messages,$status);
        if ($status!==0 || !is_file($output) || filesize($output)>20*1024*1024) throw new RuntimeException('Não foi possível gerar o PDF. Use Imprimir / Salvar PDF.');
        $bytes=file_get_contents($output);
        if (substr($bytes,0,5)!=='%PDF-' || strpos(substr($bytes,-1024),'%%EOF')===false) throw new RuntimeException('O gerador não retornou um PDF completo.');
        return $bytes;
    } finally {
        if (is_file($input)) unlink($input);
        if (is_file($output)) unlink($output);
        rmdir($directory);
    }
}
