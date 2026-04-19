<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] != 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user']['student_id'];

$error = '';
$success = '';

// Handle locking a week
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['lock_week'])) {
    $week_to_lock = (int)$_POST['week_to_lock'];
    
    // Check if the week is already locked or if a report already exists for it
    $check_locked_sql = "SELECT * FROM student_locked_weeks WHERE student_id = ? AND week_number = ?";
    $check_locked_stmt = $conn->prepare($check_locked_sql);
    $check_locked_stmt->bind_param("ii", $student_id, $week_to_lock);
    $check_locked_stmt->execute();
    if ($check_locked_stmt->get_result()->num_rows == 0) {
        $insert_lock_sql = "INSERT INTO student_locked_weeks (student_id, week_number) VALUES (?, ?)";
        $insert_lock_stmt = $conn->prepare($insert_lock_sql);
        $insert_lock_stmt->bind_param("ii", $student_id, $week_to_lock);
        if ($insert_lock_stmt->execute()) $success = "Week $week_to_lock has been locked. A weekly report will be generated soon.";
        else $error = "Error locking week $week_to_lock.";
    } else $error = "Week $week_to_lock is already locked or a report has been generated.";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_log'])) {
    $date = $_POST['date'];
    $week_number = isset($_POST['week_number']) ? $_POST['week_number'] : NULL;
    $hours_worked = isset($_POST['hours_worked']) ? (float)$_POST['hours_worked'] : 0.0;
    $activity = isset($_POST['activity']) ? $_POST['activity'] : '';
    $experience_lessons = isset($_POST['experience_lessons']) ? $_POST['experience_lessons'] : '';
    $suggestions = isset($_POST['suggestions']) ? $_POST['suggestions'] : '';
    $photo_path = NULL;

    // Check if the week is locked before adding a new log
    $check_locked_week_sql = "SELECT * FROM student_locked_weeks WHERE student_id = ? AND week_number = ?";
    $check_locked_week_stmt = $conn->prepare($check_locked_week_sql);
    $check_locked_week_stmt->bind_param("ii", $student_id, $week_number);
    $check_locked_week_stmt->execute();
    if ($check_locked_week_stmt->get_result()->num_rows > 0) {
        $error = "Cannot add logs to Week $week_number. It has been locked.";
    } else {
    // Check for duplicate log
    $check_sql = "SELECT log_id FROM logs WHERE student_id = ? AND log_date = ? AND week_number = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("isi", $student_id, $date, $week_number);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {
        $error = "You have already submitted a log for this date and week.";
    } else {
        // Handle photo upload
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['photo']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $newname = 'log_' . $student_id . '_' . time() . '.' . $ext;
                $upload_path = 'uploads/' . $newname;
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                    $photo_path = $upload_path;
                }
            }
        }
        $sql = "INSERT INTO logs (student_id, log_date, week_number, hours_worked, activity, experience_lessons, suggestions, photo_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("isidssss", $student_id, $date, $week_number, $hours_worked, $activity, $experience_lessons, $suggestions, $photo_path);
        if ($stmt->execute()) {
            $success = "Log entry added successfully!";
        } else {
            $error = "Error adding log entry.";
        }
    }
    }
}

$sql = "SELECT * FROM logs WHERE student_id = ? ORDER BY log_date DESC";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
$stmt->bind_param("i", $student_id);
$stmt->execute();
$logs = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Logs | eLogbook</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .dashboard {
            width: 1200px;
            max-width: 98%;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        table th, table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        table th {
            background: #007bff;
            color: white;
        }
        .form-group {
            margin: 10px 0;
            text-align: left;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 12px;
        }
        .status-pending {
            background: #ffc107;
            color: #000;
        }
        .status-approved {
            background: #28a745;
            color: #fff;
        }
        .status-rejected {
            background: #dc3545;
            color: #fff;
        }
        .status-needs_info {
            background: #17a2b8;
            color: #fff;
        }
        .week-actions {
            display: flex;
            gap: 10px;
        }
    </style>
</head>
<body>
<div class="dashboard">
    <h2>Your eLogbook Entries</h2>
    
    <?php if (isset($success)) echo "<p style='color: green;'>$success</p>"; ?>
    <?php if (isset($error) && !empty($error)) echo "<p class='error'>$error</p>"; ?>
    
    <form method="POST" style="text-align: left; margin: 20px 0;" enctype="multipart/form-data">
        <h3>Add New Log Entry</h3>
        <div class="form-group">
            <label>Date:</label>
            <input type="date" name="date" required>
        </div>
        <div class="form-group">
            <label>Week Number: <small style="color:#666;">(e.g., 1 for first week, 2 for second week, etc.)</small></label>
            <input type="number" name="week_number" min="1" max="52" placeholder="1" style="width: 100px;">
        </div>
        <div class="form-group">
            <label>Hours Worked:</label>
            <input type="number" name="hours_worked" step="0.5" min="0" max="24" required style="width: 100px;">
        </div>
        <div class="form-group">
            <label>Daily Activities: <small style="color:#666;">(Enter each activity on a new line starting with - or *)</small></label>
            <textarea name="activity" rows="4" required style="width: 90%;" placeholder="- Activity 1&#10;- Activity 2&#10;- Activity 3"></textarea>
        </div>
        <div class="form-group">
            <label>Experience Lessons: <small style="color:#666;">(Enter each lesson on a new line starting with - or *)</small></label>
            <textarea name="experience_lessons" rows="4" required style="width: 90%;" placeholder="- Lesson 1&#10;- Lesson 2&#10;- Lesson 3"></textarea>
        </div>
        <div class="form-group">
            <label>Suggestions: <small style="color:#666;">(Enter each suggestion on a new line starting with - or *)</small></label>
            <textarea name="suggestions" rows="4" required style="width: 90%;" placeholder="- Suggestion 1&#10;- Suggestion 2&#10;- Suggestion 3"></textarea>
        </div>
        <div class="form-group">
            <label>Attach Photo: <small style="color:#666;">(Optional - JPG, PNG, GIF)</small></label>
            <input type="file" name="photo" accept="image/*">
        </div>
        <button type="submit" name="add_log">Add Log Entry</button>
    </form>
    
    <hr style="margin: 30px 0;">

    <h3>Manage Weeks</h3>
    <?php
    $distinct_weeks_sql = "SELECT DISTINCT week_number FROM logs WHERE student_id = ? AND week_number IS NOT NULL ORDER BY week_number ASC";
    $distinct_weeks_stmt = $conn->prepare($distinct_weeks_sql);
    $distinct_weeks_stmt->bind_param("i", $student_id);
    $distinct_weeks_stmt->execute();
    $distinct_weeks_result = $distinct_weeks_stmt->get_result();

    if ($distinct_weeks_result->num_rows > 0): ?>
        <div class="week-actions">
            <?php while ($week_row = $distinct_weeks_result->fetch_assoc()):
                $current_week = $week_row['week_number'];
                
                // Check if week is locked
                $is_locked_sql = "SELECT * FROM student_locked_weeks WHERE student_id = ? AND week_number = ?";
                $is_locked_stmt = $conn->prepare($is_locked_sql);
                $is_locked_stmt->bind_param("ii", $student_id, $current_week);
                $is_locked_stmt->execute();
                $is_locked = ($is_locked_stmt->get_result()->num_rows > 0);

                // Check if weekly report already generated
                $report_generated_sql = "SELECT * FROM reports WHERE student_id = ? AND report_type = 'weekly' AND period = ?";
                $report_generated_stmt = $conn->prepare($report_generated_sql);
                $period_label = "Week $current_week";
                $report_generated_stmt->bind_param("is", $student_id, $period_label);
                $report_generated_stmt->execute();
                $report_generated = ($report_generated_stmt->get_result()->num_rows > 0);
            ?>
                <div style="border: 1px solid #eee; padding: 10px; border-radius: 8px; text-align: center;">
                    <strong>Week <?php echo $current_week; ?></strong><br>
                    <?php if ($report_generated): ?>
                        <span style="color: #28a745; font-size: 0.9em;">Weekly Report Generated</span>
                    <?php elseif ($is_locked): ?>
                        <span style="color: #ffc107; font-size: 0.9em;">Locked (Report Pending)</span>
                    <?php else: ?>
                        <form method="POST" style="margin-top: 5px;">
                            <input type="hidden" name="week_to_lock" value="<?php echo $current_week; ?>">
                            <button type="submit" name="lock_week" style="padding: 5px 10px; margin: 0; font-size: 0.9em; background: #667eea;">Lock Week</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <p>No weeks with logs yet to manage.</p>
    <?php endif; ?>

    <h3>Previous Entries</h3>
    <?php if ($logs->num_rows > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Daily Activities</th>
                <th>Experience Lessons</th>
                <th>Suggestions</th>
                <th>Photo</th>
                <th>Status</th>
                <th>University Supervisor</th>
                <th>Organization Supervisor</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($log = $logs->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($log['log_date']); ?></td>
                <td><?php echo formatAsBullets($log['activity']); ?></td>
                <td><?php echo formatAsBullets($log['experience_lessons']); ?></td>
                <td><?php echo formatAsBullets($log['suggestions']); ?></td>
                <td>
                    <?php if (!empty($log['photo_path']) && file_exists($log['photo_path'])): ?>
                        <a href="<?php echo $log['photo_path']; ?>" target="_blank">
                            <img src="<?php echo $log['photo_path']; ?>" style="max-width:100px; max-height:100px; border-radius:4px;" alt="Log Photo">
                        </a>
                    <?php else: ?>
                        <span style="color:#999;">No photo</span>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="status-badge status-<?php echo $log['status']; ?>">
                        <?php 
                        $statusLabels = [
                            'pending' => '⏳ Pending',
                            'approved' => '✓ Approved',
                            'rejected' => '✗ Rejected',
                            'needs_info' => 'ℹ Needs Info'
                        ];
                        echo $statusLabels[$log['status']];
                        ?>
                    </span>
                </td>
                <td>
                    <?php if (!empty($log['supervisor_comments'])): ?>
                        <div style="background: #f8f9fa; padding: 8px; border-radius: 4px; font-size: 13px;">
                            <?php echo nl2br(htmlspecialchars($log['supervisor_comments'])); ?>
                            <div style="margin-top:5px; font-weight:bold; color:#007bff;">
                                Marks: <?php echo (int)($log['supervisor_marks'] ?? 0); ?>/100
                            </div>
                        </div>
                    <?php else: ?>
                        <span style="color: #999;">No feedback yet</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (!empty($log['org_supervisor_comments'])): ?>
                        <div style="background: #fff3cd; padding: 8px; border-radius: 4px; font-size: 13px;">
                            <?php echo nl2br(htmlspecialchars($log['org_supervisor_comments'])); ?>
                            <div style="margin-top:5px; font-weight:bold; color:#856404;">
                                Marks: <?php echo (int)($log['org_supervisor_marks'] ?? 0); ?>/100
                            </div>
                        </div>
                    <?php else: ?>
                        <span style="color: #999;">No comments yet</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p>No log entries yet. Add your first entry above!</p>
    <?php endif; ?>
    
    <a href="dashboard.php" class="btn">Back to Dashboard</a>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectors = 'textarea[name="activity"], textarea[name="experience_lessons"], textarea[name="suggestions"]';
    const textareas = document.querySelectorAll(selectors);

    // Save Draft Logic
    const draftKey = 'log_draft_<?php echo $student_id; ?>';
    const formFields = document.querySelectorAll('input[name="date"], input[name="week_number"], input[name="hours_worked"], ' + selectors);

    // Load saved draft on page load
    const savedDraft = JSON.parse(localStorage.getItem(draftKey));
    if (savedDraft) {
        formFields.forEach(field => {
            if (savedDraft[field.name]) field.value = savedDraft[field.name];
        });
    }

    // Listen for input changes to update the draft in localStorage
    formFields.forEach(field => {
        field.addEventListener('input', () => {
            const data = {};
            formFields.forEach(f => data[f.name] = f.value);
            localStorage.setItem(draftKey, JSON.stringify(data));
        });
    });

    // Clear draft after successful submission
    <?php if (!empty($success)): ?>
    localStorage.removeItem(draftKey);
    <?php endif; ?>

    textareas.forEach(textarea => {
        textarea.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                const start = this.selectionStart;
                const end = this.selectionEnd;
                const value = this.value;

                const before = value.substring(0, start);
                const after = value.substring(end);
                const lines = before.split('\n');
                const currentLine = lines[lines.length - 1];

                // Detect if the current line starts with a common bullet pattern
                const match = currentLine.match(/^(\s*[-*•]\s*)/);

                if (match) {
                    const bullet = match[1];

                    // If the current line only contains the bullet, clear it to end the list
                    if (currentLine.trim() === bullet.trim()) {
                        e.preventDefault();
                        const newBefore = before.substring(0, before.length - currentLine.length);
                        this.value = newBefore + '\n' + after;
                        this.selectionStart = this.selectionEnd = newBefore.length + 1;
                    } else {
                        // Otherwise, automatically carry the bullet to the new line
                        e.preventDefault();
                        this.value = before + '\n' + bullet + after;
                        this.selectionStart = this.selectionEnd = start + 1 + bullet.length;
                    }
                }
            }
        });

        // Automatically add the first bullet point when the textarea is focused and empty
        textarea.addEventListener('focus', function() {
            if (this.value.trim() === '') {
                this.value = '- ';
            }
        });
    });
});
</script>
</body>
</html>
