<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] != 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user']['student_id'];
$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $organization = $_POST['organization'];
    $org_supervisor_name = $_POST['org_supervisor_name'];
    $org_supervisor_email = $_POST['org_supervisor_email'];
    $org_supervisor_phone = $_POST['org_supervisor_phone'];
    $course = $_POST['course'];
    $university = $_POST['university'];
    $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
    
    $sql = "UPDATE students SET organization = ?, org_supervisor_name = ?, org_supervisor_email = ?, org_supervisor_phone = ?, course = ?, university = ?, email_notifications = ? WHERE student_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssii", $organization, $org_supervisor_name, $org_supervisor_email, $org_supervisor_phone, $course, $university, $email_notifications, $student_id);
    
    if ($stmt->execute()) {
        $success = "Profile updated successfully!";
    } else {
        $error = "Error updating profile.";
    }
}

// Get current student data
$sql = "SELECT * FROM students WHERE student_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Update Profile | eLogbook</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h2>Update Your Profile</h2>
    
    <?php if ($success) echo "<p style='color: green;'>$success</p>"; ?>
    <?php if ($error) echo "<p style='color: red;'>$error</p>"; ?>
    
    <form method="POST">
        <label>Course/Program:</label>
        <input type="text" name="course" value="<?php echo htmlspecialchars($student['course']); ?>" required>
        
        <label>University:</label>
        <input type="text" name="university" value="<?php echo htmlspecialchars($student['university']); ?>" required>
        
        <label>Internship Organization:</label>
        <input type="text" name="organization" value="<?php echo htmlspecialchars($student['organization']); ?>" required>
        
        <h4 style="margin: 20px 0 10px 0;">Organization Supervisor Details:</h4>
        
        <label>Organization Supervisor Name:</label>
        <input type="text" name="org_supervisor_name" value="<?php echo htmlspecialchars($student['org_supervisor_name']); ?>" required>
        
        <label>Organization Supervisor Email:</label>
        <input type="email" name="org_supervisor_email" value="<?php echo htmlspecialchars($student['org_supervisor_email']); ?>" required>
        
        <label>Organization Supervisor Phone:</label>
        <input type="tel" name="org_supervisor_phone" value="<?php echo htmlspecialchars($student['org_supervisor_phone']); ?>" required>
        
        <div style="text-align: left; margin: 20px 0;">
            <label style="display: inline-flex; align-items: center; gap: 10px; cursor: pointer;">
                <input type="checkbox" name="email_notifications" value="1" <?php echo ($student['email_notifications'] ?? 1) ? 'checked' : ''; ?> style="width: auto; margin: 0;"> 
                Receive email notifications when marks are awarded
            </label>
        </div>

        <button type="submit">Update Profile</button>
    </form>
    
    <p style="margin-top: 15px;"><a href="dashboard.php">Back to Dashboard</a></p>
</div>
</body>
</html>
