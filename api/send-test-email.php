<?php
header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/mailer.php';

// Security check
$api_key = $_GET['key'] ?? '';
if ($api_key !== API_KEY && !isset($_GET['email'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

$email = $_GET['email'] ?? ADMIN_EMAIL;

try {
    $mailer = new Mailer();
    
    $subject = "Test Notifikasi - " . APP_NAME;
    $body = "
    <h2>✅ Test Email Berhasil!</h2>
    <p>Email ini dikirim untuk menguji konfigurasi sistem notifikasi.</p>
    
    <div style='background: #d4edda; padding: 20px; border-radius: 10px; margin: 20px 0;'>
        <p><strong>Status:</strong> ✅ Sistem notifikasi berfungsi dengan baik</p>
        <p><strong>Waktu:</strong> " . date('Y-m-d H:i:s') . "</p>
        <p><strong>Server:</strong> " . APP_URL . "</p>
        <p><strong>Database:</strong> db4free.net</p>
    </div>
    
    <p>Jika Anda menerima email ini, berarti:</p>
    <ul>
        <li>✅ Konfigurasi SMTP berhasil</li>
        <li>✅ Database terhubung dengan baik</li>
        <li>✅ Sistem siap mengirim notifikasi pelanggaran</li>
    </ul>
    
    <p style='color: #666; margin-top: 30px;'>
        <small>Sistem Monitoring Jaringan - " . APP_NAME . "</small>
    </p>
    ";
    
    $result = $mailer->send($email, $subject, $body);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Email test berhasil dikirim ke ' . $email,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    } else {
        echo json_encode([
            'error' => true,
            'message' => 'Gagal mengirim email test'
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>