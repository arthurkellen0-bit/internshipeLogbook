<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

if (isset($_GET['export']) && $_GET['export'] == 'students') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="students_list.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, array('ID', 'Name', 'Email', 'University', 'Course'));
    
    $query = "SELECT student_id, name, email, university, course FROM students";
    $result = $conn->query($query);
    
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Export Data | Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h2>Data Export</h2>
    <p>Download system data in CSV format for offline reporting.</p>
    
    <div style="margin: 20px 0;">
        <a href="?export=students" class="btn" style="background: #28a745;">Export Students List (CSV)</a>
    </div>
    
    <p style="color: #666; font-size: 14px;">Additional export options (Logs, Reports, Supervisors) will be available soon.</p>
    
    <a href="dashboard.php" class="btn">Back to Dashboard</a>
</div>
</body>
</html>