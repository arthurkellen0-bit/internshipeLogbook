<?php
require 'db_connect.php';
session_start();

// Only allow admins
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

// Assign supervisor to student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['student_id'], $_POST['supervisor_id'])) {
    $student_id = $_POST['student_id'];
    $supervisor_id = $_POST['supervisor_id'];
    $sql = "UPDATE students SET supervisor_id = ? WHERE student_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $supervisor_id, $student_id);
    if ($stmt->execute()) {
        $success = "Supervisor assigned successfully.";
    } else {
        $error = "Failed to assign supervisor.";
    }
}

// Get all students
$students = $conn->query("
    SELECT s.student_id, s.name, s.email, s.supervisor_id, sup.name as supervisor_name 
    FROM students s 
    LEFT JOIN supervisors sup ON s.supervisor_id = sup.supervisor_id 
    ORDER BY s.name");
if (!$students) {
    die("Query failed: " . $conn->error);
}
// Get all supervisors
$supervisors = $conn->query("SELECT supervisor_id, name, email FROM supervisors ORDER BY name");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Supervisors | Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h2>Assign Supervisors to Students</h2>
    <?php if ($success) echo "<p style='color:green;'>$success</p>"; ?>
    <?php if ($error) echo "<p style='color:red;'>$error</p>"; ?>
    <table>
        <thead>
            <tr><th>Student</th><th>Email</th><th>Assigned Supervisor</th><th>Assign</th></tr>
        </thead>
        <tbody>
        <?php while ($student = $students->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($student['name']); ?></td>
                <td><?php echo htmlspecialchars($student['email']); ?></td>
                <td>
                    <?php
                    echo !empty($student['supervisor_name']) ? htmlspecialchars($student['supervisor_name']) : "<em>None</em>";
                    ?>
                </td>
                <td>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="student_id" value="<?php echo $student['student_id']; ?>">
                        <select name="supervisor_id" required>
                            <option value="">Select Supervisor</option>
                            <?php if ($supervisors) { $supervisors->data_seek(0); while ($sup = $supervisors->fetch_assoc()): ?>
                                <option value="<?php echo $sup['supervisor_id']; ?>" <?php if ($student['supervisor_id'] == $sup['supervisor_id']) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($sup['name']) . " (" . htmlspecialchars($sup['email']) . ")"; ?>
                                </option>
                            <?php endwhile; } ?>
                        </select>
                        <button type="submit">Assign</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <p><a href="dashboard.php">Back to Dashboard</a></p>
</div>
</body>
</html>