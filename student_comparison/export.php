<?php
// export.php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/classes/Database.php';

use App\Exporter;

$id = $_GET['id'] ?? null;
$format = $_GET['format'] ?? 'xlsx';

if (!$id) {
    die("Invalid comparison ID.");
}

$exporter = new Exporter();
$exporter->export($id, $format);
