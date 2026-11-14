<?php
// includes/auth.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/security.php';

class Auth {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function login($email, $password) {
        // Check rate limiting
        if (!checkRateLimit('login_' . $_SERVER['REMOTE_ADDR'])) {
            throw new Exception('Too many login attempts. Please try again later.');
        }
        
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = :email AND is_active = 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();
        
        if (!$user || !verifyPassword($password, $user['password_hash'])) {
            logActivity(null, 'failed_login', "Failed login attempt for email: $email");
            throw new Exception('Invalid email or password');
        }
        
        // Update last login
        $stmt = $this->pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
        $stmt->execute([':id' => $user['id']]);
        
        // Set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role_id'] = $user['role_id'];
        $_SESSION['role_name'] = $this->getRoleName($user['role_id']);
        
        regenerateSession();
        logActivity($user['id'], 'login', 'User logged in successfully');
        
        return $user;
    }
    
    public function register($data) {
        // Validate input
        if (!validateEmail($data['email'])) {
            throw new Exception('Invalid email address');
        }
        
        if (!validateUsername($data['username'])) {
            throw new Exception('Username must be 3-20 characters and contain only letters, numbers, and underscores');
        }
        
        if (strlen($data['password']) < 8) {
            throw new Exception('Password must be at least 8 characters');
        }
        
        if ($data['password'] !== $data['confirm_password']) {
            throw new Exception('Passwords do not match');
        }
        
        // Check if user exists
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = :email OR username = :username");
        $stmt->execute([':email' => $data['email'], ':username' => $data['username']]);
        if ($stmt->fetch()) {
            throw new Exception('Email or username already exists');
        }
        
        // Create user
        $verificationToken = bin2hex(random_bytes(32));
        $passwordHash = hashPassword($data['password']);
        
        $sql = "INSERT INTO users (username, email, password_hash, full_name, phone, department, verification_token) 
                VALUES (:username, :email, :password_hash, :full_name, :phone, :department, :verification_token)";
        
        $stmt = $this->pdo->prepare($sql);
        $result = $stmt->execute([
            ':username' => $data['username'],
            ':email' => $data['email'],
            ':password_hash' => $passwordHash,
            ':full_name' => $data['full_name'],
            ':phone' => $data['phone'] ?? null,
            ':department' => $data['department'] ?? null,
            ':verification_token' => $verificationToken
        ]);
        
        if ($result) {
            $userId = $this->pdo->lastInsertId();
            logActivity($userId, 'register', 'New user registered');
            $this->sendVerificationEmail($data['email'], $verificationToken);
            return $userId;
        }
        
        throw new Exception('Registration failed');
    }
    
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            logActivity($_SESSION['user_id'], 'logout', 'User logged out');
        }
        session_unset();
        session_destroy();
        return true;
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && checkSessionTimeout();
    }
    
    public function hasRole($roleName) {
        if (!$this->isLoggedIn()) return false;
        return $_SESSION['role_name'] === $roleName;
    }
    
    public function hasPermission($permission) {
        // Implement permission checking logic
        $roleId = $_SESSION['role_id'];
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM role_permissions rp 
            JOIN permissions p ON rp.permission_id = p.id 
            WHERE rp.role_id = :role_id AND p.name = :permission
        ");
        $stmt->execute([':role_id' => $roleId, ':permission' => $permission]);
        return $stmt->fetchColumn() > 0;
    }
    
    private function getRoleName($roleId) {
        $stmt = $this->pdo->prepare("SELECT name FROM roles WHERE id = :id");
        $stmt->execute([':id' => $roleId]);
        $role = $stmt->fetch();
        return $role ? $role['name'] : 'visitor';
    }
    
    private function sendVerificationEmail($email, $token) {
        $verificationLink = SITE_URL . "/verify-email.php?token=" . $token;
        $subject = "Verify Your Email - " . SITE_NAME;
        $message = "Please click the following link to verify your email address: " . $verificationLink;
        // Implement email sending logic
        mail($email, $subject, $message, "From: " . SITE_ADMIN_EMAIL);
    }
    
    public function verifyEmail($token) {
        $stmt = $this->pdo->prepare("UPDATE users SET email_verified = 1, verification_token = NULL WHERE verification_token = :token");
        return $stmt->execute([':token' => $token]);
    }
    
    public function resetPassword($email) {
        $token = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $stmt = $this->pdo->prepare("UPDATE users SET reset_token = :token, reset_token_expiry = :expiry WHERE email = :email");
        $result = $stmt->execute([':token' => $token, ':expiry' => $expiry, ':email' => $email]);
        
        if ($result && $stmt->rowCount() > 0) {
            $resetLink = SITE_URL . "/reset-password.php?token=" . $token;
            // Send email with reset link
            return true;
        }
        
        return false;
    }
}

// Initialize Auth
$auth = new Auth($pdo);
?>