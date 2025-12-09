<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance();
$user = $auth->getUser();

$message = '';
$success = false;
$created_user = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $role = $_POST['role'] ?? 'user';
    $send_email = isset($_POST['send_email']);
    
    // Validation
    $errors = [];
    
    if (empty($username)) $errors[] = "Username harus diisi";
    if (empty($password)) $errors[] = "Password harus diisi";
    if (empty($email)) $errors[] = "Email harus diisi";
    if (empty($full_name)) $errors[] = "Nama lengkap harus diisi";
    
    if (strlen($password) < 6) $errors[] = "Password minimal 6 karakter";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email tidak valid";
    
    if (empty($errors)) {
        $result = $auth->createUser($username, $password, $email, $full_name, $role, $send_email);
        
        if ($result['success']) {
            $success = true;
            $message = "User berhasil dibuat!";
            
            // Get created user info
            $created_user = $auth->getUserById($result['user_id']);
        } else {
            $message = $result['message'];
        }
    } else {
        $message = implode("<br>", $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat User - Admin <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .create-user-container {
            max-width: 800px;
            margin: 30px auto;
            padding: 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .back-button {
            display: inline-block;
            margin-bottom: 20px;
            color: var(--secondary);
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-button:hover {
            text-decoration: underline;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-top: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .checkbox-group input {
            width: auto;
        }
        
        .btn-create {
            background: var(--primary);
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-create:hover {
            background: #3d8b40;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(76, 175, 80, 0.2);
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .user-credentials {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }
        
        .user-credentials h4 {
            margin-bottom: 10px;
            color: var(--dark);
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="create-user-container">
        <a href="dashboard.php" class="back-button">← Kembali ke Dashboard</a>
        
        <h1 style="color: var(--primary); margin-bottom: 10px;">➕ Buat User Baru</h1>
        <p style="color: #666; margin-bottom: 30px;">Buat akun baru untuk pengguna sistem monitoring jaringan.</p>
        
        <?php if ($message): ?>
            <div class="alert <?php echo $success ? 'alert-success' : 'alert-error'; ?>">
                <?php echo $success ? '✅' : '❌'; ?>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success && $created_user): ?>
            <div class="user-credentials">
                <h4>✅ User Berhasil Dibuat!</h4>
                <table style="width: 100%;">
                    <tr>
                        <td style="padding: 8px 0;"><strong>Username:</strong></td>
                        <td style="padding: 8px 0;"><?php echo htmlspecialchars($created_user['username']); ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0;"><strong>Password:</strong></td>
                        <td style="padding: 8px 0;"><?php echo htmlspecialchars($_POST['password']); ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0;"><strong>Email:</strong></td>
                        <td style="padding: 8px 0;"><?php echo htmlspecialchars($created_user['email']); ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0;"><strong>Role:</strong></td>
                        <td style="padding: 8px 0;">
                            <span style="background: <?php echo $created_user['role'] == 'admin' ? '#d1ecf1' : '#d4edda'; ?>; 
                                  color: <?php echo $created_user['role'] == 'admin' ? '#0c5460' : '#155724'; ?>;
                                  padding: 3px 10px; border-radius: 20px; font-size: 12px;">
                                <?php echo $created_user['role']; ?>
                            </span>
                        </td>
                    </tr>
                </table>
                <p style="margin-top: 15px; color: #666; font-size: 14px;">
                    <?php if ($send_email): ?>
                        ✅ Notifikasi email telah dikirim ke user.
                    <?php else: ?>
                        ℹ️ Notifikasi email tidak dikirim (opsi tidak dicentang).
                    <?php endif; ?>
                </p>
            </div>
            
            <div style="margin-top: 30px; display: flex; gap: 15px;">
                <a href="create_user.php" class="btn-create">Buat User Lain</a>
                <a href="users.php" class="btn-create" style="background: var(--secondary);">Lihat Daftar User</a>
            </div>
        <?php else: ?>
            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="full_name">Nama Lengkap *</label>
                        <input type="text" id="full_name" name="full_name" 
                               value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="username">Username *</label>
                        <input type="text" id="username" name="username" 
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password *</label>
                        <input type="text" id="password" name="password" 
                               value="<?php echo htmlspecialchars($_POST['password'] ?? 'SMK' . rand(1000, 9999)); ?>" 
                               required>
                        <small style="color: #666; font-size: 12px;">Minimal 6 karakter</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="role">Role *</label>
                        <select id="role" name="role" required>
                            <option value="user" <?php echo ($_POST['role'] ?? 'user') == 'user' ? 'selected' : ''; ?>>User Biasa</option>
                            <option value="admin" <?php echo ($_POST['role'] ?? '') == 'admin' ? 'selected' : ''; ?>>Administrator</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Pengaturan Notifikasi</label>
                        <div class="checkbox-group">
                            <input type="checkbox" id="send_email" name="send_email" value="1" checked>
                            <label for="send_email" style="margin: 0; font-weight: normal;">
                                Kirim notifikasi email ke user
                            </label>
                        </div>
                        <small style="color: #666; font-size: 12px;">
                            Email welcome dengan kredensial login akan dikirim ke user
                        </small>
                    </div>
                </div>
                
                <div style="margin-top: 30px;">
                    <button type="submit" class="btn-create">Buat User</button>
                    <button type="button" onclick="generatePassword()" 
                            style="background: var(--warning); color: white; padding: 14px 20px; 
                                   border: none; border-radius: 8px; margin-left: 10px; cursor: pointer;">
                        🔄 Generate Password
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
    
    <script>
        function generatePassword() {
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%';
            let password = '';
            for (let i = 0; i < 10; i++) {
                password += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            document.getElementById('password').value = password;
        }
        
        // Auto-generate username from email
        document.getElementById('email').addEventListener('blur', function() {
            const email = this.value;
            const usernameInput = document.getElementById('username');
            
            if (email && !usernameInput.value) {
                const username = email.split('@')[0];
                usernameInput.value = username.toLowerCase().replace(/[^a-z0-9]/g, '');
            }
        });
    </script>
</body>
</html>