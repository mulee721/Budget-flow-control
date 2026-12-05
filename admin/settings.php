<?php
/**
 * admin/settings.php — System Settings (Super Admin only)
 */
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$admin_id = $_SESSION['user_id'];
$success  = $error = '';

/* ── Load system_settings ───────────────────────────────────────────────── */
function get_setting(PDO $pdo, string $key, string $default = ''): string {
    $s = $pdo->prepare("SELECT `value` FROM system_settings WHERE `key`=?");
    $s->execute([$key]);
    $r = $s->fetchColumn();
    return $r !== false ? $r : $default;
}
function set_setting(PDO $pdo, string $key, string $value): void {
    $pdo->prepare("INSERT INTO system_settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=?")
        ->execute([$key, $value, $value]);
}

$app_name    = get_setting($pdo, 'app_name',    'BudgetFlow');
$currency    = get_setting($pdo, 'default_currency', 'ETB');
$maintenance = get_setting($pdo, 'maintenance_mode', '0') === '1';

/* ── Save settings ──────────────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Security token mismatch.";
    } else {
        $app_name = clean_input($_POST['app_name']     ?? 'BudgetFlow');
        $currency = clean_input($_POST['default_currency'] ?? 'ETB');

        set_setting($pdo, 'app_name',         $app_name);
        set_setting($pdo, 'default_currency', $currency);

        $pdo->prepare("INSERT INTO activity_log (admin_id,action,detail,ip_address) VALUES (?,?,?,?)")
            ->execute([$admin_id, 'updated system settings', "app_name=$app_name, currency=$currency", $_SERVER['REMOTE_ADDR']??null]);

        $success = "Settings saved.";
    }
}

/* ── Toggle maintenance ─────────────────────────────────────────────────── */
if (isset($_GET['toggle_maintenance']) && validate_csrf_token($_GET['csrf_token'] ?? '')) {
    $new_val = $maintenance ? '0' : '1';
    set_setting($pdo, 'maintenance_mode', $new_val);
    $maintenance = $new_val === '1';
    $pdo->prepare("INSERT INTO activity_log (admin_id,action,ip_address) VALUES (?,?,?)")
        ->execute([$admin_id, 'toggled maintenance mode ' . ($maintenance ? 'ON' : 'OFF'), $_SERVER['REMOTE_ADDR']??null]);
    $success = "Maintenance mode " . ($maintenance ? "enabled" : "disabled") . ".";
}

$csrf = generate_csrf_token();
include __DIR__ . '/../includes/header.php';
?>
<h1 style="display:none">System Settings</h1>

<div style="margin-bottom:24px">
    <h2 style="font-size:1.5rem;font-weight:800;color:var(--text);margin:0">System Settings</h2>
    <p style="color:var(--muted);font-size:.88rem;margin:4px 0 0">Configure global application preferences.</p>
</div>

<?php if ($success): ?><div style="background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);color:#10b981;padding:12px 16px;border-radius:10px;margin-bottom:20px;font-size:.88rem"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
<?php if ($error):   ?><div style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);color:#ef4444;padding:12px 16px;border-radius:10px;margin-bottom:20px;font-size:.88rem"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div style="max-width:600px;display:flex;flex-direction:column;gap:20px">

    <!-- General settings -->
    <div class="card">
        <div class="card-title">General</div>
        <form method="POST" style="display:flex;flex-direction:column;gap:16px">
            <?php csrf_field(); ?>
            <div>
                <label class="form-label">Application Name</label>
                <input type="text" name="app_name" class="form-input" value="<?php echo htmlspecialchars($app_name); ?>" required>
            </div>
            <div>
                <label class="form-label">Default Currency</label>
                <select name="default_currency" class="form-select">
                    <?php foreach (['ETB','USD','EUR','GBP','AED','SAR','KES','NGN'] as $c): ?>
                        <option value="<?php echo $c; ?>" <?php echo $currency===$c?'selected':''; ?>><?php echo $c; ?></option>
                    <?php endforeach; ?>
                </select>
                <p style="font-size:.74rem;color:var(--muted);margin-top:5px">Applied as default for all users.</p>
            </div>
            <button type="submit" name="save_settings" class="btn btn-primary" style="align-self:flex-start">Save Settings</button>
        </form>
    </div>

    <!-- Registration -->
    <div class="card">
        <div class="card-title">Registration</div>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:4px 0">
            <div>
                <div style="font-size:.9rem;font-weight:600;color:var(--text)">Public Registration</div>
                <div style="font-size:.78rem;color:var(--muted);margin-top:2px">Currently <strong>disabled</strong>. Only the Super Admin can create user accounts.</div>
            </div>
            <span class="badge badge-red">Disabled</span>
        </div>
    </div>

    <!-- Maintenance mode -->
    <div class="card">
        <div class="card-title">Maintenance Mode</div>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:4px 0">
            <div>
                <div style="font-size:.9rem;font-weight:600;color:var(--text)">Maintenance Mode</div>
                <div style="font-size:.78rem;color:var(--muted);margin-top:2px">When enabled, only the Super Admin can access the system.</div>
            </div>
            <a href="?toggle_maintenance=1&csrf_token=<?php echo urlencode($csrf); ?>"
               onclick="return confirm('<?php echo $maintenance ? 'Disable' : 'Enable'; ?> maintenance mode?')"
               class="btn <?php echo $maintenance ? 'btn-danger' : 'btn-ghost'; ?> btn-sm">
                <?php echo $maintenance ? '🔴 Enabled — Disable' : '⚪ Disabled — Enable'; ?>
            </a>
        </div>
    </div>

    <!-- Danger zone -->
    <div class="card" style="border-color:rgba(239,68,68,.3)">
        <div class="card-title" style="color:var(--expense)">Admin Account</div>
        <div style="font-size:.85rem;color:var(--muted);margin-bottom:12px">
            Logged in as <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong> (Super Admin).
            To change the super admin password, use the form below.
        </div>
        <?php
        $pass_success = $pass_error = '';
        if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['change_password'])) {
            if (!validate_csrf_token($_POST['csrf_token']??'')) { $pass_error="Security error."; }
            else {
                $old = $_POST['old_password'] ?? '';
                $new = $_POST['new_password'] ?? '';
                $cnf = $_POST['confirm_password'] ?? '';
                // Verify old
                $r = $pdo->prepare("SELECT password FROM users WHERE id=?"); $r->execute([$admin_id]); $r=$r->fetchColumn();
                if (!password_verify($old,$r)) { $pass_error="Current password is incorrect."; }
                elseif (strlen($new)<8) { $pass_error="New password must be at least 8 characters."; }
                elseif ($new!==$cnf) { $pass_error="Passwords do not match."; }
                else {
                    $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($new,PASSWORD_DEFAULT),$admin_id]);
                    $pdo->prepare("INSERT INTO activity_log (admin_id,action,ip_address) VALUES (?,?,?)")->execute([$admin_id,'changed own password',$_SERVER['REMOTE_ADDR']??null]);
                    $pass_success="Password changed successfully.";
                }
            }
        }
        ?>
        <?php if ($pass_success): ?><div style="background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);color:#10b981;padding:10px 16px;border-radius:8px;margin-bottom:14px;font-size:.84rem"><?php echo $pass_success; ?></div><?php endif; ?>
        <?php if ($pass_error):   ?><div style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);color:#ef4444;padding:10px 16px;border-radius:8px;margin-bottom:14px;font-size:.84rem"><?php echo htmlspecialchars($pass_error); ?></div><?php endif; ?>
        <form method="POST" style="display:flex;flex-direction:column;gap:12px">
            <?php csrf_field(); ?>
            <div><label class="form-label">Current Password</label><input type="password" name="old_password" class="form-input" required></div>
            <div><label class="form-label">New Password</label><input type="password" name="new_password" class="form-input" required minlength="8"></div>
            <div><label class="form-label">Confirm New Password</label><input type="password" name="confirm_password" class="form-input" required></div>
            <button type="submit" name="change_password" class="btn btn-danger btn-sm" style="align-self:flex-start">Change Password</button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
