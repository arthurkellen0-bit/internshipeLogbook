<?php
require 'db_connect.php';
session_start();

if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $role = $_POST['role'];

    if ($role == 'student') {
        $table = 'students';
        $id_field = 'student_id';
    } elseif ($role == 'supervisor') {
        $table = 'supervisors';
        $id_field = 'supervisor_id';
    } elseif ($role == 'admin') {
        $table = 'admins';
        $id_field = 'admin_id';
    } else {
        $table = '';
        $id_field = '';
    }

    if ($table) {
        $sql = "SELECT * FROM $table WHERE email = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user'] = $user;
                $_SESSION['role'] = $role;
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid password.";
            }
        } else {
            $error = "User not found.";
        }
    } else {
        $error = "Invalid role selected.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login | Internship eLogbook</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h2>Internship eLogbook Login</h2>
    <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>
    <form method="POST">
        <input type="email" name="email" placeholder="Email" required><br>
        <input type="password" name="password" placeholder="Password" required><br>
        <select name="role" required>
            <option value="">Select Role</option>
            <option value="student">Student</option>
            <option value="supervisor">Supervisor</option>
            <option value="admin">Admin</option>
        </select><br>
        <button type="submit">Login</button>
    </form>
    <p style="margin-top: 15px;">Don't have an account? <a href="register.php">Register here</a></p>
    <p><a href="index.php">Back to Home</a></p>
</div>
</body>
</html>
