<?php
ob_start();require __DIR__.'/config.php';ob_end_clean();
require_once __DIR__.'/radius_retention.php';require_once __DIR__.'/../shared/installations.php';
header('Cache-Control: no-store, private');header('Content-Type: text/html; charset=UTF-8');
$operator=(string)($_SESSION['MKA_Usuario']??$_SESSION['MM_Usuario']??'');
if($operator===''||!mka_installation_permission($conn,$operator,'perm_config')){http_response_code(403);exit('Sem permissão.');}
if(empty($_SESSION['radius_retention_csrf']))$_SESSION['radius_retention_csrf']=bin2hex(random_bytes(32));
$message='';$error='';$state=null;
try{
 if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
  if(!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['radius_retention_csrf'],$_POST['csrf']))throw new DomainException('Atualize a página e tente novamente.');
  mka_radius_retention_save($conn,$operator,$_POST['action']??'',$_POST['days']??'',$_POST['revision']??'',$_POST['digest']??'');
  $message=($_POST['action']==='preview')?'Prazo salvo com política desativada. Aguarde até um minuto e atualize para consultar a prévia.':'Configuração salva. A aplicação pelo servidor ocorre em até um minuto.';
 }
 $state=mka_radius_retention_state($conn);
}catch(Throwable $e){$error=$e->getMessage();try{$state=mka_radius_retention_state($conn);}catch(Throwable $ignored){}}
function retention_escape($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Retenção do log RADIUS</title><style>body{font:15px/1.5 Arial;background:#f4f7fb;color:#18324b}main{max-width:960px;margin:24px auto;padding:16px}section{padding:20px;margin:15px 0;background:white;border:1px solid #d6e1ee;border-radius:12px}button,input{padding:10px}button{cursor:pointer}table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:8px;border-bottom:1px solid #ddd}.error{color:#a11}code{overflow-wrap:anywhere}</style></head><body><main><a href="cfg.php">← Configurações</a><h1>Retenção do log RADIUS</h1>
<p>Rotação do <code>/var/log/freeradius/radius.log</code>, compressão e retenção dos arquivos criados por esta política. O histórico de conexão dos clientes no banco é preservado.</p>
<?php if($message){?><p role="status"><?=retention_escape($message)?></p><?php }if($error){?><p class="error" role="alert"><?=retention_escape($error)?></p><?php }if($state){$report=$state['report']; ?>
<section><h2>Política <?=$state['enabled']?'ativada':'desativada'?></h2><p>Somente arquivos com o prefixo <code>radius.log.suite-</code> entram na exclusão. Logs antigos da política nativa são preservados. O leitor operacional mantém os registros recentes; a tela de conexões consulta o banco.</p>
<form method="post"><input type="hidden" name="csrf" value="<?=retention_escape($_SESSION['radius_retention_csrf'])?>"><input type="hidden" name="revision" value="<?=$state['revision']?>"><label>Retenção em dias: <input type="number" min="1" max="3650" name="days" value="<?=$state['days']?>" required></label>
<?php if(!$state['enabled']){?><button name="action" value="preview">Salvar prazo e gerar prévia</button><?php }else{?><button name="action" value="disable">Desativar e restaurar política anterior</button><?php }?></form></section>
<?php if(is_array($report)&&($report['revision']??0)===$state['revision']){?><section><h2>Prévia dos arquivos elegíveis</h2><p>Gerada em <?=retention_escape(date('d/m/Y H:i:s',(int)$report['generated_at']))?>. Espaço livre: <?=number_format($report['free_bytes']/1073741824,2,',','.')?> GB.</p>
<?php if(isset($report['error'])){?><p class="error"><?=retention_escape($report['error'])?></p><?php }?>
<div style="overflow:auto"><table><thead><tr><th>Arquivo</th><th>Tamanho</th></tr></thead><tbody><?php foreach($report['files']??[] as $file){?><tr><td><code><?=retention_escape($file['name'])?></code></td><td><?=number_format($file['bytes']/1048576,2,',','.')?> MB</td></tr><?php }?></tbody></table></div>
<?php if(empty($report['files'])){?><p>Nenhum arquivo elegível para exclusão neste momento.</p><?php }if(!$state['enabled']&&!isset($report['error'])&&time()-(int)$report['generated_at']<=180){?>
<form method="post"><input type="hidden" name="csrf" value="<?=retention_escape($_SESSION['radius_retention_csrf'])?>"><input type="hidden" name="revision" value="<?=$state['revision']?>"><input type="hidden" name="days" value="<?=$state['days']?>"><input type="hidden" name="digest" value="<?=retention_escape($state['report_digest'])?>"><button name="action" value="enable">Ativar rotação e exclusão após <?=$state['days']?> dias</button></form><?php }?></section><?php }else{?><p>A prévia ainda não está pronta. Aguarde um minuto e atualize esta página.</p><?php }}?></main></body></html>
