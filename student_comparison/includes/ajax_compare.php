<?php
// includes/ajax_compare.php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/config.php';

use App\Database;
use App\ExcelReader;
use App\ComparisonEngine;

header('Content-Type: application/json');

ini_set('display_errors', 0);
ini_set('memory_limit', '1G');
set_time_limit(0);
error_reporting(E_ALL);

ob_start();

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new \Exception('Invalid request method.');
    }

$fileA = $_POST['filename_a'] ?? '';
$fileB = $_POST['filename_b'] ?? '';
$mode = $_POST['mode'] ?? 'smart';
$rules = json_decode($_POST['rules'] ?? '[]', true);

    if (empty($fileA) || empty($fileB) || empty($rules)) {
        throw new \Exception('Missing required parameters.');
    }

    $pathA = UPLOADS_DIR . $fileA;
    $pathB = UPLOADS_DIR . $fileB;

    if (!file_exists($pathA) || !file_exists($pathB)) {
        throw new \Exception('Uploaded files not found.');
    }
    $readerA = new ExcelReader($pathA);
    $readerB = new ExcelReader($pathB);

    $engine = new ComparisonEngine($mode, $rules);
    $output = $engine->compare($readerA, $readerB);
    
    $stats = $output['stats'];
    $results = $output['results'];

    $db = Database::getInstance()->getConnection();
    
    // Begin transaction for fast insert
    $db->beginTransaction();

    $hash = md5($fileA . $fileB . time());

    $stmt = $db->prepare("INSERT INTO comparisons (hash, filename_a, filename_b, total_a, total_b, matched, not_matched, missing_a, missing_b, duplicates_a, duplicates_b, invalid_records, modified_records) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $hash, $fileA, $fileB, $stats['total_a'], $stats['total_b'], $stats['matched'], $stats['not_matched'], $stats['missing_a'], $stats['missing_b'], $stats['duplicates_a'], $stats['duplicates_b'], $stats['invalid_records'], $stats['modified_records']
    ]);
    
    $comparisonId = $db->lastInsertId();

    $stmtResult = $db->prepare("INSERT INTO comparison_results (comparison_id, row_no, name_a, name_b, ic_a, ic_b, student_id_a, student_id_b, status, difference, remarks) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    // Insert in chunks to avoid memory limit issues inside the transaction
    foreach ($results as $r) {
        $stmtResult->execute([
            $comparisonId,
            $r['row_no'],
            $r['name_a'],
            $r['name_b'],
            $r['ic_a'],
            $r['ic_b'],
            $r['student_id_a'],
            $r['student_id_b'],
            $r['status'],
            $r['difference'],
            $r['remarks']
        ]);
    }

    $db->commit();

    $strayOutput = ob_get_clean();
    echo json_encode([
        'success' => true, 
        'comparison_id' => $comparisonId,
        'hash' => $hash,
        'stats' => $stats,
        'stray' => $strayOutput
    ]);

} catch (\Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    $strayOutput = ob_get_clean();
    echo json_encode([
        'success' => false, 
        'message' => 'Comparison error: ' . $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'stray' => $strayOutput
    ]);
}
