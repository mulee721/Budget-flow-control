<?php
// budgets.php — Monthly category budget manager
require_once 'includes/auth_check.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$uid         = $_SESSION['user_id'];
$month       = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$month_start = $month . '-01';
$month_end   = date('Y-m-t', strtotime($month_start));
$success = $error = '';

// ── Handle save/update ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Security token mismatch.";
    } else {
        $cat_id = (int)($_POST['category_id'] ?? 0);
        $amount = (float)($_POST['amount'] ?? 0);
        $m      = $_POST['month'] ?? date('Y-m');
        $m_key  = $m . '-01';
        if ($cat_id > 0 && $amount > 0) {
            $pdo->prepare("
                INSERT INTO budgets (user_id, category_id, amount, month)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE amount = VALUES(amount)
            ")->execute([$uid, $cat_id, $amount, $m_key]);
            $success = "Budget saved.";
        } else {
            $error = "Please fill in all fields.";
        }
    }
}
// ── Handle delete ─────────────────────────────────────────────────────────
if (isset($_GET['delete_budget']) && validate_csrf_token($_GET['csrf_token'] ?? '')) {
    $pdo->prepare("DELETE FROM budgets WHERE id=? AND user_id=?")->execute([$_GET['delete_budget'], $uid]);
    redirect('budgets.php?month=' . $month);
}

// ── Fetch ─────────────────────────────────────────────────────────────────
$categories = $pdo->query("SELECT * FROM categories WHERE name != 'Income' ORDER BY name")->fetchAll();

$stmt = $pdo->prepare("
    SELECT b.id, b.category_id, b.amount as budgeted, c.name as cat_name,
           COALESCE(SUM(t.amount),0) as spent
    FROM budgets b
    JOIN categories c ON c.id = b.category_id
    LEFT JOIN transactions t ON t.user_id=b.user_id AND t.category_id=b.category_id
            AND t.transaction_date BETWEEN ? AND ?
    WHERE b.user_id=? AND b.month=?
    GROUP BY b.id, b.category_id, b.amount, c.name
    ORDER BY c.name
");
$stmt->execute([$month_start, $month_end, $uid, $month_start]);
$budgets = $stmt->fetchAll();

$csrf = generate_csrf_token();
include 'includes/header.php';
?>

<h1 style="display:none">Budgets</h1>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px">
    <div>
        <h2 style="font-size:1.3rem;font-weight:700;color:var(--text);margin:0">Monthly Budgets</h2>
        <p style="color:var(--muted);font-size:.84rem;margin:4px 0 0">Set spending limits per category and track progress.</p>
    </div>
    <form method="GET" style="display:flex;align-items:center;gap:8px">
        <input type="month" name="month" value="<?php echo $month; ?>" class="form-input" style="width:auto">
        <button type="submit" class="btn btn-ghost btn-sm">Go</button>
    </form>
</div>

<?php if ($success): ?><div style="background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);color:#10b981;padding:10px 16px;border-radius:10px;margin-bottom:16px;font-size:.84rem"><?php echo $success; ?></div><?php endif; ?>
<?php if ($error):   ?><div style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);color:#ef4444;padding:10px 16px;border-radius:10px;margin-bottom:16px;font-size:.84rem"><?php echo $error; ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start">

    <!-- Budget list -->
    <div class="card">
        <?php if (count($budgets) === 0): ?>
            <p style="text-align:center;color:var(--muted);padding:40px 0">No budgets set for <?php echo date('F Y', strtotime($month_start)); ?>. Add one on the right.</p>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:18px">
        <?php foreach ($budgets as $b):
            $pct = $b['budgeted'] > 0 ? min(($b['spent']/$b['budgeted'])*100, 100) : 0;
            $bar  = $pct >= 90 ? 'progress-red' : ($pct >= 70 ? 'progress-amber' : 'progress-green');
            $col  = $pct >= 90 ? 'var(--expense)' : ($pct >= 70 ? 'var(--warning)' : 'var(--income)');
            $remaining = max($b['budgeted'] - $b['spent'], 0);
        ?>
            <div style="padding-bottom:18px;border-bottom:1px solid var(--border)">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                    <div>
                        <span style="font-size:.9rem;font-weight:600;color:var(--text)"><?php echo htmlspecialchars($b['cat_name']); ?></span>
                        <?php if ($pct >= 100): ?>
                            <span class="badge badge-red" style="margin-left:8px">Over budget</span>
                        <?php elseif ($pct >= 80): ?>
                            <span class="badge badge-amber" style="margin-left:8px">Near limit</span>
                        <?php endif; ?>
                    </div>
                    <a href="?delete_budget=<?php echo $b['id']; ?>&month=<?php echo $month; ?>&csrf_token=<?php echo urlencode($csrf); ?>"
                       onclick="return confirm('Delete this budget?')"
                       style="color:var(--muted);text-decoration:none" title="Delete">
                        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </a>
                </div>
                <div class="progress-track" style="height:10px;margin-bottom:8px">
                    <div class="progress-fill <?php echo $bar; ?>" style="width:<?php echo $pct; ?>%"></div>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:.76rem;color:var(--muted)">
                    <span>Spent: <strong style="color:<?php echo $col; ?>"><?php echo number_format($b['spent'],2); ?> ETB</strong></span>
                    <span>Remaining: <strong style="color:var(--income)"><?php echo number_format($remaining,2); ?> ETB</strong></span>
                    <span>Budget: <?php echo number_format($b['budgeted'],2); ?> ETB</span>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Add budget form -->
    <div class="card">
        <div class="card-title">Set Budget</div>
        <form method="POST" style="display:flex;flex-direction:column;gap:14px">
            <?php csrf_field(); ?>
            <div>
                <label class="form-label">Month</label>
                <input type="month" name="month" value="<?php echo $month; ?>" class="form-input" required>
            </div>
            <div>
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select" required>
                    <option value="">Select category</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label">Budget Amount (ETB)</label>
                <input type="number" step="0.01" min="1" name="amount" placeholder="0.00" class="form-input" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Save Budget</button>
        </form>
    </div>

</div>

<?php include 'includes/footer.php'; ?>
