<?php
// includes/config.php

// Application paths
define('APP_ROOT', dirname(__DIR__));
define('UPLOADS_DIR', APP_ROOT . '/uploads/');
define('EXPORTS_DIR', APP_ROOT . '/exports/');
define('LOGS_DIR', APP_ROOT . '/logs/');
define('DB_PATH', APP_ROOT . '/database.sqlite');

// Ensure correct timezone (can be overridden by settings table later)
date_default_timezone_set('Asia/Kuala_Lumpur');

// Create directories if they don't exist (failsafe)
foreach ([UPLOADS_DIR, EXPORTS_DIR, LOGS_DIR] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}
