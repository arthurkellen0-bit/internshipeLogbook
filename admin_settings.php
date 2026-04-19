<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_settings'])) {
    $global_email = isset($_POST['global_email_notifications']) ? '1' : '0';
    
    $stmt = $conn->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'global_email_notifications'");
    $stmt->bind_param("s", $global_email);
    
    if ($stmt->execute()) {
        $success = "System settings updated successfully.";
    } else {
        $error = "Error updating settings: " . $conn->error;
    }
}

// Fetch current settings
$settings_res = $conn->query("SELECT * FROM system_settings");
$settings = [];
while ($row = $settings_res->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>System Settings | Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h2>System Settings</h2>
    <?php if ($success) echo "<p class='success'>$success</p>"; ?>
    <?php if ($error) echo "<p class='error'>$error</p>"; ?>

    <form method="POST">
        <div style="text-align: left; margin: 20px 0;">
            <h4 style="margin-bottom: 15px; color: #333;">Notification Settings</h4>
            <label style="display: inline-flex; align-items: center; gap: 10px; cursor: pointer; font-weight: normal;">
                <input type="checkbox" name="global_email_notifications" value="1" 
                    <?php echo ($settings['global_email_notifications'] ?? '1') === '1' ? 'checked' : ''; ?> 
                    style="width: auto; margin: 0;"> 
                Enable Global Email Notifications
            </label>
            <p style="font-size: 0.85rem; color: #666; margin-top: 5px;">If disabled, no automated emails will be sent even if students have them enabled in their profiles.</p>
        </div>

        <button type="submit" name="update_settings">Save Settings</button>
    </form>

    <div style="margin-top: 20px;">
        <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>
</div>
</body>
</html>