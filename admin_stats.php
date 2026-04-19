<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Fetch General Totals
$totals_query = "SELECT 
    (SELECT COUNT(*) FROM students) as total_students,
    (SELECT COUNT(*) FROM supervisors) as total_supervisors,
    (SELECT COUNT(*) FROM logs) as total_logs,
    (SELECT COUNT(*) FROM reports) as total_reports";
$totals = $conn->query($totals_query)->fetch_assoc();

// Fetch Log Status Breakdown
$log_stats = $conn->query("SELECT status, COUNT(*) as count FROM logs GROUP BY status");

// Fetch Report Status Breakdown
$report_stats = $conn->query("SELECT status, COUNT(*) as count FROM reports GROUP BY status");

// Fetch Top Active Students (by log count)
$active_students = $conn->query("
    SELECT s.name, s.university, COUNT(l.log_id) as log_count 
    FROM students s 
    LEFT JOIN logs l ON s.student_id = l.student_id 
    GROUP BY s.student_id 
    ORDER BY log_count DESC 
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>System Statistics | Admin</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .dashboard { width: 1000px; max-width: 95%; }
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
            gap: 20px; 
            margin-bottom: 40px; 
        }
        .stat-card { 
            background: #f8f9fa; 
            padding: 20px; 
            border-radius: 12px; 
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border-top: 4px solid #667eea;
        }
        .stat-card h3 { margin: 0; font-size: 0.9rem; color: #666; text-transform: uppercase; }
        .stat-card .number { font-size: 2rem; font-weight: bold; color: #333; margin-top: 10px; }
        
        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            text-align: left;
        }
        .chart-box { background: white; padding: 20px; border: 1px solid #eee; border-radius: 10px; }
        table { font-size: 14px; }
        @media (max-width: 768px) { .details-grid { grid-template-columns: 1fr; } }

        /* Print-specific formatting to simulate PDF layout */
        @media print {
            body { 
                background: white !important; 
                padding: 0;
                margin: 0;
            }
            .dashboard { 
                width: 100% !important; 
                max-width: 100% !important; 
                box-shadow: none !important; 
                padding: 0 !important;
                margin: 0 !important;
                animation: none !important;
            }
            .no-print { display: none !important; }
            .stat-card {
                break-inside: avoid;
                border: 1px solid #ccc !important;
                background: white !important;
                box-shadow: none !important;
            }
            .chart-box {
                break-inside: avoid;
                border: 1px solid #ccc !important;
            }
            .print-header { display: block !important; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 10px; text-align: left; }
        }
        .print-header { display: none; }
    </style>
</head>
<body>
<div class="dashboard">
    <div class="print-header">
        <h2>Internship Logbook System - Admin Summary Report</h2>
        <p>Generated on: <?php echo date('F d, Y - H:i:s'); ?></p>
    </div>
    <h2>System Usage Statistics</h2>
    <p style="margin-bottom: 30px;">Real-time overview of the Internship Logbook activity.</p>

    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Students</h3>
            <div class="number"><?php echo $totals['total_students']; ?></div>
        </div>
        <div class="stat-card">
            <h3>Supervisors</h3>
            <div class="number"><?php echo $totals['total_supervisors']; ?></div>
        </div>
        <div class="stat-card">
            <h3>Daily Logs</h3>
            <div class="number"><?php echo $totals['total_logs']; ?></div>
        </div>
        <div class="stat-card">
            <h3>Reports</h3>
            <div class="number"><?php echo $totals['total_reports']; ?></div>
        </div>
    </div>

    <div class="details-grid">
        <div class="chart-box">
            <h3>Logs by Status</h3>
            <table>
                <tr><th>Status</th><th>Count</th></tr>
                <?php while($row = $log_stats->fetch_assoc()): ?>
                <tr>
                    <td><?php echo ucfirst($row['status']); ?></td>
                    <td><?php echo $row['count']; ?></td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>

        <div class="chart-box">
            <h3>Reports by Status</h3>
            <table>
                <tr><th>Status</th><th>Count</th></tr>
                <?php while($row = $report_stats->fetch_assoc()): ?>
                <tr>
                    <td><?php echo ucfirst($row['status']); ?></td>
                    <td><?php echo $row['count']; ?></td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>

    <div class="chart-box" style="margin-top: 30px; text-align: left;">
        <h3>Most Active Students</h3>
        <table>
            <tr><th>Student Name</th><th>University</th><th>Total Logs Submitted</th></tr>
            <?php while($row = $active_students->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['name']); ?></td>
                <td><?php echo htmlspecialchars($row['university']); ?></td>
                <td><strong><?php echo $row['log_count']; ?></strong></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <div class="no-print" style="margin-top: 30px; display: flex; gap: 15px;">
        <a href="dashboard.php" class="btn" style="flex: 1;">Back to Dashboard</a>
        <button onclick="window.print()" class="btn" style="background: #28a745; flex: 1; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.4);">Download PDF Report</button>
    </div>
</div>
</body>
</html>