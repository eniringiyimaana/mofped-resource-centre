<?php
// api/search.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';
require_once '../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $query = isset($_GET['q']) ? $_GET['q'] : '';
    $category = isset($_GET['category']) ? (int)$_GET['category'] : null;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 12;
    
    $offset = ($page - 1) * $limit;
    
    $results = advancedSearch($query, $category, null, null, 'relevance', $offset, $limit);
    $total = getSearchCount($query, $category);
    
    echo json_encode([
        'success' => true,
        'data' => $results,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $limit,
            'total' => $total,
            'last_page' => ceil($total / $limit)
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>