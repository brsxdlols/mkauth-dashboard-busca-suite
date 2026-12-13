<?php
// Normal navigation uses the native login flow; this download never changes a session.
if(!defined('MKA_ADMIN_JSON_REQUEST'))define('MKA_ADMIN_JSON_REQUEST',false);
require_once __DIR__.'/../shared/notification_bootstrap.php';
require_once __DIR__.'/../shared/installations.php';
require_once __DIR__.'/../shared/support_attendance.php';
require_once __DIR__.'/movement_export.php';
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){header('Allow: GET');http_response_code(405);exit('Somente consulta.');}
$operator=(string)($_SESSION['MKA_Usuario']??$_SESSION['MM_Usuario']??'');
if(!mka_installation_permission($conn,$operator,'perm_relFat')){http_response_code(403);exit('Sem permissão para consultar relatórios de clientes.');}
$scope=mka_attendance_scope($conn,$operator);
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
$period=rc_period($_GET);
$search=isset($_GET['busca'])&&is_string($_GET['busca'])?substr(trim($_GET['busca']),0,160):'';
$dimensions=array('cidade'=>'Cidade','bairro'=>'Bairro','estado'=>'Estado','plano'=>'Plano','vendedor'=>'Vendedor','tecnico'=>'Técnico');
$dimension=isset($_GET['filtro'])&&is_string($_GET['filtro'])&&isset($dimensions[$_GET['filtro']])?$_GET['filtro']:'cidade';
$value=isset($_GET['valor'])&&is_string($_GET['valor'])?trim($_GET['valor']):'';
$kind=rc_export_kind($_GET['tipo']??'todos');
try{
 $conn->set_charset('utf8mb4');
 $rows=rc_export_rows($conn,$scope,$period,$search,$dimension,$value,$kind);
 $providers=rc_query($conn,'SELECT nome,razao,cnpj FROM sis_provedor ORDER BY id LIMIT 1');
 $html=rc_export_html($rows,$providers?$providers[0]:array('nome'=>'Provedor','razao'=>''),$period,$kind,$search,$value!==''?$dimensions[$dimension].': '.$value:'');
}catch(Throwable $e){error_log('Relatorio PDF: falha na consulta');http_response_code(500);exit('Não foi possível consultar as movimentações.');}
if(!is_executable('/usr/bin/wkhtmltopdf')||!is_callable('exec')){http_response_code(503);exit('Gerador de PDF indisponível. Execute a atualização da suíte para instalar o wkhtmltopdf.');}
// Private temporary directory, outside the web root. No external URLs or local assets.
$dir=sys_get_temp_dir().'/mka-art-'.bin2hex(random_bytes(12));
if(!mkdir($dir,0700)){http_response_code(500);exit('Não foi possível preparar o PDF.');}
$input=$dir.'/report.html';$output=$dir.'/report.pdf';
register_shutdown_function(function()use($dir,$input,$output){@unlink($input);@unlink($output);@rmdir($dir);});
if(file_put_contents($input,$html)===false){http_response_code(500);exit('Não foi possível preparar o PDF.');}
$timeout=is_executable('/usr/bin/timeout')?'/usr/bin/timeout 60s ':'';
$command=$timeout.'/usr/bin/wkhtmltopdf --quiet --encoding UTF-8 --disable-javascript --disable-local-file-access --page-size A4 --orientation Landscape --margin-top 10mm --margin-right 8mm --margin-bottom 10mm --margin-left 8mm '.escapeshellarg($input).' '.escapeshellarg($output).' 2>&1';
exec($command,$messages,$code);
if($code!==0||!is_file($output)||filesize($output)<500||file_get_contents($output,false,null,0,5)!=='%PDF-'){error_log('Relatorio PDF: conversão indisponível');http_response_code(500);exit('Não foi possível gerar o PDF. Tente novamente.');}
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="relatorio_'. $kind .'_'.$period['year'].'_'.$period['month'].'.pdf"');
header('Content-Length: '.filesize($output));
readfile($output);
exit;
