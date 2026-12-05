<?php
/**
 * admin/analytics.php — System Analytics (Super Admin only)
 */
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

/* ── Platform totals ─────────────────────────────────────────────────────── */
$total_users   = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
$active_users  = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user' AND status='active'")->fetchColumn();
$inactive_users= (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user' AND status='inactive'")->fetchColumn();
$total_txns    = (int)$pdo->query("SELECT COUNT(*) FROM transactions")->fetchColumn();
$this_month_txns=(int)$pdo->query("SELECT COUNT(*) FROM transactions WHERE transaction_date >= DATE_FORMAT(NOW(),'%Y-%m-01')")->fetchColumn();

$sys_income  = (float)$pdo->query("SELECT COALESCE(SUM(t.amount),0) FROM transactions t JOIN categories c ON c.id=t.category_id WHERE c.name='Income'")->fetchColumn();
$sys_expense = (float)$pdo->query("SELECT COALESCE(SUM(t.amount),0) FROM transactions t JOIN categories c ON c.id=t.category_id WHERE c.name!='Income'")->fetchColumn();
$net         = $sys_income - $sys_expense;

/* ── Monthly signup trend (12 months) ───────────────────────────────────── */
$signup_labels = []; $signup_data = [];
for ($i = 11; $i >= 0; $i--) {
    $ms = date('Y-m-01', strtotime("-$i months"));
    $me = date('Y-m-t',  strtotime("-$i months"));
    $signup_labels[] = date('M', strtotime($ms));
    $cnt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role='user' AND created_at BETWEEN ? AND ?");
    $cnt->execute([$ms, $me.' 23:59:59']);
    $signup_data[] = (int)$cnt->fetchColumn();
}

/* ── Monthly txn trend (6 months) ───────────────────────────────────────── */
$txn_labels=[]; $txn_counts=[];
for ($i = 5; $i >= 0; $i--) {
    $ms = date('Y-m-01', strtotime("-$i months"));
    $me = date('Y-m-t',  strtotime("-$i months"));
    $txn_labels[] = date('M Y', strtotime($ms));
    $cnt = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE transaction_date BETWEEN ? AND ?");
    $cnt->execute([$ms, $me]);
    $txn_counts[] = (int)$cnt->fetchColumn();
}

/* ── Top active users ────────────────────────────────────────────────────── */
$top_users = $pdo->query("
    SELECT u.username, COUNT(t.id) AS txn_count,
        COALESCE(SUM(CASE WHEN c.name='Income' THEN t.amount ELSE 0 END),0) AS income,
        COALESCE(SUM(CASE WHEN c.name!='Income' THEN t.amount ELSE 0 END),0) AS expense
    FROM users u
    LEFT JOIN transactions t ON t.user_id = u.id
    LEFT JOIN categories c   ON c.id = t.category_id
    WHERE u.role='user'
    GROUP BY u.id ORDER BY txn_count DESC LIMIT 5
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<h1 style="display:none">System Analytics</h1>

<div style="margin-bottom:28px">
    <h2 style="font-size:1.5rem;font-weight:800;color:var(--text);margin:0">System Analytics</h2>
    <p style="color:var(--muted);font-size:.88rem;margin:4px 0 0">Platform-wide usage statistics and trends.</p>
</div>

<!-- KPIs -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:16px;margin-bottom:24px">
<?php
$cards = [
    ['Total Users',    $total_users,                        '#6366f1','rgba(99,102,241,.12)'],
    ['Active Users',   $active_users,                       '#10b981','rgba(16,185,129,.12)'],
    ['Inactive Users', $inactive_users,                     '#ef4444','rgba(239,68,68,.12)'],
    ['Total Txns',     number_format($total_txns),          '#f59e0b','rgba(245,158,11,.12)'],
    ['This Month Txns',number_format($this_month_txns),     '#3b82f6','rgba(59,130,246,.12)'],
    ['System Income',  'ETB '.number_format($sys_income,0), '#10b981','rgba(16,185,129,.12)'],
    ['System Expenses','ETB '.number_format($sys_expense,0),'#ef4444','rgba(239,68,68,.12)'],
    ['Net Balance',    'ETB '.number_format($net,0),        $net>=0?'#10b981':'#ef4444', $net>=0?'rgba(16,185,129,.12)':'rgba(239,68,68,.12)'],
];
foreach ($cards as [$label,$val,$col,$bg]):
?>
    <div style="background:var(--card);border:1px solid var(--border);border-radius:14px;padding:18px;box-shadow:0 1px 3px rgba(0,0,0,.04)">
        <div style="font-size:.78rem;font-weight:600;color:var(--muted);margin-bottom:10px"><?php echo $label; ?></div>
        <div style="font-size:1.5rem;font-weight:800;color:<?php echo $col; ?>"><?php echo $val; ?></div>
    </div>
<?php endforeach; ?>
</div>

<!-- Charts -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px">
    <div class="card">
        <div class="card-title">User Signups — Last 12 Months</div>
        <canvas id="signupChart" height="160"></canvas>
    </div>
    <div class="card">
        <div class="card-title">Transaction Volume — Last 6 Months</div>
        <canvas id="txnChart" height="160"></canvas>
    </div>
</div>

<!-- Top users table -->
<div class="card">
    <div class="card-title">Top 5 Users by Activity</div>
    <div style="overflow-x:auto">
        <table class="data-table">
            <thead><tr>
                <th>#</th><th>Username</th><th>Transactions</th>
                <th>Total Income (ETB)</th><th>Total Expenses (ETB)</th><th>Net (ETB)</th>
            </tr></thead>
            <tbody>
            <?php foreach ($top_users as $i => $u): ?>
            <tr>
                <td style="color:var(--muted);font-size:.8rem"><?php echo $i+1; ?></td>
                <td style="font-weight:600">
                    <div style="display:flex;align-items:center;gap:8px">
                        <div style="width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,#06b6d4,#0d9488);display:flex;align-items:center;justify-content:center;font-size:.7rem;font-weight:700;color:#fff">
                            <?php echo strtoupper(substr($u['username'],0,1)); ?>
                        </div>
                        <?php echo htmlspecialchars($u['username']); ?>
                    </div>
                </td>
                <td><?php echo number_format($u['txn_count']); ?></td>
                <td class="amount-income"><?php echo number_format($u['income'],2); ?></td>
                <td class="amount-expense"><?php echo number_format($u['expense'],2); ?></td>
                <td style="font-weight:700;color:<?php echo ($u['income']-$u['expense'])>=0?'#10b981':'#ef4444'; ?>">
                    <?php echo number_format($u['income']-$u['expense'],2); ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($top_users)): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:24px">No data yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function(){
    const dark = document.documentElement.getAttribute('data-theme')==='dark';
    const grid = dark?'rgba(255,255,255,.05)':'rgba(0,0,0,.05)';
    const txt  = dark?'#9ca3af':'#64748b';

    new Chart(document.getElementById('signupChart'),{
        type:'bar',
        data:{
            labels:<?php echo json_encode($signup_labels); ?>,
            datasets:[{label:'New Users',data:<?php echo json_encode($signup_data); ?>,backgroundColor:'rgba(99,102,241,.7)',borderRadius:6}]
        },
        options:{responsive:true,plugins:{legend:{labels:{color:txt,font:{size:11}}}},scales:{x:{grid:{color:grid},ticks:{color:txt}},y:{grid:{color:grid},ticks:{color:txt,stepSize:1}}}}
    });

    new Chart(document.getElementById('txnChart'),{
        type:'line',
        data:{
            labels:<?php echo json_encode($txn_labels); ?>,
            datasets:[{label:'Transactions',data:<?php echo json_encode($txn_counts); ?>,borderColor:'#06b6d4',backgroundColor:'rgba(6,182,212,.1)',tension:.4,fill:true,pointBackgroundColor:'#06b6d4',borderWidth:2.5}]
        },
        options:{responsive:true,plugins:{legend:{labels:{color:txt,font:{size:11}}}},scales:{x:{grid:{color:grid},ticks:{color:txt}},y:{grid:{color:grid},ticks:{color:txt,stepSize:1}}}}
    });
})();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
