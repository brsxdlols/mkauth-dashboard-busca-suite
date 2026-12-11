<?php

// Native headers on newer MK-AUTH releases require the native configuration.
if (!defined('VERSAO2UPDATE') && is_file('/opt/mk-auth/include/configure.php')) {
	require_once '/opt/mk-auth/include/configure.php';
}
require_once __DIR__ . '/../shared/contract_helper.php';
// INCLUE FUNCOES DE ADDONS -----------------------------------------------------------------------
require_once __DIR__.'/../shared/admin_session.php';
mka_admin_session_preflight();
mka_admin_session_begin_native();
require_once __DIR__.'/addons.class.php';
mka_admin_session_end_native();

$now = date('Y-m-d');

$ext_mk=is_file(__DIR__.'/../../login.hhvm')?'.hhvm':'.php';
if (!mka_admin_session_start() || (empty($_SESSION['MKA_Logado']) && empty($_SESSION['mka_logado']) && empty($_SESSION['MM_Usuario']))) {
    mka_admin_session_failure('native_auth_missing');
}

// debug($_SESSION);

?>
<?php

//Conexão com o Banco de Dados
$conn = mysqli_connect("127.0.0.1", "root", "vertrigo", "mkradius");

if (!$conn) {
	echo "Error: Falha ao conectar-se com o banco de dados MySQL." . PHP_EOL;
	echo "Debugging error: " . mysqli_connect_error() . PHP_EOL;
	exit;
}

require_once __DIR__ . '/../shared/layout_mode.php';
mka_suite_ensure_layout_column($conn);

// Fix MK-AUTH versoes antigas
if (isset($_SESSION['MM_Usuario'])) {
	echo '<script src="scripts/vue.js"></script>';
}



function permissao($permissao)
{
	$link2 = mysqli_connect("127.0.0.1", "root", "vertrigo", "mkradius");

	$usuario_logado = $_SESSION['MKA_Usuario'] == '' ? $_SESSION['MM_Usuario'] : $_SESSION['MKA_Usuario'];

	$query_permissao = mysqli_query($link2, "SELECT usuario FROM sis_perm WHERE nome LIKE '$permissao' AND usuario LIKE '$usuario_logado' AND permissao LIKE 'sim'");

	if ($query_permissao) {

		$liberar_permissao = mysqli_num_rows($query_permissao);
		if ($liberar_permissao >= 1) {
			$ok = true;
		} else {
			$ok = false;
		}
	}
	return $ok;
}


function debug($pre)
{
	echo "<pre>";
	print_r($pre);
	echo "</pre>";
}

function startsWith($string, $startString)
{
	$len = strlen($startString);
	return (strtolower(substr($string, 0, $len)) === $startString);
}

$data_abreviada = date('Y-m-d');
$data_atual = date('Y-m-d H:i:s');

$nova_data_1 = date('Y-m-d H:i:s', strtotime('+1 days', strtotime($data_atual)));
$nova_data_5 = date('Y-m-d H:i:s', strtotime('+5 days', strtotime($data_atual)));

$usuario_logado = $_SESSION['MKA_Usuario'] == '' ? $_SESSION['MM_Usuario'] : $_SESSION['MKA_Usuario'];

$query_ler_usuarios = mysqli_query($conn, "SELECT idacesso, login FROM sis_acesso");
while ($user = mysqli_fetch_array($query_ler_usuarios)) {
	$usuario[$user['login']] = $user['idacesso'];
	$usuario_id[$user['idacesso']] = $user['login'];
}

//debug($usuario);
if (!$query_ler_usuarios) {
	echo mysqli_error($conn);
}


require __DIR__.'/preview_apply.php';
?>
