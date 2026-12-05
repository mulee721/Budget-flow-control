<?php
require_once 'includes/auth_check.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$uid = $_SESSION['user_id'];
$success = $error = '';

// Add funds
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_funds'])) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) { $error = "Security error."; }
    else {
        $gid    = (int)$_POST['goal_id'];
        $amount = (float)$_POST['funds_amount'];
        if ($amount > 0) {
            $pdo->prepare("UPDATE savings_goals SET saved_amount = LEAST(saved_amount + ?, target_amount) WHERE id=? AND user_id=?")
                ->execute([$amount, $gid, $uid]);
            // Fire milestone notification if reached
            $g = $pdo->prepare("SELECT * FROM savings_goals WHERE id=? AND user_id=?");
            $g->execute([$gid, $uid]);
            $goal = $g->fetch();
            if ($goal && $goal['saved_amount'] >= $goal['target_amount']) {
                $msg = "🎉 Savings goal \"{$goal['name']}\" reached!";
                $dup = $pdo->prepare("SELECT id FROM notifications WHERE user_id=? AND message=?");
                $dup->execute([$uid, $msg]);
                if (!$dup->fetch()) {
                    $pdo->prepare("INSERT INTO notifications (user_id,message,type) VALUES (?,?,'success')")->execute([$uid, $msg]);
                }
            }
            $success = "Funds added!";
        }
    }
}
// Create goal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_goal'])) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) { $error = "Security error."; }
    else {
        $name   = clean_input($_POST['goal_name'] ?? '');
        $target = (float)$_POST['target_amount'];
        $dl     = clean_input($_POST['deadline'] ?? '') ?: null;
        $color  = clean_input($_POST['color'] ?? '#6366f1');
        if (!empty($name) && $target > 0) {
            $pdo->prepare("INSERT INTO savings_goals (user_id,name,target_amount,deadline,color) VALUES (?,?,?,?,?)")
                ->execute([$uid, $name, $target, $dl, $color]);
            $success = "Goal created!";
        } else { $error = "Name and target amount are required."; }
    }
}
// Delete goal
if (isset($_GET['delete_goal']) && validate_csrf_token($_GET['csrf_token'] ?? '')) {
    $pdo->prepare("DELETE FROM savings_goals WHERE id=? AND user_id=?")->execute([$_GET['delete_goal'], $uid]);
    redirect('savings.php');
}

$stmt = $pdo->prepare("SELECT * FROM savings_goals WHERE user_id=? ORDER BY created_at DESC");
$stmt->execute([$uid]);
$goals = $stmt->fetchAll();
$csrf  = generate_csrf_token();
include 'includes/header.php';
?>
<h1 style="display:none">Savings Goals</h1>
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px">
    <div>
        <h2 style="font-size:1.3rem;font-weight:700;color:var(--text);margin:0">Savings Goals</h2>
        <p style="color:var(--muted);font-size:.84rem;margin:4px 0 0">Track progress toward your financial targets.</p>
    </div>
</div>
<?php if ($success): ?><div style="background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);color:#10b981;padding:10px 16px;border-radius:10px;margin-bottom:16px;font-size:.84rem"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
<?php if ($error):   ?><div style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);color:#ef4444;padding:10px 16px;border-radius:10px;margin-bottom:16px;font-size:.84rem"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start">
    <!-- Goals grid -->
    <div>
        <?php if (count($goals) === 0): ?>
            <div class="card" style="text-align:center;padding:48px 24px">
                <svg width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="#64748b" stroke-width="1.5" style="margin:0 auto 12px"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 3"/></svg>
                <p style="color:var(--muted)">No savings goals yet. Create one to get started.</p>
            </div>
        <?php else: ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px">
        <?php foreach ($goals as $g):
            $pct   = $g['target_amount'] > 0 ? min(($g['saved_amount']/$g['target_amount'])*100,100) : 0;
            $r     = 48; $circ = 2*M_PI*$r; $dash = $circ - ($pct/100*$circ);
            $done  = $pct >= 100;
        ?>
            <div class="card" style="position:relative">
                <?php if ($done): ?><span class="badge badge-green" style="position:absolute;top:16px;right:16px">Complete ✓</span><?php endif; ?>
                <div style="display:flex;align-items:center;gap:14px;margin-bottom:16px">
                    <div class="ring-container">
                        <svg width="110" height="110" viewBox="0 0 110 110">
                            <circle class="ring-bg" cx="55" cy="55" r="<?php echo $r; ?>" stroke-width="8"/>
                            <circle class="ring-fill" cx="55" cy="55" r="<?php echo $r; ?>" stroke-width="8"
                                stroke="<?php echo htmlspecialchars($g['color']); ?>"
                                stroke-dasharray="<?php echo $circ; ?>"
                                stroke-dashoffset="<?php echo $dash; ?>"/>
                        </svg>
                        <div class="ring-label">
                            <div style="font-size:1rem;font-weight:800;color:var(--text)"><?php echo round($pct); ?>%</div>
                        </div>
                    </div>
                    <div style="flex:1;min-width:0">
                        <div style="font-size:.95rem;font-weight:700;color:var(--text)"><?php echo htmlspecialchars($g['name']); ?></div>
                        <div style="font-size:.78rem;color:var(--muted);margin-top:4px"><?php echo number_format($g['saved_amount'],2); ?> / <?php echo number_format($g['target_amount'],2); ?> ETB</div>
                        <?php if ($g['deadline']): ?>
                        <div style="font-size:.74rem;color:var(--muted);margin-top:2px">📅 <?php echo date('M d, Y', strtotime($g['deadline'])); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (!$done): ?>
                <form method="POST" style="display:flex;gap:8px;margin-top:4px">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="goal_id" value="<?php echo $g['id']; ?>">
                    <input type="number" name="funds_amount" step="0.01" min="0.01" placeholder="Amount" class="form-input" style="flex:1" required>
                    <button type="submit" name="add_funds" class="btn btn-primary btn-sm">+ Add</button>
                </form>
                <?php endif; ?>
                <div style="margin-top:10px;text-align:right">
                    <a href="?delete_goal=<?php echo $g['id']; ?>&csrf_token=<?php echo urlencode($csrf); ?>"
                       onclick="return confirm('Delete this goal?')"
                       style="font-size:.74rem;color:var(--muted);text-decoration:none">Remove</a>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Create form -->
    <div class="card">
        <div class="card-title">New Savings Goal</div>
        <form method="POST" style="display:flex;flex-direction:column;gap:14px">
            <?php csrf_field(); ?>
            <div>
                <label class="form-label">Goal Name</label>
                <input type="text" name="goal_name" placeholder="e.g. Emergency Fund" class="form-input" required>
            </div>
            <div>
                <label class="form-label">Target Amount (ETB)</label>
                <input type="number" name="target_amount" step="0.01" min="1" placeholder="0.00" class="form-input" required>
            </div>
            <div>
                <label class="form-label">Deadline (optional)</label>
                <input type="date" name="deadline" class="form-input">
            </div>
            <div>
                <label class="form-label">Color</label>
                <input type="color" name="color" value="#6366f1" class="form-input" style="height:40px;cursor:pointer">
            </div>
            <button type="submit" name="create_goal" class="btn btn-primary" style="width:100%;justify-content:center">Create Goal</button>
        </form>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
