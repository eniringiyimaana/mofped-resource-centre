<?php
session_start();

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

$error = '';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    // Redirect based on role
    if ($_SESSION['role_name'] === 'administrator') {
        header('Location: admin/dashboard.php');
    } elseif ($_SESSION['role_name'] === 'librarian') {
        header('Location: admin/dashboard.php');
    } elseif ($_SESSION['role_name'] === 'registered_user') {
        header('Location: user/dashboard.php');
    } else {
        header('Location: index.php');
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];
    
    try {
        // Get user with role information
        $stmt = $pdo->prepare("SELECT u.*, r.name as role_name 
                               FROM users u 
                               JOIN roles r ON u.role_id = r.id 
                               WHERE (u.username = ? OR u.email = ?) AND u.is_active = 1");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if ($user && verifyPassword($password, $user['password_hash'])) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['role_name'] = $user['role_name'];
            
            // Log the login
            $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address) 
                                   VALUES (?, 'login', 'User logged in', ?)");
            $stmt->execute([$user['id'], $_SERVER['REMOTE_ADDR']]);
            
            // Update last login time
            $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            // Redirect based on role
            if ($user['role_name'] === 'administrator') {
                header('Location: admin/dashboard.php');
            } elseif ($user['role_name'] === 'librarian') {
                header('Location: admin/dashboard.php');
            } elseif ($user['role_name'] === 'registered_user') {
                header('Location: user/dashboard.php');
            } else {
                header('Location: index.php');
            }
            exit();
        } else {
            $error = 'Invalid username/email or password';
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
    <title>Login - MoFPED Resource Centre</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@2.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex items-center justify-center">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-md p-8">
            <div class="text-center mb-8">
                <img class="h-16 w-16 rounded-full object-cover mx-auto" src="assets/images/11.jpeg" alt="MoFPED Logo">
                <h2 class="text-2xl font-bold mt-4">Welcome Back</h2>
                <p class="text-gray-600">Login to your account</p>
            </div>
            
            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo $error; ?>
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
                    Login
                </button>
            </form>
            
            <div class="mt-4 text-center text-sm">
                <a href="forgot-password.php" class="text-blue-600 hover:text-blue-800">Forgot Password?</a>
            </div>
            
            <div class="mt-6 pt-4 border-t text-center text-sm text-gray-600">
                Don't have an account? 
                <a href="register.php" class="text-blue-600 hover:text-blue-800 font-medium">Register here</a>
            </div>
            
            <!-- Demo Credentials Info -->
            <div class="mt-6 bg-gray-50 rounded-lg p-4 text-xs text-gray-500">
                <p class="font-medium mb-2">Demo Accounts:</p>
                <div class="space-y-1">
                    <p>👑 <strong>Administrator:</strong> admin / Admin@123</p>
                    <p>📚 <strong>Librarian:</strong> librarian@mofped.go.ug / Lib@123</p>
                    <p>👤 <strong>Regular User:</strong> user@example.com / User@123</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>