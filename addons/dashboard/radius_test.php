<?php
ob_start();
require_once __DIR__ . '/config.php';
ob_end_clean();

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(array('ok' => false, 'message' => 'Método não permitido.'));
    exit;
}

require_once __DIR__ . '/../shared/routeros_mini_api.php';

// Alguns MK-AUTH encerram ou substituem a conexão durante os includes do painel.
// O diagnóstico usa uma conexão própria para funcionar da mesma forma em PHP 7 e PHP 8.
if (!isset($conn) || !($conn instanceof mysqli) || !@mysqli_ping($conn)) {
    $conn = @mysqli_connect('127.0.0.1', 'root', 'vertrigo', 'mkradius');
}

require_once __DIR__.'/../shared/router_monitoring.php';
$monitoringDisabled=$conn?mka_router_monitoring_disabled($conn):array();
$routers = array();
$routersOk = 0;
$routersFail = 0;
$query = $conn ? @mysqli_query($conn, "SELECT * FROM nas WHERE nasname IS NOT NULL AND nasname <> '' ORDER BY nasname") : false;
$queryError = (!$query && $conn) ? trim((string) mysqli_error($conn)) : '';
if ($query) {
    while ($row = mysqli_fetch_assoc($query)) {
        $ip = trim((string) $row['nasname']);
        if(in_array($ip,$monitoringDisabled,true))continue;
        $routerName = '';
        foreach (array('shortname', 'descricao', 'nome') as $nameField) {
            if (isset($row[$nameField]) && trim((string) $row[$nameField]) !== '') {
                $routerName = trim((string) $row[$nameField]);
                break;
            }
        }
        if ($routerName === '') $routerName = $ip;

        $apiUser = 'mkauth';
        foreach (array('userapi', 'usuario', 'user', 'login') as $userField) {
            if (isset($row[$userField]) && trim((string) $row[$userField]) !== '') {
                $apiUser = trim((string) $row[$userField]);
                break;
            }
        }
        $apiPassword = null;
        foreach (array('senha', 'password', 'pass') as $passwordField) {
            if (isset($row[$passwordField]) && trim((string) $row[$passwordField]) !== '') {
                $apiPassword = (string) $row[$passwordField];
                break;
            }
        }
        $port = 8728;
        foreach (array('portaapi','api_port','portapi') as $portField) {
            if (isset($row[$portField]) && ctype_digit((string)$row[$portField]) && (int)$row[$portField]>0 && (int)$row[$portField]<=65535) { $port=(int)$row[$portField]; break; }
        }
        $sourceIp = null;
        if (filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4)) {
            $routeSocket=@stream_socket_client('udp://'.$ip.':'.$port,$routeErrno,$routeError,1);
            if ($routeSocket) { $local=stream_socket_get_name($routeSocket,false); fclose($routeSocket); $candidate=strstr((string)$local,':',true); if(filter_var($candidate,FILTER_VALIDATE_IP))$sourceIp=$candidate; }
        }
        $api = new MkaRouterosMiniApi(3);
        $connected = $apiPassword !== null && @$api->connect($ip, $apiUser, $apiPassword, $port);
        $category = $connected ? 'ok' : ($apiPassword === null ? 'credentials_missing' : $api->failureCategory());
        if ($connected) {
            $api->disconnect();
            $routersOk++;
            $reason = 'Conexão com a API realizada com sucesso';
        } else {
            $routersFail++;
            if ($category === 'credentials_missing') $reason = 'Senha da API não cadastrada no ramal.';
            elseif ($category === 'tcp_unavailable') $reason = 'API TCP na porta '.$port.' indisponível. Confira rota, serviço e filtros de origem; este teste não usa SSH.';
            elseif ($category === 'access_rejected') $reason = 'A API recusou o acesso. Confira usuário, senha e Allowed Address do usuário; a recusa não identifica sozinha qual deles falhou.';
            else $reason = 'A API não concluiu a autenticação. Confira Available From do serviço API, filtros de origem e protocolo/porta; este teste não usa SSH.';
            if ($sourceIp !== null) $reason .= ' IP de origem do MK-AUTH: '.$sourceIp.'.';
        }
        $routers[] = array('router' => $ip, 'name' => $routerName, 'ok' => $connected, 'reason' => $reason, 'category' => $category, 'api_port' => $port, 'source_ip' => $sourceIp);
    }
}

$queryOk = $query !== false;
$generatedAt = date('Y-m-d H:i:s');
$failedRouters = array();
foreach ($routers as $routerResult) {
    if (empty($routerResult['ok'])) {
        $failedRouters[] = $routerResult;
    }
}

// O teste manual precisa substituir o diagnóstico exibido pela dashboard.
// O status principal é gravado pelo reconciliador como root; por isso o
// resultado web mais recente fica em um arquivo temporário próprio.
$manualStateFile = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'mkauth_dashboard_radius_test_status.json';
$manualState = array(
    'generated_at' => $generatedAt,
    'source' => 'manual',
    'stats' => array('routers_ok' => $routersOk, 'routers_fail' => $routersFail),
    'failed_routers' => $failedRouters
);
@file_put_contents(
    $manualStateFile,
    json_encode($manualState, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
    LOCK_EX
);

echo json_encode(array(
    'ok' => $queryOk && $routersFail === 0,
    'executed' => $queryOk,
    'message' => !$queryOk
        ? 'Não foi possível consultar os ramais cadastrados.' . ($queryError !== '' ? ' Detalhe: ' . $queryError : ' Verifique a conexão com o banco mkradius.')
        : ($routersFail === 0 ? 'Acesso à API dos ramais monitorados validado.' : $routersFail . ' ramal(is) precisam de atenção na sincronização.'),
    'generated_at' => $generatedAt,
    'stats' => array('routers_ok' => $routersOk, 'routers_fail' => $routersFail),
    'routers' => $routers
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);


