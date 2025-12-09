<?php
session_start();
require_once 'includes/config.php';

// Check if already configured
try {
    $db = Database::getInstance();
    
    // Test connection
    $result = $db->fetchAll("SELECT 1 as test");
    
    // Check if users table exists
    $tables = $db->fetchAll("
        SELECT EXISTS (
            SELECT FROM information_schema.tables 
            WHERE table_schema = 'public' 
            AND table_name = 'users'
        ) as exists
    ");
    
    if ($tables[0]['exists'] === 't') {
        header('Location: login.php');
        exit();
    }
    
} catch (Exception $e) {
    $db_error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup CockroachDB - SMK Bina Putra Mandiri</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .setup-container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 40px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        .cockroach-logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .cockroach-logo img {
            height: 60px;
            margin-bottom: 15px;
        }
        .step-box {
            background: linear-gradient(135deg, #6933FF 0%, #4A1FB8 100%);
            color: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .connection-string {
            background: #1a1a2e;
            color: #00D4AA;
            padding: 15px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 14px;
            margin: 15px 0;
            overflow-x: auto;
            white-space: nowrap;
        }
        .env-box {
            background: #2d3748;
            color: #e2e8f0;
            padding: 20px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            margin: 15px 0;
            line-height: 1.6;
        }
        .btn-cockroach {
            background: linear-gradient(135deg, #6933FF 0%, #4A1FB8 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-cockroach:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(105, 51, 255, 0.3);
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <div class="cockroach-logo">
            <div style="font-size: 40px; color: #6933FF;">🪳</div>
            <h1 style="color: #6933FF;">CockroachDB Setup</h1>
            <p>Sistem Monitoring Jaringan SMK Bina Putra Mandiri</p>
        </div>
        
        <?php if (isset($db_error)): ?>
            <div class="alert alert-error">
                ⚠️ Database Error: <?php echo htmlspecialchars($db_error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Step 1: Create CockroachDB Cluster -->
        <div class="step-box">
            <h3><span style="background: white; color: #6933FF; padding: 5px 10px; border-radius: 50%; margin-right: 10px;">1</span> 
                Buat CockroachDB Cloud Cluster Gratis</h3>
            <p>Daftar di <a href="https://cockroachlabs.cloud" target="_blank" style="color: #00D4AA; font-weight: bold;">cockroachlabs.cloud</a>:</p>
            <ol>
                <li>Klik "Get Started for Free"</li>
                <li>Sign up dengan Google/GitHub/Email</li>
                <li>Pilih "Serverless" (5GB FREE)</li>
                <li>Pilih Region: <strong>ap-southeast-1 (Singapore)</strong></li>
                <li>Klik "Create your free cluster"</li>
                <li>Tunggu 1-2 menit sampai cluster ready</li>
            </ol>
        </div>
        
        <!-- Step 2: Get Connection String -->
        <div class="step-box" style="background: linear-gradient(135deg, #00D4AA 0%, #00A884 100%);">
            <h3><span style="background: white; color: #00D4AA; padding: 5px 10px; border-radius: 50%; margin-right: 10px;">2</span> 
                Dapatkan Connection String</h3>
            <p>Setelah cluster ready:</p>
            <ol>
                <li>Klik "Connect" pada cluster</li>
                <li>Pilih "General connection string"</li>
                <li>Copy string yang diberikan:</li>
            </ol>
            <div class="connection-string">
                postgresql://username:password@free-tier.gcp-us-central1.cockroachlabs.cloud:26257/database?sslmode=require&options=--cluster=cluster-name-1234
            </div>
        </div>
        
        <!-- Step 3: Configure Environment Variables -->
        <div class="step-box" style="background: linear-gradient(135deg, #FF6B6B 0%, #EE5A52 100%);">
            <h3><span style="background: white; color: #FF6B6B; padding: 5px 10px; border-radius: 50%; margin-right: 10px;">3</span> 
                Konfigurasi Environment Variables</h3>
            <p>Salin konfigurasi berikut ke Vercel:</p>
            <div class="env-box">
COCKROACH_DSN=postgresql://username:password@free-tier.gcp-us-central1.cockroachlabs.cloud:26257/traffic_monitoring?sslmode=require&options=--cluster=cluster-name-1234<br><br>
# Atau konfigurasi terpisah:<br>
DB_HOST=free-tier.gcp-us-central1.cockroachlabs.cloud<br>
DB_PORT=26257<br>
DB_USER=username<br>
DB_PASS=password<br>
DB_NAME=traffic_monitoring<br>
DB_SSL_MODE=require<br><br>
# Email Configuration<br>
SMTP_HOST=smtp.gmail.com<br>
SMTP_PORT=587<br>
SMTP_USER=your-email@gmail.com<br>
SMTP_PASS=your-app-password<br>
ADMIN_EMAIL=ferdiansyh152@gmail.com<br><br>
# Security<br>
API_KEY=SMKBP<?php echo date('Y'); ?>SECRET
            </div>
        </div>
        
        <!-- Step 4: Initialize Database -->
        <div class="step-box" style="background: linear-gradient(135deg, #4CAF50 0%, #2E7D32 100%);">
            <h3><span style="background: white; color: #4CAF50; padding: 5px 10px; border-radius: 50%; margin-right: 10px;">4</span> 
                Inisialisasi Database</h3>
            <p>Klik tombol di bawah untuk membuat tabel database:</p>
            <div style="text-align: center; margin: 25px 0;">
                <button onclick="initCockroachDB()" class="btn-cockroach">
                    🗄️ Inisialisasi CockroachDB
                </button>
                <div id="init-result" style="margin-top: 20px;"></div>
            </div>
        </div>
        
        <!-- Step 5: Access Application -->
        <div style="background: #f8f9fa; padding: 25px; border-radius: 10px; margin-top: 30px;">
            <h3>🎉 Siap Digunakan!</h3>
            <p>Setelah database berhasil diinisialisasi:</p>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 20px 0;">
                <div style="text-align: center;">
                    <a href="login.php" class="btn" style="display: block; padding: 15px; background: #4CAF50; color: white; text-decoration: none; border-radius: 8px;">
                        🔑 Login
                    </a>
                    <p style="margin-top: 10px; font-size: 14px;">Login sebagai admin</p>
                </div>
                <div style="text-align: center;">
                    <a href="register.php" class="btn" style="display: block; padding: 15px; background: #2196F3; color: white; text-decoration: none; border-radius: 8px;">
                        📝 Daftar User
                    </a>
                    <p style="margin-top: 10px; font-size: 14px;">Daftar user baru</p>
                </div>
                <div style="text-align: center;">
                    <a href="<?php echo APP_URL; ?>/api/check-traffic.php" target="_blank" class="btn" style="display: block; padding: 15px; background: #FF9800; color: white; text-decoration: none; border-radius: 8px;">
                        📊 Test API
                    </a>
                    <p style="margin-top: 10px; font-size: 14px;">Test monitoring</p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        async function initCockroachDB() {
            const resultDiv = document.getElementById('init-result');
            resultDiv.innerHTML = '<div class="alert alert-info">⏳ Sedang membuat tabel di CockroachDB...</div>';
            
            try {
                const response = await fetch('api/init-db.php?key=SMKBP<?php echo date('Y'); ?>SECRET');
                const data = await response.json();
                
                if (data.success) {
                    let html = '<div class="alert alert-success">';
                    html += '✅ ' + data.message + '<br>';
                    html += '<strong>Database:</strong> ' + data.database + '<br>';
                    html += '<strong>Host:</strong> ' + data.host + '<br>';
                    html += '<strong>Tabel dibuat:</strong> ' + data.tables_created.join(', ') + '<br>';
                    html += '<strong>Admin:</strong> ' + data.admin_credentials.username + ' / ' + data.admin_credentials.password;
                    html += '</div>';
                    
                    resultDiv.innerHTML = html;
                    
                    // Redirect to login after 3 seconds
                    setTimeout(() => {
                        window.location.href = 'login.php';
                    }, 3000);
                } else {
                    let html = '<div class="alert alert-error">';
                    html += '❌ ' + data.message + '<br>';
                    if (data.connection_info) {
                        html += '<strong>Host:</strong> ' + data.connection_info.host + '<br>';
                        html += '<strong>User:</strong> ' + data.connection_info.user;
                    }
                    html += '</div>';
                    
                    resultDiv.innerHTML = html;
                }
            } catch (error) {
                resultDiv.innerHTML = '<div class="alert alert-error">❌ Gagal menghubungi server: ' + error + '</div>';
            }
        }
    </script>
</body>
</html>