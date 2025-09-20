
<?php
date_default_timezone_set('Asia/Manila');

if (defined('DEBUG') && DEBUG) {
    echo "<!-- Current timezone: " . date_default_timezone_get() . " -->";
    echo "<!-- Current time: " . date('Y-m-d H:i:s') . " -->";
}
?>
