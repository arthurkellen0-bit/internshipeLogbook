<?php
require 'db_connect.php';
require 'notifications.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] != 'student') {
    exit('Unauthorized');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['pdf'], $_POST['report_id'])) {
    $pdfDataUri = $_POST['pdf'];
    $report_id = (int)$_POST['report_id'];
    $student_id = $_SESSION['user']['student_id'];

    // Extract base64 content from Data URI (standard format from html2pdf)
    if (preg_match('/^data:application\/pdf;base64,(.*)$/', $pdfDataUri, $matches)) {
        $pdfContent = base64_decode($matches[1]);
        
        // Re-verify report and fetch supervisor details
        $sql = "SELECT s.name as student_name, sup.email as supervisor_email, sup.name as supervisor_name, r.period 
                FROM reports r 
                JOIN students s ON r.student_id = s.student_id 
                JOIN supervisors sup ON s.supervisor_id = sup.supervisor_id 
                WHERE r.report_id = ? AND r.student_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $report_id, $student_id);
        $stmt->execute();
        $details = $stmt->get_result()->fetch_assoc();

        if ($details && $details['supervisor_email']) {
            $subject = "Digital Logbook: Report Submission - " . $details['student_name'];
            $message = "Hello " . $details['supervisor_name'] . ",\n\n" . 
                       $details['student_name'] . " has just downloaded their " . $details['period'] . " report.\n\n" .
                       "A copy of this report has been automatically attached to this email for your records.";
            $fileName = "Report_" . str_replace(' ', '_', $details['student_name']) . "_" . str_replace(' ', '_', $details['period']) . ".pdf";

            notifyWithAttachment($details['supervisor_email'], $details['supervisor_name'], $subject, $message, $pdfContent, $fileName);
        }
    }
}
?>