<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/htb.php';

$auth = new Auth();
$auth->requireAdmin();

$htb = new HTBMonitor();
$user = $auth->getUser();

// Get statistics
$stats = $htb->getStatistics();
$recent_logs = $htb->getTrafficLogs(10);
$notification_logs = $htb->getNotificationLogs(10);
$accuracy_report = $htb->getAccuracyReport(30);

// Get all users
$all_users = $auth->getAllUsers();

// Settings
$settings = $htb->getSettings();

// Check current traffic
$check_result = $htb->checkThreshold();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        :root {
            --primary: #4CAF50;
            --secondary: #2196F3;
            --danger: #f44336;
            --warning: #ff9800;
            --success: #4CAF50;
            --dark: #333;
            --light: #f8f9fa;
        }
        
        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* Admin Header */
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .admin-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .admin-header p {
            opacity: 0.9;
            margin-bottom: 20px;
        }
        
        /* Admin Navigation */
        .admin-nav {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .admin-nav ul {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            list-style: none;
        }
        
        .admin-nav a {
            display: block;
            padding: 12px 25px;
            background: var(--light);
            color: var(--dark);
            text-decoration: none;
            border-radius: 10px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .admin-nav a:hover,
        .admin-nav a.active {
            background: var(--primary);
            color: white;
        }
        
        /* Admin Cards */
        .admin-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .admin-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .admin-card h3 {
            margin-bottom: 20px;
            color: var(--dark);
            border-bottom: 2px solid var(--light);
            padding-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Quick Stats */
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .stat-item {
            text-align: center;
            padding: 15px;
            background: var(--light);
            border-radius: 10px;
        }
        
        .stat-item .number {
            font-size: 24px;
            font-weight: bold;
            color: var(--primary);
        }
        
        .stat-item .label {
            font-size: 14px;
            color: #666;
            margin-top: 5px;
        }
        
        /* Tables */
        .admin-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        .admin-table th {
            background: var(--light);
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
        }
        
        .admin-table td {
            padding: 10px 15px;
            border-bottom: 1px solid #eee;
        }
        
        .admin-table tr:hover {
            background: #f8f9fa;
        }
        
        /* Status Badges */
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-success {
            background: #d4edda;
            color: #155724;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-failed {
            background: #f8d7da;
            color: #721c24;
        }
        
        /* User Roles */
        .role-admin {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .role-user {
            background: #d4edda;
            color: #155724;
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .btn-icon {
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .btn-edit {
            background: var(--secondary);
            color: white;
        }
        
        .btn-delete {
            background: var(--danger);
            color: white;
        }
        
        .btn-view {
            background: var(--primary);
            color: white;
        }
        
        /* System Status */
        .system-status {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-top: 15px;
        }
        
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }
        
        .status-online {
            background: var(--success);
            box-shadow: 0 0 10px var(--success);
        }
        
        .status-warning {
            background: var(--warning);
            box-shadow: 0 0 10px var(--warning);
        }
        
        .status-offline {
            background: var(--danger);
            box-shadow: 0 0 10px var(--danger);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .admin-nav ul {
                flex-direction: column;
            }
            
            .admin-grid {
                grid-template-columns: 1fr;
            }
            
            .quick-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Admin Header -->
        <div class="admin-header">
            <h1>👨‍💼 Admin Dashboard</h1>
            <p><?php echo APP_NAME; ?> - Sistem Monitoring Jaringan</p>
            <div style="display: flex; gap: 20px; align-items: center;">
                <div>
                    <strong>Login sebagai:</strong> <?php echo htmlspecialchars($user['full_name']); ?>
                    <span style="background: rgba(255,255,255,0.2); padding: 3px 10px; border-radius: 20px; font-size: 12px;">
                        Administrator
                    </span>
                </div>
                <div style="margin-left: auto;">
                    <a href="../dashboard.php" style="background: rgba(255,255,255,0.2); color: white; 
                       padding: 8px 20px; border-radius: 8px; text-decoration: none; margin-right: 10px;">
                        Dashboard User
                    </a>
                    <a href="../logout.php" style="background: var(--danger); color: white; 
                       padding: 8px 20px; border-radius: 8px; text-decoration: none;">
                        Logout
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Admin Navigation -->
        <nav class="admin-nav">
            <ul>
                <li><a href="dashboard.php" class="active">🏠 Dashboard</a></li>
                <li><a href="users.php">👥 Kelola User</a></li>
                <li><a href="create_user.php">➕ Buat User</a></li>
                <li><a href="settings.php">⚙️ Pengaturan</a></li>
                <li><a href="logs.php">📋 Log System</a></li>
                <li><a href="notifications.php">📧 Notifikasi</a></li>
                <li><a href="<?php echo APP_URL; ?>/api/check-traffic.php?manual=1" target="_blank">🔄 Cek Traffic</a></li>
            </ul>
        </nav>
        
        <!-- System Overview -->
        <div class="admin-grid">
            <!-- System Status -->
            <div class="admin-card">
                <h3>🚀 Status Sistem</h3>
                <div class="system-status">
                    <span class="status-indicator status-online"></span>
                    <span>Sistem Aktif</span>
                </div>
                <div style="margin-top: 15px;">
                    <table style="width: 100%;">
                        <tr>
                            <td>Status Jaringan:</td>
                            <td>
                                <span class="status-badge status-<?php echo $check_result['status']; ?>">
                                    <?php echo strtoupper($check_result['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td>Interface Aktif:</td>
                            <td><strong><?php echo $check_result['traffic_data']['interface']; ?></strong></td>
                        </tr>
                        <tr>
                            <td>Upload:</td>
                            <td><strong><?php echo $check_result['traffic_data']['upload_speed']; ?> KB/s</strong></td>
                        </tr>
                        <tr>
                            <td>Download:</td>
                            <td><strong><?php echo $check_result['traffic_data']['download_speed']; ?> KB/s</strong></td>
                        </tr>
                        <tr>
                            <td>Waktu Server:</td>
                            <td><strong><?php echo date('Y-m-d H:i:s'); ?></strong></td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <!-- Quick Stats -->
            <div class="admin-card">
                <h3>📊 Statistik Cepat</h3>
                <div class="quick-stats">
                    <div class="stat-item">
                        <div class="number"><?php echo count($all_users); ?></div>
                        <div class="label">Total User</div>
                    </div>
                    <div class="stat-item">
                        <div class="number"><?php echo $stats['total_violations']; ?></div>
                        <div class="label">Pelanggaran</div>
                    </div>
                    <div class="stat-item">
                        <div class="number"><?php echo $stats['accuracy_rate']; ?></div>
                        <div class="label">Akurasi</div>
                    </div>
                    <div class="stat-item">
                        <div class="number"><?php echo $stats['today_violations']; ?></div>
                        <div class="label">Hari Ini</div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Users -->
            <div class="admin-card">
                <h3>👤 User Terbaru</h3>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Bergabung</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $recent_users = array_slice($all_users, 0, 5);
                        foreach ($recent_users as $user): 
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td>
                                <span class="status-badge role-<?php echo $user['role']; ?>">
                                    <?php echo $user['role']; ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/y', strtotime($user['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="text-align: center; margin-top: 15px;">
                    <a href="users.php" style="color: var(--primary); text-decoration: none;">
                        Lihat semua user →
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Recent Traffic Logs -->
        <div class="admin-card" style="margin-bottom: 25px;">
            <h3>📝 Log Traffic Terakhir</h3>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Interface</th>
                        <th>Upload</th>
                        <th>Download</th>
                        <th>Status</th>
                        <th>Pelanggaran</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_logs as $log): ?>
                    <tr>
                        <td><?php echo date('H:i:s', strtotime($log['timestamp'])); ?></td>
                        <td><?php echo htmlspecialchars($log['interface']); ?></td>
                        <td><?php echo $log['upload_speed']; ?> KB/s</td>
                        <td><?php echo $log['download_speed']; ?> KB/s</td>
                        <td>
                            <span class="status-badge status-<?php echo $log['status']; ?>">
                                <?php echo $log['status']; ?>
                            </span>
                        </td>
                        <td><?php echo $log['threshold_type']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Notification Logs -->
        <div class="admin-card" style="margin-bottom: 25px;">
            <h3>📧 Log Notifikasi</h3>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Penerima</th>
                        <th>Subjek</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notification_logs as $log): ?>
                    <tr>
                        <td><?php echo date('H:i:s', strtotime($log['sent_at'])); ?></td>
                        <td><?php echo htmlspecialchars($log['recipient_email']); ?></td>
                        <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                            <?php echo htmlspecialchars($log['subject']); ?>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo $log['status']; ?>">
                                <?php echo $log['status']; ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn-icon btn-view" onclick="viewNotification(<?php echo $log['id']; ?>)">
                                Lihat
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Accuracy Report Summary -->
        <div class="admin-card">
            <h3>📈 Ringkasan Akurasi 30 Hari</h3>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th>Total Pelanggaran</th>
                        <th>Terdeteksi</th>
                        <th>Notifikasi</th>
                        <th>Akurasi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $summary = [
                        'total_violations' => 0,
                        'detected_violations' => 0,
                        'notifications_sent' => 0,
                        'notifications_delivered' => 0
                    ];
                    
                    foreach ($accuracy_report as $report):
                        $summary['total_violations'] += $report['total_violations'];
                        $summary['detected_violations'] += $report['detected_violations'];
                        $summary['notifications_sent'] += $report['notifications_sent'];
                        $summary['notifications_delivered'] += $report['notifications_delivered'];
                    ?>
                    <tr>
                        <td><?php echo date('d/m/Y', strtotime($report['date'])); ?></td>
                        <td><?php echo $report['total_violations']; ?></td>
                        <td><?php echo $report['detected_violations']; ?></td>
                        <td><?php echo $report['notifications_delivered']; ?>/<?php echo $report['notifications_sent']; ?></td>
                        <td><?php echo $report['accuracy_rate']; ?>%</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background: var(--light); font-weight: bold;">
                        <td>TOTAL</td>
                        <td><?php echo $summary['total_violations']; ?></td>
                        <td><?php echo $summary['detected_violations']; ?></td>
                        <td><?php echo $summary['notifications_delivered']; ?>/<?php echo $summary['notifications_sent']; ?></td>
                        <td>
                            <?php 
                            $accuracy = $summary['total_violations'] > 0 
                                ? round(($summary['detected_violations'] / $summary['total_violations']) * 100, 2) 
                                : 0;
                            echo $accuracy . '%';
                            ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
        
        <!-- Quick Actions -->
        <div class="admin-card" style="margin-top: 25px;">
            <h3>⚡ Aksi Admin</h3>
            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                <a href="create_user.php" class="btn-icon btn-edit" style="padding: 10px 20px;">
                    👥 Buat User Baru
                </a>
                <a href="settings.php" class="btn-icon btn-view" style="padding: 10px 20px;">
                    ⚙️ Ubah Pengaturan
                </a>
                <a href="<?php echo APP_URL; ?>/api/send-test-email.php?email=<?php echo urlencode(ADMIN_EMAIL); ?>" 
                   class="btn-icon btn-edit" style="padding: 10px 20px;" target="_blank">
                    📧 Test Email
                </a>
                <a href="<?php echo APP_URL; ?>/api/init-db.php?key=<?php echo API_KEY; ?>" 
                   class="btn-icon btn-delete" style="padding: 10px 20px;" target="_blank"
                   onclick="return confirm('Reset database? Data mungkin hilang!')">
                    🗄️ Reset Database
                </a>
            </div>
        </div>
    </div>
    
    <script>
        function viewNotification(id) {
            alert('Fitur melihat detail notifikasi akan dikembangkan');
            // window.location.href = 'notification_detail.php?id=' + id;
        }
        
        // Auto-refresh dashboard every 60 seconds
        setTimeout(() => {
            window.location.reload();
        }, 60000);
    </script>
</body>
</html>