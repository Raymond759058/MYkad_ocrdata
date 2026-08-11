<?php
// settings.php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/classes/Database.php';

$db = \App\Database::getInstance()->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $db->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
    foreach ($_POST as $key => $value) {
        $stmt->execute([$value, $key]);
    }
    $successMessage = "Settings updated successfully.";
}

$stmt = $db->query("SELECT * FROM settings");
$settings = [];
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings</title>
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
            <a class="nav-link" href="history.php"><i class="fas fa-history me-2"></i> History</a>
            <a class="nav-link active" href="settings.php"><i class="fas fa-cog me-2"></i> Settings</a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="flex-grow-1 p-5">
        <h2 class="mb-4">System Settings</h2>
        
        <?php if(isset($successMessage)): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $successMessage ?></div>
        <?php endif; ?>

        <div class="card p-4">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Maximum Upload Size (Bytes)</label>
                    <input type="number" class="form-control" name="max_upload_size" value="<?= htmlspecialchars($settings['max_upload_size'] ?? '104857600') ?>">
                    <small class="text-muted">Default is 100MB (104857600)</small>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Allowed Extensions</label>
                    <input type="text" class="form-control" name="allowed_extensions" value="<?= htmlspecialchars($settings['allowed_extensions'] ?? 'xlsx,xls,csv') ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Default Comparison Mode</label>
                    <select class="form-select" name="default_mode">
                        <option value="smart" <?= ($settings['default_mode']??'') == 'smart' ? 'selected' : '' ?>>Smart</option>
                        <option value="exact" <?= ($settings['default_mode']??'') == 'exact' ? 'selected' : '' ?>>Exact</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">System Timezone</label>
                    <input type="text" class="form-control" name="timezone" value="<?= htmlspecialchars($settings['timezone'] ?? 'Asia/Kuala_Lumpur') ?>">
                </div>

                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Settings</button>
            </form>
        </div>
    </div>
</div>

</body>
</html>
