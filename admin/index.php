<?php
/**
 * admin/index.php â€” Super Admin Overview Dashboard
 * Shows real platform stats: users, activity, finances system-wide.
 */
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$admin_id = $_SESSION['user_id'];

/* â”€â”€ Platform stats â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
$total_users   = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
$active_users  = (int)$pdo->query("SELECT COUNT(DISTINCT user_id) FROM transactions WHERE transaction_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn();
$new_signups   = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
$total_txns    = (int)$pdo->query("SELECT COUNT(*) FROM transactions")->fetchColumn();
$inactive_users= (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user' AND status='inactive'")->fetchColumn();
$total_cats    = (int)$pdo->query("SELECT COUNT(*) FROM categories WHERE archived=0")->fetchColumn();

/* â”€â”€ System-wide income & expenses â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
$sys_income = (float)$pdo->query("
    SELECT COALESCE(SUM(t.amount),0) FROM transactions t
    JOIN categories c ON c.id=t.category_id WHERE c.name='Income'")->fetchColumn();
$sys_expense = (float)$pdo->query("
    SELECT COALESCE(SUM(t.amount),0) FROM transactions t
    JOIN categories c ON c.id=t.category_id WHERE c.name!='Income'")->fetchColumn();

/* â”€â”€ User growth (last 6 months) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
$growth_labels = []; $growth_data = [];
for ($i = 5; $i >= 0; $i--) {
    $ms = date('Y-m-01', strtotime("-$i months"));
    $me = date('Y-m-t',  strtotime("-$i months"));
    $growth_labels[] = date('M Y', strtotime($ms));
    $cnt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role='user' AND created_at BETWEEN ? AND ?");
    $cnt->execute([$ms, $me . ' 23:59:59']);
    $growth_data[] = (int)$cnt->fetchColumn();
}

/* â”€â”€ Recent activity log â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
$logs = $pdo->query("
    SELECT al.*, u.username FROM activity_log al
    JOIN users u ON u.id = al.admin_id
    ORDER BY al.created_at DESC LIMIT 8
")->fetchAll();

/* â”€â”€ 5 most recently registered users â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
$recent_users = $pdo->query("
    SELECT id, username, email, status, created_at FROM users
    WHERE role='user' ORDER BY created_at DESC LIMIT 5
")->fetchAll();

$csrf = generate_csrf_token();
include __DIR__ . '/../includes/header.php';
?>
<h1 style="display:none">Overview</h1>

<!-- Page heading -->
<div style="margin-bottom:28px">
    <h2 style="font-size:1.6rem;font-weight:800;color:var(--text);margin:0">Dashboard Overview</h2>
    <p style="color:var(--muted);font-size:.9rem;margin:4px 0 0">Platform health at a glance â€” <?php echo date('l, F j Y'); ?></p>
</div>

<!-- â”€â”€ KPI Cards â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:28px">

    <?php
    $kpis = [
        ['Total Users',      $total_users,                      '#6366f1','rgba(99,102,241,.1)',   'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
        ['Active (30d)',      $active_users,                     '#10b981','rgba(16,185,129,.1)',   'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['New (7d)',          $new_signups,                      '#3b82f6','rgba(59,130,246,.1)',   'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z'],
        ['Total Transactions',$total_txns,                      '#f59e0b','rgba(245,158,11,.1)',   'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2'],
        ['System Income',    'ETB '.number_format($sys_income,0),'#10b981','rgba(16,185,129,.1)', 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V7m0 1v8m0 0v1'],
        ['System Expenses',  'ETB '.number_format($sys_expense,0),'#ef4444','rgba(239,68,68,.1)', 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'],
        ['Inactive Users',   $inactive_users,                    '#f59e0b','rgba(245,158,11,.1)',   'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728L5.636 5.636'],
        ['Categories',       $total_cats,                        '#8b5cf6','rgba(139,92,246,.1)',   'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z'],
    ];
    foreach ($kpis as [$label, $value, $color, $bg, $path]):
    ?>
    <div style="background:var(--card);border:1px solid var(--border);border-radius:14px;padding:20px;box-shadow:0 1px 3px rgba(0,0,0,.04)">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:12px">
            <span style="color:var(--muted);font-size:.8rem;font-weight:600"><?php echo $label; ?></span>
            <div style="width:36px;height:36px;background:<?php echo $bg; ?>;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="<?php echo $color; ?>" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="<?php echo $path; ?>"/></svg>
            </div>
        </div>
        <div style="font-size:1.6rem;font-weight:800;color:var(--text)"><?php echo $value; ?></div>
    </div>
    <?php endforeach; ?>
</div>

<!-- â”€â”€ Charts + Recent Activity â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ -->
<div style="display:grid;grid-template-columns:1.6fr 1fr;gap:20px;margin-bottom:24px">

    <!-- Growth Chart -->
    <div class="card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
            <div class="card-title" style="margin:0">User Growth â€” Last 6 Months</div>
        </div>
        <canvas id="growthChart" height="140"></canvas>
    </div>

    <!-- Recent Activity -->
    <div class="card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
            <div class="card-title" style="margin:0">Recent Activity</div>
            <a href="/admin/activity_log.php" style="font-size:.78rem;color:var(--primary);text-decoration:none">View all â†’</a>
        </div>
        <?php if (empty($logs)): ?>
            <p style="color:var(--muted);font-size:.84rem;text-align:center;padding:20px 0">No activity yet.</p>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:10px">
        <?php foreach ($logs as $log): ?>
            <div style="display:flex;align-items:flex-start;gap:10px;font-size:.8rem">
                <div style="width:30px;height:30px;border-radius:50%;background:linear-gradient(135deg,#ef4444,#dc2626);display:flex;align-items:center;justify-content:center;font-size:.7rem;font-weight:700;color:#fff;flex-shrink:0">
                    <?php echo strtoupper(substr($log['username'],0,1)); ?>
                </div>
                <div style="flex:1;min-width:0">
                    <div style="color:var(--text);font-weight:600"><?php echo htmlspecialchars($log['username']); ?>
                        <span style="color:var(--muted);font-weight:400"> <?php echo htmlspecialchars($log['action']); ?></span>
                    </div>
                    <div style="color:var(--muted);font-size:.72rem;margin-top:1px"><?php echo date('M d, g:i A', strtotime($log['created_at'])); ?></div>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- â”€â”€ Recently Registered Users â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ -->
<div class="card">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
        <div class="card-title" style="margin:0">Recently Registered Users</div>
        <a href="/admin/users.php" style="font-size:.78rem;color:var(--primary);text-decoration:none">Manage all â†’</a>
    </div>
    <div style="overflow-x:auto">
        <table class="data-table">
            <thead><tr><th>User</th><th>Email</th><th>Status</th><th>Joined</th><th style="text-align:right">Action</th></tr></thead>
            <tbody>
            <?php if (empty($recent_users)): ?>
                <tr><td colspan="5" style="text-align:center;padding:24px;color:var(--muted)">No users yet. <a href="/admin/users.php" style="color:var(--primary)">Create the first one</a>.</td></tr>
            <?php endif; ?>
            <?php foreach ($recent_users as $u): ?>
            <tr>
                <td>
                    <div style="display:flex;align-items:center;gap:10px">
                        <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,#06b6d4,#0d9488);display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;color:#fff">
                            <?php echo strtoupper(substr($u['username'],0,1)); ?>
                        </div>
                        <span style="font-weight:600;color:var(--text)"><?php echo htmlspecialchars($u['username']); ?></span>
                    </div>
                </td>
                <td style="color:var(--muted);font-size:.82rem"><?php echo htmlspecialchars($u['email'] ?? 'â€”'); ?></td>
                <td><?php echo $u['status']==='active' ? '<span class="badge badge-green">Active</span>' : '<span class="badge badge-red">Inactive</span>'; ?></td>
                <td style="color:var(--muted);font-size:.8rem"><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                <td style="text-align:right">
                    <a href="/admin/users.php" class="btn btn-ghost btn-sm">Manage</a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function(){
    const isDark  = document.documentElement.getAttribute('data-theme') === 'dark';
    const gridCol = isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.05)';
    const textCol = isDark ? '#9ca3af' : '#64748b';
    new Chart(document.getElementById('growthChart'), {
        type: 'line',
        data: {
            labels: <?php echo json_encode($growth_labels); ?>,
            datasets: [{
                label: 'New Users',
                data: <?php echo json_encode($growth_data); ?>,
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99,102,241,0.1)',
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#6366f1',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5,
                borderWidth: 2.5
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { labels: { color: textCol, font: { size: 11 } } } },
            scales: {
                x: { grid: { color: gridCol }, ticks: { color: textCol, font: { size: 11 } } },
                y: { grid: { color: gridCol }, ticks: { color: textCol, stepSize: 1, font: { size: 11 } } }
            }
        }
    });
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
