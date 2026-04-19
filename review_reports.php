<?php
require 'db_connect.php';
require 'notifications.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] != 'supervisor') {
    header("Location: login.php");
    exit();
}

$supervisor_id = $_SESSION['user']['supervisor_id'];

// Handle report review
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_report'])) {
    $report_id = $_POST['report_id'];
    $status = isset($_POST['status']) ? $_POST['status'] : 'pending';
    $comments = isset($_POST['comments']) ? $_POST['comments'] : '';
    $marks = isset($_POST['marks']) ? (int)$_POST['marks'] : 0;
    
    $sql = "UPDATE reports SET supervisor_id = ?, status = ?, supervisor_comments = ?, supervisor_marks = ? WHERE report_id = ?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("issii", $supervisor_id, $status, $comments, $marks, $report_id);
        
        if ($stmt->execute()) {
            $success = "Report reviewed successfully!";
            
            if ($marks > 0) {
                $data_stmt = $conn->prepare("SELECT r.student_id, r.report_type, r.period, s.name FROM reports r JOIN students s ON r.student_id = s.student_id WHERE r.report_id = ?");
                $data_stmt->bind_param("i", $report_id);
                $data_stmt->execute();
                $student_data = $data_stmt->get_result()->fetch_assoc();

                if ($student_data) {
                    $msg = "Hello " . $student_data['name'] . ",\n\nYour academic supervisor has reviewed your " . $student_data['report_type'] . " report (" . $student_data['period'] . ") and awarded " . $marks . " marks.\n\nCheck your dashboard for details.";
                    sendStudentNotification($conn, $student_data['student_id'], "Report Marks Awarded - eLogbook", $msg);
                }
            }
        } else {
            $error = "Error updating report.";
        }
    }
}

// Get all reports
$sql = "SELECT r.*, s.name as student_name, s.email as student_email, s.course, s.university, s.internship_organisation 
        FROM reports r 
        JOIN students s ON r.student_id = s.student_id 
        WHERE s.supervisor_id = ?
        ORDER BY r.created_at DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("SQL Preparation Error: " . $conn->error . ". Please check if the 'internship_organisation' column exists in your students table.");
}

$stmt->bind_param("i", $supervisor_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Reports | eLogbook</title>
    <link rel="stylesheet" href="style.css">
    <style>
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        table th, table td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        table th { background: #007bff; color: white; }
        .status-badge { padding: 5px 10px; border-radius: 3px; font-size: 12px; }
        .status-pending { background: #ffc107; color: #000; }
        .status-approved { background: #28a745; color: #fff; }
        .status-rejected { background: #dc3545; color: #fff; }
        .status-needs_info { background: #17a2b8; color: #fff; }
        .action-form { display: block; }
        .action-form textarea { font-family: inherit; font-size: 12px; padding: 5px; width: 100%; margin-bottom: 5px; }
    </style>
</head>
<body>
<div class="dashboard dashboard-wide">
    <h2>Review Student Reports</h2>
    
    <?php if (isset($success)) echo "<p style='color: green;'>$success</p>"; ?>
    <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>
    
    <?php if ($result && $result->num_rows > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Student</th>
                <th>Course</th>
                <th>Organization</th>
                <th>Report Type</th>
                <th>Period</th>
                <th>Submitted</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($report = $result->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($report['student_name']); ?></td>
                <td><?php echo htmlspecialchars($report['course']); ?></td>
                <td><?php echo !empty($report['internship_organisation']) ? htmlspecialchars($report['internship_organisation']) : '<span style="color:#999;">N/A</span>'; ?></td>
                <td><?php 
                    $types = ['weekly' => 'Weekly Summary', 'monthly' => 'Monthly Summary', 'final' => 'Final Report'];
                    echo $types[$report['report_type']]; 
                ?></td>
                <td><?php echo htmlspecialchars($report['period']); ?></td>
                <td><?php echo date('Y-m-d', strtotime($report['created_at'])); ?></td>
                <td>
                    <span class="status-badge status-<?php echo $report['status']; ?>">
                        <?php 
                        $statusLabels = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'needs_info' => 'Needs Info'];
                        echo $statusLabels[$report['status']];
                        ?>
                    </span>
                </td>
                <td>
                    <a href="view_supervisor_report.php?id=<?php echo $report['report_id']; ?>" class="btn" style="font-size:12px; padding:5px 10px; margin-bottom:5px;">View Report</a>
                    <form method="POST" class="action-form">
                        <input type="hidden" name="report_id" value="<?php echo $report['report_id']; ?>">
                        <select name="status" required style="margin-bottom:5px; width:100%;">
                            <option value="pending" <?php echo $report['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo $report['status'] == 'approved' ? 'selected' : ''; ?>>Approve</option>
                            <option value="rejected" <?php echo $report['status'] == 'rejected' ? 'selected' : ''; ?>>Reject</option>
                            <option value="needs_info" <?php echo $report['status'] == 'needs_info' ? 'selected' : ''; ?>>Needs Info</option>
                        </select>
                        <textarea name="comments" placeholder="Add comments" rows="2"><?php echo htmlspecialchars($report['supervisor_comments']); ?></textarea>
                        <input type="number" name="marks" value="<?php echo (int)($report['supervisor_marks'] ?? 0); ?>" min="0" max="100" placeholder="Marks" style="width:100%; padding:5px; margin-bottom:5px;">
                        <button type="submit" name="update_report" style="width:100%;">Update</button>
                    </form>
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
</body>
</html>
