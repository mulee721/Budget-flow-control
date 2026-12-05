<?php
require_once 'includes/auth_check.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$uid        = $_SESSION['user_id'];
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$results    = []; $search_done = false; $total = 0;

$cat_id     = $_GET['category_id'] ?? '';
$start_date = $_GET['start_date']  ?? '';
$end_date   = $_GET['end_date']    ?? '';
$type       = $_GET['type']        ?? '';
$q          = clean_input($_GET['q'] ?? '');

if (isset($_GET['search'])) {
    $search_done = true;
    $sql    = "SELECT t.*, c.name as cat_name FROM transactions t JOIN categories c ON c.id=t.category_id WHERE t.user_id=:uid";
    $params = [':uid' => $uid];
    if ($cat_id)     { $sql .= " AND t.category_id=:cat";  $params[':cat'] = $cat_id; }
    if ($start_date) { $sql .= " AND t.transaction_date>=:sd"; $params[':sd'] = $start_date; }
    if ($end_date)   { $sql .= " AND t.transaction_date<=:ed"; $params[':ed'] = $end_date; }
    if ($q)          { $sql .= " AND (t.description LIKE :q OR c.name LIKE :q)"; $params[':q'] = "%$q%"; }
    if ($type==='income')  $sql .= " AND c.name='Income'";
    if ($type==='expense') $sql .= " AND c.name!='Income'";
    $sql .= " ORDER BY t.transaction_date DESC";
    $stmt = $pdo->prepare($sql); $stmt->execute($params);
    $results = $stmt->fetchAll();
    $total   = array_sum(array_column($results,'amount'));
}
include 'includes/header.php';
?>
<h1 style="display:none">Search</h1>

<div style="margin-bottom:20px">
    <h2 style="font-size:1.3rem;font-weight:700;color:var(--text);margin:0">Search Transactions</h2>
</div>

<div class="card" style="margin-bottom:20px">
    <form method="GET" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px;align-items:end">
        <div>
            <label class="form-label">Keyword</label>
            <input type="text" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Description…" class="form-input">
        </div>
        <div>
            <label class="form-label">Category</label>
            <select name="category_id" class="form-select">
                <option value="">All</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?php echo $c['id']; ?>" <?php echo $cat_id==$c['id']?'selected':''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label">Type</label>
            <select name="type" class="form-select">
                <option value="">All</option>
                <option value="income"  <?php echo $type==='income'?'selected':''; ?>>Income</option>
                <option value="expense" <?php echo $type==='expense'?'selected':''; ?>>Expense</option>
            </select>
        </div>
        <div>
            <label class="form-label">From</label>
            <input type="date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>" class="form-input">
        </div>
        <div>
            <label class="form-label">To</label>
            <input type="date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>" class="form-input">
        </div>
        <div style="display:flex;gap:8px">
            <button type="submit" name="search" value="1" class="btn btn-primary btn-sm" style="flex:1;justify-content:center">Search</button>
            <a href="search.php" class="btn btn-ghost btn-sm">Reset</a>
        </div>
    </form>
</div>

<?php if ($search_done): ?>
<div class="card">
    <?php if (count($results)===0): ?>
        <p style="text-align:center;padding:40px 0;color:var(--muted)">No transactions matched your filters.</p>
    <?php else: ?>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:8px">
            <span style="font-size:.84rem;color:var(--muted)"><?php echo count($results); ?> result<?php echo count($results)!==1?'s':''; ?></span>
            <span style="font-size:.9rem;font-weight:600;color:var(--text)">Total: <span class="amount-income"><?php echo number_format($total,2); ?> ETB</span></span>
        </div>
        <div style="overflow-x:auto">
            <table class="data-table">
                <thead><tr><th>Date</th><th>Category</th><th>Description</th><th style="text-align:right">Amount</th></tr></thead>
                <tbody>
                <?php foreach ($results as $r): ?>
                    <tr>
                        <td style="color:var(--muted);white-space:nowrap"><?php echo date('M d, Y',strtotime($r['transaction_date'])); ?></td>
                        <td><span class="badge badge-indigo"><?php echo htmlspecialchars($r['cat_name']); ?></span></td>
                        <td style="color:var(--muted)"><?php echo htmlspecialchars($r['description']?:'—'); ?></td>
                        <td style="text-align:right">
                            <?php if ($r['cat_name']==='Income'): ?>
                                <span class="amount-income">+<?php echo number_format($r['amount'],2); ?> ETB</span>
                            <?php else: ?>
                                <span class="amount-expense">−<?php echo number_format($r['amount'],2); ?> ETB</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
