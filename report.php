<?php
require_once 'includes/auth_check.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$uid         = $_SESSION['user_id'];
$month       = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$month_start = $month . '-01';
$month_end   = date('Y-m-t', strtotime($month_start));

// CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $stmt = $pdo->prepare("SELECT t.transaction_date, c.name as category, t.description, t.amount, IF(c.name='Income','Income','Expense') as type FROM transactions t JOIN categories c ON c.id=t.category_id WHERE t.user_id=? ORDER BY t.transaction_date DESC");
    $stmt->execute([$uid]);
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="budgetflow_report_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Date','Category','Description','Amount (ETB)','Type']);
    foreach ($stmt->fetchAll() as $r) fputcsv($out, $r);
    fclose($out); exit;
}

// Spending by category (this month)
$stmt = $pdo->prepare("SELECT c.name, SUM(t.amount) as total FROM transactions t JOIN categories c ON c.id=t.category_id WHERE t.user_id=? AND c.name!='Income' AND t.transaction_date BETWEEN ? AND ? GROUP BY c.name ORDER BY total DESC");
$stmt->execute([$uid, $month_start, $month_end]);
$cat_spend = $stmt->fetchAll();

// Monthly comparison (last 6 months)
$months_data = [];
for ($i = 5; $i >= 0; $i--) {
    $ms = date('Y-m-01', strtotime("-$i months"));
    $me = date('Y-m-t',  strtotime("-$i months"));
    $si = $pdo->prepare("SELECT COALESCE(SUM(t.amount),0) FROM transactions t JOIN categories c ON c.id=t.category_id WHERE t.user_id=? AND c.name='Income' AND t.transaction_date BETWEEN ? AND ?");
    $si->execute([$uid,$ms,$me]);
    $se = $pdo->prepare("SELECT COALESCE(SUM(t.amount),0) FROM transactions t JOIN categories c ON c.id=t.category_id WHERE t.user_id=? AND c.name!='Income' AND t.transaction_date BETWEEN ? AND ?");
    $se->execute([$uid,$ms,$me]);
    $months_data[] = ['label'=>date('M Y',strtotime($ms)),'income'=>(float)$si->fetchColumn(),'expense'=>(float)$se->fetchColumn()];
}

// Planned vs actual (allocations vs transactions this month per category)
$stmt = $pdo->prepare("
    SELECT c.id as cat_id, c.name as cat_name,
           COALESCE(SUM(CASE WHEN ba.is_deleted=0 THEN ba.amount ELSE 0 END),0) as active_planned,
           COALESCE(SUM(CASE WHEN ba.is_deleted=1 THEN ba.amount ELSE 0 END),0) as removed_planned
    FROM budget_allocations ba
    JOIN categories c ON c.id=ba.category_id
    WHERE ba.user_id=?
    GROUP BY c.id,c.name
");
$stmt->execute([$uid]);
$alloc_data = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT c.id as cat_id, SUM(t.amount) as spent FROM transactions t JOIN categories c ON c.id=t.category_id WHERE t.user_id=? AND c.name!='Income' GROUP BY c.id");
$stmt->execute([$uid]);
$spend_map = [];
foreach ($stmt->fetchAll() as $r) $spend_map[$r['cat_id']] = $r['spent'];

$grand_total = array_sum(array_column($cat_spend,'total'));

// Chart colors
$chart_colors = ['#6366F1','#06B6D4','#F59E0B','#EC4899','#8B5CF6','#14B8A6','#EF4444','#10B981','#F97316','#3B82F6'];

include 'includes/header.php';
?>
<h1 style="display:none">Reports</h1>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px">
    <div>
        <h2 style="font-size:1.3rem;font-weight:700;color:var(--text);margin:0">Financial Reports</h2>
        <p style="color:var(--muted);font-size:.84rem;margin:4px 0 0">Spending breakdown and income comparison.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <form method="GET" style="display:flex;gap:8px;align-items:center">
            <input type="month" name="month" value="<?php echo $month; ?>" class="form-input" style="width:auto">
            <button type="submit" class="btn btn-ghost btn-sm">Filter</button>
        </form>
        <a href="?export=csv" class="btn btn-ghost btn-sm">⬇ Export CSV</a>
    </div>
</div>

<!-- Top stat row -->
<div class="stat-grid" style="margin-bottom:24px">
    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(239,68,68,.12)"><svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#ef4444" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2"/><rect x="9" y="11" width="12" height="10" rx="2"/></svg></div>
        <div><div class="stat-label">Total Spent (<?php echo date('M Y',strtotime($month_start)); ?>)</div><div class="stat-value"><?php echo number_format(array_sum(array_column($cat_spend,'total')),2); ?></div><div class="stat-sub">ETB</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(99,102,241,.12)"><svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#6366f1" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg></div>
        <div><div class="stat-label">Categories Used</div><div class="stat-value"><?php echo count($cat_spend); ?></div><div class="stat-sub">this month</div></div>
    </div>
</div>

<!-- Charts row -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px">
    <div class="card">
        <div class="card-title">Spending by Category</div>
        <?php if (count($cat_spend) === 0): ?>
            <p style="color:var(--muted);text-align:center;padding:32px 0">No expense data for this month.</p>
        <?php else: ?>
            <canvas id="pieChart" height="220"></canvas>
        <?php endif; ?>
    </div>
    <div class="card">
        <div class="card-title">Income vs Expenses — Last 6 Months</div>
        <canvas id="barChart" height="220"></canvas>
    </div>
</div>

<!-- Category breakdown table -->
<?php if (count($cat_spend) > 0): ?>
<div class="card" style="margin-bottom:20px">
    <div class="card-title">Category Breakdown — <?php echo date('F Y',strtotime($month_start)); ?></div>
    <table class="data-table">
        <thead><tr><th>Category</th><th>Amount (ETB)</th><th style="width:200px">Share</th></tr></thead>
        <tbody>
        <?php foreach ($cat_spend as $i => $row):
            $pct = $grand_total > 0 ? ($row['total']/$grand_total)*100 : 0;
            $col = $chart_colors[$i % count($chart_colors)];
        ?>
            <tr>
                <td><span style="display:inline-flex;align-items:center;gap:8px"><span style="width:10px;height:10px;border-radius:50%;background:<?php echo $col; ?>;flex-shrink:0;display:inline-block"></span><?php echo htmlspecialchars($row['name']); ?></span></td>
                <td class="amount-expense"><?php echo number_format($row['total'],2); ?></td>
                <td>
                    <div style="display:flex;align-items:center;gap:8px">
                        <div class="progress-track" style="flex:1;height:6px"><div class="progress-fill" style="width:<?php echo $pct; ?>%;background:<?php echo $col; ?>"></div></div>
                        <span style="font-size:.74rem;color:var(--muted);min-width:34px"><?php echo round($pct,1); ?>%</span>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- Planned vs actual -->
<?php if (count($alloc_data) > 0): ?>
<div class="card">
    <div class="card-title">Planned vs Actual (All-Time)</div>
    <table class="data-table">
        <thead><tr><th>Category</th><th>Active Plan</th><th>Removed</th><th>Actual Spent</th></tr></thead>
        <tbody>
        <?php foreach ($alloc_data as $row):
            $spent = $spend_map[$row['cat_id']] ?? 0;
        ?>
            <tr>
                <td><?php echo htmlspecialchars($row['cat_name']); ?></td>
                <td class="amount-income"><?php echo number_format($row['active_planned'],2); ?></td>
                <td class="amount-expense"><?php echo number_format($row['removed_planned'],2); ?></td>
                <td><?php echo number_format($spent,2); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<script>
(function(){
    const isDark  = document.documentElement.getAttribute('data-theme') === 'dark';
    const gridCol = isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.05)';
    const textCol = isDark ? '#9ca3af' : '#64748b';
    const colors  = <?php echo json_encode($chart_colors); ?>;

    <?php if (count($cat_spend) > 0): ?>
    new Chart(document.getElementById('pieChart'), {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode(array_column($cat_spend,'name')); ?>,
            datasets:[{ data: <?php echo json_encode(array_column($cat_spend,'total')); ?>, backgroundColor: colors, borderWidth: 2, borderColor: isDark ? '#111827' : '#fff' }]
        },
        options: { responsive:true, plugins:{ legend:{ position:'bottom', labels:{ color:textCol, font:{size:11}, padding:12 } } } }
    });
    <?php endif; ?>

    const months = <?php echo json_encode(array_column($months_data,'label')); ?>;
    const inc    = <?php echo json_encode(array_column($months_data,'income')); ?>;
    const exp    = <?php echo json_encode(array_column($months_data,'expense')); ?>;
    new Chart(document.getElementById('barChart'), {
        type: 'bar',
        data: {
            labels: months,
            datasets: [
                { label:'Income',  data:inc, backgroundColor:'rgba(16,185,129,.75)',  borderRadius:5, borderSkipped:false },
                { label:'Expense', data:exp, backgroundColor:'rgba(239,68,68,.75)',   borderRadius:5, borderSkipped:false }
            ]
        },
        options: { responsive:true, plugins:{ legend:{ labels:{ color:textCol, font:{size:11} } } }, scales:{ x:{ grid:{ color:gridCol }, ticks:{ color:textCol } }, y:{ grid:{ color:gridCol }, ticks:{ color:textCol } } } }
    });
})();
</script>
<?php include 'includes/footer.php'; ?>
