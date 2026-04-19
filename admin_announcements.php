<?php
require 'db_connect.php';
require 'notifications.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

// Handle new announcement posting
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_announcement'])) {
    $title = $_POST['title'];
    $message = $_POST['message'];
    $target_role = $_POST['target_role'];
    
    $sql = "INSERT INTO announcements (title, message, target_role) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $title, $message, $target_role);
    
    if ($stmt->execute()) {
        broadcastAnnouncementEmail($conn, $title, $message, $target_role);
        $success = "Announcement posted and emailed to relevant users successfully.";
    } else {
        $error = "Error posting announcement: " . $conn->error;
    }
}

// Handle announcement deletion
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $sql = "DELETE FROM announcements WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $success = "Announcement deleted successfully.";
    } else {
        $error = "Error deleting announcement.";
    }
}

// Fetch all announcements to display in a list
$result = $conn->query("SELECT * FROM announcements ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Announcements | Admin</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .announcement-card { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px; text-align: left; position: relative; border-left: 5px solid #667eea; }
        .announcement-card h4 { margin: 0 0 5px 0; color: #333; }
        .announcement-card .date { font-size: 11px; color: #999; margin-bottom: 10px; display: block; }
        .delete-link { position: absolute; top: 15px; right: 15px; color: #dc3545; font-size: 12px; text-decoration: none; }
        .delete-link:hover { text-decoration: underline; }
        .add-form { margin-bottom: 30px; border-bottom: 2px solid #eee; padding-bottom: 20px; }
        .message-content { font-size: 15px; line-height: 1.6; color: #444; }
    </style>
</head>
<body>
<div class="dashboard">
    <h2>Manage Announcements</h2>
    <?php if ($success) echo "<p class='success'>$success</p>"; ?>
    <?php if ($error) echo "<p class='error'>$error</p>"; ?>

    <div class="add-form">
        <h3>Post New Update</h3>
        <form method="POST">
            <label for="title">Update Title</label>
            <input type="text" name="title" id="title" placeholder="e.g., Deadline Extension" required>
            
            <label for="message">Message Details</label>
            <textarea name="message" id="message" placeholder="Write the update details for students and supervisors..." required></textarea>
            
            <label for="target_role">Target Audience</label>
            <select name="target_role" id="target_role" required>
                <option value="all">All Users</option>
                <option value="student">Students Only</option>
                <option value="supervisor">University Supervisors Only</option>
                <option value="org_supervisor">Organization Supervisors Only</option>
                <option value="admin">Administrators Only</option>
            </select>

            <button type="submit" name="add_announcement">Post Announcement</button>
        </form>
    </div>

    <h3>Existing Announcements</h3>
    <?php if ($result && $result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="announcement-card">
                <a href="?delete=<?php echo $row['id']; ?>" class="delete-link" onclick="return confirm('Are you sure you want to delete this announcement?')">Delete</a>
                <h4><?php echo htmlspecialchars($row['title']); ?></h4>
                <span class="role-badge" style="margin-left:0; margin-bottom:5px; font-size:10px;">To: <?php echo ucfirst($row['target_role']); ?></span>
                <span class="date">Posted on: <?php echo date('M d, Y H:i', strtotime($row['created_at'])); ?></span>
                <div class="message-content">
                    <?php echo nl2br(htmlspecialchars($row['message'])); ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>No announcements posted yet.</p>
    <?php endif; ?>

    <div style="margin-top: 20px;">
        <a href="dashboard.php" class="btn">Back to Dashboard</a>
    </div>
</div>
</body>
</html>