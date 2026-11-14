<?php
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
    header('Location: resources.php');
    exit();
}

// Get resource
$stmt = $pdo->prepare("SELECT * FROM resources WHERE id = ? AND is_active = 1");
$stmt->execute([$id]);
$resource = $stmt->fetch();

if (!$resource || !$resource['file_path']) {
    header('Location: resources.php');
    exit();
}

// Update download count
$stmt = $pdo->prepare("UPDATE resources SET download_count = download_count + 1 WHERE id = ?");
$stmt->execute([$id]);

// Log download if user is logged in
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("INSERT INTO downloads (user_id, resource_id, ip_address) VALUES (?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $id, $_SERVER['REMOTE_ADDR']]);
}

// Serve the file
$file_path = 'assets/uploads/resources/' . $resource['file_path'];

if (file_exists($file_path)) {
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($resource['title']) . '.pdf"');
    header('Content-Length: ' . filesize($file_path));
    readfile($file_path);
    exit();
} else {
    header('Location: resources.php?error=file_not_found');
    exit();
}
?>