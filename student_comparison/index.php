<?php
// index.php
require_once __DIR__ . '/includes/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Data Comparison System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.3/dist/sweetalert2.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="d-flex">
    <!-- Sidebar -->
    <div class="sidebar p-3" style="width: 250px;">
        <h4 class="text-primary mb-4"><i class="fas fa-layer-group"></i> CompareApp</h4>
        <nav class="nav flex-column">
            <a class="nav-link active" href="index.php"><i class="fas fa-magic me-2"></i> Import Wizard</a>
            <a class="nav-link" href="history.php"><i class="fas fa-history me-2"></i> History</a>
            <a class="nav-link" href="settings.php"><i class="fas fa-cog me-2"></i> Settings</a>
        </nav>
        <div class="mt-auto pt-5">
            <button id="theme-toggle" class="btn btn-outline-secondary w-100">
                <i class="fas fa-moon"></i> Toggle Theme
            </button>
        </div>
    </div>

    <!-- Main Content -->
    <div class="flex-grow-1 p-5">
        <div class="card p-5 mx-auto" style="max-width: 800px;">
            <h2 class="mb-4 text-center">New Comparison Session</h2>
            
            <!-- Step 1: File A -->
            <div id="step-1" class="wizard-step active">
                <h4 class="mb-3">Step 1: Upload File A</h4>
                <p class="text-muted">Upload your first data source (e.g. Master List).</p>
                <div class="upload-dropzone" onclick="document.getElementById('upload-a').click()">
                    <i class="fas fa-cloud-upload-alt fa-3x text-primary mb-3"></i>
                    <h5>Click or Drag to Upload File A</h5>
                    <p class="text-muted small">Supported: .xlsx, .xls, .csv (Max 100MB)</p>
                    <input type="file" id="upload-a" class="d-none" accept=".xlsx, .xls, .csv">
                </div>
                <div id="file-a-status" class="mt-3 text-center fw-bold"></div>
            </div>

            <!-- Step 2: File B -->
            <div id="step-2" class="wizard-step">
                <h4 class="mb-3">Step 2: Upload File B</h4>
                <p class="text-muted">Upload your second data source to compare against File A.</p>
                <div class="upload-dropzone" onclick="document.getElementById('upload-b').click()">
                    <i class="fas fa-cloud-upload-alt fa-3x text-primary mb-3"></i>
                    <h5>Click or Drag to Upload File B</h5>
                    <p class="text-muted small">Supported: .xlsx, .xls, .csv (Max 100MB)</p>
                    <input type="file" id="upload-b" class="d-none" accept=".xlsx, .xls, .csv">
                </div>
                <div id="file-b-status" class="mt-3 text-center fw-bold"></div>
            </div>

            <!-- Step 3: Match Mode -->
            <div id="step-3" class="wizard-step">
                <h4 class="mb-3">Step 3: Comparison Mode</h4>
                <div class="mb-3">
                    <label class="form-label">Select Match Mode</label>
                    <select id="match-mode" class="form-select">
                        <option value="smart">Smart Match (Ignores spaces, casing, special chars)</option>
                        <option value="exact">Exact Match (Strict comparison)</option>
                    </select>
                </div>
            </div>

            <!-- Step 4: Map Columns -->
            <div id="step-4" class="wizard-step">
                <h4 class="mb-3">Step 4: Map Columns</h4>
                <p class="text-muted">Select the columns to use as comparison keys.</p>
                
                <div id="mapping-container">
                    <!-- Populated by JS -->
                </div>
                
                <button id="add-rule-btn" class="btn btn-outline-primary btn-sm mt-2"><i class="fas fa-plus"></i> Add Column Rule</button>
            </div>

            <div class="d-flex justify-content-between mt-5">
                <button id="prev-btn" class="btn btn-secondary" style="display: none;">Back</button>
                <button id="next-btn" class="btn btn-primary ms-auto">Next Step <i class="fas fa-arrow-right"></i></button>
                <button id="compare-btn" class="btn btn-success ms-auto" style="display: none;"><i class="fas fa-play"></i> Start Comparison</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.3/dist/sweetalert2.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
