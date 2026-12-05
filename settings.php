<?php
require_once 'includes/auth_check.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$uid = $_SESSION['user_id'];
$success = $error = '';

// Ensure settings row exists
$pdo->prepare("INSERT IGNORE INTO user_settings (user_id) VALUES (?)")->execute([$uid]);
$settings = $pdo->prepare("SELECT * FROM user_settings WHERE user_id=?");
$settings->execute([$uid]);
$prefs = $settings->fetch();

$user = $pdo->prepare("SELECT username FROM users WHERE id=?");
$user->execute([$uid]);
$user = $user->fetch();

// Save preferences
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_prefs'])) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) { $error = "Security error."; }
    else {
        $currency = clean_input($_POST['currency'] ?? 'ETB');
        $theme    = $_POST['theme'] === 'light' ? 'light' : 'dark';
        $n80      = isset($_POST['notify_budget_80'])    ? 1 : 0;
        $n100     = isset($_POST['notify_budget_100'])   ? 1 : 0;
        $ngoal    = isset($_POST['notify_goal_reached']) ? 1 : 0;
        $pdo->prepare("UPDATE user_settings SET currency=?,theme=?,notify_budget_80=?,notify_budget_100=?,notify_goal_reached=? WHERE user_id=?")
            ->execute([$currency, $theme, $n80, $n100, $ngoal, $uid]);
        $success = "Preferences saved.";
        $prefs['currency'] = $currency; $prefs['theme'] = $theme;
        $prefs['notify_budget_80'] = $n80; $prefs['notify_budget_100'] = $n100; $prefs['notify_goal_reached'] = $ngoal;
    }
}

// Change password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) { $error = "Security error."; }
    else {
        $current = $_POST['current_password'] ?? '';
        $new_pw  = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_new_password'] ?? '';
        $row = $pdo->prepare("SELECT password FROM users WHERE id=?");
        $row->execute([$uid]); $row = $row->fetch();
        if (!password_verify($current, $row['password'])) {
            $error = "Current password is incorrect.";
        } elseif ($new_pw !== $confirm) {
            $error = "New passwords do not match.";
        } else {
            $perr = validate_password_strength($new_pw);
            if ($perr) { $error = $perr; }
            else {
                $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($new_pw, PASSWORD_DEFAULT), $uid]);
                $success = "Password changed successfully.";
            }
        }
    }
}

include 'includes/header.php';
?>
<h1 style="display:none">Settings</h1>

<div style="max-width:720px">
<h2 style="font-size:1.3rem;font-weight:700;color:var(--text);margin:0 0 24px">Settings</h2>

<?php if ($success): ?><div style="background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);color:#10b981;padding:10px 16px;border-radius:10px;margin-bottom:16px;font-size:.84rem"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
<?php if ($error):   ?><div style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);color:#ef4444;padding:10px 16px;border-radius:10px;margin-bottom:16px;font-size:.84rem"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<!-- Profile info -->
<div class="card" style="margin-bottom:20px">
    <div class="card-title">Profile</div>
    <div style="display:flex;align-items:center;gap:16px">
        <div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,#6366f1,#8b5cf6);display:flex;align-items:center;justify-content:center;font-size:1.2rem;font-weight:700;color:#fff;flex-shrink:0">
            <?php echo strtoupper(substr($user['username'],0,1)); ?>
        </div>
        <div>
            <div style="font-size:1rem;font-weight:600;color:var(--text)"><?php echo htmlspecialchars($user['username']); ?></div>
            <div style="font-size:.8rem;color:var(--muted)">Member since <?php
                $us = $pdo->prepare("SELECT created_at FROM users WHERE id=?"); $us->execute([$uid]); $us = $us->fetch();
                echo date('M Y', strtotime($us['created_at']));
            ?></div>
        </div>
    </div>
</div>

<!-- Preferences -->
<div class="card" style="margin-bottom:20px">
    <div class="card-title">Preferences</div>
    <form method="POST" style="display:flex;flex-direction:column;gap:16px">
        <?php csrf_field(); ?>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div>
                <label class="form-label">Currency</label>
                <select name="currency" class="form-select">
                    <?php foreach (['ETB','USD','EUR','GBP','AED','SAR'] as $c): ?>
                        <option value="<?php echo $c; ?>" <?php echo ($prefs['currency'] ?? 'ETB') === $c ? 'selected' : ''; ?>><?php echo $c; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label">Theme</label>
                <select name="theme" class="form-select">
                    <option value="dark"  <?php echo ($prefs['theme'] ?? 'dark') === 'dark'  ? 'selected' : ''; ?>>Dark</option>
                    <option value="light" <?php echo ($prefs['theme'] ?? 'dark') === 'light' ? 'selected' : ''; ?>>Light</option>
                </select>
            </div>
        </div>
        <div>
            <label class="form-label" style="margin-bottom:10px">Notifications</label>
            <div style="display:flex;flex-direction:column;gap:10px">
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:.86rem;color:var(--text)">
                    <input type="checkbox" name="notify_budget_80" <?php echo ($prefs['notify_budget_80'] ?? 1) ? 'checked' : ''; ?> style="width:16px;height:16px;accent-color:var(--primary)">
                    Warn me when a budget reaches 80%
                </label>
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:.86rem;color:var(--text)">
                    <input type="checkbox" name="notify_budget_100" <?php echo ($prefs['notify_budget_100'] ?? 1) ? 'checked' : ''; ?> style="width:16px;height:16px;accent-color:var(--primary)">
                    Warn me when a budget is 100% used
                </label>
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:.86rem;color:var(--text)">
                    <input type="checkbox" name="notify_goal_reached" <?php echo ($prefs['notify_goal_reached'] ?? 1) ? 'checked' : ''; ?> style="width:16px;height:16px;accent-color:var(--primary)">
                    Notify me when a savings goal is reached
                </label>
            </div>
        </div>
        <button type="submit" name="save_prefs" class="btn btn-primary" style="align-self:flex-start">Save Preferences</button>
    </form>
</div>

<!-- Change password -->
<div class="card">
    <div class="card-title">Change Password</div>
    <form method="POST" style="display:flex;flex-direction:column;gap:14px">
        <?php csrf_field(); ?>
        <div>
            <label class="form-label">Current Password</label>
            <input type="password" name="current_password" class="form-input" required>
        </div>
        <div>
            <label class="form-label">New Password</label>
            <input type="password" name="new_password" class="form-input" required>
            <p style="font-size:.74rem;color:var(--muted);margin-top:5px">Min 8 chars, upper, lower, number, symbol.</p>
        </div>
        <div>
            <label class="form-label">Confirm New Password</label>
            <input type="password" name="confirm_new_password" class="form-input" required>
        </div>
        <button type="submit" name="change_password" class="btn btn-primary" style="align-self:flex-start">Update Password</button>
    </form>
</div>
</div>
<?php include 'includes/footer.php'; ?>
