<?php
function mka_notification_patch_body($body){
    $auth="include('sessao_admin.hhvm');";
    if(substr_count($body,$auth)!==1)throw new RuntimeException('Unsupported notification authentication.');
    $tail=substr($body,strpos($body,$auth)+strlen($auth));
    $knownReads=preg_replace('/\$_SESSION\s*\[\s*[\x27\x22](?:MKA_Usuario|MKA_Horario|MKA_Tempoil|MKA_Tempofl|MKA_LLogout)[\x27\x22]\s*\]/','',$tail);
    if(strpos($knownReads,'$_SESSION')!==false)throw new RuntimeException('Unknown notification session usage preserved.');
    if(preg_match('/\$[A-Za-z_]\w*\s*\(/',$tail))throw new RuntimeException('Dynamic native notification calls cannot be proven read-only.');
    // This optimization is valid only for the native read-only session tail.
    if(preg_match('/\$_SESSION\s*(?:\[[^\]]+\]\s*)*(?:=(?!=)|\+=|-=|\.=|\+\+|--)/',$tail)
      ||preg_match('/\b(?:unset|session_start|session_regenerate_id|session_destroy|session_reset|session_unset)\s*\(/',$tail)
      ||preg_match('/(?<!&)&(?!&)\s*\$_SESSION|\$_SESSION\s*\[[^\]]+\]\s*\[/', $tail))
        throw new RuntimeException('Notification session mutations preserved.');
    return str_replace($auth,$auth.'if(session_status()===PHP_SESSION_ACTIVE)session_write_close();',$body);
}
