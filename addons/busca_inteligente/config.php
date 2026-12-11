<?php

if (!defined('VERSAO2UPDATE') && is_file('/opt/mk-auth/include/configure.php')) {
    require_once '/opt/mk-auth/include/configure.php';
}
require_once __DIR__.'/../shared/admin_session.php';
mka_admin_session_preflight();
mka_admin_session_begin_native();
require_once __DIR__.'/addons.class.php';
mka_admin_session_end_native(); ?>
<?php
// Some native addon loaders no longer initialize the addon manifest.
$searchManifestPath = __DIR__ . '/manifest.json';
$searchManifest = is_readable($searchManifestPath) ? json_decode(file_get_contents($searchManifestPath)) : null;
$Manifest = (object) array(
    'name' => is_object($searchManifest) && isset($searchManifest->name) && is_scalar($searchManifest->name) ? (string) $searchManifest->name : 'Inicio',
    'version' => is_object($searchManifest) && isset($searchManifest->version) && is_scalar($searchManifest->version) ? (string) $searchManifest->version : '7.85'
);
?>
<?php require_once __DIR__ . '/../shared/contract_helper.php'; ?>

<?php

$ext_mk=is_file(__DIR__.'/../../login.hhvm')?'.hhvm':'.php';
if (!mka_admin_session_start() || (empty($_SESSION['MKA_Logado']) && empty($_SESSION['mka_logado']) && empty($_SESSION['MM_Usuario']))) {
    mka_admin_session_failure('native_auth_missing');
}

$now = date('Y-m-d');

        $link = mysqli_connect("127.0.0.1", "root", "vertrigo", 'mkradius');

        if (!$link) {
            echo "Error: Falha ao conectar-se com o banco de dados MySQL." . PHP_EOL;
            echo "Debugging error: " . mysqli_connect_error() . PHP_EOL;
            exit;
        }

     

        $usuario_logado = !empty($_SESSION['MKA_Usuario']) ? $_SESSION['MKA_Usuario'] : ($_SESSION['MM_Usuario'] ?? '');

		// Fix MK-AUTH versoes antigas
		if(isset($_SESSION['MM_Usuario'])){
			echo '<script src="../../scripts/vue.js"></script>';
        }

		$permissao = "perm_numClientes";

		$query_permissao = mysqli_query($link, "SELECT usuario FROM sis_perm WHERE nome LIKE '$permissao' AND usuario LIKE '$usuario_logado' AND permissao LIKE 'sim'");	
		
		if ($query_permissao) {
			
			$liberar_permissao = mysqli_num_rows($query_permissao);
            if ($liberar_permissao >= 1)
			{
				//echo "Acesso Liberado!"; - TUDO OK.
				$acesso_permitido = true;
			}
			else {
				//echo "Acesso Negado!";
				$acesso_permitido = false;
				//mysql_close($link);
			}
		}

  
    DEFINE('PORT_API',8728);

    function debug($v){
        echo "<pre>", print_r($v), "</pre>";
    }

        function diffDate2($data_inicio, $data_fim){
            $d1 = new DateTime($data_inicio);
            $d2 = new DateTime($data_fim);
    
            // Resgata diferen a entre as datas
            //$dateInterval = ;

            if($d1 < $d2){
                return $d1->diff($d2)->days;
            }else{
                return ($d1->diff($d2)->days) * (-1);
            }
            //echo "</br>";
        }

        function diffDate($ds, $de)
        {
            $status_info = mka_contract_build_status(array(
                'end_date' => $de,
                'duration_months' => 12,
                'start_date' => $ds,
            ), $ds);

            return mka_contract_render_inline($status_info);
        }
    
        //Funçço parar verificaçço de String iniciada por um termo
        // Case sensitive
        function startsWith($string, $startString)
        {
            $len = strlen($startString);
            return (strtolower(substr($string, 0, $len)) === $startString);
        }
    /*$query_nas = mysql_query("SELECT * FROM nas WHERE nasname LIKE '$router'");
    if(!$query_nas){
        echo mysql_error();
    }
    while($nas = mysql_fetch_array($query_nas)){
        $login_router = $nas['userapi'];
        $pass_router  = $nas['senha'];
    }*/

?>
