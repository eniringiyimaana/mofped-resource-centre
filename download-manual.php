<?php
// Disable error reporting for this file to prevent header issues
error_reporting(0);
ini_set('display_errors', 0);

session_start();

// Database connection
try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=mofped_resource_centre;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed");
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: user-guide.php');
    exit();
}

// Get manual
$stmt = $pdo->prepare("SELECT * FROM user_manuals WHERE id = ? AND is_active = 1");
$stmt->execute([$id]);
$manual = $stmt->fetch();

if (!$manual || !$manual['file_path']) {
    header('Location: user-guide.php?error=manual_not_found');
    exit();
}

// Update download count
$stmt = $pdo->prepare("UPDATE user_manuals SET download_count = download_count + 1 WHERE id = ?");
$stmt->execute([$id]);

// Determine the correct file path
$possible_paths = [
    __DIR__ . '/assets/uploads/manuals/' . $manual['file_path'],
    __DIR__ . '/../assets/uploads/manuals/' . $manual['file_path'],
    'assets/uploads/manuals/' . $manual['file_path'],
    '../assets/uploads/manuals/' . $manual['file_path'],
];

$file_path = null;
foreach ($possible_paths as $path) {
    if (file_exists($path)) {
        $file_path = $path;
        break;
    }
}

if (!$file_path) {
    header('Location: user-guide.php?error=file_not_found');
    exit();
}

// Get file extension from the file path
$extension = strtolower(pathinfo($manual['file_path'], PATHINFO_EXTENSION));

// If no extension, try to detect from file
if (empty($extension)) {
    // Use mime_content_type (not deprecated)
    $mime_type = mime_content_type($file_path);
    $mime_map = [
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.ms-powerpoint' => 'ppt',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
    ];
    $extension = isset($mime_map[$mime_type]) ? $mime_map[$mime_type] : 'pdf';
}

// Sanitize filename for download
$filename = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $manual['title']);
if (empty($filename)) {
    $filename = 'manual';
}
$filename = $filename . '.' . $extension;

// Clear any output buffers
while (ob_get_level()) {
    ob_end_clean();
}

// Set headers for download - Use correct mime type
$content_type = 'application/octet-stream';
if ($extension === 'pdf') {
    $content_type = 'application/pdf';
} elseif ($extension === 'doc') {
    $content_type = 'application/msword';
} elseif ($extension === 'docx') {
    $content_type = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
} elseif ($extension === 'xls') {
    $content_type = 'application/vnd.ms-excel';
} elseif ($extension === 'xlsx') {
    $content_type = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
}

header('Content-Type: ' . $content_type);
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($file_path));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');
header('Expires: 0');

// Output file and exit
readfile($file_path);
exit();
?>