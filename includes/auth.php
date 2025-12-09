<?php
require_once 'config.php';
require_once 'database.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Login user
     */
    public function login($username, $password) {
        $conn = $this->db->getConnection();
        
        $stmt = $conn->prepare("SELECT id, username, password, email, full_name, role 
                               FROM users 
                               WHERE username = ? AND is_active = TRUE");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                // Update last login
                $update = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $update->bind_param("i", $user['id']);
                $update->execute();
                
                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['logged_in'] = true;
                
                // Regenerate session ID for security
                session_regenerate_id(true);
                
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Register new user
     */
    public function register($username, $password, $email, $full_name, $role = 'user') {
        $conn = $this->db->getConnection();
        
        // Check if username or email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows > 0) {
            return "Username atau email sudah terdaftar";
        }
        
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert user
        $stmt = $conn->prepare("INSERT INTO users (username, password, email, full_name, role) 
                               VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $username, $hashed_password, $email, $full_name, $role);
        
        if ($stmt->execute()) {
            // Send welcome email
            if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->sendWelcomeEmail($email, $username, $password, $full_name);
            }
            
            return true;
        }
        
        return "Gagal membuat akun: " . $conn->error;
    }
    
    /**
     * Create user by admin
     */
    public function createUser($username, $password, $email, $full_name, $role = 'user', $send_email = true) {
        $conn = $this->db->getConnection();
        
        // Check if username or email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows > 0) {
            return "Username atau email sudah terdaftar";
        }
        
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert user
        $stmt = $conn->prepare("INSERT INTO users (username, password, email, full_name, role) 
                               VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $username, $hashed_password, $email, $full_name, $role);
        
        if ($stmt->execute()) {
            $user_id = $conn->insert_id;
            
            // Send welcome email if requested
            if ($send_email && $email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->sendWelcomeEmail($email, $username, $password, $full_name);
            }
            
            return ['success' => true, 'user_id' => $user_id];
        }
        
        return ['success' => false, 'message' => "Gagal membuat akun: " . $conn->error];
    }
    
    /**
     * Send welcome email
     */
    private function sendWelcomeEmail($to, $username, $password, $full_name) {
        require_once 'mailer.php';
        
        $mailer = new Mailer();
        $subject = "Selamat Datang di Sistem Monitoring Jaringan SMK Bina Putra Mandiri";
        
        $message = "
        <h2>Halo $full_name!</h2>
        <p>Akun Anda telah berhasil dibuat di <strong>Sistem Analisis Tingkat Akurasi Respon Notifikasi Pelanggaran Traffic Threshold Jaringan</strong>.</p>
        
        <div style='background: #f8f9fa; padding: 20px; border-radius: 10px; margin: 20px 0;'>
            <h3>Informasi Login:</h3>
            <p><strong>Username:</strong> $username</p>
            <p><strong>Password:</strong> $password</p>
            <p><strong>URL Sistem:</strong> <a href='" . APP_URL . "'>" . APP_URL . "</a></p>
        </div>
        
        <p>Silakan login menggunakan kredensial di atas dan segera ubah password Anda untuk keamanan.</p>
        
        <a href='" . APP_URL . "/login.php' style='display: inline-block; background: #4CAF50; color: white; 
           padding: 12px 24px; text-decoration: none; border-radius: 5px; margin: 15px 0;'>
           Login ke Sistem
        </a>
        
        <p style='margin-top: 30px; color: #666;'>
            Salam,<br>
            <strong>Tim IT SMK Bina Putra Mandiri</strong>
        </p>
        ";
        
        return $mailer->send($to, $subject, $message);
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    /**
     * Check if user is admin
     */
    public function isAdmin() {
        return $this->isLoggedIn() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }
    
    /**
     * Get current user info
     */
    public function getUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'email' => $_SESSION['email'],
            'full_name' => $_SESSION['full_name'],
            'role' => $_SESSION['role']
        ];
    }
    
    /**
     * Get all users
     */
    public function getAllUsers($limit = 100) {
        $conn = $this->db->getConnection();
        
        $stmt = $conn->prepare("SELECT id, username, email, full_name, role, 
                               created_at, last_login, is_active 
                               FROM users 
                               ORDER BY created_at DESC 
                               LIMIT ?");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        
        return $users;
    }
    
    /**
     * Get user by ID
     */
    public function getUserById($id) {
        $conn = $this->db->getConnection();
        
        $stmt = $conn->prepare("SELECT id, username, email, full_name, role, 
                               created_at, last_login, is_active 
                               FROM users 
                               WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
    }
    
    /**
     * Update user
     */
    public function updateUser($id, $data) {
        $conn = $this->db->getConnection();
        
        $updates = [];
        $params = [];
        $types = "";
        
        if (isset($data['email'])) {
            $updates[] = "email = ?";
            $params[] = $data['email'];
            $types .= "s";
        }
        
        if (isset($data['full_name'])) {
            $updates[] = "full_name = ?";
            $params[] = $data['full_name'];
            $types .= "s";
        }
        
        if (isset($data['role'])) {
            $updates[] = "role = ?";
            $params[] = $data['role'];
            $types .= "s";
        }
        
        if (isset($data['is_active'])) {
            $updates[] = "is_active = ?";
            $params[] = $data['is_active'];
            $types .= "i";
        }
        
        if (isset($data['password'])) {
            $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
            $updates[] = "password = ?";
            $params[] = $hashed_password;
            $types .= "s";
        }
        
        if (empty($updates)) {
            return false;
        }
        
        $params[] = $id;
        $types .= "i";
        
        $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        
        return $stmt->execute();
    }
    
    /**
     * Delete user
     */
    public function deleteUser($id) {
        $conn = $this->db->getConnection();
        
        // Don't allow deleting admin users
        $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if ($user && $user['role'] === 'admin') {
            return "Tidak dapat menghapus user admin";
        }
        
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        return $stmt->execute() ? true : "Gagal menghapus user";
    }
    
    /**
     * Change password
     */
    public function changePassword($user_id, $current_password, $new_password) {
        $conn = $this->db->getConnection();
        
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if (!$user || !password_verify($current_password, $user['password'])) {
            return "Password saat ini salah";
        }
        
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed_password, $user_id);
        
        return $stmt->execute() ? true : "Gagal mengubah password";
    }
    
    /**
     * Logout
     */
    public function logout() {
        $_SESSION = array();
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
    }
    
    /**
     * Require authentication
     */
    public function requireAuth() {
        if (!$this->isLoggedIn()) {
            header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
            exit();
        }
    }
    
    /**
     * Require admin role
     */
    public function requireAdmin() {
        $this->requireAuth();
        
        if (!$this->isAdmin()) {
            header('Location: dashboard.php?error=access_denied');
            exit();
        }
    }
}
?>