<?php
require_once 'config.php';
require_once 'database.php';
require_once 'mailer.php';

class HTBMonitor {
    private $db;
    private $mailer;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->mailer = new Mailer();
    }
    
    /**
     * Get current HTB settings
     */
    public function getSettings() {
        $conn = $this->db->getConnection();
        
        $result = $conn->query("SELECT * FROM htb_settings LIMIT 1");
        if ($result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        // Return defaults if no settings found
        return [
            'upload_threshold' => UPLOAD_THRESHOLD,
            'download_threshold' => DOWNLOAD_THRESHOLD,
            'check_interval' => CHECK_INTERVAL,
            'email_notifications' => true,
            'auto_mitigation' => false
        ];
    }
    
    /**
     * Update HTB settings
     */
    public function updateSettings($settings) {
        $conn = $this->db->getConnection();
        
        $stmt = $conn->prepare("UPDATE htb_settings SET 
                               upload_threshold = ?, 
                               download_threshold = ?, 
                               check_interval = ?, 
                               email_notifications = ?, 
                               auto_mitigation = ?,
                               updated_by = ?");
        
        $updated_by = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
        
        $stmt->bind_param("ddiiii", 
            $settings['upload_threshold'],
            $settings['download_threshold'],
            $settings['check_interval'],
            $settings['email_notifications'],
            $settings['auto_mitigation'],
            $updated_by
        );
        
        return $stmt->execute();
    }
    
    /**
     * Simulate network traffic data (in real implementation, this would come from router)
     */
    public function getTrafficData() {
        // Simulate traffic data from different interfaces
        $interfaces = [
            'eth0' => 'Ethernet Main',
            'eth1' => 'Ethernet Backup',
            'wlan0' => 'WiFi Access Point',
            'vlan10' => 'VLAN Siswa',
            'vlan20' => 'VLAN Guru',
            'vlan30' => 'VLAN Administrasi'
        ];
        
        $interface = array_rand($interfaces);
        $interface_name = $interfaces[$interface];
        
        // Generate realistic traffic data
        $upload_speed = mt_rand(500, 3500) / 1.0; // KB/s
        $download_speed = mt_rand(1000, 6000) / 1.0; // KB/s
        $total_usage = ($upload_speed + $download_speed) * mt_rand(100, 1000) / 100;
        
        return [
            'interface' => $interface,
            'interface_name' => $interface_name,
            'upload_speed' => round($upload_speed, 2),
            'download_speed' => round($download_speed, 2),
            'total_usage' => round($total_usage, 2),
            'timestamp' => date('Y-m-d H:i:s'),
            'packet_loss' => mt_rand(0, 5) / 100, // 0-5% packet loss
            'latency' => mt_rand(1, 100) // 1-100ms latency
        ];
    }
    
    /**
     * Check traffic against thresholds
     */
    public function checkThreshold($traffic_data = null) {
        if (!$traffic_data) {
            $traffic_data = $this->getTrafficData();
        }
        
        $settings = $this->getSettings();
        
        $threshold_type = 'none';
        $status = 'normal';
        
        $upload_exceeded = $traffic_data['upload_speed'] > $settings['upload_threshold'];
        $download_exceeded = $traffic_data['download_speed'] > $settings['download_threshold'];
        
        if ($upload_exceeded && $download_exceeded) {
            $threshold_type = 'both';
            $status = 'critical';
        } elseif ($upload_exceeded) {
            $threshold_type = 'upload';
            $status = 'warning';
        } elseif ($download_exceeded) {
            $threshold_type = 'download';
            $status = 'warning';
        }
        
        // Save to database
        $log_id = $this->saveTrafficLog($traffic_data, $threshold_type, $status);
        
        // Send notification if threshold exceeded
        if ($status !== 'normal' && $settings['email_notifications']) {
            $this->sendNotification($traffic_data, $threshold_type, $status);
            
            // Update accuracy analysis
            $this->updateAccuracyAnalysis($threshold_type, $status);
        }
        
        return [
            'log_id' => $log_id,
            'traffic_data' => $traffic_data,
            'threshold_type' => $threshold_type,
            'status' => $status,
            'settings' => $settings,
            'upload_exceeded' => $upload_exceeded,
            'download_exceeded' => $download_exceeded,
            'upload_threshold' => $settings['upload_threshold'],
            'download_threshold' => $settings['download_threshold']
        ];
    }
    
    /**
     * Save traffic log to database
     */
    private function saveTrafficLog($data, $threshold_type, $status) {
        $conn = $this->db->getConnection();
        
        $stmt = $conn->prepare("INSERT INTO traffic_logs 
                               (interface, upload_speed, download_speed, total_usage, 
                                threshold_type, status) 
                               VALUES (?, ?, ?, ?, ?, ?)");
        
        $stmt->bind_param("sdddss", 
            $data['interface'],
            $data['upload_speed'],
            $data['download_speed'],
            $data['total_usage'],
            $threshold_type,
            $status
        );
        
        $stmt->execute();
        
        return $conn->insert_id;
    }
    
    /**
     * Send notification email
     */
    private function sendNotification($traffic_data, $threshold_type, $status) {
        return $this->mailer->sendThresholdAlert($traffic_data, $threshold_type, $status);
    }
    
    /**
     * Update accuracy analysis
     */
    private function updateAccuracyAnalysis($threshold_type, $status) {
        $conn = $this->db->getConnection();
        $today = date('Y-m-d');
        
        // Check if record exists for today
        $result = $conn->query("SELECT id FROM accuracy_analysis WHERE date = '$today'");
        
        if ($result->num_rows > 0) {
            // Update existing record
            $conn->query("UPDATE accuracy_analysis SET 
                         total_violations = total_violations + 1,
                         detected_violations = detected_violations + 1,
                         notifications_sent = notifications_sent + 1,
                         notifications_delivered = notifications_delivered + 1
                         WHERE date = '$today'");
        } else {
            // Insert new record
            $conn->query("INSERT INTO accuracy_analysis 
                         (date, total_violations, detected_violations, 
                          notifications_sent, notifications_delivered, accuracy_rate) 
                         VALUES ('$today', 1, 1, 1, 1, 100.00)");
        }
    }
    
    /**
     * Get traffic logs
     */
    public function getTrafficLogs($limit = 50, $interface = null, $status = null) {
        $conn = $this->db->getConnection();
        
        $where = [];
        $params = [];
        $types = "";
        
        if ($interface) {
            $where[] = "interface = ?";
            $params[] = $interface;
            $types .= "s";
        }
        
        if ($status) {
            $where[] = "status = ?";
            $params[] = $status;
            $types .= "s";
        }
        
        $where_clause = $where ? "WHERE " . implode(" AND ", $where) : "";
        
        $sql = "SELECT * FROM traffic_logs 
                $where_clause 
                ORDER BY timestamp DESC 
                LIMIT ?";
        
        $params[] = $limit;
        $types .= "i";
        
        $stmt = $conn->prepare($sql);
        if ($params) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        $logs = [];
        while ($row = $result->fetch_assoc()) {
            $logs[] = $row;
        }
        
        return $logs;
    }
    
    /**
     * Get statistics
     */
    public function getStatistics($days = 7) {
        $conn = $this->db->getConnection();
        
        $stats = [];
        
        // Total violations
        $result = $conn->query("SELECT COUNT(*) as total FROM traffic_logs WHERE status != 'normal'");
        $stats['total_violations'] = $result->fetch_assoc()['total'];
        
        // Today's violations
        $result = $conn->query("SELECT COUNT(*) as today FROM traffic_logs 
                               WHERE status != 'normal' AND DATE(timestamp) = CURDATE()");
        $stats['today_violations'] = $result->fetch_assoc()['today'];
        
        // Most problematic interface
        $result = $conn->query("SELECT interface, COUNT(*) as count 
                               FROM traffic_logs 
                               WHERE status != 'normal' 
                               GROUP BY interface 
                               ORDER BY count DESC 
                               LIMIT 1");
        $stats['problem_interface'] = $result->fetch_assoc();
        
        // Average response time (simulated)
        $stats['avg_response_time'] = mt_rand(5, 30) . ' seconds';
        
        // Accuracy rate from accuracy_analysis
        $result = $conn->query("SELECT AVG(accuracy_rate) as avg_accuracy 
                               FROM accuracy_analysis 
                               WHERE date >= DATE_SUB(CURDATE(), INTERVAL $days DAY)");
        $accuracy = $result->fetch_assoc()['avg_accuracy'];
        $stats['accuracy_rate'] = $accuracy ? round($accuracy, 2) . '%' : 'N/A';
        
        return $stats;
    }
    
    /**
     * Get accuracy report
     */
    public function getAccuracyReport($days = 30) {
        $conn = $this->db->getConnection();
        
        $result = $conn->query("
            SELECT 
                date,
                total_violations,
                detected_violations,
                notifications_sent,
                notifications_delivered,
                accuracy_rate,
                response_time_avg,
                ROUND((detected_violations / NULLIF(total_violations, 0)) * 100, 2) as detection_rate,
                ROUND((notifications_delivered / NULLIF(notifications_sent, 0)) * 100, 2) as delivery_rate
            FROM accuracy_analysis
            WHERE date >= DATE_SUB(CURDATE(), INTERVAL $days DAY)
            ORDER BY date DESC
        ");
        
        $report = [];
        while ($row = $result->fetch_assoc()) {
            $report[] = $row;
        }
        
        return $report;
    }
    
    /**
     * Get notification logs
     */
    public function getNotificationLogs($limit = 50) {
        $conn = $this->db->getConnection();
        
        $result = $conn->query("
            SELECT nl.*, u.username, u.full_name
            FROM notification_logs nl
            LEFT JOIN users u ON nl.user_id = u.id
            ORDER BY nl.sent_at DESC
            LIMIT $limit
        ");
        
        $logs = [];
        while ($row = $result->fetch_assoc()) {
            $logs[] = $row;
        }
        
        return $logs;
    }
    
    /**
     * Test email notification
     */
    public function testNotification($email) {
        $subject = "Test Notifikasi - " . APP_NAME;
        
        $body = "
        <h2>📧 Test Notifikasi Email</h2>
        <p>Email ini dikirim untuk menguji konfigurasi notifikasi sistem monitoring jaringan.</p>
        
        <div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 15px 0;'>
            <p><strong>Status:</strong> ✅ Konfigurasi email berhasil</p>
            <p><strong>Waktu:</strong> " . date('Y-m-d H:i:s') . "</p>
            <p><strong>Sistem:</strong> " . APP_NAME . "</p>
        </div>
        
        <p>Jika Anda menerima email ini, berarti sistem notifikasi sudah berfungsi dengan baik.</p>
        ";
        
        return $this->mailer->send($email, $subject, $body);
    }
}
?>