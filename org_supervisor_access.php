<?php
require 'db_connect.php';
require 'notifications.php';
session_start();

// This page allows organization supervisors to add comments to student logs
// They access it via a secure link with student email

// Handle logout at the top before any HTML output to prevent header errors
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: org_supervisor_access.php");
    exit();
}

$error = '';
$success = '';
$student = null;

// Handle verification
if (isset($_POST['verify_access'])) {
    $student_email = $_POST['student_email'];
    $org_supervisor_email = $_POST['org_supervisor_email'];
    
    // Verify the organization supervisor email matches
    $sql = "SELECT * FROM students WHERE email = ? AND org_supervisor_email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $student_email, $org_supervisor_email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $_SESSION['org_supervisor_verified'] = true;
        $_SESSION['verified_student_id'] = $result->fetch_assoc()['student_id'];
        $_SESSION['org_supervisor_email'] = $org_supervisor_email;
    } else {
        $error = "Invalid credentials. Please check the student email and your organization supervisor email.";
    }
}

// Handle Mark as Read
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['mark_read'])) {
    $ann_id = (int)$_POST['announcement_id'];
    $u_id = $_SESSION['verified_student_id'];
    $role = 'org_supervisor';

    $stmt = $conn->prepare("INSERT IGNORE INTO announcement_reads (announcement_id, user_id, user_role) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $ann_id, $u_id, $role);
    $stmt->execute();
    header("Location: org_supervisor_access.php");
    exit();
}

// Calculate Unread Notifications Count for Org Supervisor
$unread_count = 0;
if (isset($_SESSION['org_supervisor_verified'])) {
    $u_id = $_SESSION['verified_student_id'];
    $role = 'org_supervisor';
    $count_stmt = $conn->prepare("
        SELECT COUNT(*) as unread_count 
        FROM announcements a 
        LEFT JOIN announcement_reads ar ON a.id = ar.announcement_id 
            AND ar.user_id = ? 
            AND ar.user_role = ?
        WHERE (a.target_role = ? OR a.target_role = 'all')
        AND ar.id IS NULL
    ");
    $count_stmt->bind_param("iss", $u_id, $role, $role);
    $count_stmt->execute();
    $unread_count = $count_stmt->get_result()->fetch_assoc()['unread_count'] ?? 0;
}

// Handle comment submission
if (isset($_POST['add_comment']) && isset($_SESSION['org_supervisor_verified'])) {
    $log_id = $_POST['log_id'];
    $comment = $_POST['comment'];
    $marks = isset($_POST['marks']) ? (int)$_POST['marks'] : 0;
    $student_id = $_SESSION['verified_student_id'];
    
    // Verify the log belongs to the verified student
    $check_sql = "SELECT l.*, s.name FROM logs l JOIN students s ON l.student_id = s.student_id WHERE l.log_id = ? AND l.student_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $log_id, $student_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $update_sql = "UPDATE logs SET org_supervisor_comments = ?, org_supervisor_marks = ? WHERE log_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("sii", $comment, $marks, $log_id);
        
        if ($update_stmt->execute()) {
            $success = "Comment added successfully!";
            
            $student_data = $check_result->fetch_assoc();
            $msg = "Hello " . $student_data['name'] . ",\n\nYour organization supervisor has added a comment to one of your logs and awarded " . $marks . " marks.\n\nLog in to view the update.";
            sendStudentNotification($conn, $student_id, "Organization Feedback Received - eLogbook", $msg);
        } else {
            $error = "Error adding comment.";
        }
    }
}

// Get student info if verified
if (isset($_SESSION['org_supervisor_verified']) && isset($_SESSION['verified_student_id'])) {
    $student_id = $_SESSION['verified_student_id'];
    $sql = "SELECT * FROM students WHERE student_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    
    // Get logs
    $logs_sql = "SELECT * FROM logs WHERE student_id = ? ORDER BY log_date DESC";
    $logs_stmt = $conn->prepare($logs_sql);
    $logs_stmt->bind_param("i", $student_id);
    $logs_stmt->execute();
    $logs = $logs_stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Industry Supervisor - Review Logs</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .container { max-width: 1200px; margin: 20px auto; padding: 20px; }
        .student-info { background: #e3f2fd; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        table, th, td { border: 1px solid #ddd; }
        th, td { padding: 12px; text-align: left; }
        th { background-color: #4CAF50; color: white; }
        tr:nth-child(even) { background-color: #f2f2f2; }
        textarea { width: 95%; padding: 8px; font-family: inherit; }
        .comment-box { background: #fff3cd; padding: 10px; border-radius: 5px; margin: 5px 0; }
        .verify-form { max-width: 500px; margin: 50px auto; padding: 30px; background: white; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
<div class="container dashboard-wide" style="max-width: 1200px;">
    <?php if (!isset($_SESSION['org_supervisor_verified'])): ?>
        <div class="verify-form">
            <h2>Industry/Organization Supervisor Access</h2>
            <p>Enter your details to review and comment on student logs:</p>
            
            <?php if ($error) echo "<p style='color: red;'>$error</p>"; ?>
            
            <form method="POST">
                <label>Student Email:</label>
                <input type="email" name="student_email" required placeholder="student@example.com">
                
                <label>Your Organization Supervisor Email:</label>
                <input type="email" name="org_supervisor_email" required placeholder="supervisor@company.com">
                
                <button type="submit" name="verify_access">Access Student Logs</button>
            </form>
        </div>
    <?php else: ?>
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h2>Industrial Review Panel</h2>
            <div style="display: flex; align-items: center; gap: 20px;">
                <button id="notifToggle" class="bell-btn <?php echo ($unread_count > 0) ? 'bell-shake' : ''; ?>" title="View Notifications">
                    🔔
                    <?php if ($unread_count > 0): ?>
                        <span class="bell-badge"><?php echo $unread_count; ?></span>
                    <?php endif; ?>
                </button>
                <a href="?logout=1" onclick="return confirm('Are you sure you want to logout?');" style="color: #d32f2f; font-weight: 600;">Logout</a>
            </div>
        </div>
        
        <?php if ($success) echo "<p style='color: green;'>$success</p>"; ?>
        <?php if ($error) echo "<p style='color: red;'>$error</p>"; ?>

        <?php if ($student): ?>
        <div class="student-info">
            <h3>Student Information</h3>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($student['name']); ?></p>
            <p><strong>Course:</strong> <?php echo htmlspecialchars($student['course']); ?></p>
            <p><strong>University:</strong> <?php echo htmlspecialchars($student['university']); ?></p>
            <p><strong>Internship Organisation:</strong> <?php echo htmlspecialchars($student['internship_organisation'] ?? ''); ?></p>
        </div>
        
        <h3>Daily Logs</h3>
        <?php if ($logs && $logs->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Activities</th>
                    <th>Experience & Lessons</th>
                    <th>Suggestions</th>
                    <th>University Status</th>
                    <th>Industry Comments</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($log = $logs->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($log['log_date']); ?></td>
                    <td><?php echo formatAsBullets($log['activity']); ?></td>
                    <td><?php echo formatAsBullets($log['experience_lessons']); ?></td>
                    <td><?php echo formatAsBullets($log['suggestions']); ?></td>
                    <td>
                        <?php 
                        $statusLabels = [
                            'pending' => 'Pending Review',
                            'approved' => 'Approved',
                            'rejected' => 'Rejected',
                            'needs_info' => 'Needs More Info'
                        ];
                        echo $statusLabels[$log['status']];
                        ?>
                    </td>
                    <td>
                        <?php if (!empty($log['org_supervisor_comments'])): ?>
                            <div class="comment-box">
                                <?php echo nl2br(htmlspecialchars($log['org_supervisor_comments'])); ?>
                                <div style="margin-top:5px; font-weight:bold;">Marks awarded: <?php echo (int)($log['org_supervisor_marks'] ?? 0); ?>/100</div>
                            </div>
                        <?php else: ?>
                            <em style="color: #999;">No comments yet</em>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="POST" style="margin: 0;">
                            <input type="hidden" name="log_id" value="<?php echo $log['log_id']; ?>">
                            <textarea name="comment" rows="3" placeholder="Add your comments here..."><?php echo htmlspecialchars($log['org_supervisor_comments'] ?? ''); ?></textarea>
                            <label style="font-size:12px; display:block; margin-top:5px;">Award Marks (0-100):</label>
                            <input type="number" name="marks" value="<?php echo (int)($log['org_supervisor_marks'] ?? 0); ?>" min="0" max="100" style="width:100%; padding:5px; margin-top:2px;">
                            <button type="submit" name="add_comment" style="width: 100%; margin-top: 5px;">Save Comment</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p>No logs found for this student.</p>
        <?php endif; ?>
        
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Notification Sidebar Overlay -->
<div id="notifOverlay" class="notif-overlay"></div>

<!-- Notification Sidebar Panel -->
<div id="notifSidebar" class="notif-sidebar">
    <div class="notif-sidebar-header">
        <h3>Notifications</h3>
        <button id="closeNotif" class="close-notif-btn">&times;</button>
    </div>
    <div class="notif-sidebar-content">
        <?php
        if (isset($_SESSION['org_supervisor_verified'])):
            $u_id = $_SESSION['verified_student_id'];
            $role = 'org_supervisor';

            $stmt_ann = $conn->prepare("
                SELECT a.* 
                FROM announcements a 
                LEFT JOIN announcement_reads ar ON a.id = ar.announcement_id 
                    AND ar.user_id = ? 
                    AND ar.user_role = ?
                WHERE (a.target_role = ? OR a.target_role = 'all')
                AND ar.id IS NULL
                ORDER BY a.created_at DESC
            ");
            $stmt_ann->bind_param("iss", $u_id, $role, $role);
            $stmt_ann->execute();
            $ann_result = $stmt_ann->get_result();

            if ($ann_result && $ann_result->num_rows > 0):
                while ($ann = $ann_result->fetch_assoc()): 
                    $is_new = (strtotime($ann['created_at']) > strtotime('-24 hours'));
            ?>
                <div class="notif-item">
                    <div class="notif-icon">📢</div>
                    <div class="notif-content">
                        <h4><?php echo htmlspecialchars($ann['title']); ?><?php if($is_new) echo '<span class="alert-badge">NEW</span>'; ?></h4>
                        <p><?php echo nl2br(htmlspecialchars($ann['message'])); ?></p>
                        <small style="color: #aaa; font-size: 0.75rem;"><?php echo date('M d, g:i A', strtotime($ann['created_at'])); ?></small>
                    </div>
                    <form method="POST" style="display:inline; margin:0; padding:0;">
                        <input type="hidden" name="announcement_id" value="<?php echo $ann['id']; ?>">
                        <button type="submit" name="mark_read" class="mark-read-btn" title="Mark as Read">✓</button>
                    </form>
                </div>
            <?php endwhile; else: ?>
                <p style="padding: 20px; color: #999;">No new notifications</p>
        <?php endif; endif; ?>
    </div>
</div>

<script>
    const toggle = document.getElementById('notifToggle');
    const sidebar = document.getElementById('notifSidebar');
    const overlay = document.getElementById('notifOverlay');
    const closeBtn = document.getElementById('closeNotif');

    if (toggle) {
        const openPanel = () => { sidebar.classList.add('open'); overlay.classList.add('show'); };
        const closePanel = () => { sidebar.classList.remove('open'); overlay.classList.remove('show'); };

        toggle.onclick = openPanel;
        closeBtn.onclick = closePanel;
        overlay.onclick = closePanel;
    }
</script>
</body>
</html>
<?php $conn->close(); ?>
