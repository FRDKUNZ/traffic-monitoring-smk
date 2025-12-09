<?php
header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/htb.php';

// Allow CORS for Vercel
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

// Check if manual check
$manual = isset($_GET['manual']) ? true : false;

try {
    $auth = new Auth();
    
    // If not manual check, require authentication
    if (!$manual) {
        $auth->requireAuth();
    }
    
    $htb = new HTBMonitor();
    
    // Check traffic
    $result = $htb->checkThreshold();
    
    // Get recent logs
    $recent_logs = $htb->getTrafficLogs(5);
    
    // Get statistics
    $stats = $htb->getStatistics();
    
    echo json_encode([
        'success' => true,
        'manual_check' => $manual,
        'timestamp' => date('Y-m-d H:i:s'),
        'traffic_data' => $result['traffic_data'],
        'threshold_check' => [
            'status' => $result['status'],
            'threshold_type' => $result['threshold_type'],
            'upload_exceeded' => $result['upload_exceeded'],
            'download_exceeded' => $result['download_exceeded']
        ],
        'settings' => $result['settings'],
        'recent_logs' => $recent_logs,
        'statistics' => $stats,
        'user' => $manual ? null : $auth->getUser()
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => $e->getMessage()
    ]);
}
?>