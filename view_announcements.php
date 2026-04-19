<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

// Fetch all announcements
$role = $_SESSION['role'];
$stmt = $conn->prepare("SELECT * FROM announcements WHERE target_role = ? OR target_role = 'all' ORDER BY created_at DESC");
$stmt->bind_param("s", $role);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Announcements | Logbook</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .dashboard { width: 800px; max-width: 95%; }
        .announcement-card { 
            background: #f8f9fa; 
            padding: 20px; 
            border-radius: 12px; 
            border-left: 5px solid #667eea; 
            margin-bottom: 20px; 
            text-align: left; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .announcement-card h3 { margin: 0 0 5px 0; color: #333; }
        .announcement-card .date { font-size: 0.85rem; color: #999; margin-bottom: 15px; display: block; }
        .message-content { font-size: 1rem; line-height: 1.6; color: #444; }
    </style>
</head>
<body>
<div class="dashboard">
    <h2>System Announcements</h2>
    <p style="margin-bottom: 30px;">Stay updated with the latest news and updates from the administration.</p>

    <?php if ($result && $result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="announcement-card">
                <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                <span class="date">Posted on: <?php echo date('F d, Y - h:i A', strtotime($row['created_at'])); ?></span>
                <div class="message-content">
                    <?php echo nl2br(htmlspecialchars($row['message'])); ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="announcement-card" style="text-align: center; border-left: none;">
            <p>No announcements found.</p>
        </div>
    <?php endif; ?>

    <a href="dashboard.php" class="btn">Back to Dashboard</a>
</div>
</body>
</html>