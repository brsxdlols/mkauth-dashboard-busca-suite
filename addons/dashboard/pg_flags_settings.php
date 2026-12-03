<?php
// Keep existing links and submitted forms working at the single settings page.
header('Cache-Control: no-store, private');
header('Location: registration_settings.php#pg-flags',true,307);
exit;
