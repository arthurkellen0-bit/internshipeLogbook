<?php
require 'db_connect.php';
session_start();

if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    // Determine table and check for existing email
    if ($role == 'student') {
        $table = 'students';
    } elseif ($role == 'supervisor') {
        $table = 'supervisors';
    } elseif ($role == 'admin') {
        $table = 'admins';
    } else {
        $table = '';
    }

    if ($table) {
        $check_sql = "SELECT * FROM $table WHERE email = ?";
        $check_stmt = $conn->prepare($check_sql);
        if (!$check_stmt) {
            die("Prepare failed: " . $conn->error);
        }
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $error = "Email already registered.";
        } else {
            if ($role == 'student') {
                $course = $_POST['course'];
                $university = $_POST['university'];
                $internship_organisation = isset($_POST['internship_organisation']) ? $_POST['internship_organisation'] : '';
                $org_supervisor_name = isset($_POST['org_supervisor_name']) ? $_POST['org_supervisor_name'] : '';
                $org_supervisor_email = isset($_POST['org_supervisor_email']) ? $_POST['org_supervisor_email'] : '';
                $org_supervisor_phone = isset($_POST['org_supervisor_phone']) ? $_POST['org_supervisor_phone'] : '';

                $sql = "INSERT INTO students (name, email, password, course, university, internship_organisation, org_supervisor_name, org_supervisor_email, org_supervisor_phone) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    die("Prepare failed: " . $conn->error);
                }
                $stmt->bind_param("sssssssss", $name, $email, $password, $course, $university, $internship_organisation, $org_supervisor_name, $org_supervisor_email, $org_supervisor_phone);
            } elseif ($role == 'supervisor') {
                $organization = isset($_POST['organization']) ? $_POST['organization'] : '';
                $sql = "INSERT INTO supervisors (name, email, password, organization) VALUES (?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    die("Prepare failed: " . $conn->error);
                }
                $stmt->bind_param("ssss", $name, $email, $password, $organization);
            } elseif ($role == 'admin') {
                $sql = "INSERT INTO admins (name, email, password) VALUES (?, ?, ?)";
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    die("Prepare failed: " . $conn->error);
                }
                $stmt->bind_param("sss", $name, $email, $password);
            }

            if ($stmt->execute()) {
                $success = "Registration successful! Please <a href='login.php'>login here</a>.";
            } else {
                $error = "Registration failed. Please try again.";
            }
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
    <title>Register | Internship eLogbook</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h2>Register New Account</h2>
    <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>
    <?php if (!empty($success)) echo "<p style='color: green;'>$success</p>"; ?>
    <form method="POST">
        <input type="text" name="name" placeholder="Full Name" required><br>
        <input type="email" name="email" placeholder="Email" required><br>
        <input type="password" name="password" placeholder="Password" minlength="6" required><br>
        <select name="role" id="role" required onchange="toggleFields()">
            <option value="">Select Role</option>
            <option value="student">Student</option>
            <option value="supervisor">Supervisor</option>
            <option value="admin">Admin</option>
        </select><br>
        <div id="studentFields" style="display:none;">
            <input type="text" name="course" id="course" placeholder="Course/Program"><br>
            <input type="text" name="university" id="university" placeholder="University"><br>
            <input type="text" name="internship_organisation" id="student_org" placeholder="Enter your actual internship organisation name" required><br>
            <h4 style="margin: 10px 0 5px 0;">Organization Supervisor Details:</h4>
            <input type="text" name="org_supervisor_name" id="org_supervisor_name" placeholder="Organization Supervisor Name"><br>
            <input type="email" name="org_supervisor_email" id="org_supervisor_email" placeholder="Organization Supervisor Email"><br>
            <input type="tel" name="org_supervisor_phone" id="org_supervisor_phone" placeholder="Organization Supervisor Phone"><br>
        </div>
        <div id="supervisorFields" style="display:none;">
            <input type="text" name="organization" id="supervisor_org" placeholder="Organization"><br>
        </div>
        <div id="adminFields" style="display:none;"></div>
        <button type="submit">Register</button>
    </form>
    <script>
        function toggleFields() {
            var role = document.getElementById('role').value;
            var studentFields = document.getElementById('studentFields');
            var supervisorFields = document.getElementById('supervisorFields');
            var adminFields = document.getElementById('adminFields');
            var courseInput = document.getElementById('course');
            var universityInput = document.getElementById('university');
            var studentOrgInput = document.getElementById('student_org');
            var supervisorOrgInput = document.getElementById('supervisor_org');

            if (role === 'student') {
                studentFields.style.display = 'block';
                supervisorFields.style.display = 'none';
                adminFields.style.display = 'none';
                courseInput.required = true;
                universityInput.required = true;
                studentOrgInput.required = true;
                supervisorOrgInput.required = false;
            } else if (role === 'supervisor') {
                studentFields.style.display = 'none';
                supervisorFields.style.display = 'block';
                adminFields.style.display = 'none';
                courseInput.required = false;
                universityInput.required = false;
                studentOrgInput.required = false;
                supervisorOrgInput.required = true;
            } else if (role === 'admin') {
                studentFields.style.display = 'none';
                supervisorFields.style.display = 'none';
                adminFields.style.display = 'block';
                courseInput.required = false;
                universityInput.required = false;
                studentOrgInput.required = false;
                supervisorOrgInput.required = false;
            } else {
                studentFields.style.display = 'none';
                supervisorFields.style.display = 'none';
                adminFields.style.display = 'none';
            }
        }
    </script>
    <p style="margin-top: 15px;">Already have an account? <a href="login.php">Login here</a></p>
    <p><a href="index.php">Back to Home</a></p>
</div>
</body>
</html>
