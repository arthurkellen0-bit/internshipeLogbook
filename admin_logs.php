<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

// Handle status updates by Admin
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_log'])) {
    $log_id = $_POST['log_id'];
    $status = $_POST['status'];
    $comments = $_POST['comments'];
    
    $sql = "UPDATE logs SET status = ?, supervisor_comments = ? WHERE log_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $status, $comments, $log_id);
    
    if ($stmt->execute()) {
        $success = "Log status updated successfully.";
    } else {
        $error = "Error updating log: " . $conn->error;
    }
}

// Fetch all logs with student details
$sql = "SELECT l.*, s.name as student_name, s.course, s.university 
        FROM logs l 
        JOIN students s ON l.student_id = s.student_id 
        ORDER BY l.log_date DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Oversight | Admin</title>
    <link rel="stylesheet" href="style.css">
    <style>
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
<div class="dashboard dashboard-wide">
    <h2>All Student Logs (System Oversight)</h2>
    <?php if ($success) echo "<p class='success'>$success</p>"; ?>
    <?php if ($error) echo "<p class='error'>$error</p>"; ?>

    <table>
        <thead>
            <tr>
                <th>Student Details</th>
                <th>Log Date</th>
                <th>Activities</th>
                <th>Experience/Lessons</th>
                <th>Status</th>
                <th>Admin Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($log = $result->fetch_assoc()): ?>
            <tr>
                <td>
                    <strong><?php echo htmlspecialchars($log['student_name']); ?></strong><br>
                    <small><?php echo htmlspecialchars($log['course']); ?><br><?php echo htmlspecialchars($log['university']); ?></small>
                </td>
                <td><?php echo htmlspecialchars($log['log_date']); ?><br><small>Week <?php echo $log['week_number']; ?></small></td>
                <td><?php echo formatAsBullets($log['activity']); ?></td>
                <td><?php echo formatAsBullets($log['experience_lessons']); ?></td>
                <td>
                    <span class="status-badge status-<?php echo $log['status']; ?>"><?php echo ucfirst($log['status']); ?></span>
                </td>
                <td>
                    <form method="POST" class="action-form">
                        <input type="hidden" name="log_id" value="<?php echo $log['log_id']; ?>">
                        <select name="status">
                            <option value="pending" <?php if($log['status'] == 'pending') echo 'selected'; ?>>Pending</option>
                            <option value="approved" <?php if($log['status'] == 'approved') echo 'selected'; ?>>Approve</option>
                            <option value="rejected" <?php if($log['status'] == 'rejected') echo 'selected'; ?>>Reject</option>
                            <option value="needs_info" <?php if($log['status'] == 'needs_info') echo 'selected'; ?>>Needs Info</option>
                        </select>
                        <textarea name="comments" placeholder="Add oversight comments..." rows="2"><?php echo htmlspecialchars($log['supervisor_comments'] ?? ''); ?></textarea>
                        <button type="submit" name="update_log" style="padding: 5px 10px; margin: 0;">Update Status</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <a href="dashboard.php" class="btn">Back to Dashboard</a>
</div>
</body>
</html>