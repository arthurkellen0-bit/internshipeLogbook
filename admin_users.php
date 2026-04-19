<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

// Handle user deletion
if (isset($_GET['delete']) && isset($_GET['type']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $type = $_GET['type'];
    $table = ($type == 'student') ? 'students' : (($type == 'supervisor') ? 'supervisors' : 'admins');
    $pk = ($type == 'student') ? 'student_id' : (($type == 'supervisor') ? 'supervisor_id' : 'admin_id');
    
    $sql = "DELETE FROM $table WHERE $pk = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $success = "User deleted successfully.";
    } else {
        $error = "Failed to delete user.";
    }
}

// Fetch all users
$students = $conn->query("SELECT * FROM students ORDER BY name");
$supervisors = $conn->query("SELECT * FROM supervisors ORDER BY name");
$admins = $conn->query("SELECT * FROM admins ORDER BY name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management | Admin</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .dashboard { width: 1000px; max-width: 95%; }
        .user-section { margin-bottom: 40px; }
        .delete-btn { color: #dc3545; font-size: 12px; }
    </style>
</head>
<body>
<div class="dashboard">
    <h2>User Management</h2>
    <?php if ($success) echo "<p style='color:green;'>$success</p>"; ?>
    <?php if ($error) echo "<p style='color:red;'>$error</p>"; ?>

    <div class="user-section">
        <h3>Students</h3>
        <table>
            <tr><th>Name</th><th>Email</th><th>University</th><th>Actions</th></tr>
            <?php while($u = $students->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($u['name']); ?></td>
                <td><?php echo htmlspecialchars($u['email']); ?></td>
                <td><?php echo htmlspecialchars($u['university']); ?></td>
                <td>
                    <a href="?delete=1&type=student&id=<?php echo $u['student_id']; ?>" class="delete-btn" onclick="return confirm('Delete this student?')">Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <div class="user-section">
        <h3>Supervisors</h3>
        <table>
            <tr><th>Name</th><th>Email</th><th>Organization</th><th>Actions</th></tr>
            <?php while($u = $supervisors->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($u['name']); ?></td>
                <td><?php echo htmlspecialchars($u['email']); ?></td>
                <td><?php echo htmlspecialchars($u['organization']); ?></td>
                <td>
                    <a href="?delete=1&type=supervisor&id=<?php echo $u['supervisor_id']; ?>" class="delete-btn" onclick="return confirm('Delete this supervisor?')">Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <div class="user-section">
        <h3>Administrators</h3>
        <table>
            <tr><th>Name</th><th>Email</th><th>Actions</th></tr>
            <?php while($u = $admins->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($u['name']); ?></td>
                <td><?php echo htmlspecialchars($u['email']); ?></td>
                <td>
                    <?php if($u['admin_id'] != $_SESSION['user']['admin_id']): ?>
                        <a href="?delete=1&type=admin&id=<?php echo $u['admin_id']; ?>" class="delete-btn" onclick="return confirm('Delete this admin?')">Delete</a>
                    <?php else: ?>
                        <em>Current User</em>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <a href="admin_manage_supervisors.php" class="btn" style="background: #28a745;">Create & Assign University Supervisors</a>
    <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
</div>
</body>
</html>