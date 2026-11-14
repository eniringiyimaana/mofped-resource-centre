<?php
// includes/functions.php - CLEAN VERSION WITH NO DUPLICATES
require_once __DIR__ . '/../config/database.php';

// ============= RESOURCE FUNCTIONS =============

function getLatestResources($limit = 6) {
    global $pdo;
    try {
        $sql = "SELECT r.*, rc.name as category_name 
                FROM resources r 
                LEFT JOIN resource_categories rc ON r.category_id = rc.id 
                WHERE r.is_active = 1 
                ORDER BY r.created_at DESC 
                LIMIT :limit";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

function getFeaturedResources($limit = 4) {
    global $pdo;
    try {
        $sql = "SELECT r.*, rc.name as category_name 
                FROM resources r 
                LEFT JOIN resource_categories rc ON r.category_id = rc.id 
                WHERE r.is_featured = 1 AND r.is_active = 1 
                ORDER BY r.download_count DESC 
                LIMIT :limit";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

function getResources($category = null, $search = '', $offset = 0, $limit = 12) {
    global $pdo;
    
    try {
        $sql = "SELECT r.*, rc.name as category_name 
                FROM resources r 
                LEFT JOIN resource_categories rc ON r.category_id = rc.id 
                WHERE r.is_active = 1";
        $params = [];
        
        if ($category && $category > 0) {
            $sql .= " AND r.category_id = :category";
            $params[':category'] = $category;
        }
        
        if (!empty($search)) {
            $sql .= " AND (r.title LIKE :search OR r.description LIKE :search OR r.author LIKE :search)";
            $params[':search'] = "%$search%";
        }
        
        $sql .= " ORDER BY r.created_at DESC LIMIT :limit OFFSET :offset";
        $params[':limit'] = $limit;
        $params[':offset'] = $offset;
        
        $stmt = $pdo->prepare($sql);
        
        foreach ($params as $key => $val) {
            if ($key == ':limit' || $key == ':offset') {
                $stmt->bindValue($key, (int)$val, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $val);
            }
        }
        
        $stmt->execute();
        return $stmt->fetchAll();
        
    } catch (PDOException $e) {
        error_log("getResources error: " . $e->getMessage());
        return [];
    }
}

function getTotalResources($category = null, $search = '') {
    global $pdo;
    
    try {
        $sql = "SELECT COUNT(*) as total FROM resources r WHERE r.is_active = 1";
        $params = [];
        
        if ($category && $category > 0) {
            $sql .= " AND r.category_id = :category";
            $params[':category'] = $category;
        }
        
        if (!empty($search)) {
            $sql .= " AND (r.title LIKE :search OR r.description LIKE :search OR r.author LIKE :search)";
            $params[':search'] = "%$search%";
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? (int)$result['total'] : 0;
        
    } catch (PDOException $e) {
        error_log("getTotalResources error: " . $e->getMessage());
        return 0;
    }
}

function getResourceById($id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT r.*, rc.name as category_name 
                               FROM resources r 
                               LEFT JOIN resource_categories rc ON r.category_id = rc.id 
                               WHERE r.id = :id AND r.is_active = 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

// ============= CATEGORY FUNCTIONS =============

function getAllCategories() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT id, name, slug, description, icon_class FROM resource_categories WHERE is_active = 1 ORDER BY name");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("getAllCategories error: " . $e->getMessage());
        return [];
    }
}

function getCategoryById($id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM resource_categories WHERE id = :id AND is_active = 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

function getAvailableYears() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT DISTINCT publication_year FROM resources WHERE publication_year IS NOT NULL AND publication_year > 0 ORDER BY publication_year DESC");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        return [];
    }
}

function getResourceTypes() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT * FROM resource_types");
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

// ============= ANNOUNCEMENT FUNCTIONS =============

function getLatestAnnouncements($limit = 3) {
    global $pdo;
    try {
        $sql = "SELECT * FROM announcements 
                WHERE is_active = 1 
                AND (start_date <= NOW() OR start_date IS NULL) 
                AND (end_date >= NOW() OR end_date IS NULL) 
                ORDER BY created_at DESC 
                LIMIT :limit";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

// ============= STATISTICS FUNCTIONS =============

function getSystemStatistics() {
    global $pdo;
    $stats = [];
    
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM resources WHERE is_active = 1");
        $stats['total_resources'] = $stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COALESCE(SUM(download_count), 0) FROM resources");
        $stats['total_downloads'] = $stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1");
        $stats['total_users'] = $stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM document_requests WHERE status = 'approved'");
        $stats['total_requests'] = $stmt->fetchColumn();
    } catch (Exception $e) {
        $stats = [
            'total_resources' => 0,
            'total_downloads' => 0,
            'total_users' => 0,
            'total_requests' => 0
        ];
    }
    
    return $stats;
}

function getAdminStats() {
    global $pdo;
    
    $stats = [
        'total_users' => 0,
        'new_users' => 0,
        'total_resources' => 0,
        'new_resources' => 0,
        'total_downloads' => 0,
        'monthly_downloads' => 0,
        'pending_requests' => 0,
        'download_dates' => [],
        'download_counts' => [],
        'category_names' => [],
        'category_counts' => []
    ];
    
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1");
        $stats['total_users'] = $stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE MONTH(created_at) = MONTH(CURRENT_DATE())");
        $stats['new_users'] = $stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM resources WHERE is_active = 1");
        $stats['total_resources'] = $stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM resources WHERE MONTH(created_at) = MONTH(CURRENT_DATE())");
        $stats['new_resources'] = $stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COALESCE(SUM(download_count), 0) FROM resources");
        $stats['total_downloads'] = $stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM downloads WHERE MONTH(downloaded_at) = MONTH(CURRENT_DATE())");
        $stats['monthly_downloads'] = $stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM document_requests WHERE status = 'pending'");
        $stats['pending_requests'] = $stmt->fetchColumn();
        
        // Chart data - last 7 days
        $downloads = [];
        $dates = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $dates[] = date('M d', strtotime($date));
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM downloads WHERE DATE(downloaded_at) = :date");
            $stmt->execute([':date' => $date]);
            $downloads[] = $stmt->fetchColumn();
        }
        $stats['download_dates'] = $dates;
        $stats['download_counts'] = $downloads;
        
        $stmt = $pdo->query("SELECT rc.name, COUNT(r.id) as count 
                             FROM resource_categories rc 
                             LEFT JOIN resources r ON rc.id = r.category_id 
                             GROUP BY rc.id 
                             ORDER BY count DESC 
                             LIMIT 6");
        $categories = $stmt->fetchAll();
        $stats['category_names'] = array_column($categories, 'name');
        $stats['category_counts'] = array_column($categories, 'count');
        
    } catch (Exception $e) {
        // Return default stats
    }
    
    return $stats;
}

// ============= SEARCH FUNCTIONS =============

function advancedSearch($query, $category = null, $year = null, $type = null, $sort = 'relevance', $offset = 0, $limit = 12) {
    global $pdo;
    
    $params = [];
    $sql = "SELECT r.*, rc.name as category_name, rt.name as type_name 
            FROM resources r 
            LEFT JOIN resource_categories rc ON r.category_id = rc.id 
            LEFT JOIN resource_types rt ON r.resource_type_id = rt.id 
            WHERE r.is_active = 1";
    
    if (!empty($query)) {
        $sql .= " AND (r.title LIKE :query OR r.description LIKE :query OR r.author LIKE :query)";
        $params[':query'] = "%$query%";
    }
    
    if ($category) {
        $sql .= " AND r.category_id = :category";
        $params[':category'] = $category;
    }
    
    if ($year) {
        $sql .= " AND r.publication_year = :year";
        $params[':year'] = $year;
    }
    
    if ($type) {
        $sql .= " AND r.resource_type_id = :type";
        $params[':type'] = $type;
    }
    
    switch ($sort) {
        case 'newest':
            $sql .= " ORDER BY r.publication_year DESC, r.created_at DESC";
            break;
        case 'oldest':
            $sql .= " ORDER BY r.publication_year ASC";
            break;
        case 'downloads':
            $sql .= " ORDER BY r.download_count DESC";
            break;
        case 'views':
            $sql .= " ORDER BY r.view_count DESC";
            break;
        default:
            $sql .= " ORDER BY r.created_at DESC";
    }
    
    $sql .= " LIMIT :limit OFFSET :offset";
    $params[':limit'] = $limit;
    $params[':offset'] = $offset;
    
    try {
        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $val) {
            if ($key == ':limit' || $key == ':offset') {
                $stmt->bindValue($key, $val, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $val);
            }
        }
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

function getSearchCount($query, $category = null, $year = null, $type = null) {
    global $pdo;
    
    $params = [];
    $sql = "SELECT COUNT(*) FROM resources r WHERE r.is_active = 1";
    
    if (!empty($query)) {
        $sql .= " AND (r.title LIKE :query OR r.description LIKE :query OR r.author LIKE :query)";
        $params[':query'] = "%$query%";
    }
    
    if ($category) {
        $sql .= " AND r.category_id = :category";
        $params[':category'] = $category;
    }
    
    if ($year) {
        $sql .= " AND r.publication_year = :year";
        $params[':year'] = $year;
    }
    
    if ($type) {
        $sql .= " AND r.resource_type_id = :type";
        $params[':type'] = $type;
    }
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

// ============= ACTIVITY FUNCTIONS =============

function getRecentActivities($limit = 10) {
    global $pdo;
    try {
        $sql = "SELECT al.*, u.username 
                FROM activity_logs al 
                LEFT JOIN users u ON al.user_id = u.id 
                ORDER BY al.created_at DESC 
                LIMIT :limit";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

function logActivity($userId, $action, $description) {
    global $pdo;
    try {
        $sql = "INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent) 
                VALUES (:user_id, :action, :description, :ip_address, :user_agent)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':action' => $action,
            ':description' => $description,
            ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// ============= UTILITY FUNCTIONS =============

function timeAgo($timestamp) {
    if (empty($timestamp)) return 'Just now';
    
    $time_ago = strtotime($timestamp);
    $current_time = time();
    $time_difference = $current_time - $time_ago;
    $seconds = $time_difference;
    
    $minutes = round($seconds / 60);
    $hours = round($seconds / 3600);
    $days = round($seconds / 86400);
    $weeks = round($seconds / 604800);
    $months = round($seconds / 2629440);
    $years = round($seconds / 31553280);
    
    if ($seconds <= 60) {
        return "Just Now";
    } else if ($minutes <= 60) {
        return ($minutes == 1) ? "1 minute ago" : "$minutes minutes ago";
    } else if ($hours <= 24) {
        return ($hours == 1) ? "1 hour ago" : "$hours hours ago";
    } else if ($days <= 7) {
        return ($days == 1) ? "yesterday" : "$days days ago";
    } else if ($weeks <= 4.3) {
        return ($weeks == 1) ? "1 week ago" : "$weeks weeks ago";
    } else if ($months <= 12) {
        return ($months == 1) ? "1 month ago" : "$months months ago";
    } else {
        return ($years == 1) ? "1 year ago" : "$years years ago";
    }
}

function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}
?>