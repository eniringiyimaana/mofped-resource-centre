<?php
session_start();

if (!isset($_SESSION['user_id'])) {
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
    die("Database connection failed");
}

function safeHtml($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM document_requests WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$requests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Requests - MoFPED Resource Centre</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@2.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body class="bg-gray-100">

<nav class="bg-white shadow-lg sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center">
                <img class="h-10 w-10 rounded-full object-cover" src="assets/images/11.jpeg" alt="Logo">
                <div class="ml-3 font-bold">MoFPED Resource Centre</div>
            </div>
            <div class="flex items-center space-x-4">
                <a href="profile.php" class="text-gray-700">Profile</a>
                <a href="logout.php" class="text-red-600">Logout</a>
            </div>
        </div>
    </div>
</nav>

<div class="max-w-4xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-6">My Document Requests</h1>
    
    <?php if (empty($requests)): ?>
        <div class="bg-white rounded-lg shadow p-12 text-center">
            <i class="ri-file-request-line text-6xl text-gray-400 mb-4"></i>
            <h3 class="text-xl font-semibold mb-2">No requests yet</h3>
            <p class="text-gray-600">Submit a document request and track its status here.</p>
            <a href="request-document.php" class="inline-block mt-4 bg-blue-600 text-white px-6 py-2 rounded-lg">Request Document</a>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($requests as $req): ?>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex justify-between items-start">
                        <div>
                            <h3 class="text-xl font-semibold mb-2"><?php echo safeHtml($req['title']); ?></h3>
                            <?php if ($req['author']): ?>
                                <p class="text-gray-600 text-sm">Author: <?php echo safeHtml($req['author']); ?></p>
                            <?php endif; ?>
                            <p class="text-gray-500 text-sm mt-2">Submitted: <?php echo date('F d, Y', strtotime($req['created_at'])); ?></p>
                            <?php if ($req['notes']): ?>
                                <p class="text-sm text-gray-600 mt-2">Admin Notes: <?php echo safeHtml($req['notes']); ?></p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <span class="px-3 py-1 rounded-full text-sm font-semibold <?php
                                echo $req['status'] == 'pending' ? 'bg-yellow-100 text-yellow-800' :
                                    ($req['status'] == 'approved' ? 'bg-green-100 text-green-800' :
                                    ($req['status'] == 'rejected' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800'));
                            ?>">
                                <?php echo ucfirst($req['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>