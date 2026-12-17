<?php
require_once __DIR__ . '/contract_attachment.php';
require_once __DIR__ . '/contract_navigation.php';

function mka_contract_has_document($db, $uuid) {
    if(is_file(dirname(__DIR__).'/contratos/functions/contract_catalog.php'))return mka_contract_get_latest($db,$uuid,'')!==null;
    return mka_attachment_latest($db, $uuid) !== null || mka_contract_get_native_signed($uuid) !== null;
}

function mka_contract_from_catalog_item($item) {
    if(empty($item['caminho_arquivo']))return null;
    $date=function($value){if(!$value||$value==='--')return ''; $parsed=DateTime::createFromFormat('!d/m/Y',$value);return $parsed?$parsed->format('Y-m-d'):'';};
    return array('start_date'=>$date($item['data_criacao_formatada']??''),'end_date'=>$date($item['data_expiracao_formatada']??''),'duration_months'=>0,'native_signed'=>1,'manual_attachment'=>!empty($item['anexado']),'pdf_url'=>$item['caminho_arquivo']);
}

if (!function_exists('mka_contract_escape')) {
    function mka_contract_escape($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('mka_contract_ensure_schema')) {
    function mka_contract_ensure_schema($db)
    {
        static $schema_ready = false;
        if ($schema_ready || !$db) {
            return;
        }

        mysqli_query($db, "
            CREATE TABLE IF NOT EXISTS sis_contrato_historico (
                id INT NOT NULL AUTO_INCREMENT,
                uuid_cliente VARCHAR(64) NOT NULL,
                login VARCHAR(120) NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'active',
                duration_months INT NOT NULL DEFAULT 12,
                start_date DATE NOT NULL,
                end_date DATE NOT NULL,
                activated_at DATETIME NOT NULL,
                activated_by VARCHAR(120) NOT NULL DEFAULT '',
                notes TEXT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_uuid_cliente (uuid_cliente),
                KEY idx_login (login),
                KEY idx_end_date (end_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $schema_ready = true;
    }
}

if (!function_exists('mka_contract_allowed_durations')) {
    function mka_contract_allowed_durations()
    {
        return array(1, 6, 12, 24, 36, 48);
    }
}

if (!function_exists('mka_contract_get_latest')) {
    function mka_contract_get_latest($db, $uuid_cliente, $login_cliente)
    {
        $canonical=dirname(__DIR__).'/contratos/functions/contract_catalog.php';
        if(is_file($canonical)){
            static $catalogues=array();$key=spl_object_hash($db);
            try{
                require_once $canonical;
                $storageConfig=dirname(__DIR__).'/contratos/config.php';if(is_file($storageConfig))require_once $storageConfig;
                $storage=defined('CONTRATOS_DIR')?CONTRATOS_DIR:'/opt/mk-auth/admin/arquivos';
                if(!isset($catalogues[$key])){
                    $catalogues[$key]=array();
                    foreach(contratos_catalog_load($db,$storage,null)as$item)$catalogues[$key][$item['uuid_cliente']]=$item;
                }
                return isset($catalogues[$key][$uuid_cliente])?mka_contract_from_catalog_item($catalogues[$key][$uuid_cliente]):null;
            }catch(Throwable $error){unset($catalogues[$key]);error_log('[suite] contract catalogue unavailable: '.get_class($error));return array('read_unavailable'=>true);}
        }
        mka_contract_ensure_schema($db);

        $uuid = mysqli_real_escape_string($db, (string) $uuid_cliente);
        $login = mysqli_real_escape_string($db, (string) $login_cliente);
        $where = array();

        if ($uuid !== '') {
            $where[] = "uuid_cliente = '{$uuid}'";
        }
        if ($uuid === '' && $login !== '') {
            $where[] = "login = '{$login}'";
        }
        if (empty($where)) {
            return null;
        }

        $sql = "
            SELECT *
            FROM sis_contrato_historico
            WHERE " . implode(' OR ', $where) . "
            ORDER BY end_date DESC, id DESC
            LIMIT 1
        ";

        $query = mysqli_query($db, $sql);
        if (!$query) {
            return null;
        }

        $row = mysqli_fetch_assoc($query);
        $attachment = mka_attachment_latest($db, (string) $uuid_cliente);
        if ($attachment) {
            if (!$row || strcmp($attachment['activated_at'], $row['activated_at']) >= 0) return $attachment;
            $row['pdf_url'] = $attachment['pdf_url'];
            $row['manual_attachment'] = 1;
        }
        return $row ?: null;
    }
}

if (!function_exists('mka_contract_get_native_signed')) {
    function mka_contract_get_native_signed($uuid_cliente, $contract_name = '', $base_dir = '/opt/mk-auth/admin/arquivos')
    {
        static $signed_files_by_base = array();

        $uuid = trim((string) $uuid_cliente);
        if ($uuid === '' || strpos($uuid, '..') !== false || preg_match('/[\\\\\/]/', $uuid)) {
            return null;
        }

        $normalized_base = rtrim($base_dir, '/\\\\');
        $archive = isset($GLOBALS['link']) ? mka_contract_archive_map($GLOBALS['link']) : array();
        if (!isset($signed_files_by_base[$normalized_base])) {
            $signed_files_by_base[$normalized_base] = array();
            $all_files = glob($normalized_base . DIRECTORY_SEPARATOR . '*' . DIRECTORY_SEPARATOR . 'contrato_*.pdf');
            if (is_array($all_files)) {
                foreach ($all_files as $candidate) {
                    $candidate_uuid = basename(dirname($candidate));
                    if (!is_file($candidate) || is_link($candidate) || is_link(dirname($candidate))) continue;
                    if (isset($archive[$candidate_uuid][mka_contract_native_key($candidate)])) continue;
                    $candidate_time = (int) @filemtime($candidate);
                    if ($candidate_time <= 0) {
                        continue;
                    }
                    if (!isset($signed_files_by_base[$normalized_base][$candidate_uuid])
                        || $candidate_time > $signed_files_by_base[$normalized_base][$candidate_uuid]['timestamp']) {
                        $signed_files_by_base[$normalized_base][$candidate_uuid] = array(
                            'file' => $candidate,
                            'timestamp' => $candidate_time,
                        );
                    }
                }
            }
        }

        if (!isset($signed_files_by_base[$normalized_base][$uuid])) {
            return null;
        }

        $file = $signed_files_by_base[$normalized_base][$uuid]['file'];
        $timestamp = $signed_files_by_base[$normalized_base][$uuid]['timestamp'];

        $start_date = date('Y-m-d', $timestamp);
        $has_fidelity = stripos((string) $contract_name, 'fidelidade') !== false;

        return array(
            'status' => 'active',
            'duration_months' => $has_fidelity ? 12 : 0,
            'start_date' => $start_date,
            'end_date' => $has_fidelity ? date('Y-m-d', strtotime('+12 months', $timestamp)) : '',
            'activated_at' => date('Y-m-d H:i:s', $timestamp),
            'activated_by' => 'assinatura digital',
            'notes' => 'Contrato reconhecido pelo PDF assinado existente.',
            'native_signed' => 1,
            'pdf_path' => $file,
            'pdf_url' => '/admin/arquivos/' . rawurlencode($uuid) . '/' . rawurlencode(basename($file)),
        );
    }
}

if (!function_exists('mka_contract_build_status')) {
    function mka_contract_build_status($contract_row, $today = null)
    {
        $today = $today ?: date('Y-m-d');
        if(!empty($contract_row['read_unavailable']))return array('status'=>'unknown','label'=>'Consulta do contrato indisponível','days'=>null,'class'=>'contract-missing','icon'=>'fa-solid fa-circle-info');

        if ($contract_row && (!empty($contract_row['native_signed']) || !empty($contract_row['manual_attachment'])) && empty($contract_row['end_date'])) {
            return array(
                'status' => 'active',
                'label' => !empty($contract_row['manual_attachment']) ? 'Contrato anexado' : 'Contrato assinado',
                'days' => null,
                'class' => 'contract-active',
                'icon' => 'fa-solid fa-file-shield',
                'start_date' => isset($contract_row['start_date']) ? $contract_row['start_date'] : '',
                'end_date' => '',
                'duration_months' => 0,
                'pdf_url' => isset($contract_row['pdf_url']) ? $contract_row['pdf_url'] : '',
                'source' => !empty($contract_row['manual_attachment']) ? 'attachment' : 'native',
            );
        }

        if (!$contract_row || empty($contract_row['end_date'])) {
            return array(
                'status' => 'missing',
                'label' => 'Sem contrato',
                'days' => null,
                'class' => 'contract-missing',
                'icon' => 'fa-regular fa-file-circle-xmark',
                'start_date' => '',
                'end_date' => '',
                'duration_months' => 0,
            );
        }

        $end_date = $contract_row['end_date'];
        $days = 0;
        try {
            $d1 = new DateTime($today);
            $d2 = new DateTime($end_date);
            $days = ($d1 < $d2) ? $d1->diff($d2)->days : ($d1->diff($d2)->days * -1);
        } catch (Exception $e) {
            $days = 0;
        }

        $status = 'active';
        $label = 'Contrato ativo';
        $class = 'contract-active';
        $icon = 'fa-solid fa-file-shield';

        if ($days < 0) {
            $status = 'expired';
            $label = 'Contrato vencido';
            $class = 'contract-expired';
            $icon = 'fa-solid fa-file-circle-xmark';
        } elseif ($days <= 60) {
            $status = 'warning';
            $label = 'Contrato a vencer';
            $class = 'contract-warning';
            $icon = 'fa-solid fa-file-circle-exclamation';
        }

        return array(
            'status' => $status,
            'label' => $label,
            'days' => $days,
            'class' => $class,
            'icon' => $icon,
            'start_date' => $contract_row['start_date'],
            'end_date' => $contract_row['end_date'],
            'duration_months' => isset($contract_row['duration_months']) ? (int) $contract_row['duration_months'] : 0,
            'pdf_url' => isset($contract_row['pdf_url']) ? $contract_row['pdf_url'] : '',
            'source' => !empty($contract_row['manual_attachment']) ? 'attachment' : (!empty($contract_row['native_signed']) ? 'native' : 'history'),
        );
    }
}

if (!function_exists('mka_contract_render_inline')) {
    function mka_contract_render_inline($status_info, $uuid = '')
    {
        $label = isset($status_info['label']) ? $status_info['label'] : 'Sem contrato';
        $days = isset($status_info['days']) ? $status_info['days'] : null;
        $end_date = !empty($status_info['end_date']) ? date('d/m/Y', strtotime($status_info['end_date'])) : '';

        if ($status_info['status'] === 'expired' && $days !== null) {
            $label .= ' há ' . abs((int) $days) . ' dias';
            if ($end_date !== '') {
                $label .= ' (' . $end_date . ')';
            }
        } elseif ($status_info['status'] === 'warning' && $days !== null) {
            $label .= ' em ' . abs((int) $days) . ' dias';
            if ($end_date !== '') {
                $label .= ' (' . $end_date . ')';
            }
        } elseif ($status_info['status'] === 'active' && $end_date !== '') {
            $label .= ' até ' . $end_date;
        }

        $status_class = isset($status_info['class']) ? $status_info['class'] : 'contract-missing';
        $pdf_url = isset($status_info['pdf_url']) ? trim((string) $status_info['pdf_url']) : '';
        $content = '<i class="fa fa-file-text-o" aria-hidden="true"></i><span>' . mka_contract_escape($label) . '</span>';

        if ($uuid !== '' && $pdf_url !== '' && preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $uuid)) {
            static $viewerAssets = false;
            $assets = '';
            if (!$viewerAssets) {
                $viewerAssets = true;
                $assets = '<link rel="stylesheet" href="/admin/addons/shared/contract_document_modal.css?v=20261217-1"><script src="/admin/addons/shared/contract_document_modal.js?v=20261217-1" defer></script>';
            }
            return $assets . '<a class="contract-inline-badge ' . mka_contract_escape($status_class) . '" href="/admin/addons/contratos/visualizar.php?uuid=' . rawurlencode($uuid) . '" data-contract-preview title="Visualizar contrato cadastrado">' . $content . '</a>';
        }

        if ($uuid !== '') {
            return '<a class="contract-inline-badge ' . mka_contract_escape($status_class) . '" href="' . mka_contract_escape(mka_contract_control_url($uuid)) . '" title="Abrir controle do contrato desta instalação">' . $content . '</a>';
        }

        if ($pdf_url !== '') {
            return '<a class="contract-inline-badge ' . mka_contract_escape($status_class)
                . '" href="' . mka_contract_escape($pdf_url)
                . '" target="_blank" rel="noopener" title="Abrir contrato">'
                . $content . '<i class="fa fa-external-link" aria-hidden="true"></i></a>';
        }

        return '<span class="contract-inline-badge ' . mka_contract_escape($status_class) . '">' . $content . '</span>';
    }
}

if (!function_exists('mka_contract_upsert')) {
    function mka_contract_upsert($db, $uuid_cliente, $login_cliente, $duration_months, $activated_by, $start_date = null, $notes = '', $explicit_end_date = null)
    {
        mka_contract_ensure_schema($db);

        $start_date = $start_date ?: date('Y-m-d');
        $duration = (int) $duration_months;
        $end_date = '';

        if ($explicit_end_date !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $explicit_end_date)) {
            $end_date = (string) $explicit_end_date;
            $duration = 0;
        } else {
            if (!in_array($duration, mka_contract_allowed_durations(), true)) {
                $duration = 12;
            }
            $end_date = date('Y-m-d', strtotime("+{$duration} month", strtotime($start_date)));
        }

        $uuid = mysqli_real_escape_string($db, (string) $uuid_cliente);
        $login = mysqli_real_escape_string($db, (string) $login_cliente);
        $activated_by = mysqli_real_escape_string($db, (string) $activated_by);
        $notes = mysqli_real_escape_string($db, (string) $notes);
        $start = mysqli_real_escape_string($db, (string) $start_date);
        $end = mysqli_real_escape_string($db, (string) $end_date);

        mysqli_query($db, "
            INSERT INTO sis_contrato_historico
                (uuid_cliente, login, status, duration_months, start_date, end_date, activated_at, activated_by, notes)
            VALUES
                ('{$uuid}', '{$login}', 'active', {$duration}, '{$start}', '{$end}', NOW(), '{$activated_by}', '{$notes}')
        ");

        return mysqli_insert_id($db);
    }
}
