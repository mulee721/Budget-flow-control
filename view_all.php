<?php
require_once 'includes/auth_check.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$uid   = $_SESSION['user_id'];
$limit = 15;
$page  = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

// Filters
$filter_cat   = $_GET['category_id'] ?? '';
$filter_type  = $_GET['type'] ?? '';
$filter_start = $_GET['start_date'] ?? '';
$filter_end   = $_GET['end_date'] ?? '';
$filter_q     = clean_input($_GET['q'] ?? '');

$where  = "t.user_id = :uid";
$params = [':uid' => $uid];
if ($filter_cat)   { $where .= " AND t.category_id = :cat";   $params[':cat']   = $filter_cat; }
if ($filter_start) { $where .= " AND t.transaction_date >= :sd"; $params[':sd'] = $filter_start; }
if ($filter_end)   { $where .= " AND t.transaction_date <= :ed"; $params[':ed'] = $filter_end; }
if ($filter_q)     { $where .= " AND (t.description LIKE :q OR c.name LIKE :q)"; $params[':q'] = '%'.$filter_q.'%'; }
if ($filter_type === 'income')  { $where .= " AND c.name = 'Income'"; }
if ($filter_type === 'expense') { $where .= " AND c.name != 'Income'"; }

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM transactions t JOIN categories c ON c.id=t.category_id WHERE $where");
$count_stmt->execute($params);
$total_records = (int)$count_stmt->fetchColumn();
$total_pages   = max(1, ceil($total_records / $limit));

$stmt = $pdo->prepare("SELECT t.*, c.name as cat_name FROM transactions t JOIN categories c ON c.id=t.category_id WHERE $where ORDER BY t.transaction_date DESC, t.id DESC LIMIT :lim OFFSET :off");
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$transactions = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$csrf = generate_csrf_token();
include 'includes/header.php';
?>
<h1 style="display:none">Transactions</h1>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:12px">
    <div>
        <h2 style="font-size:1.3rem;font-weight:700;color:var(--text);margin:0">Transactions</h2>
        <p style="color:var(--muted);font-size:.84rem;margin:4px 0 0"><?php echo $total_records; ?> record<?php echo $total_records !== 1 ? 's' : ''; ?> found</p>
    </div>
    <div style="display:flex;gap:10px">
        <a href="export.php" class="btn btn-ghost btn-sm">⬇ Export CSV</a>
        <a href="create.php" class="btn btn-primary btn-sm">+ New Record</a>
    </div>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:20px">
    <form method="GET" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px;align-items:end">
        <div>
            <label class="form-label">Search</label>
            <input type="text" name="q" value="<?php echo htmlspecialchars($filter_q); ?>" placeholder="Description or category" class="form-input">
        </div>
        <div>
            <label class="form-label">Category</label>
            <select name="category_id" class="form-select">
                <option value="">All</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?php echo $c['id']; ?>" <?php echo $filter_cat == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label">Type</label>
            <select name="type" class="form-select">
                <option value="">All</option>
                <option value="income"  <?php echo $filter_type==='income'  ? 'selected' : ''; ?>>Income</option>
                <option value="expense" <?php echo $filter_type==='expense' ? 'selected' : ''; ?>>Expense</option>
            </select>
        </div>
        <div>
            <label class="form-label">From</label>
            <input type="date" name="start_date" value="<?php echo htmlspecialchars($filter_start); ?>" class="form-input">
        </div>
        <div>
            <label class="form-label">To</label>
            <input type="date" name="end_date" value="<?php echo htmlspecialchars($filter_end); ?>" class="form-input">
        </div>
        <div style="display:flex;gap:8px">
            <button type="submit" class="btn btn-primary btn-sm" style="flex:1;justify-content:center">Filter</button>
            <a href="view_all.php" class="btn btn-ghost btn-sm">Reset</a>
        </div>
    </form>
</div>

<!-- Table -->
<div class="card">
    <?php if (count($transactions) === 0): ?>
        <p style="text-align:center;padding:48px 0;color:var(--muted)">No transactions found. <a href="create.php" style="color:var(--primary)">Add one →</a></p>
    <?php else: ?>
    <div style="overflow-x:auto">
        <table class="data-table">
            <thead><tr>
                <th>Date</th><th>Category</th><th>Description</th><th>Recurring</th><th style="text-align:right">Amount</th><th style="text-align:right">Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach ($transactions as $t): ?>
                <tr>
                    <td style="white-space:nowrap;color:var(--muted)"><?php echo date('M d, Y', strtotime($t['transaction_date'])); ?></td>
                    <td><span class="badge badge-indigo"><?php echo htmlspecialchars($t['cat_name']); ?></span></td>
                    <td style="color:var(--muted)"><?php echo htmlspecialchars($t['description'] ?: '—'); ?></td>
                    <td><?php if (!empty($t['is_recurring']) && $t['is_recurring']): ?>
                        <span class="badge badge-blue">🔁 <?php echo htmlspecialchars($t['recurrence_interval'] ?? ''); ?></span>
                    <?php else: ?><span style="color:var(--muted);font-size:.78rem">—</span><?php endif; ?></td>
                    <td style="text-align:right;white-space:nowrap">
                        <?php if ($t['cat_name'] === 'Income'): ?>
                            <span class="amount-income">+<?php echo number_format($t['amount'],2); ?> ETB</span>
                        <?php else: ?>
                            <span class="amount-expense">−<?php echo number_format($t['amount'],2); ?> ETB</span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:right;white-space:nowrap">
                        <a href="update.php?id=<?php echo $t['id']; ?>" class="btn btn-ghost btn-sm">Edit</a>
                        <a href="delete.php?id=<?php echo $t['id']; ?>&csrf_token=<?php echo urlencode($csrf); ?>"
                           onclick="return confirm('Delete this transaction?')"
                           class="btn btn-danger btn-sm" style="margin-left:4px">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div style="display:flex;justify-content:center;gap:6px;margin-top:16px;flex-wrap:wrap">
        <?php
        $qs = http_build_query(array_filter(['q'=>$filter_q,'category_id'=>$filter_cat,'type'=>$filter_type,'start_date'=>$filter_start,'end_date'=>$filter_end]));
        if ($page > 1): ?>
            <a href="?<?php echo $qs; ?>&page=<?php echo $page-1; ?>" class="btn btn-ghost btn-sm">‹ Prev</a>
        <?php endif;
        for ($i = max(1,$page-2); $i <= min($total_pages,$page+2); $i++): ?>
            <a href="?<?php echo $qs; ?>&page=<?php echo $i; ?>" class="btn btn-sm <?php echo $i===$page ? 'btn-primary' : 'btn-ghost'; ?>"><?php echo $i; ?></a>
        <?php endfor;
        if ($page < $total_pages): ?>
            <a href="?<?php echo $qs; ?>&page=<?php echo $page+1; ?>" class="btn btn-ghost btn-sm">Next ›</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
