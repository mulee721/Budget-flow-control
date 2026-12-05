<?php
/**
 * admin/announcements.php — Notifications & Announcements (Super Admin only)
 * Send platform-wide announcements to all or specific users.
 */
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$admin_id = $_SESSION['user_id'];
$success  = $error = '';

/* ── Send announcement ──────────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_announcement'])) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Security token mismatch.";
    } else {
        $message  = clean_input($_POST['message'] ?? '');
        $type     = in_array($_POST['type'] ?? '', ['info','warning','success']) ? $_POST['type'] : 'info';
        $target   = $_POST['target'] ?? 'all';          // 'all' or user id
        $ip       = $_SERVER['REMOTE_ADDR'] ?? null;

        if (empty($message)) {
            $error = "Message cannot be empty.";
        } else {
            if ($target === 'all') {
                // Send to all active users
                $users = $pdo->query("SELECT id FROM users WHERE role='user' AND status='active'")->fetchAll();
                $stmt  = $pdo->prepare("INSERT INTO notifications (user_id,message,type) VALUES (?,?,?)");
                foreach ($users as $u) {
                    $stmt->execute([$u['id'], $message, $type]);
                }
                $count = count($users);
                $pdo->prepare("INSERT INTO activity_log (admin_id,action,detail,ip_address) VALUES (?,?,?,?)")
                    ->execute([$admin_id, 'sent announcement to all users', "message=".substr($message,0,80), $ip]);
                $success = "Announcement sent to <strong>$count active users</strong>.";
            } else {
                $tid = (int)$target;
                $pdo->prepare("INSERT INTO notifications (user_id,message,type) VALUES (?,?,?)")
                    ->execute([$tid, $message, $type]);
                $pdo->prepare("INSERT INTO activity_log (admin_id,action,target,detail,ip_address) VALUES (?,?,?,?,?)")
                    ->execute([$admin_id, 'sent announcement to user', "user:$tid", "message=".substr($message,0,80), $ip]);
                $success = "Notification sent to selected user.";
            }
        }
    }
}

/* ── Delete notification ────────────────────────────────────────────────── */
if (isset($_GET['delete_id']) && validate_csrf_token($_GET['csrf_token'] ?? '')) {
    $pdo->prepare("DELETE FROM notifications WHERE id=?")->execute([(int)$_GET['delete_id']]);
    $success = "Notification deleted.";
}

/* ── Clear all ──────────────────────────────────────────────────────────── */
if (isset($_GET['clear_all']) && validate_csrf_token($_GET['csrf_token'] ?? '')) {
    $pdo->exec("DELETE FROM notifications");
    $pdo->prepare("INSERT INTO activity_log (admin_id,action,ip_address) VALUES (?,?,?)")
        ->execute([$admin_id, 'cleared all notifications', $_SERVER['REMOTE_ADDR']??null]);
    $success = "All notifications cleared.";
}

/* ── Fetch data ─────────────────────────────────────────────────────────── */
$users = $pdo->query("SELECT id, username FROM users WHERE role='user' ORDER BY username")->fetchAll();
$notifications = $pdo->query("
    SELECT n.*, u.username FROM notifications n
    JOIN users u ON u.id = n.user_id
    ORDER BY n.created_at DESC LIMIT 100
")->fetchAll();
$total_notifs  = (int)$pdo->query("SELECT COUNT(*) FROM notifications")->fetchColumn();
$unread_notifs = (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE is_read=0")->fetchColumn();
$csrf = generate_csrf_token();

include __DIR__ . '/../includes/header.php';
?>
<h1 style="display:none">Notifications &amp; Announcements</h1>

<div style="margin-bottom:28px">
    <h2 style="font-size:1.5rem;font-weight:800;color:var(--text);margin:0">Notifications &amp; Announcements</h2>
    <p style="color:var(--muted);font-size:.88rem;margin:4px 0 0">Send announcements to all users or individual users.</p>
</div>

<?php if ($success): ?>
<div style="background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);color:#10b981;padding:12px 16px;border-radius:10px;margin-bottom:20px;font-size:.88rem;display:flex;align-items:center;gap:8px">
    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    <?php echo $success; ?>
</div>
<?php endif; ?>
<?php if ($error): ?>
<div style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);color:#ef4444;padding:12px 16px;border-radius:10px;margin-bottom:20px;font-size:.88rem">
    <?php echo htmlspecialchars($error); ?>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1.6fr;gap:24px;align-items:start">

    <!-- Send Form -->
    <div class="card">
        <div class="card-title">Send Announcement</div>
        <form method="POST" style="display:flex;flex-direction:column;gap:16px">
            <?php csrf_field(); ?>

            <div>
                <label class="form-label">Send To</label>
                <select name="target" class="form-select">
                    <option value="all">📢 All Active Users (<?php echo count($users); ?>)</option>
                    <optgroup label="── Individual User ──">
                    <?php foreach ($users as $u): ?>
                        <option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['username']); ?></option>
                    <?php endforeach; ?>
                    </optgroup>
                </select>
            </div>

            <div>
                <label class="form-label">Type</label>
                <select name="type" class="form-select">
                    <option value="info">ℹ️ Information</option>
                    <option value="warning">⚠️ Warning</option>
                    <option value="success">✅ Success / Achievement</option>
                </select>
            </div>

            <div>
                <label class="form-label">Message <span style="color:var(--expense)">*</span></label>
                <textarea name="message" class="form-input" rows="4" required
                          placeholder="Write your announcement here..."
                          style="resize:vertical;min-height:100px"></textarea>
            </div>

            <button type="submit" name="send_announcement" class="btn btn-primary" style="justify-content:center">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                Send Announcement
            </button>
        </form>
    </div>

    <!-- Notifications List -->
    <div class="card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
            <div class="card-title" style="margin:0">
                Recent Notifications
                <span style="font-size:.78rem;font-weight:400;color:var(--muted);margin-left:6px"><?php echo $total_notifs; ?> total, <?php echo $unread_notifs; ?> unread</span>
            </div>
            <?php if ($total_notifs > 0): ?>
            <a href="?clear_all=1&csrf_token=<?php echo urlencode($csrf); ?>"
               onclick="return confirm('Delete ALL notifications? This cannot be undone.')"
               class="btn btn-danger btn-sm">Clear All</a>
            <?php endif; ?>
        </div>

        <?php if (empty($notifications)): ?>
        <p style="text-align:center;color:var(--muted);padding:32px 0;font-size:.88rem">No notifications sent yet.</p>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:10px;max-height:500px;overflow-y:auto">
        <?php foreach ($notifications as $n): ?>
            <?php
            $colors = ['info'=>['#3b82f6','rgba(59,130,246,.1)'], 'warning'=>['#f59e0b','rgba(245,158,11,.1)'], 'success'=>['#10b981','rgba(16,185,129,.1)']];
            [$col, $bg] = $colors[$n['type']] ?? $colors['info'];
            ?>
            <div style="background:<?php echo $bg; ?>;border:1px solid <?php echo $col; ?>33;border-radius:10px;padding:12px 14px;display:flex;align-items:flex-start;gap:10px">
                <div style="width:8px;height:8px;border-radius:50%;background:<?php echo $col; ?>;flex-shrink:0;margin-top:5px"></div>
                <div style="flex:1;min-width:0">
                    <div style="font-size:.82rem;color:var(--text)"><?php echo htmlspecialchars($n['message']); ?></div>
                    <div style="font-size:.72rem;color:var(--muted);margin-top:4px;display:flex;gap:12px">
                        <span>→ <?php echo htmlspecialchars($n['username']); ?></span>
                        <span><?php echo date('M d, g:i A', strtotime($n['created_at'])); ?></span>
                        <span><?php echo $n['is_read'] ? '✓ Read' : '● Unread'; ?></span>
                    </div>
                </div>
                <a href="?delete_id=<?php echo $n['id']; ?>&csrf_token=<?php echo urlencode($csrf); ?>"
                   style="color:var(--muted);flex-shrink:0;text-decoration:none;font-size:1.1rem;line-height:1;padding:2px 4px;border-radius:4px"
                   title="Delete" onclick="return confirm('Delete this notification?')">×</a>
            </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
