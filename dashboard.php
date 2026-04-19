<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$user = $_SESSION['user'];
$role = $_SESSION['role'];

// Handle Mark as Read
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['mark_read'])) {
    $ann_id = (int)$_POST['announcement_id'];
    $u_id = 0;
    
    // Get the correct ID based on role
    if ($role === 'student') $u_id = $user['student_id'];
    elseif ($role === 'supervisor') $u_id = $user['supervisor_id'];
    elseif ($role === 'admin') $u_id = $user['admin_id'];

    $stmt = $conn->prepare("INSERT IGNORE INTO announcement_reads (announcement_id, user_id, user_role) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $ann_id, $u_id, $role);
    $stmt->execute();
    header("Location: dashboard.php");
    exit();
}

// Calculate Unread Notifications Count
$u_id = ($role === 'student') ? $user['student_id'] : (($role === 'supervisor') ? $user['supervisor_id'] : $user['admin_id']);
$count_stmt = $conn->prepare("
    SELECT COUNT(*) as unread_count 
    FROM announcements a 
    LEFT JOIN announcement_reads ar ON a.id = ar.announcement_id 
        AND ar.user_id = ? 
        AND ar.user_role = ?
    WHERE (a.target_role = ? OR a.target_role = 'all')
    AND ar.id IS NULL
");
$count_stmt->bind_param("iss", $u_id, $role, $role);
$count_stmt->execute();
$unread_count = $count_stmt->get_result()->fetch_assoc()['unread_count'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Logbook</title>
    <link rel="stylesheet" href="style.css?v=<?php echo filemtime('style.css'); ?>">
    <style>
        .notif-panel { background: #fff; border-radius: 15px; padding: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); margin-bottom: 25px; border: 1px solid #eef2ff; }
        .notif-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; border-bottom: 2px solid #f8f9fa; padding-bottom: 10px; }
        .notif-item { display: flex; align-items: flex-start; gap: 12px; padding: 12px; border-radius: 10px; transition: background 0.2s; text-align: left; }
        .notif-item:hover { background: #fcfcff; }
        .notif-icon { background: #667eea; color: white; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 14px; }
        .notif-content h4 { margin: 0; font-size: 0.95rem; color: #333; }
        .notif-content p { margin: 3px 0 0 0; font-size: 0.85rem; color: #666; background: none !important; padding: 0 !important; }
        .alert-badge { background: #ff4757; color: white; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: bold; margin-left: 5px; vertical-align: middle; }
        .notif-item { position: relative; }
        .mark-read-btn { background: none; border: none; color: #ccc; cursor: pointer; font-size: 1.1rem; padding: 5px; position: absolute; right: 10px; top: 10px; width: auto; box-shadow: none; margin: 0; }
        .mark-read-btn:hover { color: #28a745; transform: none; box-shadow: none; }
    </style>
</head>
<body>
<div class="dashboard">
    <div class="profile">
        <div style="display: flex; align-items: center; gap: 15px;">
            <div class="avatar"><?php echo strtoupper(substr(htmlspecialchars($user['name']), 0, 1)); ?></div>
            <button id="notifToggle" class="bell-btn <?php echo ($unread_count > 0) ? 'bell-shake' : ''; ?>" title="View Notifications">
                🔔
                <?php if ($unread_count > 0): ?>
                    <span class="bell-badge"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </button>
        </div>
        <div class="profile-info">
            <h2>Welcome, <?php echo htmlspecialchars($user['name']); ?>!</h2>
            <p class="role">Role: <span class="role-badge"><?php echo ucfirst($role); ?></span></p>
        </div>
    </div>

    <div class="actions-grid">
        <?php if ($role == 'student'): ?>
            <a href="student_logs.php" class="action-card btn">View My Logs</a>
            <a href="reports.php" class="action-card btn">Weekly/Monthly Reports</a>
            <?php
            $student_id = $user['student_id'] ?? null;
            if ($student_id) {
                $stmt = $conn->prepare("SELECT s.name FROM supervisors s JOIN students st ON st.supervisor_id = s.supervisor_id WHERE st.student_id = ?");
                $stmt->bind_param("i", $student_id);
                $stmt->execute();
                $res = $stmt->get_result();
                if ($row = $res->fetch_assoc()) {
                    echo '<div class="assigned-supervisor">Assigned Supervisor: <strong>' . htmlspecialchars($row['name']) . '</strong></div>';
                }
            }
            ?>
        <?php elseif ($role == 'admin'): ?>
            <a href="admin_users.php" class="action-card btn">Manage All Users</a>
            <a href="admin_manage_supervisors.php" class="action-card btn">University Supervisors</a>
            <a href="admin_logs.php" class="action-card btn">Log Oversight</a>
            <a href="admin_reports.php" class="action-card btn">Report Oversight</a>
            <a href="admin_announcements.php" class="action-card btn">Announcements</a>
            <a href="admin_stats.php" class="action-card btn">System Stats</a>
            <a href="admin_export.php" class="action-card btn">Export Data</a>
            <a href="admin_settings.php" class="action-card btn">System Settings</a>
        <?php else: ?>
            <a href="supervisor_signs.php" class="action-card btn">University Review: Logs</a>
            <a href="review_reports.php" class="action-card btn">University Review: Reports</a>
        <?php endif; ?>
    </div>

    <a href="logout.php" class="btn logout">Logout</a>
</div>

<!-- Notification Sidebar Overlay -->
<div id="notifOverlay" class="notif-overlay"></div>

<!-- Notification Sidebar Panel -->
<div id="notifSidebar" class="notif-sidebar">
    <div class="notif-sidebar-header">
        <h3>Notifications</h3>
        <button id="closeNotif" class="close-notif-btn">&times;</button>
    </div>
    <div class="notif-sidebar-content">
        <?php
        // Get the correct ID for the unread filter
        $u_id = ($role === 'student') ? $user['student_id'] : (($role === 'supervisor') ? $user['supervisor_id'] : $user['admin_id']);

        $stmt_ann = $conn->prepare("
            SELECT a.* 
            FROM announcements a 
            LEFT JOIN announcement_reads ar ON a.id = ar.announcement_id 
                AND ar.user_id = ? 
                AND ar.user_role = ?
            WHERE (a.target_role = ? OR a.target_role = 'all')
            AND ar.id IS NULL
            ORDER BY a.created_at DESC
        ");
        $stmt_ann->bind_param("iss", $u_id, $role, $role);
        $stmt_ann->execute();
        $ann_result = $stmt_ann->get_result();

        if ($ann_result && $ann_result->num_rows > 0):
            while ($ann = $ann_result->fetch_assoc()): 
                $is_new = (strtotime($ann['created_at']) > strtotime('-24 hours'));
        ?>
            <div class="notif-item">
                <div class="notif-icon">📢</div>
                <div class="notif-content">
                    <h4><?php echo htmlspecialchars($ann['title']); ?><?php if($is_new) echo '<span class="alert-badge">NEW</span>'; ?></h4>
                    <p><?php echo nl2br(htmlspecialchars($ann['message'])); ?></p>
                    <small style="color: #aaa; font-size: 0.75rem;"><?php echo date('M d, g:i A', strtotime($ann['created_at'])); ?></small>
                </div>
                <form method="POST" style="display:inline; margin:0; padding:0;">
                    <input type="hidden" name="announcement_id" value="<?php echo $ann['id']; ?>">
                    <button type="submit" name="mark_read" class="mark-read-btn" title="Mark as Read">✓</button>
                </form>
            </div>
        <?php endwhile; else: ?>
            <p style="padding: 20px; color: #999;">No new notifications</p>
        <?php endif; ?>
    </div>
    <div class="notif-sidebar-footer">
        <a href="view_announcements.php">View Announcement History</a>
    </div>
</div>

<script>
    const toggle = document.getElementById('notifToggle');
    const sidebar = document.getElementById('notifSidebar');
    const overlay = document.getElementById('notifOverlay');
    const closeBtn = document.getElementById('closeNotif');

    const openPanel = () => { sidebar.classList.add('open'); overlay.classList.add('show'); };
    const closePanel = () => { sidebar.classList.remove('open'); overlay.classList.remove('show'); };

    toggle.onclick = openPanel;
    closeBtn.onclick = closePanel;
    overlay.onclick = closePanel;
</script>
</body>
</html>
