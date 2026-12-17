<?php
require_once __DIR__.'/installations.php';
function mka_support_navigation($db,$manifest,$operator,$active) {
    $escape=function($value){return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');};
    $items=array(
        array('home','index.php','bi-house-door-fill','Início'),
        array('offline','clientes_offline.php','bi-plug','Clientes offline'),
        array('attendance','atendimentos.php','bi-chat-left-text','Atendimentos'),
        array('tickets','chamados_abertos.php','bi-headset','Chamados')
    );
    if(mka_installation_permission($db,$operator,'perm_relFat'))array_splice($items,1,0,array(array('activations','/admin/addons/rel_clientes/','bi-arrow-left-right','Ativações')));
    if(mka_installation_permission($db,$operator,'perm_instalacao'))$items[]=array('installations','instalacoes.php','bi-tools','Instalações');
    $items[]=array('score','score.php','bi-bar-chart-fill','Score');
    $items[]=array('contracts','/admin/addons/contratos/index.php','bi-file-earmark-text-fill','Contratos');
    if(mka_installation_permission($db,$operator,'perm_relFat'))$items[]=array('billing','/admin/addons/graf_faturamento/','bi-cash-stack','Faturamento');
    if(mka_installation_permission($db,$operator,'perm_relFat')&&mka_installation_permission($db,$operator,'perm_clifin'))$items[]=array('client-bills','/admin/addons/graf_faturamento/clientes.php','bi-receipt','Boletos de Clientes');
    if(mka_installation_permission($db,$operator,'perm_relFat'))$items[]=array('cash','/admin/addons/rel_caixa/','bi-cash','Caixa');
    if($active==='home'){
        if(mka_installation_permission($db,$operator,'perm_relFat'))$items[]=array('disabled-report','/admin/addons/rel_desativados/','bi-person-x-fill','Desativados');
    }else{$items[]=array('settings','cfg.php','bi-gear-fill','Configurações');}
    echo '<link rel="stylesheet" href="../shared/support_navigation.css?v=20261204-4">';
    echo '<nav class="suite-support-navigation no_print mka-suite-content-start" aria-label="Navegação do suporte"><a class="suite-nav-back" href="#" aria-label="Voltar" title="Voltar" onclick="window.history.back();return false;"><i class="bi bi-arrow-left-circle-fill" aria-hidden="true"></i></a><div class="suite-nav-links">';
    $mobileLabels=array('home'=>'Início','activations'=>'Ativações','offline'=>'Offline','attendance'=>'Atendimentos','tickets'=>'Chamados','installations'=>'Instalações','score'=>'Score','contracts'=>'Contratos','billing'=>'Faturamento','client-bills'=>'Boletos','cash'=>'Caixa','settings'=>'Configurações','disabled-report'=>'Desativados');
    foreach($items as $item)echo '<a href="'.$escape($item[1]).'" aria-label="'.$escape($item[3]).'" title="'.$escape($item[3]).'"'.($active===$item[0]?' class="is-active" aria-current="page"':'').'><i class="bi '.$escape($item[2]).'" aria-hidden="true"></i>'.('<span class="suite-nav-label">'.$escape($item[3]).'</span><span class="suite-nav-mobile-label" aria-hidden="true">'.$escape($mobileLabels[$item[0]]??$item[3]).'</span>').'</a>';
    echo '</div><div class="suite-nav-tools">';
    if($active==='home')echo '<a href="cfg.php" aria-label="Configurações" title="Configurações"><i class="bi bi-gear-fill" aria-hidden="true"></i></a>';
    else echo '<a class="suite-nav-print" href="#" aria-label="Imprimir" title="Imprimir" onclick="window.print();return false;"><i class="bi bi-printer-fill" aria-hidden="true"></i></a>';
    echo '</div></nav>';
}
