<?php
require 'db_connect.php';

// Create students table
$students_table = "CREATE TABLE IF NOT EXISTS students (
    student_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    course VARCHAR(100),
    university VARCHAR(100),
    organization VARCHAR(100),
    supervisor_id INT,
    internship_organisation VARCHAR(100),
    org_supervisor_name VARCHAR(100),
    org_supervisor_email VARCHAR(100),
    org_supervisor_phone VARCHAR(20),
    email_notifications TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supervisor_id) REFERENCES supervisors(supervisor_id) ON DELETE SET NULL
)";

// Create supervisors table
$supervisors_table = "CREATE TABLE IF NOT EXISTS supervisors (
    supervisor_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    organization VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

// Create admins table
$admins_table = "CREATE TABLE IF NOT EXISTS admins (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

// Create logs table
$logs_table = "CREATE TABLE IF NOT EXISTS logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    log_date DATE NOT NULL,
    week_number INT,
    hours_worked DECIMAL(4,2) DEFAULT 0.00,
    activity TEXT NOT NULL,
    experience_lessons TEXT,
    suggestions TEXT,
    photo_path VARCHAR(255),
    status ENUM('pending', 'approved', 'rejected', 'needs_info') DEFAULT 'pending',
    supervisor_id INT NULL,
    supervisor_comments TEXT,
    supervisor_marks INT DEFAULT 0,
    org_supervisor_comments TEXT,
    org_supervisor_marks INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (supervisor_id) REFERENCES supervisors(supervisor_id) ON DELETE SET NULL
)";

// Create reports table
$reports_table = "CREATE TABLE IF NOT EXISTS reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    report_type ENUM('weekly', 'monthly', 'final') NOT NULL,
    period VARCHAR(50),
    content TEXT NOT NULL,
    photos TEXT,
    status ENUM('pending', 'approved', 'rejected', 'needs_info') DEFAULT 'pending',
    supervisor_id INT NULL,
    supervisor_comments TEXT,
    supervisor_marks INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (supervisor_id) REFERENCES supervisors(supervisor_id) ON DELETE SET NULL
)";

// Create announcements table
$announcements_table = "CREATE TABLE IF NOT EXISTS announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    target_role ENUM('all', 'student', 'supervisor', 'org_supervisor', 'admin') DEFAULT 'all',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

// Create announcement_reads table to track "Mark as Read" feature
$announcement_reads_table = "CREATE TABLE IF NOT EXISTS announcement_reads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    announcement_id INT NOT NULL,
    user_id INT NOT NULL,
    user_role ENUM('student', 'supervisor', 'admin', 'org_supervisor') NOT NULL,
    read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_read (announcement_id, user_id, user_role),
    FOREIGN KEY (announcement_id) REFERENCES announcements(id) ON DELETE CASCADE
)";

// Create student_locked_weeks table
$locked_weeks_table = "CREATE TABLE IF NOT EXISTS student_locked_weeks (
    student_id INT NOT NULL,
    week_number INT NOT NULL,
    locked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (student_id, week_number),
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE
)";

// Create system_settings table
$settings_table = "CREATE TABLE IF NOT EXISTS system_settings (
    setting_key VARCHAR(50) PRIMARY KEY,
    setting_value VARCHAR(255)
)";

$tables_created = [];
$errors = [];

// Execute table creation
if ($conn->query($students_table)) {
    $tables_created[] = "students";
} else {
    $errors[] = "Error creating students table: " . $conn->error;
}

if ($conn->query($supervisors_table)) {
    $tables_created[] = "supervisors";
} else {
    $errors[] = "Error creating supervisors table: " . $conn->error;
}

if ($conn->query($admins_table)) {
    $tables_created[] = "admins";
} else {
    $errors[] = "Error creating admins table: " . $conn->error;
}

if ($conn->query($logs_table)) {
    $tables_created[] = "logs";
} else {
    $errors[] = "Error creating logs table: " . $conn->error;
}

if ($conn->query($reports_table)) {
    $tables_created[] = "reports";
} else {
    $errors[] = "Error creating reports table: " . $conn->error;
}

if ($conn->query($announcements_table)) {
    $tables_created[] = "announcements";
} else {
    $errors[] = "Error creating announcements table: " . $conn->error;
}

if ($conn->query($announcement_reads_table)) {
    $tables_created[] = "announcement_reads";
} else {
    $errors[] = "Error creating announcement_reads table: " . $conn->error;
}

if ($conn->query($locked_weeks_table)) {
    $tables_created[] = "student_locked_weeks";
} else {
    $errors[] = "Error creating student_locked_weeks table: " . $conn->error;
}

if ($conn->query($settings_table)) {
    $tables_created[] = "system_settings";
    // Insert default settings if not exists
    $conn->query("INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES ('global_email_notifications', '1')");
} else {
    $errors[] = "Error creating system_settings table: " . $conn->error;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup | Digital Logbook</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="container">
    <h2>Database Setup</h2>
    
    <?php if (count($tables_created) > 0): ?>
        <p style="color: green;">✓ Successfully created/verified tables:</p>
        <ul style="text-align: left; color: green;">
            <?php foreach ($tables_created as $table): ?>
                <li><?php echo htmlspecialchars($table); ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    
    <?php if (count($errors) > 0): ?>
        <p class="error">✗ Errors occurred:</p>
        <ul style="text-align: left; color: red;">
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    
    <?php if (count($errors) == 0): ?>
        <p style="margin-top: 20px;">Database setup completed successfully!</p>
        <a href="index.php" class="btn">Go to Home Page</a>
    <?php else: ?>
        <p style="margin-top: 20px;">Please fix the errors and try again.</p>
    <?php endif; ?>
</div>
</body>
</html>
