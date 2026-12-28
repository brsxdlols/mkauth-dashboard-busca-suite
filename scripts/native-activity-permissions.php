<?php
function mka_activity_runtime_permissions($saved, $storage='/var/lib/mkauth-suite-native-activity') {
    if (dirname($saved)!==$storage || !preg_match('/^logs_ajax-[a-f0-9]{64}\.hhvm$/',basename($saved))) throw new RuntimeException('Invalid activity runtime path.');
    if (realpath($storage)!==$storage || is_link($storage) || is_link($saved) || !is_dir($storage) || !is_file($saved)) throw new RuntimeException('Unsafe activity runtime storage.');
    $group=function_exists('posix_getgrnam') ? posix_getgrnam('www-data') : false;
    if (!$group || !isset($group['gid'])) throw new RuntimeException('PHP worker group unavailable.');
    if (!chown($storage,0) || !chgrp($storage,$group['gid']) || !chmod($storage,0750)
        || !chown($saved,0) || !chgrp($saved,$group['gid']) || !chmod($saved,0640)) throw new RuntimeException('Activity runtime permissions failed.');
}
