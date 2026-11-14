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

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

$message = '';
$error = '';
$reset_sent = false;

// Handle forgot password request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = sanitizeInput($_POST['email']);
    
    $stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Generate reset token
        $token = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE id = ?");
        $stmt->execute([$token, $expiry, $user['id']]);
        
        // In production, send email here
        $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . "/reset-password.php?token=" . $token;
        
        $reset_sent = true;
        $message = "If an account exists with this email, you will receive a password reset link.";
        
        // For demo, show the link
        $demo_link = $reset_link;
    } else {
        // Don't reveal if email exists for security
        $reset_sent = true;
        $message = "If an account exists with this email, you will receive a password reset link.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - MoFPED Resource Centre</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@2.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex items-center justify-center">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-md p-8">
            <div class="text-center mb-8">
                <img class="h-16 w-16 rounded-full object-cover mx-auto" src="assets/images/11.jpeg" alt="Logo">
                <h2 class="text-2xl font-bold mt-4">Forgot Password?</h2>
                <p class="text-gray-600 text-sm mt-2">Enter your email to reset your password</p>
            </div>
            
            <?php if ($message): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!$reset_sent): ?>
            <form method="POST" action="">
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Email Address</label>
                    <input type="email" name="email" required 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500">
                </div>
                <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition">
                    Send Reset Link
                </button>
            </form>
            <?php endif; ?>
            
            <div class="mt-4 text-center text-sm">
                <a href="login.php" class="text-blue-600 hover:text-blue-800">← Back to Login</a>
            </div>
            
            <?php if (isset($demo_link)): ?>
            <div class="mt-4 p-3 bg-yellow-50 rounded-lg text-xs">
                <p class="font-medium">Demo Mode - Reset Link:</p>
                <a href="<?php echo $demo_link; ?>" class="text-blue-600 break-all"><?php echo $demo_link; ?></a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>