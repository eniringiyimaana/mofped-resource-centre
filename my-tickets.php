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

$stmt = $pdo->prepare("SELECT * FROM support_tickets WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$tickets = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Support Tickets - MoFPED Resource Centre</title>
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
                <a href="support.php" class="text-gray-700">Support</a>
                <a href="logout.php" class="text-red-600">Logout</a>
            </div>
        </div>
    </div>
</nav>

<div class="max-w-4xl mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">My Support Tickets</h1>
        <a href="support.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
            <i class="ri-add-line mr-2"></i> New Ticket
        </a>
    </div>
    
    <?php if (empty($tickets)): ?>
        <div class="bg-white rounded-lg shadow p-12 text-center">
            <i class="ri-ticket-line text-6xl text-gray-400 mb-4"></i>
            <h3 class="text-xl font-semibold mb-2">No support tickets yet</h3>
            <p class="text-gray-600">Need help? Submit a support ticket and we'll assist you.</p>
            <a href="support.php" class="inline-block mt-4 bg-blue-600 text-white px-6 py-2 rounded-lg">Get Support</a>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($tickets as $ticket): ?>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex justify-between items-start">
                        <div class="flex-1">
                            <div class="flex items-center space-x-3 mb-2">
                                <span class="px-2 py-1 rounded text-xs font-medium <?php
                                    echo $ticket['category'] == 'technical' ? 'bg-purple-100 text-purple-800' :
                                        ($ticket['category'] == 'account' ? 'bg-blue-100 text-blue-800' :
                                        ($ticket['category'] == 'download' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'));
                                ?>">
                                    <?php echo ucfirst($ticket['category']); ?>
                                </span>
                                <span class="px-2 py-1 rounded text-xs font-medium <?php
                                    echo $ticket['priority'] == 'high' ? 'bg-red-100 text-red-800' :
                                        ($ticket['priority'] == 'medium' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800');
                                ?>">
                                    <?php echo ucfirst($ticket['priority']); ?> Priority
                                </span>
                                <span class="px-2 py-1 rounded text-xs font-medium <?php
                                    echo $ticket['status'] == 'open' ? 'bg-green-100 text-green-800' :
                                        ($ticket['status'] == 'in_progress' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800');
                                ?>">
                                    <?php echo ucfirst($ticket['status']); ?>
                                </span>
                            </div>
                            <h3 class="text-lg font-semibold mb-2"><?php echo safeHtml($ticket['subject']); ?></h3>
                            <p class="text-gray-600 text-sm mb-3"><?php echo safeHtml(substr($ticket['message'], 0, 150)); ?>...</p>
                            <div class="flex items-center justify-between text-sm text-gray-500">
                                <span>Submitted: <?php echo date('M d, Y g:i A', strtotime($ticket['created_at'])); ?></span>
                                <?php if ($ticket['replied_at']): ?>
                                    <span class="text-green-600">Last reply: <?php echo date('M d, Y', strtotime($ticket['replied_at'])); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <button onclick="viewTicket(<?php echo $ticket['id']; ?>)" class="text-blue-600 hover:text-blue-800 ml-4">
                            View Details →
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function viewTicket(id) {
    alert('Ticket details feature coming soon. Ticket ID: ' + id);
}
</script>
</body>
</html>