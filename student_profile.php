<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user']['student_id'];
$success = '';
$error = '';

// Handle update of internship placement details
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_placement'])) {
    $org = trim($_POST['internship_organisation']);
    $org_email = trim($_POST['org_supervisor_email']);
    
    $stmt = $conn->prepare("UPDATE students SET internship_organisation = ?, org_supervisor_email = ? WHERE student_id = ?");
    $stmt->bind_param("ssi", $org, $org_email, $student_id);
    
    if ($stmt->execute()) {
        $success = "Placement details updated successfully.";
    } else {
        $error = "Error updating details: " . $conn->error;
    }
}

// Fetch current details
$stmt = $conn->prepare("SELECT name, email, internship_organisation, org_supervisor_email, supervisor_id FROM students WHERE student_id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | eLogbook</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container" style="max-width: 600px;">
    <h2>My Internship Details</h2>
    <p>Please provide your placement details. This allows your organization supervisor to review your logs.</p>

    <?php if ($success) echo "<p class='success'>$success</p>"; ?>
    <?php if ($error) echo "<p class='error'>$error</p>"; ?>

    <form method="POST" class="mgmt-section" style="background:white; padding:20px; border-radius:8px; border:1px solid #ddd;">
        <div style="margin-bottom:15px;">
            <label>Full Name:</label>
            <input type="text" value="<?php echo htmlspecialchars($student['name']); ?>" disabled style="background:#f0f0f0;">
        </div>
        
        <div style="margin-bottom:15px;">
            <label>Internship Organisation:</label>
            <input type="text" name="internship_organisation" value="<?php echo htmlspecialchars($student['internship_organisation'] ?? ''); ?>" required placeholder="e.g. Google Kenya">
        </div>

        <div style="margin-bottom:15px;">
            <label>Organization Supervisor Email:</label>
            <input type="email" name="org_supervisor_email" value="<?php echo htmlspecialchars($student['org_supervisor_email'] ?? ''); ?>" required placeholder="supervisor@company.com">
            <small style="color:#666;">This email will be used by your industry supervisor to access the review panel.</small>
        </div>

        <div style="margin-bottom:20px; padding:10px; background:#e9ecef; border-radius:5px;">
            <strong>Assigned University Supervisor:</strong><br>
            <?php 
                // University supervisors are managed by the admin
                echo $student['supervisor_id'] ? "Assigned by Administration" : "Pending Administrative Assignment";
            ?>
        </div>

        <button type="submit" name="update_placement">Update Placement Info</button>
    </form>
</div>
</body>
</html>