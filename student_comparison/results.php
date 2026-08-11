<?php
// results.php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/classes/Database.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: index.php");
    exit;
}

$db = \App\Database::getInstance()->getConnection();
$stmt = $db->prepare("SELECT * FROM comparisons WHERE id = ?");
$stmt->execute([$id]);
$stats = $stmt->fetch();

if (!$stats) {
    die("Comparison not found.");
}

$matchPercentage = 0;
if ($stats['total_a'] > 0) {
    $matchPercentage = round(($stats['matched'] / $stats['total_a']) * 100, 1);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comparison Results</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="d-flex">
    <!-- Sidebar -->
    <div class="sidebar p-3" style="width: 250px; min-height: 100vh;">
        <h4 class="text-primary mb-4"><i class="fas fa-layer-group"></i> CompareApp</h4>
        <nav class="nav flex-column">
            <a class="nav-link" href="index.php"><i class="fas fa-magic me-2"></i> Import Wizard</a>
            <a class="nav-link active" href="#"><i class="fas fa-chart-bar me-2"></i> Results Dashboard</a>
            <a class="nav-link" href="history.php"><i class="fas fa-history me-2"></i> History</a>
            <a class="nav-link" href="settings.php"><i class="fas fa-cog me-2"></i> Settings</a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="flex-grow-1 p-4 w-100" style="overflow-x: hidden;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Results Dashboard</h2>
            <div>
                <a href="export.php?id=<?= $id ?>&format=xlsx" class="btn btn-success me-2"><i class="fas fa-file-excel"></i> Export Excel</a>
                <a href="export.php?id=<?= $id ?>&format=csv" class="btn btn-info text-white me-2"><i class="fas fa-file-csv"></i> Export CSV</a>
                <a href="export.php?id=<?= $id ?>&format=pdf" class="btn btn-danger"><i class="fas fa-file-pdf"></i> Export PDF</a>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card h-100 stat-card">
                    <i class="fas fa-users stat-icon text-primary"></i>
                    <div>
                        <h6 class="text-muted mb-0">Total File A</h6>
                        <h3 class="mb-0"><?= number_format($stats['total_a']) ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card h-100 stat-card">
                    <i class="fas fa-users stat-icon text-info"></i>
                    <div>
                        <h6 class="text-muted mb-0">Total File B</h6>
                        <h3 class="mb-0"><?= number_format($stats['total_b']) ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card h-100 stat-card">
                    <i class="fas fa-check-circle stat-icon text-success"></i>
                    <div>
                        <h6 class="text-muted mb-0">Matched</h6>
                        <h3 class="mb-0"><?= number_format($stats['matched']) ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card h-100 stat-card bg-primary text-white" style="background: linear-gradient(135deg, var(--primary-color), var(--info));">
                    <i class="fas fa-percentage stat-icon text-white"></i>
                    <div>
                        <h6 class="mb-0 text-white-50">Match Rate</h6>
                        <h3 class="mb-0 text-white"><?= $matchPercentage ?>%</h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card p-3 border-start border-4 border-danger">
                    <h6 class="text-muted">Missing in File B</h6>
                    <h4 class="mb-0"><?= number_format($stats['missing_b']) ?></h4>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card p-3 border-start border-4 border-warning">
                    <h6 class="text-muted">Missing in File A</h6>
                    <h4 class="mb-0"><?= number_format($stats['missing_a']) ?></h4>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card p-3 border-start border-4 border-info">
                    <h6 class="text-muted">Duplicates (A)</h6>
                    <h4 class="mb-0"><?= number_format($stats['duplicates_a']) ?></h4>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card p-3 border-start border-4 border-info">
                    <h6 class="text-muted">Duplicates (B)</h6>
                    <h4 class="mb-0"><?= number_format($stats['duplicates_b']) ?></h4>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card p-4 h-100">
                    <h5 class="mb-3">Comparison Overview</h5>
                    <div style="position: relative; height:300px;">
                        <canvas id="pieChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card p-4 h-100">
                    <h5 class="mb-3">Detailed Metrics</h5>
                    <div style="position: relative; height:300px;">
                        <canvas id="barChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Data Table -->
        <div class="card p-4">
            <h5 class="mb-3">Detailed Results</h5>
            <div class="table-responsive">
                <table id="resultsTable" class="table table-striped table-hover w-100">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Status</th>
                            <th>Name (A)</th>
                            <th>Name (B)</th>
                            <th>IC (A)</th>
                            <th>IC (B)</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Populated by DataTables via AJAX -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
$(document).ready(function() {
    $('#resultsTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: 'includes/ajax_results.php?id=<?= $id ?>',
            type: 'POST'
        },
        columns: [
            { data: 'row_no' },
            { 
                data: 'status',
                render: function(data, type, row) {
                    if(data === 'Match') return '<span class="badge badge-match px-2 py-1">Match</span>';
                    if(data.includes('Missing')) return '<span class="badge badge-missing px-2 py-1">'+data+'</span>';
                    if(data.includes('Duplicate')) return '<span class="badge badge-duplicate px-2 py-1">'+data+'</span>';
                    return '<span class="badge bg-secondary px-2 py-1">'+data+'</span>';
                }
            },
            { data: 'name_a' },
            { data: 'name_b' },
            { data: 'ic_a' },
            { data: 'ic_b' },
            { data: 'remarks' }
        ],
        order: [[0, 'asc']]
    });

    // Charts
    const matched = <?= $stats['matched'] ?>;
    const missingA = <?= $stats['missing_a'] ?>;
    const missingB = <?= $stats['missing_b'] ?>;
    const duplicates = <?= $stats['duplicates_a'] + $stats['duplicates_b'] ?>;

    const ctxPie = document.getElementById('pieChart').getContext('2d');
    new Chart(ctxPie, {
        type: 'doughnut',
        data: {
            labels: ['Matched', 'Missing in A', 'Missing in B', 'Duplicates'],
            datasets: [{
                data: [matched, missingA, missingB, duplicates],
                backgroundColor: ['#10b981', '#f59e0b', '#ef4444', '#3b82f6'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    const ctxBar = document.getElementById('barChart').getContext('2d');
    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: ['File A Total', 'File B Total', 'Matched'],
            datasets: [{
                label: 'Records',
                data: [<?= $stats['total_a'] ?>, <?= $stats['total_b'] ?>, matched],
                backgroundColor: ['#4f46e5', '#ec4899', '#10b981']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
});
</script>
</body>
</html>
