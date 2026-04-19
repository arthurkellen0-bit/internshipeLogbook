<?php
require 'db_connect.php';
require 'notifications.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] != 'supervisor') {
    header("Location: login.php");
    exit();
}

$supervisor_id = $_SESSION['user']['supervisor_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $log_id = $_POST['log_id'];
    $status = isset($_POST['status']) ? $_POST['status'] : 'pending';
    $comments = isset($_POST['comments']) ? $_POST['comments'] : '';
    $marks = isset($_POST['marks']) ? (int)$_POST['marks'] : 0;
    
    $sql = "UPDATE logs SET supervisor_id = ?, status = ?, supervisor_comments = ?, supervisor_marks = ? WHERE log_id = ?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("issii", $supervisor_id, $status, $comments, $marks, $log_id);
        
        if ($stmt->execute()) {
            $success = "Log reviewed successfully!";
            
            if ($marks > 0) {
                $data_stmt = $conn->prepare("SELECT l.student_id, l.log_date, s.name FROM logs l JOIN students s ON l.student_id = s.student_id WHERE l.log_id = ?");
                $data_stmt->bind_param("i", $log_id);
                $data_stmt->execute();
                $student_data = $data_stmt->get_result()->fetch_assoc();

                if ($student_data) {
                    $student_id_to_notify = $student_data['student_id'];
                    $msg = "Hello " . $student_data['name'] . ",\n\nYour academic supervisor has reviewed your log for " . $student_data['log_date'] . " and awarded " . $marks . " marks.\n\nLog in to your dashboard to view details.";
                    sendStudentNotification($conn, $student_id_to_notify, "New Marks Awarded - eLogbook", $msg);
                }
            }
        } else {
            $error = "Error updating log.";
        }
    } else {
        $error = "Database error: " . $conn->error;
    }
}

$sql = "SELECT 
    l.log_id,
    l.student_id,
    l.log_date,
    l.week_number,
    l.activity,
    l.experience_lessons,
    l.suggestions,
    l.photo_path,
    l.status,
    l.supervisor_id,
    l.supervisor_comments,
    l.supervisor_marks,
    s.name as student_name,
    s.email as student_email,
    s.course,
    s.university,
    s.internship_organisation
FROM logs l 
JOIN students s ON l.student_id = s.student_id 
WHERE s.supervisor_id = ?
ORDER BY l.log_date DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("SQL Preparation Error: " . $conn->error . ". Please ensure your database columns match the query.");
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
    <title>University Review | eLogbook</title>
    <link rel="stylesheet" href="style.css">
    <style>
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
        .status-badge {
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 12px;
        }
        .status-pending {
            background: #ffc107;
            color: #000;
        }
        .status-approved {
            background: #28a745;
            color: #fff;
        }
        .status-needs_info {
            background: #17a2b8;
            color: #fff;
        }
        .action-form textarea {
            font-family: inherit;
            font-size: 12px;
            padding: 5px;
        }
        .action-form {
            display: flex;
            gap: 5px;
        }
        .action-form select {
            width: auto;
            padding: 5px;
            margin: 0;
        }
        .action-form button {
            width: auto;
            padding: 5px 10px;
            margin: 0;
        }
    </style>
</head>
<body>
<div class="dashboard dashboard-wide">
    <h2>University Academic Review</h2>
    
    <?php if (isset($success)) echo "<p style='color: green;'>$success</p>"; ?>
    <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>
    
    <?php if ($result && $result->num_rows > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Student</th>
                <th>Course</th>
                <th>University</th>
                <th>Organization</th>
                <th>Date</th>
                <th>Daily Activities</th>
                <th>Experience Lessons</th>
                <th>Suggestions</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($log = $result->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($log['student_name']); ?></td>
                <td><?php echo htmlspecialchars($log['course']); ?></td>
                <td><?php echo htmlspecialchars($log['university']); ?></td>
                <td><?php echo !empty($log['internship_organisation']) ? htmlspecialchars($log['internship_organisation']) : '<span style="color:#999;">N/A</span>'; ?></td>
                <td><?php echo htmlspecialchars($log['log_date']); ?></td>
                <td><?php echo formatAsBullets($log['activity']); ?></td>
                <td><?php echo formatAsBullets($log['experience_lessons']); ?></td>
                <td><?php echo formatAsBullets($log['suggestions']); ?></td>
                <td>
                    <span class="status-badge status-<?php echo $log['status']; ?>">
                        <?php 
                        $statusLabels = [
                            'pending' => 'Pending',
                            'approved' => 'Approved',
                            'rejected' => 'Rejected',
                            'needs_info' => 'Needs Info'
                        ];
                        echo $statusLabels[$log['status']];
                        ?>
                    </span>
                </td>
                <td>
                    <form method="POST" class="action-form" style="display:block;">
                        <input type="hidden" name="log_id" value="<?php echo $log['log_id']; ?>">
                        <select name="status" required style="margin-bottom:5px;">
                            <option value="pending" <?php echo $log['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo $log['status'] == 'approved' ? 'selected' : ''; ?>>Approve</option>
                            <option value="rejected" <?php echo $log['status'] == 'rejected' ? 'selected' : ''; ?>>Reject</option>
                            <option value="needs_info" <?php echo $log['status'] == 'needs_info' ? 'selected' : ''; ?>>Needs Info</option>
                        </select>
                        <textarea name="comments" placeholder="Add comments (optional)" rows="2" style="width:100%; margin-bottom:5px;"><?php echo htmlspecialchars($log['supervisor_comments'] ?? ''); ?></textarea>
                        <label style="font-size:12px; margin:0;">Award Marks (0-100):</label>
                        <input type="number" name="marks" value="<?php echo (int)($log['supervisor_marks'] ?? 0); ?>" min="0" max="100" style="width:100%; padding:5px; margin-bottom:5px;">
                        <button type="submit" name="update_status">Update</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p>No log entries to review yet.</p>
    <?php endif; ?>
    
    <a href="dashboard.php" class="btn">Back to Dashboard</a>
</div>
</body>
</html>
