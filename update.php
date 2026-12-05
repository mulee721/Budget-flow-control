<?php
require_once 'includes/auth_check.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$uid    = $_SESSION['user_id'];
$errors = []; $success = '';

if (!isset($_GET['id'])) redirect('view_all.php');
$id = (int)$_GET['id'];

$stmt = $pdo->prepare("SELECT * FROM transactions WHERE id=? AND user_id=?");
$stmt->execute([$id, $uid]);
$txn = $stmt->fetch();
if (!$txn) redirect('view_all.php');

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$amount              = $txn['amount'];
$description         = $txn['description'];
$category_id         = $txn['category_id'];
$date                = $txn['transaction_date'];
$is_recurring        = !empty($txn['is_recurring']);
$recurrence_interval = $txn['recurrence_interval'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) { $errors['general'] = "Security error."; }
    else {
        $amount              = clean_input($_POST['amount'] ?? '');
        $description         = clean_input($_POST['description'] ?? '');
        $category_id         = clean_input($_POST['category_id'] ?? '');
        $date                = clean_input($_POST['transaction_date'] ?? '');
        $is_recurring        = isset($_POST['is_recurring']);
        $recurrence_interval = $is_recurring ? clean_input($_POST['recurrence_interval'] ?? '') : null;

        if (empty($amount) || !is_numeric($amount) || $amount <= 0) $errors['amount']      = "Enter a valid amount.";
        if (empty($category_id))                                     $errors['category_id'] = "Select a category.";
        if (empty($date))                                            $errors['date']        = "Select a date.";

        if (empty($errors)) {
            $pdo->prepare("UPDATE transactions SET category_id=?,amount=?,description=?,transaction_date=?,is_recurring=?,recurrence_interval=? WHERE id=? AND user_id=?")
                ->execute([$category_id, $amount, $description, $date, $is_recurring ? 1 : 0, $recurrence_interval, $id, $uid]);
            $success = "Transaction updated.";
        }
    }
}
include 'includes/header.php';
?>
<h1 style="display:none">Edit Transaction</h1>
<div style="max-width:560px">
    <h2 style="font-size:1.3rem;font-weight:700;color:var(--text);margin:0 0 20px">Edit Transaction</h2>

    <?php if ($success): ?><div style="background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);color:#10b981;padding:10px 16px;border-radius:10px;margin-bottom:16px;font-size:.84rem"><?php echo $success; ?></div><?php endif; ?>
    <?php if (isset($errors['general'])): ?><div style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);color:#ef4444;padding:10px 16px;border-radius:10px;margin-bottom:16px;font-size:.84rem"><?php echo htmlspecialchars($errors['general']); ?></div><?php endif; ?>

    <div class="card">
        <form method="POST" style="display:flex;flex-direction:column;gap:16px">
            <?php csrf_field(); ?>
            <div>
                <label class="form-label">Amount (ETB)</label>
                <input type="number" step="0.01" min="0.01" name="amount" value="<?php echo htmlspecialchars($amount); ?>" class="form-input" required>
                <?php if (isset($errors['amount'])): ?><p style="color:var(--expense);font-size:.76rem;margin-top:4px"><?php echo $errors['amount']; ?></p><?php endif; ?>
            </div>
            <div>
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select" required>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo $category_id == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label">Description</label>
                <input type="text" name="description" value="<?php echo htmlspecialchars($description); ?>" class="form-input">
            </div>
            <div>
                <label class="form-label">Date</label>
                <input type="date" name="transaction_date" value="<?php echo htmlspecialchars($date); ?>" class="form-input" required>
            </div>
            <div style="padding:14px;background:rgba(99,102,241,.05);border:1px solid rgba(99,102,241,.15);border-radius:10px">
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:.86rem;color:var(--text);font-weight:500">
                    <input type="checkbox" name="is_recurring" id="is_recurring" <?php echo $is_recurring ? 'checked' : ''; ?> onchange="document.getElementById('recurrence_row').style.display=this.checked?'block':'none'" style="width:16px;height:16px;accent-color:var(--primary)">
                    🔁 Recurring transaction
                </label>
                <div id="recurrence_row" style="margin-top:12px;display:<?php echo $is_recurring ? 'block' : 'none'; ?>">
                    <label class="form-label">Interval</label>
                    <select name="recurrence_interval" class="form-select">
                        <option value="weekly"  <?php echo $recurrence_interval==='weekly'  ? 'selected' : ''; ?>>Weekly</option>
                        <option value="monthly" <?php echo $recurrence_interval==='monthly' ? 'selected' : ''; ?>>Monthly</option>
                        <option value="yearly"  <?php echo $recurrence_interval==='yearly'  ? 'selected' : ''; ?>>Yearly</option>
                    </select>
                </div>
            </div>
            <div style="display:flex;gap:12px;margin-top:4px">
                <button type="submit" class="btn btn-primary" style="flex:1;justify-content:center">Update</button>
                <a href="view_all.php" class="btn btn-ghost">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
