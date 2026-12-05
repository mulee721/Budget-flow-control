<?php
// dashboard.php
require_once 'includes/auth_check.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$uid = $_SESSION['user_id'];
$now = date('Y-m-d');
$month_start = date('Y-m-01');
$month_end   = date('Y-m-t');

// ── Handle allocation actions ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_allocation'])) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) { redirect('dashboard.php'); }
    $name    = clean_input($_POST['allocation_name'] ?? '');
    $amount  = clean_input($_POST['allocation_amount'] ?? '');
    $cat_id  = clean_input($_POST['category_id'] ?? '') ?: null;
    if (!empty($name) && is_numeric($amount) && $amount > 0) {
        $pdo->prepare("INSERT INTO budget_allocations (user_id,name,amount,category_id) VALUES (?,?,?,?)")
            ->execute([$uid, $name, $amount, $cat_id]);
        trigger_budget_notifications($pdo, $uid);
    }
    redirect('dashboard.php');
}
if (isset($_GET['toggle_id'])) {
    if (!validate_csrf_token($_GET['csrf_token'] ?? '')) { redirect('dashboard.php'); }
    $pdo->prepare("UPDATE budget_allocations SET is_paid=NOT is_paid WHERE id=? AND user_id=?")
        ->execute([$_GET['toggle_id'], $uid]);
    redirect('dashboard.php');
}
if (isset($_GET['delete_id'])) {
    if (!validate_csrf_token($_GET['csrf_token'] ?? '')) { redirect('dashboard.php'); }
    $pdo->prepare("UPDATE budget_allocations SET is_deleted=1 WHERE id=? AND user_id=?")
        ->execute([$_GET['delete_id'], $uid]);
    redirect('dashboard.php');
}

// ── Helper: fire budget notifications ────────────────────────────────────
function trigger_budget_notifications($pdo, $uid) {
    // Check each category budget for this month
    $stmt = $pdo->prepare("
        SELECT b.category_id, b.amount as budgeted,
               COALESCE(SUM(t.amount),0) as spent,
               c.name as cat_name
        FROM budgets b
        JOIN categories c ON c.id = b.category_id
        LEFT JOIN transactions t ON t.user_id=b.user_id AND t.category_id=b.category_id
                AND t.transaction_date BETWEEN b.month AND LAST_DAY(b.month)
        WHERE b.user_id=? AND b.month=DATE_FORMAT(NOW(),'%Y-%m-01')
        GROUP BY b.category_id, b.amount, c.name
    ");
    $stmt->execute([$uid]);
    foreach ($stmt->fetchAll() as $row) {
        $pct = $row['budgeted'] > 0 ? ($row['spent'] / $row['budgeted']) * 100 : 0;
        if ($pct >= 100) {
            $msg = "⚠️ Budget for {$row['cat_name']} is 100% used this month.";
            $type = 'warning';
        } elseif ($pct >= 80) {
            $msg = "⚡ Budget for {$row['cat_name']} is at " . round($pct) . "% this month.";
            $type = 'warning';
        } else { continue; }
        // Don't duplicate: check if same message in last 24h
        $dup = $pdo->prepare("SELECT id FROM notifications WHERE user_id=? AND message=? AND created_at > NOW()-INTERVAL 1 DAY");
        $dup->execute([$uid, $msg]);
        if (!$dup->fetch()) {
            $pdo->prepare("INSERT INTO notifications (user_id,message,type) VALUES (?,?,?)")
                ->execute([$uid, $msg, $type]);
        }
    }
}

// ── Fetch data ────────────────────────────────────────────────────────────
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Income (all-time, Income category)
$stmt = $pdo->prepare("SELECT COALESCE(SUM(t.amount),0) FROM transactions t JOIN categories c ON c.id=t.category_id WHERE t.user_id=? AND c.name='Income'");
$stmt->execute([$uid]);
$total_income = (float)$stmt->fetchColumn();

// Total expenses (all-time, non-income)
$stmt = $pdo->prepare("SELECT COALESCE(SUM(t.amount),0) FROM transactions t JOIN categories c ON c.id=t.category_id WHERE t.user_id=? AND c.name!='Income'");
$stmt->execute([$uid]);
$total_expense = (float)$stmt->fetchColumn();

// This month income
$stmt = $pdo->prepare("SELECT COALESCE(SUM(t.amount),0) FROM transactions t JOIN categories c ON c.id=t.category_id WHERE t.user_id=? AND c.name='Income' AND t.transaction_date BETWEEN ? AND ?");
$stmt->execute([$uid, $month_start, $month_end]);
$month_income = (float)$stmt->fetchColumn();

// This month expenses
$stmt = $pdo->prepare("SELECT COALESCE(SUM(t.amount),0) FROM transactions t JOIN categories c ON c.id=t.category_id WHERE t.user_id=? AND c.name!='Income' AND t.transaction_date BETWEEN ? AND ?");
$stmt->execute([$uid, $month_start, $month_end]);
$month_expense = (float)$stmt->fetchColumn();

$balance = $total_income - $total_expense;
$savings_rate = $month_income > 0 ? (($month_income - $month_expense) / $month_income) * 100 : 0;

// 5 most recent transactions
$stmt = $pdo->prepare("SELECT t.*, c.name as cat_name FROM transactions t JOIN categories c ON c.id=t.category_id WHERE t.user_id=? ORDER BY t.transaction_date DESC, t.id DESC LIMIT 5");
$stmt->execute([$uid]);
$recent_txns = $stmt->fetchAll();

// Last 6 months trend
$trend_labels = []; $trend_income = []; $trend_expense = [];
for ($i = 5; $i >= 0; $i--) {
    $m_start = date('Y-m-01', strtotime("-$i months"));
    $m_end   = date('Y-m-t',  strtotime("-$i months"));
    $trend_labels[] = date('M', strtotime($m_start));
    $si = $pdo->prepare("SELECT COALESCE(SUM(t.amount),0) FROM transactions t JOIN categories c ON c.id=t.category_id WHERE t.user_id=? AND c.name='Income' AND t.transaction_date BETWEEN ? AND ?");
    $si->execute([$uid, $m_start, $m_end]);
    $trend_income[] = (float)$si->fetchColumn();
    $se = $pdo->prepare("SELECT COALESCE(SUM(t.amount),0) FROM transactions t JOIN categories c ON c.id=t.category_id WHERE t.user_id=? AND c.name!='Income' AND t.transaction_date BETWEEN ? AND ?");
    $se->execute([$uid, $m_start, $m_end]);
    $trend_expense[] = (float)$se->fetchColumn();
}

// Active budget allocations
$stmt = $pdo->prepare("SELECT ba.*, c.name as cat_name FROM budget_allocations ba LEFT JOIN categories c ON c.id=ba.category_id WHERE ba.user_id=? AND ba.is_deleted=0 ORDER BY ba.created_at DESC");
$stmt->execute([$uid]);
$allocations = $stmt->fetchAll();
$total_allocated = array_sum(array_column($allocations, 'amount'));

// Savings goals
$stmt = $pdo->prepare("SELECT * FROM savings_goals WHERE user_id=? ORDER BY created_at DESC LIMIT 3");
$stmt->execute([$uid]);
$goals = $stmt->fetchAll();

// Budget progress for this month (top 4)
$stmt = $pdo->prepare("
    SELECT b.category_id, b.amount as budgeted, c.name as cat_name,
           COALESCE(SUM(t.amount),0) as spent
    FROM budgets b
    JOIN categories c ON c.id=b.category_id
    LEFT JOIN transactions t ON t.user_id=b.user_id AND t.category_id=b.category_id
            AND t.transaction_date BETWEEN b.month AND LAST_DAY(b.month)
    WHERE b.user_id=? AND b.month=?
    GROUP BY b.category_id, b.amount, c.name
    ORDER BY (COALESCE(SUM(t.amount),0)/b.amount) DESC
    LIMIT 4
");
$stmt->execute([$uid, $month_start]);
$budget_progress = $stmt->fetchAll();

$csrf = generate_csrf_token();
include 'includes/header.php';
?>

<h1 style="display:none">Overview</h1>

<!-- ── Balance hero ──────────────────────────────────────────────────────── -->
<div class="balance-card" style="margin-bottom:24px">
    <div style="position:relative;z-index:1">
        <div class="balance-label">Total Balance</div>
        <div class="balance-amount"><?php echo number_format($balance, 2); ?> ETB</div>
        <div class="balance-row">
            <div>
                <div class="balance-item-label">↑ Income</div>
                <div class="balance-item-val"><?php echo number_format($month_income, 2); ?> ETB <span style="opacity:.6;font-size:.7rem">this month</span></div>
            </div>
            <div>
                <div class="balance-item-label">↓ Expenses</div>
                <div class="balance-item-val"><?php echo number_format($month_expense, 2); ?> ETB <span style="opacity:.6;font-size:.7rem">this month</span></div>
            </div>
            <div>
                <div class="balance-item-label">◎ Savings rate</div>
                <div class="balance-item-val"><?php echo number_format(max($savings_rate,0), 1); ?>%</div>
            </div>
        </div>
    </div>
</div>

<!-- ── Stat cards ─────────────────────────────────────────────────────────── -->
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(16,185,129,.12)">
            <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#10b981" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V7m0 1v8m0 0v1"/></svg>
        </div>
        <div>
            <div class="stat-label">Total Income</div>
            <div class="stat-value"><?php echo number_format($total_income, 0); ?></div>
            <div class="stat-sub">ETB all time</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(239,68,68,.12)">
            <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#ef4444" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2"/><rect x="9" y="11" width="12" height="10" rx="2"/></svg>
        </div>
        <div>
            <div class="stat-label">Total Expenses</div>
            <div class="stat-value"><?php echo number_format($total_expense, 0); ?></div>
            <div class="stat-sub">ETB all time</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(79,70,229,.12)">
            <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#6366f1" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/></svg>
        </div>
        <div>
            <div class="stat-label">Allocations Active</div>
            <div class="stat-value"><?php echo count($allocations); ?></div>
            <div class="stat-sub"><?php echo number_format($total_allocated, 0); ?> ETB planned</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(59,130,246,.12)">
            <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#3b82f6" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
        </div>
        <div>
            <div class="stat-label">Savings Rate</div>
            <div class="stat-value"><?php echo number_format(max($savings_rate,0), 1); ?>%</div>
            <div class="stat-sub">this month</div>
        </div>
    </div>
</div>

<!-- ── Main two-column grid ───────────────────────────────────────────────── -->
<div style="display:grid;grid-template-columns:1fr 340px;gap:20px;align-items:start">

    <!-- Left column -->
    <div style="display:flex;flex-direction:column;gap:20px">

        <!-- Trend chart -->
        <div class="card">
            <div class="card-title">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                6-Month Trend
            </div>
            <canvas id="trendChart" height="90"></canvas>
        </div>

        <!-- Recent transactions -->
        <div class="card">
            <div class="card-title" style="justify-content:space-between">
                <span style="display:flex;align-items:center;gap:8px">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/></svg>
                    Recent Transactions
                </span>
                <a href="view_all.php" class="btn btn-ghost btn-sm">View all</a>
            </div>
            <?php if (count($recent_txns) === 0): ?>
                <p style="color:var(--muted);font-size:.84rem;text-align:center;padding:24px 0">No transactions yet. <a href="create.php" style="color:var(--primary)">Add one →</a></p>
            <?php else: ?>
            <table class="data-table">
                <thead><tr>
                    <th>Date</th><th>Category</th><th>Description</th><th style="text-align:right">Amount</th>
                </tr></thead>
                <tbody>
                <?php foreach ($recent_txns as $t): ?>
                    <tr>
                        <td style="color:var(--muted);white-space:nowrap"><?php echo date('M d, Y', strtotime($t['transaction_date'])); ?></td>
                        <td><span class="badge badge-indigo"><?php echo htmlspecialchars($t['cat_name']); ?></span></td>
                        <td style="color:var(--muted)"><?php echo htmlspecialchars($t['description'] ?: '—'); ?></td>
                        <td style="text-align:right">
                            <?php if ($t['cat_name'] === 'Income'): ?>
                                <span class="amount-income">+<?php echo number_format($t['amount'],2); ?></span>
                            <?php else: ?>
                                <span class="amount-expense">−<?php echo number_format($t['amount'],2); ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <!-- Budget progress -->
        <?php if (count($budget_progress) > 0): ?>
        <div class="card">
            <div class="card-title" style="justify-content:space-between">
                <span style="display:flex;align-items:center;gap:8px">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    Budget Progress — <?php echo date('F Y'); ?>
                </span>
                <a href="budgets.php" class="btn btn-ghost btn-sm">Manage</a>
            </div>
            <div style="display:flex;flex-direction:column;gap:14px">
            <?php foreach ($budget_progress as $bp):
                $pct = $bp['budgeted'] > 0 ? min(($bp['spent'] / $bp['budgeted']) * 100, 100) : 0;
                $bar_class = $pct >= 90 ? 'progress-red' : ($pct >= 70 ? 'progress-amber' : 'progress-green');
                $pct_color = $pct >= 90 ? 'var(--expense)' : ($pct >= 70 ? 'var(--warning)' : 'var(--income)');
            ?>
                <div>
                    <div style="display:flex;justify-content:space-between;margin-bottom:5px">
                        <span style="font-size:.82rem;font-weight:500;color:var(--text)"><?php echo htmlspecialchars($bp['cat_name']); ?></span>
                        <span style="font-size:.78rem;color:<?php echo $pct_color; ?>;font-weight:600"><?php echo number_format($bp['spent'],0); ?> / <?php echo number_format($bp['budgeted'],0); ?> ETB (<?php echo round($pct); ?>%)</span>
                    </div>
                    <div class="progress-track">
                        <div class="progress-fill <?php echo $bar_class; ?>" style="width:<?php echo $pct; ?>%"></div>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Right column -->
    <div style="display:flex;flex-direction:column;gap:20px">

        <!-- Quick add transaction -->
        <div class="card">
            <div class="card-title">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Add Allocation
            </div>
            <form action="dashboard.php" method="POST" style="display:flex;flex-direction:column;gap:12px">
                <?php csrf_field(); ?>
                <input type="hidden" name="add_allocation" value="1">
                <div>
                    <label class="form-label">Name</label>
                    <input type="text" name="allocation_name" placeholder="e.g. Rent" required class="form-input">
                </div>
                <div>
                    <label class="form-label">Amount (ETB)</label>
                    <input type="number" step="0.01" min="0.01" name="allocation_amount" placeholder="0.00" required class="form-input">
                </div>
                <div>
                    <label class="form-label">Category (optional)</label>
                    <select name="category_id" class="form-select">
                        <option value="">No Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Split Income</button>
            </form>
        </div>

        <!-- Savings goals mini -->
        <?php if (count($goals) > 0): ?>
        <div class="card">
            <div class="card-title" style="justify-content:space-between">
                <span style="display:flex;align-items:center;gap:8px">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 3"/></svg>
                    Savings Goals
                </span>
                <a href="savings.php" class="btn btn-ghost btn-sm">All goals</a>
            </div>
            <div style="display:flex;flex-direction:column;gap:16px">
            <?php foreach ($goals as $g):
                $gpct = $g['target_amount'] > 0 ? min(($g['saved_amount']/$g['target_amount'])*100, 100) : 0;
                $r = 36; $circ = 2 * M_PI * $r;
                $dash = $circ - ($gpct/100 * $circ);
            ?>
                <div style="display:flex;align-items:center;gap:14px">
                    <div class="ring-container">
                        <svg width="88" height="88" viewBox="0 0 88 88">
                            <circle class="ring-bg" cx="44" cy="44" r="<?php echo $r; ?>" stroke-width="6"/>
                            <circle class="ring-fill" cx="44" cy="44" r="<?php echo $r; ?>" stroke-width="6"
                                    stroke="<?php echo htmlspecialchars($g['color']); ?>"
                                    stroke-dasharray="<?php echo $circ; ?>"
                                    stroke-dashoffset="<?php echo $dash; ?>"/>
                        </svg>
                        <div class="ring-label">
                            <div style="font-size:.8rem;font-weight:700;color:var(--text)"><?php echo round($gpct); ?>%</div>
                        </div>
                    </div>
                    <div style="flex:1;min-width:0">
                        <div style="font-size:.84rem;font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?php echo htmlspecialchars($g['name']); ?></div>
                        <div style="font-size:.75rem;color:var(--muted);margin-top:2px"><?php echo number_format($g['saved_amount'],0); ?> / <?php echo number_format($g['target_amount'],0); ?> ETB</div>
                        <?php if ($g['deadline']): ?>
                            <div style="font-size:.72rem;color:var(--muted);margin-top:2px">Due <?php echo date('M d, Y', strtotime($g['deadline'])); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Allocation list -->
        <div class="card">
            <div class="card-title" style="justify-content:space-between">
                <span>Income Splits</span>
                <span class="badge badge-indigo"><?php echo count($allocations); ?> active</span>
            </div>
            <div style="display:flex;flex-direction:column;gap:8px">
            <?php if (count($allocations) === 0): ?>
                <p style="text-align:center;color:var(--muted);font-size:.82rem;padding:12px 0">No allocations yet.</p>
            <?php endif; ?>
            <?php foreach ($allocations as $item): ?>
                <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--border)">
                    <a href="?toggle_id=<?php echo $item['id']; ?>&csrf_token=<?php echo urlencode($csrf); ?>" style="flex-shrink:0;text-decoration:none">
                        <?php if ($item['is_paid']): ?>
                            <div style="width:22px;height:22px;border-radius:50%;background:var(--income);display:flex;align-items:center;justify-content:center">
                                <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </div>
                        <?php else: ?>
                            <div style="width:22px;height:22px;border-radius:50%;border:2px solid var(--border)"></div>
                        <?php endif; ?>
                    </a>
                    <div style="flex:1;min-width:0">
                        <div style="font-size:.82rem;font-weight:500;color:<?php echo $item['is_paid'] ? 'var(--muted)' : 'var(--text)'; ?>;<?php echo $item['is_paid'] ? 'text-decoration:line-through' : ''; ?>;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?php echo htmlspecialchars($item['name']); ?></div>
                        <div style="font-size:.74rem;color:var(--muted)"><?php echo number_format($item['amount'],2); ?> ETB<?php echo $item['cat_name'] ? ' · '.htmlspecialchars($item['cat_name']) : ''; ?></div>
                    </div>
                    <a href="?delete_id=<?php echo $item['id']; ?>&csrf_token=<?php echo urlencode($csrf); ?>" onclick="return confirm('Remove this allocation?')" style="color:var(--muted);text-decoration:none;padding:4px;flex-shrink:0" title="Remove">
                        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </a>
                </div>
            <?php endforeach; ?>
            </div>
        </div>

    </div><!-- /right col -->
</div><!-- /grid -->

<script>
// 6-month trend chart
(function(){
    const labels  = <?php echo json_encode($trend_labels); ?>;
    const income  = <?php echo json_encode($trend_income); ?>;
    const expense = <?php echo json_encode($trend_expense); ?>;
    const isDark  = document.documentElement.getAttribute('data-theme') === 'dark';
    const gridCol = isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.05)';
    const textCol = isDark ? '#9ca3af' : '#64748b';

    new Chart(document.getElementById('trendChart'), {
        type: 'bar',
        data: {
            labels,
            datasets: [
                { label: 'Income',  data: income,  backgroundColor: 'rgba(16,185,129,.75)',  borderRadius: 6, borderSkipped: false },
                { label: 'Expense', data: expense, backgroundColor: 'rgba(239,68,68,.75)',   borderRadius: 6, borderSkipped: false },
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { labels: { color: textCol, font: { size: 11 } } } },
            scales: {
                x: { grid: { color: gridCol }, ticks: { color: textCol } },
                y: { grid: { color: gridCol }, ticks: { color: textCol } }
            }
        }
    });
})();
</script>

<?php include 'includes/footer.php'; ?>
