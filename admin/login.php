<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Simple security functions
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Redirect if already logged in as admin
if (isset($_SESSION['user_id']) && isset($_SESSION['role_name']) && 
    ($_SESSION['role_name'] === 'administrator' || $_SESSION['role_name'] === 'librarian')) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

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
    $error = "Database connection failed: " . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    try {
        $stmt = $pdo->prepare("SELECT u.*, r.name as role_name 
                               FROM users u 
                               JOIN roles r ON u.role_id = r.id 
                               WHERE (u.username = ? OR u.email = ?) AND u.is_active = 1");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if ($user && verifyPassword($password, $user['password_hash'])) {
            if ($user['role_name'] === 'administrator' || $user['role_name'] === 'librarian') {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role_name'] = $user['role_name'];
                $_SESSION['full_name'] = $user['full_name'];
                
                header('Location: dashboard.php');
                exit();
            } else {
                $error = 'Access denied. Administrator privileges required.';
            }
        } else {
            $error = 'Invalid username or password';
        }
    } catch (PDOException $e) {
        $error = 'Login failed. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - MoFPED Resource Centre</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@2.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex items-center justify-center">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-md p-8">
            <div class="text-center mb-8">
                <div class="w-20 h-20 bg-blue-600 rounded-full flex items-center justify-center mx-auto">
                    <i class="ri-government-line text-3xl text-white"></i>
                </div>
                <h2 class="text-2xl font-bold mt-4">Admin Login</h2>
                <p class="text-gray-600">MoFPED Resource Centre</p>
            </div>
            
            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Username or Email</label>
                    <input type="text" name="username" required 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500">
                </div>
                <div class="mb-6">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Password</label>
                    <input type="password" name="password" required 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500">
                </div>
                <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition">
                    Login to Dashboard
                </button>
            </form>
            
            <div class="mt-4 text-center text-sm text-gray-600">
                <a href="../index.php" class="hover:text-blue-600">← Back to Website</a>
            </div>
            
            <div class="mt-6 pt-4 border-t text-xs text-center text-gray-500">
                <p>Default admin credentials (if not changed):</p>
                <p>Username: <strong>admin</strong> | Password: <strong>Admin@123</strong></p>
            </div>
        </div>
    </div>
</body>
</html>