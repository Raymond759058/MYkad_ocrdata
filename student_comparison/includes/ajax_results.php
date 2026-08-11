<?php
// includes/ajax_results.php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/config.php';

use App\Database;

header('Content-Type: application/json');

$comparisonId = $_GET['id'] ?? null;
if (!$comparisonId) {
    echo json_encode(['data' => []]);
    exit;
}

$db = Database::getInstance()->getConnection();

// Basic DataTables Server-Side Processing can go here, but for simplicity we'll just return all 
// since we paginate client side for smaller datasets or handle it via LIMIT/OFFSET
// Given we need to handle 100k, we MUST do server-side processing.

$draw = $_POST['draw'] ?? 1;
$start = $_POST['start'] ?? 0;
$length = $_POST['length'] ?? 10;
$searchValue = $_POST['search']['value'] ?? '';

// Build Query
$query = "SELECT * FROM comparison_results WHERE comparison_id = ?";
$params = [$comparisonId];

if (!empty($searchValue)) {
    $query .= " AND (name_a LIKE ? OR name_b LIKE ? OR ic_a LIKE ? OR ic_b LIKE ? OR student_id_a LIKE ? OR student_id_b LIKE ? OR status LIKE ?)";
    $like = "%$searchValue%";
    $params = array_merge($params, array_fill(0, 7, $like));
}

// Get Total Records
$countStmt = $db->prepare(str_replace('*', 'COUNT(*) as total', $query));
$countStmt->execute($params);
$totalRecords = $countStmt->fetch()['total'];

// Apply Pagination
$query .= " ORDER BY id ASC LIMIT ? OFFSET ?";
$params[] = (int)$length;
$params[] = (int)$start;

$stmt = $db->prepare($query);
// PDO requires integers for LIMIT/OFFSET if emulate prepares is off, bind param is safer
foreach ($params as $key => $val) {
    $stmt->bindValue($key + 1, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->execute();
$data = $stmt->fetchAll();

echo json_encode([
    "draw" => intval($draw),
    "recordsTotal" => $totalRecords,
    "recordsFiltered" => $totalRecords, // Simplification for now
    "data" => $data
]);
