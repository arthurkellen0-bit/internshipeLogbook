<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] != 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user']['student_id'];

// Function to generate weekly summary from daily logs
function generateWeeklySummary($conn, $student_id, $week_number) {
    $sql = "SELECT * FROM logs WHERE student_id = ? AND week_number = ? ORDER BY log_date ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $student_id, $week_number);
    $stmt->execute();
    $logs = $stmt->get_result();
    
    if ($logs->num_rows == 0) return ["content" => "No logs found for this week.", "photos" => ""];
    
    $summary = "Week $week_number Summary\n\n";
    $summary .= "Period: ";
    
    $dates = [];
    $activities = [];
    $lessons = [];
    $suggestions = [];
    $photos = [];
    $total_hours = 0;
    
    while ($log = $logs->fetch_assoc()) {
        $dates[] = $log['log_date'];
        $total_hours += $log['hours_worked'];
        if (!empty($log['activity'])) $activities[] = $log['activity'];
        if (!empty($log['experience_lessons'])) $lessons[] = $log['experience_lessons'];
        if (!empty($log['suggestions'])) $suggestions[] = $log['suggestions'];
        if (!empty($log['photo_path'])) $photos[] = $log['photo_path'];
    }
    
    if (!empty($dates)) {
        $summary .= date('M d', strtotime($dates[0])) . " - " . date('M d, Y', strtotime(end($dates))) . "\n\n";
        $summary .= "Total Hours Worked: " . number_format($total_hours, 1) . " hours\n\n";
    }
    
    $summary .= "ACTIVITIES COMPLETED:\n";
    foreach ($activities as $activity) {
        $summary .= $activity . "\n";
    }
    
    $summary .= "\nKEY LEARNINGS:\n";
    foreach ($lessons as $lesson) {
        $summary .= $lesson . "\n";
    }
    
    $summary .= "\nSUGGESTIONS & IMPROVEMENTS:\n";
    foreach ($suggestions as $suggestion) {
        $summary .= $suggestion . "\n";
    }
    
    return ["content" => $summary, "photos" => json_encode($photos)];
}

// Function to generate monthly summary from weekly reports
function generateMonthlySummary($conn, $student_id, $month) {
    $sql = "SELECT * FROM reports WHERE student_id = ? AND report_type = 'weekly' AND period LIKE ? ORDER BY created_at ASC";
    $monthPattern = "%Week%" . $month . "%";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $student_id, $monthPattern);
    $stmt->execute();
    $reports = $stmt->get_result();
    
    if ($reports->num_rows == 0) return ["content" => "No weekly reports found for this month.", "photos" => ""];
    
    $summary = "Month $month Summary\n\n";
    $summary .= "WEEKLY PROGRESS:\n\n";
    
    $allPhotos = [];
    $weekCount = 1;
    while ($report = $reports->fetch_assoc()) {
        $summary .= "--- Week $weekCount ---\n";
        $summary .= $report['content'] . "\n\n";
        
        if (!empty($report['photos'])) {
            $weekPhotos = json_decode($report['photos'], true);
            if (is_array($weekPhotos)) {
                $allPhotos = array_merge($allPhotos, $weekPhotos);
            }
        }
        $weekCount++;
    }
    
    $summary .= "\nMONTHLY OVERVIEW:\n";
    $summary .= "This month consisted of " . ($weekCount - 1) . " weeks of internship activities.\n";
    $summary .= "Key achievements and learnings have been documented in the weekly summaries above.\n";
    
    return ["content" => $summary, "photos" => json_encode($allPhotos)];
}

// Function to generate final report from monthly summaries
function generateFinalReport($conn, $student_id) {
    $sql = "SELECT * FROM reports WHERE student_id = ? AND report_type = 'monthly' ORDER BY created_at ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $reports = $stmt->get_result();
    
    if ($reports->num_rows == 0) return ["content" => "No monthly reports found to generate final report.", "photos" => ""];
    
    $summary = "INTERNSHIP FINAL REPORT\n\n";
    $summary .= "Student: " . $_SESSION['user']['name'] . "\n";
    $summary .= "Generated: " . date('F d, Y') . "\n\n";
    $summary .= "========================================\n\n";
    
    $allPhotos = [];
    $monthCount = 1;
    while ($report = $reports->fetch_assoc()) {
        $summary .= "MONTH $monthCount\n";
        $summary .= "========================================\n";
        $summary .= $report['content'] . "\n\n";
        
        if (!empty($report['photos'])) {
            $monthPhotos = json_decode($report['photos'], true);
            if (is_array($monthPhotos)) {
                $allPhotos = array_merge($allPhotos, $monthPhotos);
            }
        }
        $monthCount++;
    }
    
    $summary .= "\nINTERNSHIP CONCLUSION:\n";
    $summary .= "This internship spanned " . ($monthCount - 1) . " month(s) with comprehensive daily logging,\n";
    $summary .= "weekly summaries, and monthly progress reports as documented above.\n";
    $summary .= "\nTotal photos attached: " . count($allPhotos) . "\n";
    
    return ["content" => $summary, "photos" => json_encode($allPhotos)];
}

// --- AUTO-GENERATION ENGINE ---
// This logic automatically runs to reconcile logs into reports

// 1. Auto-Generate Missing Weekly Reports for LOCKED weeks
$locked_weeks_query = $conn->prepare("SELECT week_number FROM student_locked_weeks WHERE student_id = ?");
$locked_weeks_query->bind_param("i", $student_id);
$locked_weeks_query->execute();
$locked_weeks_result = $locked_weeks_query->get_result();

while ($row = $locked_weeks_result->fetch_assoc()) {
    $w = $row['week_number'];
    $period_label = "Week $w";
    
    // Check if this weekly report already exists for the locked week
    $check = $conn->prepare("SELECT report_id FROM reports WHERE student_id = ? AND report_type = 'weekly' AND period = ?");
    $check->bind_param("is", $student_id, $period_label);
    $check->execute();
    if ($check->get_result()->num_rows == 0) {
        // Ensure there are actual logs for this locked week before generating
        $has_logs_sql = "SELECT COUNT(*) FROM logs WHERE student_id = ? AND week_number = ?";
        $has_logs_stmt = $conn->prepare($has_logs_sql);
        $has_logs_stmt->bind_param("ii", $student_id, $w);
        $has_logs_stmt->execute();
        if ($has_logs_stmt->get_result()->fetch_row()[0] > 0) {
            // Generate and save
            $res = generateWeeklySummary($conn, $student_id, $w);
            $ins = $conn->prepare("INSERT INTO reports (student_id, report_type, period, content, photos) VALUES (?, 'weekly', ?, ?, ?)");
            $ins->bind_param("isss", $student_id, $period_label, $res['content'], $res['photos']);
            $ins->execute();
        }
    }
}

// 2. Auto-Generate Monthly Reports (Triggered every 4 weeks)
$weekly_count_query = $conn->prepare("SELECT COUNT(*) as total FROM reports WHERE student_id = ? AND report_type = 'weekly'");
$weekly_count_query->bind_param("i", $student_id);
$weekly_count_query->execute();
$weekly_total = $weekly_count_query->get_result()->fetch_assoc()['total'];

if ($weekly_total >= 4) {
    $months_to_generate = floor($weekly_total / 4);
    for ($m = 1; $m <= $months_to_generate; $m++) {
        $period_label = "Month $m";
        $check = $conn->prepare("SELECT report_id FROM reports WHERE student_id = ? AND report_type = 'monthly' AND period = ?");
        $check->bind_param("is", $student_id, $period_label);
        $check->execute();
        if ($check->get_result()->num_rows == 0) {
            $res = generateMonthlySummary($conn, $student_id, $m);
            if (strpos($res['content'], "No weekly reports found") === false) {
                $ins = $conn->prepare("INSERT INTO reports (student_id, report_type, period, content, photos) VALUES (?, 'monthly', ?, ?, ?)");
                $ins->bind_param("isss", $student_id, $period_label, $res['content'], $res['photos']);
                $ins->execute();
            }
        }
    }
}

// 3. Auto-Generate Final Report (Triggered after 3 months / 12 weeks)
if ($weekly_total >= 12) {
    $period_label = "Final Report";
    $check = $conn->prepare("SELECT report_id FROM reports WHERE student_id = ? AND report_type = 'final'");
    $check->bind_param("i", $student_id);
    $check->execute();
    if ($check->get_result()->num_rows == 0) {
        $res = generateFinalReport($conn, $student_id);
        if (strpos($res['content'], "No monthly reports found") === false) {
            $ins = $conn->prepare("INSERT INTO reports (student_id, report_type, period, content, photos) VALUES (?, 'final', ?, ?, ?)");
            $ins->bind_param("isss", $student_id, $period_label, $res['content'], $res['photos']);
            $ins->execute();
        }
    }
}
// --- END AUTO-GENERATION ENGINE ---


// Handle auto-generate request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['auto_generate'])) {
    $report_type = $_POST['report_type'];
    $content = '';
    $period = '';
    $photos = '';
    
    if ($report_type == 'weekly') {
        $week_number = $_POST['week_number'];
        $period = "Week $week_number";
        $result = generateWeeklySummary($conn, $student_id, $week_number);
        $content = $result['content'];
        $photos = $result['photos'];
    } elseif ($report_type == 'monthly') {
        $month = $_POST['month_number'];
        $period = "Month $month";
        $result = generateMonthlySummary($conn, $student_id, $month);
        $content = $result['content'];
        $photos = $result['photos'];
    } elseif ($report_type == 'final') {
        $period = "Final Report";
        $result = generateFinalReport($conn, $student_id);
        $content = $result['content'];
        $photos = $result['photos'];
    }
    
    // Save the generated report
    $sql = "INSERT INTO reports (student_id, report_type, period, content, photos) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issss", $student_id, $report_type, $period, $content, $photos);
    
    if ($stmt->execute()) {
        $success = "Report auto-generated and submitted successfully!";
    } else {
        $error = "Error submitting report.";
    }
}

// Handle report submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_report'])) {
    $report_type = $_POST['report_type'];
    $period = isset($_POST['period']) ? $_POST['period'] : '';
    $content = $_POST['content'];
    
    $sql = "INSERT INTO reports (student_id, report_type, period, content) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isss", $student_id, $report_type, $period, $content);
    
    if ($stmt->execute()) {
        $success = "Report submitted successfully!";
    } else {
        $error = "Error submitting report.";
    }
}

// Get all reports
$sql = "SELECT * FROM reports WHERE student_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$reports = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reports | eLogbook</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .dashboard {
            width: 1000px;
            max-width: 95%;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        table th, table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        table th {
            background: #007bff;
            color: white;
        }
        .form-group {
            margin: 15px 0;
            text-align: left;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 12px;
        }
        .status-pending { background: #ffc107; color: #000; }
        .status-approved { background: #28a745; color: #fff; }
        .status-rejected { background: #dc3545; color: #fff; }
        .status-needs_info { background: #17a2b8; color: #fff; }
        .report-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
<div class="dashboard">
    <h2>Internship Reports</h2>
    
    <?php if (isset($success)) echo "<p style='color: green;'>$success</p>"; ?>
    <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>

    <p style="background: #e7f3ff; padding: 10px; border-radius: 5px; color: #0056b3; font-size: 0.9rem;">
        ✨ <strong>Smart Sync:</strong> Your weekly and monthly summaries are automatically compiled once you lock a week's logs.
    </p>
    
    <hr style="margin: 30px 0;">
    
    <div class="report-form">
        <h3>Or Submit Manual Report</h3>
        <form method="POST">
            <div class="form-group">
                <label>Report Type:</label>
                <select name="report_type" id="report_type" required onchange="togglePeriod()">
                    <option value="">Select Type</option>
                    <option value="weekly">Weekly Summary</option>
                    <option value="monthly">Monthly Summary</option>
                    <option value="final">Final Report</option>
                </select>
            </div>
            
            <div class="form-group" id="period_field" style="display:none;">
                <label>Period: <small>(e.g., Week 1, Month 1)</small></label>
                <input type="text" name="period" id="period" placeholder="Week 1" style="width: 200px;">
            </div>
            
            <div class="form-group">
                <label>Report Content:</label>
                <textarea name="content" rows="10" required style="width: 95%;" placeholder="Enter your detailed report here..."></textarea>
            </div>
            
            <button type="submit" name="submit_report">Submit Report</button>
        </form>
    </div>
    
    <h3>Submitted Reports</h3>
    <?php if ($reports->num_rows > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Type</th>
                <th>Period</th>
                <th>Submitted</th>
                <th>Status</th>
                <th>Supervisor Feedback</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($report = $reports->fetch_assoc()): ?>
            <tr>
                <td><?php 
                    $types = ['weekly' => 'Weekly Summary', 'monthly' => 'Monthly Summary', 'final' => 'Final Report'];
                    echo $types[$report['report_type']]; 
                ?></td>
                <td><?php echo htmlspecialchars($report['period']); ?></td>
                <td><?php echo date('Y-m-d', strtotime($report['created_at'])); ?></td>
                <td>
                    <span class="status-badge status-<?php echo $report['status']; ?>">
                        <?php 
                        $statusLabels = [
                            'pending' => 'Pending',
                            'approved' => 'Approved',
                            'rejected' => 'Rejected',
                            'needs_info' => 'Needs Info'
                        ];
                        echo $statusLabels[$report['status']];
                        ?>
                    </span>
                </td>
                <td>
                    <?php if (!empty($report['supervisor_comments'])): ?>
                        <div style="background: #f8f9fa; padding: 8px; border-radius: 4px;">
                            <?php echo nl2br(htmlspecialchars($report['supervisor_comments'])); ?>
                        </div>
                    <?php else: ?>
                        <span style="color: #999;">No feedback yet</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="view_report.php?id=<?php echo $report['report_id']; ?>" class="btn" style="font-size:12px; padding:5px 10px;">View</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p>No reports submitted yet.</p>
    <?php endif; ?>
    
    <a href="dashboard.php" class="btn">Back to Dashboard</a>
</div>

<script>
function togglePeriod() {
    var type = document.getElementById('report_type').value;
    var periodField = document.getElementById('period_field');
    var periodInput = document.getElementById('period');
    
    if (type === 'weekly' || type === 'monthly') {
        periodField.style.display = 'block';
        periodInput.required = true;
    } else {
        periodField.style.display = 'none';
        periodInput.required = false;
    }
}

function toggleAutoGenFields() {
    var type = document.getElementById('auto_report_type').value;
    var weekField = document.getElementById('week_field');
    var monthField = document.getElementById('month_field');
    var weekInput = document.getElementById('week_number');
    var monthInput = document.getElementById('month_number');
    
    // Hide all fields first
    weekField.style.display = 'none';
    monthField.style.display = 'none';
    weekInput.required = false;
    monthInput.required = false;
    
    if (type === 'weekly') {
        weekField.style.display = 'block';
        weekInput.required = true;
    } else if (type === 'monthly') {
        monthField.style.display = 'block';
        monthInput.required = true;
    }
}
</script>
</body>
</html>
