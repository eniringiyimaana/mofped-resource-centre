<?php
// logout.php - User logout script
session_start();

// Log the logout activity if user was logged in
if (isset($_SESSION['user_id'])) {
    // Optional: Log logout activity to database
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
        
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address) 
                               VALUES (?, 'logout', 'User logged out', ?)");
        $stmt->execute([$_SESSION['user_id'], $_SERVER['REMOTE_ADDR']]);
    } catch (PDOException $e) {
        // Continue with logout even if logging fails
    }
}

// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

// Destroy the session
session_destroy();

// Clear any other session-related data
unset($_SESSION);

// Redirect to home page with logout success message
header('Location: index.php?logout=success');
exit();
?>