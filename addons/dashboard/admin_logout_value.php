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
 require_once $base.'/include/configure.php';require_once $base.'/include/conexao.php';require $guard;
 if(session_status()!==PHP_SESSION_ACTIVE||empty($_SESSION['MKA_Logado'])&&empty($_SESSION['MM_Usuario'])){http_response_code(401);exit('{}');}
 if(isset($_SESSION['MKA_LLogout'])&&is_numeric($_SESSION['MKA_LLogout'])&&time()>(int)$_SESSION['MKA_LLogout']){http_response_code(401);exit('{}');}
 $conn=isset($LOADMYSQL)&&$LOADMYSQL instanceof mysqli?$LOADMYSQL:null;
}
if(!function_exists('permissao')||!permissao('perm_config')){http_response_code(403);exit('{}');}
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
try{
 if(!isset($conn)||!($conn instanceof mysqli))throw new RuntimeException('Native database connection unavailable');
 $query=$conn->prepare("SELECT valor FROM sis_opcao WHERE nome='timelogout' LIMIT 2");
 $query->execute();$rows=$query->get_result()->fetch_all(MYSQLI_ASSOC);
 if(count($rows)!==1||!ctype_digit((string)$rows[0]['valor']))throw new RuntimeException('Unexpected native timeout');
 echo json_encode(array('minutes'=>(int)$rows[0]['valor']));
}catch(Throwable $e){http_response_code(503);echo '{}';}
