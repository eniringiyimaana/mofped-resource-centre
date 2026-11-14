<?php
// api/bookmark.php
session_start();
header('Content-Type: application/json');

require_once '../config/database.php';
require_once '../includes/auth.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to bookmark resources']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$user_id = $_SESSION['user_id'];

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $resource_id = $data['resource_id'] ?? null;
    
    if (!$resource_id) {
        echo json_encode(['success' => false, 'message' => 'Resource ID is required']);
        exit;
    }
    
    // Check if already bookmarked
    $stmt = $pdo->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND resource_id = ?");
    $stmt->execute([$user_id, $resource_id]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Remove bookmark
        $stmt = $pdo->prepare("DELETE FROM bookmarks WHERE user_id = ? AND resource_id = ?");
        $stmt->execute([$user_id, $resource_id]);
        echo json_encode(['success' => true, 'message' => 'Bookmark removed', 'is_bookmarked' => false]);
    } else {
        // Add bookmark
        $stmt = $pdo->prepare("INSERT INTO bookmarks (user_id, resource_id) VALUES (?, ?)");
        $stmt->execute([$user_id, $resource_id]);
        echo json_encode(['success' => true, 'message' => 'Bookmark added', 'is_bookmarked' => true]);
    }
} elseif ($method === 'GET') {
    $stmt = $pdo->prepare("
        SELECT r.*, rc.name as category_name 
        FROM bookmarks b 
        JOIN resources r ON b.resource_id = r.id 
        LEFT JOIN resource_categories rc ON r.category_id = rc.id 
        WHERE b.user_id = ? 
        ORDER BY b.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $bookmarks = $stmt->fetchAll();
    
    echo json_encode(['success' => true, 'data' => $bookmarks]);
} else {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>