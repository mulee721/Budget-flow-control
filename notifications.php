<?php
require_once 'includes/auth_check.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$uid = $_SESSION['user_id'];

// Mark all read
if (isset($_GET['mark_all_read'])) {
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$uid]);
    redirect('notifications.php');
}
// Mark single read
if (isset($_GET['read_id']) && validate_csrf_token($_GET['csrf_token'] ?? '')) {
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?")->execute([$_GET['read_id'], $uid]);
    redirect('notifications.php');
}
// Delete
if (isset($_GET['delete_id']) && validate_csrf_token($_GET['csrf_token'] ?? '')) {
    $pdo->prepare("DELETE FROM notifications WHERE id=? AND user_id=?")->execute([$_GET['delete_id'], $uid]);
    redirect('notifications.php');
}

$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC");
$stmt->execute([$uid]);
$notifications = $stmt->fetchAll();
$unread = array_filter($notifications, fn($n) => !$n['is_read']);
$csrf = generate_csrf_token();
include 'includes/header.php';
?>
<h1 style="display:none">Notifications</h1>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px">
    <div>
        <h2 style="font-size:1.3rem;font-weight:700;color:var(--text);margin:0">Notifications
            <?php if (count($unread) > 0): ?>
                <span class="badge badge-red" style="margin-left:8px"><?php echo count($unread); ?> new</span>
            <?php endif; ?>
        </h2>
    </div>
    <?php if (count($notifications) > 0): ?>
    <a href="?mark_all_read=1" class="btn btn-ghost btn-sm">Mark all read</a>
    <?php endif; ?>
</div>

<div class="card">
    <?php if (count($notifications) === 0): ?>
        <div style="text-align:center;padding:48px 0;color:var(--muted)">
            <svg width="36" height="36" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 10px;display:block"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
            No notifications yet.
        </div>
    <?php else: ?>
    <div style="display:flex;flex-direction:column">
    <?php foreach ($notifications as $n):
        $icon_color = $n['type'] === 'warning' ? '#f59e0b' : ($n['type'] === 'success' ? '#10b981' : '#6366f1');
        $bg = !$n['is_read'] ? 'rgba(99,102,241,0.04)' : 'transparent';
    ?>
        <div style="display:flex;align-items:flex-start;gap:14px;padding:14px 0;border-bottom:1px solid var(--border);background:<?php echo $bg; ?>;border-radius:8px;padding-left:8px">
            <div style="width:36px;height:36px;border-radius:50%;background:<?php echo $icon_color; ?>20;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <?php if ($n['type'] === 'warning'): ?>
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="<?php echo $icon_color; ?>" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                <?php elseif ($n['type'] === 'success'): ?>
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="<?php echo $icon_color; ?>" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <?php else: ?>
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="<?php echo $icon_color; ?>" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <?php endif; ?>
            </div>
            <div style="flex:1;min-width:0">
                <p style="margin:0;font-size:.86rem;color:var(--text);font-weight:<?php echo $n['is_read'] ? '400' : '600'; ?>"><?php echo htmlspecialchars($n['message']); ?></p>
                <p style="margin:4px 0 0;font-size:.74rem;color:var(--muted)"><?php echo date('M d, Y g:i A', strtotime($n['created_at'])); ?></p>
            </div>
            <div style="display:flex;gap:6px;flex-shrink:0">
                <?php if (!$n['is_read']): ?>
                <a href="?read_id=<?php echo $n['id']; ?>&csrf_token=<?php echo urlencode($csrf); ?>" class="btn btn-ghost btn-sm" title="Mark read">✓</a>
                <?php endif; ?>
                <a href="?delete_id=<?php echo $n['id']; ?>&csrf_token=<?php echo urlencode($csrf); ?>" onclick="return confirm('Delete?')" style="color:var(--muted);text-decoration:none;padding:6px" title="Delete">
                    <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </a>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
