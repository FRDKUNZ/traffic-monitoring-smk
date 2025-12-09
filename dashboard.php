<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/htb.php';

$auth = new Auth();
$auth->requireAuth();

$htb = new HTBMonitor();

// Check current traffic
$check_result = $htb->checkThreshold();

// Get statistics
$stats = $htb->getStatistics();
$recent_logs = $htb->getTrafficLogs(10);
$accuracy_report = $htb->getAccuracyReport(7);

// Settings
$settings = $htb->getSettings();

// User info
$user = $auth->getUser();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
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
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* Header */
        .header {
            background: white;
            border-radius: 15px;
            padding: 20px 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo h1 {
            color: var(--primary);
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .logo p {
            color: #666;
            font-size: 14px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-details {
            text-align: right;
        }
        
        .user-details .name {
            font-weight: 600;
            color: var(--dark);
        }
        
        .user-details .role {
            font-size: 14px;
            color: #666;
            background: var(--light);
            padding: 3px 10px;
            border-radius: 20px;
            display: inline-block;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: #3d8b40;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(76, 175, 80, 0.3);
        }
        
        .btn-secondary {
            background: var(--secondary);
            color: white;
        }
        
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card .icon {
            font-size: 40px;
            margin-bottom: 15px;
        }
        
        .stat-card .value {
            font-size: 32px;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .stat-card .label {
            color: #666;
            font-size: 14px;
        }
        
        /* Status Badges */
        .status-badge {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
        }
        
        .status-normal {
            background: #d4edda;
            color: #155724;
        }
        
        .status-warning {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-critical {
            background: #f8d7da;
            color: #721c24;
        }
        
        /* Tables */
        .table-container {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .table-container h3 {
            margin-bottom: 20px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table th {
            background: var(--light);
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 2px solid #dee2e6;
        }
        
        table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }
        
        table tr:hover {
            background: #f8f9fa;
        }
        
        /* Traffic Status */
        .traffic-status {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .traffic-item {
            flex: 1;
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .traffic-item .speed {
            font-size: 36px;
            font-weight: bold;
            margin: 15px 0;
        }
        
        .traffic-item .threshold {
            color: #666;
            font-size: 14px;
        }
        
        /* Charts */
        .chart-container {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        /* Footer */
        .footer {
            text-align: center;
            padding: 20px;
            color: #666;
            font-size: 14px;
            border-top: 1px solid #eee;
            margin-top: 40px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                text-align: center;
                gap: 20px;
            }
            
            .user-info {
                flex-direction: column;
            }
            
            .user-details {
                text-align: center;
            }
            
            .traffic-status {
                flex-direction: column;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <header class="header">
            <div class="logo">
                <h1><?php echo APP_NAME; ?></h1>
                <p>Sistem Monitoring Jaringan dengan HTB</p>
            </div>
            
            <div class="user-info">
                <div class="user-details">
                    <div class="name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                    <div class="role"><?php echo $user['role'] === 'admin' ? 'Administrator' : 'Pengguna'; ?></div>
                </div>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </header>
        
        <!-- Current Status -->
        <div class="traffic-status">
            <div class="traffic-item">
                <div class="icon">📤</div>
                <div class="speed <?php echo $check_result['upload_exceeded'] ? 'status-critical' : 'status-normal'; ?>">
                    <?php echo $check_result['traffic_data']['upload_speed']; ?> KB/s
                </div>
                <div class="threshold">
                    Threshold: <?php echo $check_result['upload_threshold']; ?> KB/s
                </div>
                <div class="label">Upload Speed</div>
            </div>
            
            <div class="traffic-item">
                <div class="icon">📥</div>
                <div class="speed <?php echo $check_result['download_exceeded'] ? 'status-critical' : 'status-normal'; ?>">
                    <?php echo $check_result['traffic_data']['download_speed']; ?> KB/s
                </div>
                <div class="threshold">
                    Threshold: <?php echo $check_result['download_threshold']; ?> KB/s
                </div>
                <div class="label">Download Speed</div>
            </div>
            
            <div class="traffic-item">
                <div class="icon">📊</div>
                <div class="speed">
                    <span class="status-badge status-<?php echo $check_result['status']; ?>">
                        <?php echo strtoupper($check_result['status']); ?>
                    </span>
                </div>
                <div class="threshold">
                    Interface: <?php echo $check_result['traffic_data']['interface']; ?>
                </div>
                <div class="label">Status Jaringan</div>
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="icon">📈</div>
                <div class="value"><?php echo $stats['accuracy_rate']; ?></div>
                <div class="label">Tingkat Akurasi</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">⚠️</div>
                <div class="value"><?php echo $stats['today_violations']; ?></div>
                <div class="label">Pelanggaran Hari Ini</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">⏱️</div>
                <div class="value"><?php echo $stats['avg_response_time']; ?></div>
                <div class="label">Waktu Respon Rata-rata</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">🔧</div>
                <div class="value"><?php echo $stats['problem_interface']['interface'] ?? 'N/A'; ?></div>
                <div class="label">Interface Paling Bermasalah</div>
            </div>
        </div>
        
        <!-- Recent Traffic Logs -->
        <div class="table-container">
            <h3>📝 Riwayat Traffic Terakhir</h3>
            <table>
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Interface</th>
                        <th>Upload (KB/s)</th>
                        <th>Download (KB/s)</th>
                        <th>Status</th>
                        <th>Pelanggaran</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_logs as $log): ?>
                    <tr>
                        <td><?php echo date('H:i:s', strtotime($log['timestamp'])); ?></td>
                        <td><?php echo htmlspecialchars($log['interface']); ?></td>
                        <td><?php echo $log['upload_speed']; ?></td>
                        <td><?php echo $log['download_speed']; ?></td>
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
        
        <!-- Accuracy Report -->
        <div class="table-container">
            <h3>📊 Laporan Akurasi 7 Hari Terakhir</h3>
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Total Pelanggaran</th>
                        <th>Terdeteksi</th>
                        <th>Notifikasi Terkirim</h