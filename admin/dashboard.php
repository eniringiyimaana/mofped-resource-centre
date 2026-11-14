<?php
session_start();

// Check authentication
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_name'], ['administrator', 'librarian'])) {
    header('Location: login.php');
    exit();
}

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
    die("Database connection failed: " . $e->getMessage());
}

// Get statistics
$stats = [];

// Total users
$stmt = $pdo->query("SELECT COUNT(*) FROM users");
$stats['total_users'] = $stmt->fetchColumn();

// Total resources
$stmt = $pdo->query("SELECT COUNT(*) FROM resources");
$stats['total_resources'] = $stmt->fetchColumn() ?: 0;

// Total downloads
$stmt = $pdo->query("SELECT COALESCE(SUM(download_count), 0) FROM resources");
$stats['total_downloads'] = $stmt->fetchColumn();

// Pending requests
$stmt = $pdo->query("SELECT COUNT(*) FROM document_requests WHERE status = 'pending'");
$stats['pending_requests'] = $stmt->fetchColumn() ?: 0;

// Recent activities
$stmt = $pdo->query("SELECT 'System Ready' as description, NOW() as created_at");
$recent_activities = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - MoFPED Resource Centre</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@2.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto">
            <div class="p-8">
                <h1 class="text-2xl font-bold mb-6">Dashboard</h1>
                
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Total Users</p>
                                <p class="text-2xl font-bold"><?php echo number_format($stats['total_users']); ?></p>
                            </div>
                            <i class="ri-user-line text-3xl text-blue-600"></i>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Resources</p>
                                <p class="text-2xl font-bold"><?php echo number_format($stats['total_resources']); ?></p>
                            </div>
                            <i class="ri-file-line text-3xl text-green-600"></i>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Downloads</p>
                                <p class="text-2xl font-bold"><?php echo number_format($stats['total_downloads']); ?></p>
                            </div>
                            <i class="ri-download-line text-3xl text-purple-600"></i>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Pending Requests</p>
                                <p class="text-2xl font-bold"><?php echo $stats['pending_requests']; ?></p>
                            </div>
                            <i class="ri-file-request-line text-3xl text-orange-600"></i>
                        </div>
                    </div>
                </div>
                
                <!-- Welcome Message -->
                <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg shadow-lg p-8 text-white mb-8">
                    <h2 class="text-2xl font-bold mb-2">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?>!</h2>
                    <p class="text-blue-100">You are logged in as <?php echo ucfirst($_SESSION['role_name']); ?>. Use the sidebar to manage the system.</p>
                </div>
                
                <!-- Quick Actions -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <a href="users.php" class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition text-center">
                        <i class="ri-user-add-line text-3xl text-blue-600 mb-3"></i>
                        <h3 class="font-semibold mb-1">Manage Users</h3>
                        <p class="text-sm text-gray-600">Add, edit, or remove users</p>
                    </a>
                    
                    <a href="resources.php" class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition text-center">
                        <i class="ri-upload-line text-3xl text-green-600 mb-3"></i>
                        <h3 class="font-semibold mb-1">Upload Resources</h3>
                        <p class="text-sm text-gray-600">Add new documents and publications</p>
                    </a>
                    
                    <a href="../index.php" class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition text-center">
                        <i class="ri-eye-line text-3xl text-purple-600 mb-3"></i>
                        <h3 class="font-semibold mb-1">View Website</h3>
                        <p class="text-sm text-gray-600">See your changes live</p>
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>