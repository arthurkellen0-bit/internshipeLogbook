<?php
require 'db_connect.php';
require 'notifications.php';
session_start();

// Security: Ensure only admins can access this page
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

// Handle adding a new university supervisor
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_supervisor'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $raw_password = $_POST['password'] ?? '';
    $password = password_hash($raw_password, PASSWORD_DEFAULT);
    $organization = trim($_POST['organization'] ?? ''); // Changed from department

    $stmt = $conn->prepare("INSERT INTO supervisors (name, email, password, organization) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $password, $organization);

    if ($stmt->execute()) {
        sendSupervisorAccountDetails($email, $name, $raw_password);
        $success = "Supervisor $name created successfully and credentials have been emailed.";
    } else {
        $error = "Error adding supervisor: " . $conn->error;
    }
}

// Handle assigning a supervisor to a student
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_supervisor'])) {
    $student_id = (int)($_POST['student_id'] ?? 0);
    $supervisor_id = (int)($_POST['supervisor_id'] ?? 0);

    $stmt = $conn->prepare("UPDATE students SET supervisor_id = ? WHERE student_id = ?");
    $stmt->bind_param("ii", $supervisor_id, $student_id);

    if ($stmt->execute()) {
        $success = "Assignment updated successfully.";
    } else {
        $error = "Error assigning supervisor: " . $conn->error;
    }
}

// Fetch all supervisors
$supervisors_res = $conn->query("SELECT * FROM supervisors ORDER BY name ASC");

// Fetch all students and their current assigned supervisor
$students_sql = "SELECT s.student_id, s.name as student_name, s.course, sv.name as supervisor_name 
                FROM students s 
                LEFT JOIN supervisors sv ON s.supervisor_id = sv.supervisor_id 
                ORDER BY s.name ASC";
$students_res = $conn->query($students_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Supervisors | Admin</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .mgmt-section { background: white; padding: 20px; border-radius: 8px; margin-bottom: 30px; border: 1px solid #ddd; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 10px; text-align: left; border: 1px solid #eee; }
        th { background: #007bff; color: white; }
        .form-group { margin-bottom: 15px; }
        input, select { width: 100%; padding: 8px; margin-top: 5px; box-sizing: border-box; }
    </style>
</head>
<body>
<div class="container">
    <h2>University Supervisor Management</h2>
    
    <?php if ($success) echo "<p class='success'>$success</p>"; ?>
    <?php if ($error) echo "<p class='error'>$error</p>"; ?>

    <div class="mgmt-section">
        <h3>Add New University Supervisor</h3>
        <form method="POST">
            <div class="form-group">
                <label>Full Name:</label>
                <input type="text" name="name" required>
            </div>
            <div class="form-group">
                <label>Email Address:</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label>Temporary Password:</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group">
                <label>Organization:</label> <!-- Changed from Department -->
                <input type="text" name="organization"> <!-- Changed from department -->
            </div>
            <button type="submit" name="add_supervisor">Create Supervisor Account</button>
        </form>
    </div>

    <div class="mgmt-section">
        <h3>Assign Supervisor to Student</h3>
        <form method="POST">
            <div class="form-group">
                <label>Select Student:</label>
                <select name="student_id" required>
                    <option value="">-- Select Student --</option>
                    <?php 
                    $students_res->data_seek(0);
                    while ($s = $students_res->fetch_assoc()): ?>
                        <option value="<?php echo $s['student_id']; ?>"><?php echo htmlspecialchars($s['student_name'] . " (" . $s['course'] . ")"); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Select University Supervisor:</label>
                <select name="supervisor_id" required>
                    <option value="">-- Select Supervisor --</option>
                    <?php 
                    $supervisors_res->data_seek(0);
                    while ($sv = $supervisors_res->fetch_assoc()): ?>
                        <option value="<?php echo $sv['supervisor_id']; ?>"><?php echo htmlspecialchars($sv['name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button type="submit" name="assign_supervisor" style="background: #28a745;">Update Assignment</button>
        </form>
    </div>

    <div class="mgmt-section">
        <h3>Current Student Assignments</h3>
        <table>
            <thead>
                <tr>
                    <th>Student Name</th>
                    <th>Course</th>
                    <th>Assigned University Supervisor</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $students_res->data_seek(0);
                while ($row = $students_res->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['course']); ?></td>
                    <td><?php echo $row['supervisor_name'] ? htmlspecialchars($row['supervisor_name']) : '<span style="color:red;">Not Assigned</span>'; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
</div>
</body>
</html>