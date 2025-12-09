<?php
header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/database.php';

// Security check
$api_key = $_GET['key'] ?? '';
if ($api_key !== API_KEY) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

try {
    $db = Database::getInstance();
    
    // Create tables
    $db->createTables();
    
    // Test query
    $result = $db->fetchAll("SELECT COUNT(*) as user_count FROM users");
    $user_count = $result[0]['user_count'] ?? 0;
    
    // Get tables list
    $tables = $db->fetchAll("
        SELECT table_name 
        FROM information_schema.tables 
        WHERE table_schema = 'public' 
        ORDER BY table_name
    ");
    
    $table_names = array_column($tables, 'table_name');
    
    echo json_encode([
        'success' => true,
        'message' => 'CockroachDB berhasil diinisialisasi!',
        'database' => DB_NAME,
        'host' => DB_HOST,
        'tables_created' => $table_names,
        'user_count' => $user_count,
        'admin_credentials' => [
            'username' => 'admin',
            'password' => 'admin123',
            'email' => ADMIN_EMAIL
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => 'Gagal menginisialisasi CockroachDB: ' . $e->getMessage(),
        'connection_info' => [
            'host' => DB_HOST,
            'port' => DB_PORT,
            'database' => DB_NAME,
            'user' => DB_USER
        ]
    ]);
}
?>