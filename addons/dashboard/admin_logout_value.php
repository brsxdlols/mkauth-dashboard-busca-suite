<?php
header('Cache-Control: no-store, private');header('Content-Type: application/json; charset=utf-8');
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){http_response_code(405);header('Allow: GET');exit('{}');}
$bootstrap=__DIR__.'/../shared/notification_bootstrap.php';
if(is_file($bootstrap))require $bootstrap;
else{
 // Standalone patch: use the original native guard, never an alternate login.
 $admin=dirname(__DIR__,2);$base=dirname($admin);chdir($admin);
 $guard=is_file($admin.'/sessao_admin.hhvm')?$admin.'/sessao_admin.hhvm':$admin.'/sessao_admin.php';
 if(!is_file($guard)||!is_file($base.'/include/configure.php')||!is_file($base.'/include/conexao.php')){http_response_code(503);exit('{}');}
 ob_start();require_once $base.'/include/configure.php';require_once $base.'/include/conexao.php';require $guard;ob_end_clean();
 if(session_status()!==PHP_SESSION_ACTIVE||empty($_SESSION['MKA_Logado'])&&empty($_SESSION['MM_Usuario'])){http_response_code(401);exit('{}');}
 if(isset($_SESSION['MKA_LLogout'])&&is_numeric($_SESSION['MKA_LLogout'])&&time()>(int)$_SESSION['MKA_LLogout']){http_response_code(401);exit('{}');}
 $conn=isset($LOADMYSQL)&&$LOADMYSQL instanceof mysqli?$LOADMYSQL:null;
}
$allowed=false;
if(function_exists('permissao'))$allowed=(bool)permissao('perm_config');
elseif(isset($conn)&&$conn instanceof mysqli){
 // Some native installations do not define the Suite's permissao() wrapper.
 // Read the same exact native configuration permission; never infer a role.
 $actor=(string)($_SESSION['MKA_Usuario']??$_SESSION['MM_Usuario']??'');
 if($actor!=='')try{
  $permission=$conn->prepare("SELECT 1 FROM sis_perm WHERE usuario=? AND nome='perm_config' AND permissao='sim' LIMIT 1");
  $permission->bind_param('s',$actor);$permission->execute();$allowed=(bool)$permission->get_result()->fetch_row();
 }catch(Throwable $e){$allowed=false;}
}
if(!$allowed){http_response_code(403);exit('{"code":"configuration_permission_required"}');}
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
try{
 if(!isset($conn)||!($conn instanceof mysqli))throw new RuntimeException('Native database connection unavailable');
 $query=$conn->prepare("SELECT valor FROM sis_opcao WHERE nome='timelogout' LIMIT 2");
 $query->execute();$rows=$query->get_result()->fetch_all(MYSQLI_ASSOC);
 if(count($rows)!==1||!ctype_digit((string)$rows[0]['valor']))throw new RuntimeException('Unexpected native timeout');
 echo json_encode(array('minutes'=>(int)$rows[0]['valor']));
}catch(Throwable $e){http_response_code(503);echo '{}';}
