<?php
// includes/ajax_upload.php
ini_set('display_errors', 0); // Hide errors to prevent JSON breakage
error_reporting(E_ALL);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/config.php';

use App\ExcelReader;

header('Content-Type: application/json');

ob_start(); // Capture any stray output (like notices/warnings)

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new \Exception('Invalid request method.');
    }

    $fileKey = isset($_FILES['file_a']) ? 'file_a' : (isset($_FILES['file_b']) ? 'file_b' : null);

    if (!$fileKey) {
        $uploadError = 'No file uploaded.';
        // If POST is empty but content-length was high, it exceeded post_max_size
        if (empty($_FILES) && empty($_POST) && isset($_SERVER['CONTENT_LENGTH']) && $_SERVER['CONTENT_LENGTH'] > 0) {
            $uploadError = 'File exceeds maximum upload size (post_max_size).';
        }
        throw new \Exception($uploadError);
    }

    $file = $_FILES[$fileKey];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE   => 'The uploaded file exceeds the upload_max_filesize directive in php.ini.',
            UPLOAD_ERR_FORM_SIZE  => 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form.',
            UPLOAD_ERR_PARTIAL    => 'The uploaded file was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION  => 'A PHP extension stopped the file upload.',
        ];
        throw new \Exception($uploadErrors[$file['error']] ?? 'Unknown upload error code: ' . $file['error']);
    }

    $allowedExts = ['xlsx', 'xls', 'csv'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExts)) {
        throw new \Exception('Invalid file type. Allowed: xlsx, xls, csv');
    }

    $newFilename = uniqid($fileKey . '_') . '.' . $ext;
    $dest = UPLOADS_DIR . $newFilename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new \Exception('Failed to save file.');
    }

    $reader = new ExcelReader($dest);
    $headers = $reader->getHeaders();
    $preview = $reader->getPreview(20);
    
    $strayOutput = ob_get_clean(); // Get any warnings emitted

    echo json_encode([
        'success' => true,
        'filename' => $newFilename,
        'headers' => $headers,
        'preview' => $preview,
        'warnings' => $strayOutput
    ]);

} catch (\Throwable $e) { // Catch both Exceptions and Errors
    $strayOutput = ob_get_clean();
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'stray' => $strayOutput
    ]);
}
