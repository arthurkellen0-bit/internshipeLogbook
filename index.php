<?php
session_start();
if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>eLogbook System - Welcome</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container welcome-container">
    <div class="logo">📚</div>
    <h1>Internship eLogbook </h1>
    <p class="subtitle">Track your academic progress, document activities, and collaborate with supervisors seamlessly.</p>
    
    <div class="features">
        <div class="feature-item">
            <div class="icon">✍️</div>
            <h3>Log Activities</h3>
            <p>Record your daily tasks and achievements</p>
        </div>
        <div class="feature-item">
            <div class="icon">👥</div>
            <h3>Supervisor Review</h3>
            <p>Get feedback and approvals instantly</p>
        </div>
        <div class="feature-item">
            <div class="icon">📊</div>
            <h3>Track Progress</h3>
            <p>Monitor your journey with detailed reports</p>
        </div>
        <div class="feature-item">
            <div class="icon">🔒</div>
            <h3>Secure & Private</h3>
            <p>Your data is protected and confidential</p>
        </div>
    </div>
    
    <div class="btn-group">
        <a href="login.php" class="btn btn-large">Login</a>
        <a href="register.php" class="btn btn-large btn-secondary">Register</a>
    </div>
    
    <p class="info-text">Already have an account? Login to continue. New here? Register to get started!</p>
</div>
</body>
</html>
