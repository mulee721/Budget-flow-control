<?php
/**
 * admin/reports.php — System-wide Financial Reports (Super Admin only)
 */
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

/* ── Top 5 users by transactions ─────────────────────────────────────────── */
$top_users = $pdo->query("
    SELECT u.username, COUNT(t.id) AS txn_count,
           COALESCE(SUM(CASE WHEN c.name='Income' THEN t.amount ELSE 0 END),0) AS income,
           COALESCE(SUM(CASE WHEN c.name!='Income' THEN t.amount ELSE 0 END),0) AS expenses
    FROM users u
    LEFT JOIN transactions t ON t.user_id = u.id
    LEFT JOIN categories c   ON c.id = t.category_id
    WHERE u.role = 'user'
    GROUP BY u.id, u.username
    ORDER BY txn_count DESC
    LIMIT 10
")->fetchAll();

/* ── Spending by category (all users) ────────────────────────────────────── */
$by_cat = $pdo->query("
    SELECT c.name, COALESCE(SUM(t.amount),0) AS total
    FROM categories c
    LEFT JOIN transactions t ON t.category_id = c.id
    WHERE c.name != 'Income' AND COALESCE(c.archived,0) = 0
    GROUP BY c.id, c.name
    ORDER BY total DESC
    LIMIT 8
")->fetchAll();

/* ── Monthly totals (last 6 months) ─────────────────────────────────────── */
$month_labels = []; $month_income = []; $month_expense = [];
for ($i = 5; $i >= 0; $i--) {
    $ms = date('Y-m-01', strtotime("-$i months"));
    $me = date('Y-m-t',  strtotime("-$i months"));
    $month_labels[] = date('M Y', strtotime($ms));
    $si = $pdo->prepare("SELECT COALESCE(SUM(t.amount),0) FROM transactions t JOIN categories c ON c.id=t.category_id WHERE c.name='Income' AND t.transaction_date BETWEEN ? AND ?");
    $si->execute([$ms,$me]); $month_income[] = (float)$si->fetchColumn();
    $se = $pdo->prepare("SELECT COALESCE(SUM(t.amount),0) FROM transactions t JOIN categories c ON c.id=t.category_id WHERE c.name!='Income' AND t.transaction_date BETWEEN ? AND ?");
    $se->execute([$ms,$me]); $month_expense[] = (float)$se->fetchColumn();
}

include __DIR__ . '/../includes/header.php';
?>
<h1 style="display:none">Reports</h1>

<div style="margin-bottom:24px">
    <h2 style="font-size:1.5rem;font-weight:800;color:var(--text);margin:0">System Reports</h2>
    <p style="color:var(--muted);font-size:.88rem;margin:4px 0 0">Platform-wide financial analytics across all users.</p>
</div>

<!-- Income vs Expenses trend -->
<div class="card" style="margin-bottom:20px">
    <div class="card-title">Income vs Expenses — Last 6 Months (All Users)</div>
    <canvas id="trendChart" height="100"></canvas>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px">
    <!-- Category spend -->
    <div class="card">
        <div class="card-title">Top Spending Categories</div>
        <canvas id="catChart" height="180"></canvas>
    </div>
    <!-- User activity -->
    <div class="card">
        <div class="card-title">User Activity (Top 10 by Transactions)</div>
        <table class="data-table" style="font-size:.82rem">
            <thead><tr><th>User</th><th>Txns</th><th>Income (ETB)</th><th>Expenses (ETB)</th></tr></thead>
            <tbody>
            <?php foreach ($top_users as $u): ?>
            <tr>
                <td style="font-weight:600"><?php echo htmlspecialchars($u['username']); ?></td>
                <td><?php echo number_format($u['txn_count']); ?></td>
                <td class="amount-income"><?php echo number_format($u['income'],0); ?></td>
                <td class="amount-expense"><?php echo number_format($u['expenses'],0); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($top_users)): ?>
            <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:20px">No data yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function(){
    const isDark  = document.documentElement.getAttribute('data-theme')==='dark';
    const grid    = isDark ? 'rgba(255,255,255,.05)' : 'rgba(0,0,0,.05)';
    const txt     = isDark ? '#9ca3af' : '#64748b';

    // Trend chart
    new Chart(document.getElementById('trendChart'),{
        type:'line',
        data:{
            labels:<?php echo json_encode($month_labels); ?>,
            datasets:[
                {label:'Income', data:<?php echo json_encode($month_income); ?>, borderColor:'#10b981', backgroundColor:'rgba(16,185,129,.08)', tension:.4, fill:true, pointBackgroundColor:'#10b981', borderWidth:2.5},
                {label:'Expenses',data:<?php echo json_encode($month_expense); ?>,borderColor:'#ef4444', backgroundColor:'rgba(239,68,68,.08)',  tension:.4, fill:true, pointBackgroundColor:'#ef4444', borderWidth:2.5}
            ]
        },
        options:{responsive:true,plugins:{legend:{labels:{color:txt,font:{size:11}}}},scales:{x:{grid:{color:grid},ticks:{color:txt}},y:{grid:{color:grid},ticks:{color:txt}}}}
    });

    // Category donut
    const catNames  = <?php echo json_encode(array_column($by_cat,'name')); ?>;
    const catTotals = <?php echo json_encode(array_column($by_cat,'total')); ?>;
    const palette   = ['#6366f1','#10b981','#f59e0b','#ef4444','#3b82f6','#8b5cf6','#ec4899','#06b6d4'];
    new Chart(document.getElementById('catChart'),{
        type:'doughnut',
        data:{labels:catNames, datasets:[{data:catTotals, backgroundColor:palette, borderWidth:0, hoverOffset:6}]},
        options:{responsive:true,plugins:{legend:{position:'right',labels:{color:txt,font:{size:11},boxWidth:12}}}}
    });
})();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
