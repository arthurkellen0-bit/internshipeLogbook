<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_report'])) {
    $report_id = $_POST['report_id'];
    $status = $_POST['status'];
    $comments = $_POST['comments'];
    
    $sql = "UPDATE reports SET status = ?, supervisor_comments = ? WHERE report_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $status, $comments, $report_id);
    
    if ($stmt->execute()) {
        $success = "Report status updated successfully.";
    } else {
        $error = "Error updating report: " . $conn->error;
    }
}

$sql = "SELECT r.*, s.name as student_name, s.course, s.university 
        FROM reports r 
        JOIN students s ON r.student_id = s.student_id 
        ORDER BY r.created_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Oversight | Admin</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .dashboard { width: 1200px; max-width: 98%; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        .status-badge { padding: 5px 10px; border-radius: 3px; font-size: 12px; }
        .status-pending { background: #ffc107; color: #000; }
        .status-approved { background: #28a745; color: #fff; }
        .status-rejected { background: #dc3545; color: #fff; }
        .status-needs_info { background: #17a2b8; color: #fff; }
        .action-form select, .action-form textarea { width: 100%; margin-bottom: 5px; }
    </style>
</head>
<body>
<div class="dashboard">
    <h2>All Student Reports (System Oversight)</h2>
    <?php if ($success) echo "<p class='success'>$success</p>"; ?>
    <?php if ($error) echo "<p class='error'>$error</p>"; ?>

    <table>
        <thead>
            <tr>
                <th>Student</th>
                <th>Type & Period</th>
                <th>Status</th>
                <th>Admin Action</th>
                <th>View</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($report = $result->fetch_assoc()): ?>
            <tr>
                <td>
                    <strong><?php echo htmlspecialchars($report['student_name']); ?></strong><br>
                    <small><?php echo htmlspecialchars($report['course']); ?></small>
                </td>
                <td>
                    <?php echo ucfirst($report['report_type']); ?><br>
                    <small><?php echo htmlspecialchars($report['period']); ?></small>
                </td>
                <td>
                    <span class="status-badge status-<?php echo $report['status']; ?>"><?php echo ucfirst($report['status']); ?></span>
                </td>
                <td>
                    <form method="POST" class="action-form">
                        <input type="hidden" name="report_id" value="<?php echo $report['report_id']; ?>">
                        <select name="status">
                            <option value="pending" <?php if($report['status'] == 'pending') echo 'selected'; ?>>Pending</option>
                            <option value="approved" <?php if($report['status'] == 'approved') echo 'selected'; ?>>Approve</option>
                            <option value="rejected" <?php if($report['status'] == 'rejected') echo 'selected'; ?>>Reject</option>
                            <option value="needs_info" <?php if($report['status'] == 'needs_info') echo 'selected'; ?>>Needs Info</option>
                        </select>
                        <textarea name="comments" placeholder="Add oversight comments..." rows="2"><?php echo htmlspecialchars($report['supervisor_comments'] ?? ''); ?></textarea>
                        <button type="submit" name="update_report" style="padding: 5px 10px; margin: 0;">Update Status</button>
                    </form>
                </td>
                <td>
                    <a href="view_supervisor_report.php?id=<?php echo $report['report_id']; ?>" target="_blank" class="btn" style="padding: 5px 10px; font-size: 12px; margin: 0;">View Full</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <a href="dashboard.php" class="btn">Back to Dashboard</a>
</div>
</body>
</html>