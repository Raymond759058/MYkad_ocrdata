<?php
// history.php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/classes/Database.php';

$db = \App\Database::getInstance()->getConnection();
$stmt = $db->query("SELECT * FROM comparisons ORDER BY created_at DESC");
$history = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comparison History</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="d-flex">
    <!-- Sidebar -->
    <div class="sidebar p-3" style="width: 250px; min-height: 100vh;">
        <h4 class="text-primary mb-4"><i class="fas fa-layer-group"></i> CompareApp</h4>
        <nav class="nav flex-column">
            <a class="nav-link" href="index.php"><i class="fas fa-magic me-2"></i> Import Wizard</a>
            <a class="nav-link active" href="history.php"><i class="fas fa-history me-2"></i> History</a>
            <a class="nav-link" href="settings.php"><i class="fas fa-cog me-2"></i> Settings</a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="flex-grow-1 p-5">
        <h2 class="mb-4">Comparison History</h2>
        
        <div class="card p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>File A</th>
                            <th>File B</th>
                            <th>Match Rate</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($history as $row): 
                            $rate = $row['total_a'] > 0 ? round(($row['matched'] / $row['total_a']) * 100, 1) : 0;
                        ?>
                        <tr>
                            <td><?= date('Y-m-d H:i', strtotime($row['created_at'])) ?></td>
                            <td><?= htmlspecialchars($row['filename_a']) ?></td>
                            <td><?= htmlspecialchars($row['filename_b']) ?></td>
                            <td>
                                <div class="progress" style="height: 20px;">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: <?= $rate ?>%;" aria-valuenow="<?= $rate ?>" aria-valuemin="0" aria-valuemax="100"><?= $rate ?>%</div>
                                </div>
                            </td>
                            <td>
                                <a href="results.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-primary"><i class="fas fa-eye"></i> View</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($history)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">No comparison history found.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

</body>
</html>
