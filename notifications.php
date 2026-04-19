<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

/**
 * Require the PHPMailer core files using the local paths
 */
require __DIR__ . '/PHPMailer/src/Exception.php';
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';

/**
 * Orchestrates the notification process by checking system and user preferences
 * before dispatching the actual email.
 */
function sendStudentNotification($conn, $student_id, $subject, $message) {
    // 1. Check Global Notification Setting
    $global_res = $conn->query("SELECT setting_value FROM system_settings WHERE setting_key = 'global_email_notifications'");
    $global_enabled = ($global_res && $row = $global_res->fetch_assoc()) ? $row['setting_value'] : '1';

    if ($global_enabled !== '1') {
        return false;
    }

    // 2. Fetch Student Data and Individual Preferences
    $stmt = $conn->prepare("SELECT email, name, email_notifications FROM students WHERE student_id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();

    if ($student && ($student['email_notifications'] ?? 1)) {
        return notifyStudent($student['email'], $student['name'], $subject, $message);
    }

    return false;
}

/**
 * Sends account credentials to a newly created university supervisor.
 */
function sendSupervisorAccountDetails($email, $name, $tempPassword) {
    $subject = "Welcome to eLogbook - Supervisor Account Created";
    $message = "Hello $name,\n\nAn academic supervisor account has been created for you on the eLogbook system.\n\n" .
               "Your login credentials are:\n" .
               "Email: $email\n" .
               "Temporary Password: $tempPassword\n\n" .
               "Please log in and change your password immediately for security purposes.";
    
    return notifyStudent($email, $name, $subject, $message);
}

/**
 * Broadcasts an announcement email to all relevant system users based on role.
 */
function broadcastAnnouncementEmail($conn, $title, $message, $target_role) {
    $emails = [];
    
    // Build query based on target role
    $queries = [];
    if ($target_role === 'all' || $target_role === 'student') {
        $queries[] = "SELECT email, name FROM students";
    }
    if ($target_role === 'all' || $target_role === 'supervisor') {
        $queries[] = "SELECT email, name FROM supervisors";
    }
    if ($target_role === 'all' || $target_role === 'admin') {
        $queries[] = "SELECT email, name FROM admins";
    }
    if ($target_role === 'all' || $target_role === 'org_supervisor') {
        $queries[] = "SELECT org_supervisor_email as email, name FROM students WHERE org_supervisor_email IS NOT NULL AND org_supervisor_email != ''";
    }

    if (empty($queries)) return false;

    $full_query = implode(" UNION ", $queries);
    $result = $conn->query($full_query);

    $success_count = 0;
    if ($result) {
        while ($user = $result->fetch_assoc()) {
            $subject = "New System Announcement: " . $title;
            $formatted_msg = "Hello " . $user['name'] . ",\n\nA new announcement has been posted on the eLogbook system:\n\n" . 
                            "TITLE: " . $title . "\n" .
                            "MESSAGE: \n" . $message . "\n\n" .
                            "Log in to your dashboard to view more details.";
            if (notifyStudent($user['email'], $user['name'], $subject, $formatted_msg)) $success_count++;
        }
    }
    return $success_count > 0;
}

/**
 * Sends an email with a file attachment (specifically used for sharing PDFs).
 */
function notifyWithAttachment($to, $toName, $subject, $message, $attachmentData, $attachmentName) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'arthurkellen0@gmail.com';
        $mail->Password   = 'nlil mogs wgbd yljr';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('arthurkellen0@gmail.com', 'eLogbook System');
        $mail->addAddress($to, $toName);

        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body    = $message;
        $mail->addStringAttachment($attachmentData, $attachmentName);

        return $mail->send();
    } catch (Exception $e) {
        error_log("Attachment Notification Error: " . $mail->ErrorInfo);
        return false;
    }
}

function notifyStudent($to, $toName, $subject, $message) {
    $mail = new PHPMailer(true);

    try {
        // Server settings - You should replace these with your actual SMTP provider details
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';         // Set the SMTP server to send through
        $mail->SMTPAuth   = true;                       // Enable SMTP authentication
        $mail->Username   = 'arthurkellen0@gmail.com';   // SMTP username - IMPORTANT: Replace with a secure environment variable or config file in production
        $mail->Password   = 'nlil mogs wgbd yljr';            // SMTP password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;                        // TCP port to connect to

        // Recipients
        $mail->setFrom('arthurkellen0@gmail.com', 'eLogbook System');
        $mail->addAddress($to, $toName);

        // Content
        $mail->isHTML(false);                           // Set email format to plain text
        $mail->Subject = $subject;
        $mail->Body    = $message;

        return $mail->send();
    } catch (Exception $e) {
        // Log error if sending fails
        error_log("Notification Error: " . $mail->ErrorInfo);
        return false;
    }
}
?>