<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Clear log
if (isset($_GET['clear_log']) && validate_csrf_token($_GET['csrf_token']??'')) {
    $pdo->exec("DELETE FROM activity_log");
    redirect('activity_log.php');
}

$search    = clean_input($_GET['search']??'');
$where     = $search ? "WHERE (u.username LIKE :q OR al.action LIKE :q OR al.target LIKE :q)" : "";
$params    = $search ? [':q'=>"%$search%"] : [];
$stmt      = $pdo->prepare("SELECT al.*, u.username FROM activity_log al JOIN users u ON u.id=al.admin_id $where ORDER BY al.created_at DESC LIMIT 200");
$stmt->execute($params);
$logs      = $stmt->fetchAll();
$csrf      = generate_csrf_token();
include __DIR__ . '/../includes/header.php';
?>
<h1 style="display:none">Activity Log</h1>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:12px">
    <div>
        <h2 style="font-size:1.3rem;font-weight:700;color:var(--text);margin:0">Activity Log</h2>
        <p style="color:var(--muted);font-size:.84rem;margin:4px 0 0">Who changed what and when. Last 200 entries.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <form method="GET" style="display:flex;gap:8px">
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search…" class="form-input" style="width:200px">
            <button type="submit" class="btn btn-primary btn-sm">Search</button>
        </form>
        <?php if (count($logs)>0): ?>
        <a href="?clear_log=1&csrf_token=<?php echo urlencode($csrf); ?>"
           onclick="return confirm('Clear entire activity log?')"
           class="btn btn-danger btn-sm">Clear Log</a>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <?php if (count($logs)===0): ?>
        <p style="text-align:center;padding:48px 0;color:var(--muted)">No activity logged yet.</p>
    <?php else: ?>
    <div style="overflow-x:auto">
        <table class="data-table">
            <thead><tr><th>Admin</th><th>Action</th><th>Target</th><th>Detail</th><th>IP</th><th>Time</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px">
                            <div style="width:26px;height:26px;border-radius:50%;background:rgba(99,102,241,.2);display:flex;align-items:center;justify-content:center;font-size:.7rem;font-weight:700;color:#818cf8;flex-shrink:0"><?php echo strtoupper(substr($log['username'],0,1)); ?></div>
                            <span style="font-weight:500"><?php echo htmlspecialchars($log['username']); ?></span>
                        </div>
                    </td>
                    <td><?php echo htmlspecialchars($log['action']); ?></td>
                    <td><?php echo $log['target'] ? '<span class="badge badge-indigo">'.htmlspecialchars($log['target']).'</span>' : '<span style="color:var(--muted)">—</span>'; ?></td>
                    <td style="color:var(--muted);font-size:.78rem;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?php echo $log['detail'] ? htmlspecialchars($log['detail']) : '—'; ?></td>
                    <td style="color:var(--muted);font-size:.78rem"><?php echo htmlspecialchars($log['ip_address']??'—'); ?></td>
                    <td style="color:var(--muted);font-size:.78rem;white-space:nowrap"><?php echo date('M d, Y g:i A', strtotime($log['created_at'])); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
