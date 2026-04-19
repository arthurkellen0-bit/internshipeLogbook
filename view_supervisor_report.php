<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] != 'supervisor') {
    header("Location: login.php");
    exit();
}

$report_id = $_GET['id'];

$sql = "SELECT r.*, s.name as student_name, s.email as student_email, s.course, s.university, s.internship_organisation 
        FROM reports r 
        JOIN students s ON r.student_id = s.student_id 
        WHERE r.report_id = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("SQL Error: " . $conn->error . ". Ensure 'internship_organisation' exists in the students table.");
}

$stmt->bind_param("i", $report_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: review_reports.php");
    exit();
}

$report = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Report | eLogbook</title>
    <link rel="stylesheet" href="style.css">
    <!-- Required for PDF generation -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        .dashboard { width: 900px; max-width: 95%; }
        .report-header { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .report-content { background: white; padding: 20px; border: 1px solid #ddd; border-radius: 8px; line-height: 1.8; }
        .status-badge { padding: 5px 10px; border-radius: 3px; font-size: 12px; }
        .status-pending { background: #ffc107; color: #000; }
        .status-approved { background: #28a745; color: #fff; }
        .status-rejected { background: #dc3545; color: #fff; }
        .status-needs_info { background: #17a2b8; color: #fff; }
    </style>
</head>
<body>
<div class="dashboard">
    <div id="printableReport">
    <h2>Student Report</h2>
    
    <div class="report-header">
        <p><strong>Student:</strong> <?php echo htmlspecialchars($report['student_name']); ?></p>
        <p><strong>Course:</strong> <?php echo htmlspecialchars($report['course']); ?></p>
        <p><strong>University:</strong> <?php echo htmlspecialchars($report['university']); ?></p>
        <p><strong>Organization:</strong> <?php echo !empty($report['internship_organisation']) ? htmlspecialchars($report['internship_organisation']) : 'N/A'; ?></p>
        <p><strong>Type:</strong> <?php
            $types = ['weekly' => 'Weekly Summary', 'monthly' => 'Monthly Summary', 'final' => 'Final Report'];
            echo $types[$report['report_type']]; 
        ?></p>
        <?php if (!empty($report['period'])): ?>
        <p><strong>Period:</strong> <?php echo htmlspecialchars($report['period']); ?></p>
        <?php endif; ?>
        <p><strong>Submitted:</strong> <?php echo date('F d, Y', strtotime($report['created_at'])); ?></p>
        <p><strong>Status:</strong> 
            <span class="status-badge status-<?php echo $report['status']; ?>">
                <?php 
                $statusLabels = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'needs_info' => 'Needs Info'];
                echo $statusLabels[$report['status']];
                ?>
            </span>
        </p>
    </div>
    
    <h3>Report Content:</h3>
    <div class="report-content">
        <?php echo nl2br(htmlspecialchars($report['content'])); ?>
    </div>
    
    <?php if (!empty($report['photos'])): ?>
    <div style="margin-top: 20px;">
        <h3>Attached Photos:</h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px; margin-top: 15px;">
            <?php 
            $photos = json_decode($report['photos'], true);
            if (is_array($photos)) {
                foreach ($photos as $photo) {
                    if (file_exists($photo)) {
                        echo '<a href="' . $photo . '" target="_blank">';
                        echo '<img src="' . $photo . '" style="width:100%; height:150px; object-fit:cover; border-radius:8px; border:2px solid #ddd;" alt="Report Photo">';
                        echo '</a>';
                    }
                }
            }
            ?>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($report['supervisor_comments'])): ?>
    <div style="margin-top: 20px; padding: 15px; background: #fff3cd; border-radius: 8px;">
        <h3>Your Feedback:</h3>
        <p><?php echo nl2br(htmlspecialchars($report['supervisor_comments'])); ?></p>
    </div>
    <?php endif; ?>
    </div>
    
    <div style="margin-top: 20px;">
        <a href="review_reports.php" class="btn">Back to Reports</a>
        <button id="downloadPDF" class="btn" style="background: #28a745;">Download as PDF</button>
        <button onclick="window.print()" class="btn" style="background: #6c757d;">Print Report</button>
    </div>
</div>

<script>
document.getElementById('downloadPDF').addEventListener('click', function () {
    const element = document.getElementById('printableReport');
    const fileName = "Student_Report_<?php echo addslashes($report['student_name']); ?>.pdf";
    
    const opt = {
        margin:       0.5,
        filename:     fileName,
        image:        { type: 'jpeg', quality: 0.98 },
        html2canvas:  { scale: 2, useCORS: true },
        jsPDF:        { unit: 'in', format: 'a4', orientation: 'portrait' }
    };

    html2pdf().set(opt).from(element).save();
});
</script>
</body>
</html>
