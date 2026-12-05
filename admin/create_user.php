<?php
/**
 * admin/create_user.php — Create User Account (Super Admin only)
 */
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$admin_id = $_SESSION['user_id'];
$success  = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Security token mismatch.";
    } else {
        $uname = clean_input($_POST['username']  ?? '');
        $email = clean_input($_POST['email']     ?? '');
        $pass  = $_POST['password']              ?? '';
        $cpass = $_POST['confirm_password']      ?? '';

        $uerr  = validate_username($uname);
        if ($uerr)                 { $error = $uerr; }
        elseif (strlen($pass) < 8) { $error = "Password must be at least 8 characters."; }
        elseif ($pass !== $cpass)  { $error = "Passwords do not match."; }
        else {
            $chk = $pdo->prepare("SELECT id FROM users WHERE username=?");
            $chk->execute([$uname]);
            if ($chk->fetch()) {
                $error = "Username \"" . htmlspecialchars($uname) . "\" is already taken.";
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $pdo->prepare("INSERT INTO users (username,password,email,role,status) VALUES (?,?,?,'user','active')")
                    ->execute([$uname, $hash, $email ?: null]);
                $new_id = (int)$pdo->lastInsertId();
                $pdo->prepare("INSERT IGNORE INTO user_settings (user_id,theme,currency) VALUES (?,?,?)")
                    ->execute([$new_id, 'dark', 'ETB']);
                $pdo->prepare("INSERT INTO activity_log (admin_id,action,target,detail,ip_address) VALUES (?,?,?,?,?)")
                    ->execute([$admin_id, 'created user account', "user:$new_id", "username=$uname", $_SERVER['REMOTE_ADDR']??null]);
                $success = "Account for <strong>" . htmlspecialchars($uname) . "</strong> created successfully.";
                // Clear fields after success
                $uname = $email = '';
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>
<h1 style="display:none">Create User Account</h1>

<div style="margin-bottom:28px">
    <h2 style="font-size:1.5rem;font-weight:800;color:var(--text);margin:0">Create User Account</h2>
    <p style="color:var(--muted);font-size:.88rem;margin:4px 0 0">Add a new user to the BudgetFlow system.</p>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;align-items:start">

    <!-- Form -->
    <div class="card">
        <?php if ($success): ?>
        <div style="background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);color:#10b981;padding:14px 16px;border-radius:10px;margin-bottom:20px;font-size:.88rem;display:flex;align-items:center;gap:10px">
            <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <?php echo $success; ?>
        </div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);color:#ef4444;padding:14px 16px;border-radius:10px;margin-bottom:20px;font-size:.88rem;display:flex;align-items:center;gap:10px">
            <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <form method="POST" style="display:flex;flex-direction:column;gap:18px">
            <?php csrf_field(); ?>

            <div>
                <label class="form-label">Username <span style="color:var(--expense)">*</span></label>
                <input type="text" name="username" class="form-input" required
                       value="<?php echo htmlspecialchars($uname ?? ''); ?>"
                       placeholder="e.g. john_doe" minlength="3" maxlength="30"
                       autocomplete="off">
                <p style="font-size:.72rem;color:var(--muted);margin-top:5px">3–30 characters. Letters, numbers, underscore, hyphen only.</p>
            </div>

            <div>
                <label class="form-label">Email Address <span style="color:var(--muted)">(optional)</span></label>
                <input type="email" name="email" class="form-input"
                       value="<?php echo htmlspecialchars($email ?? ''); ?>"
                       placeholder="user@example.com">
            </div>

            <div>
                <label class="form-label">Password <span style="color:var(--expense)">*</span></label>
                <div style="position:relative">
                    <input type="password" name="password" id="pwd" class="form-input" required
                           minlength="8" placeholder="Minimum 8 characters"
                           style="padding-right:44px">
                    <button type="button" onclick="togglePwd('pwd','eye1')"
                            style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--muted)">
                        <svg id="eye1" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div>
                <label class="form-label">Confirm Password <span style="color:var(--expense)">*</span></label>
                <div style="position:relative">
                    <input type="password" name="confirm_password" id="cpwd" class="form-input" required
                           minlength="8" placeholder="Repeat password"
                           style="padding-right:44px">
                    <button type="button" onclick="togglePwd('cpwd','eye2')"
                            style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--muted)">
                        <svg id="eye2" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div style="display:flex;gap:10px;margin-top:4px">
                <button type="submit" class="btn btn-primary" style="flex:1;justify-content:center">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    Create Account
                </button>
                <a href="/Budget-flow-control/admin/users.php" class="btn btn-ghost">View All Users</a>
            </div>
        </form>
    </div>

    <!-- Info panel -->
    <div style="display:flex;flex-direction:column;gap:16px">
        <div class="card">
            <div class="card-title">Account Rules</div>
            <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:10px;font-size:.85rem;color:var(--muted)">
                <li style="display:flex;align-items:flex-start;gap:8px">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#10b981" stroke-width="2" style="flex-shrink:0;margin-top:1px"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    All new accounts are created as <strong style="color:var(--text)">regular users</strong>.
                </li>
                <li style="display:flex;align-items:flex-start;gap:8px">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#10b981" stroke-width="2" style="flex-shrink:0;margin-top:1px"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Accounts are <strong style="color:var(--text)">active immediately</strong> after creation.
                </li>
                <li style="display:flex;align-items:flex-start;gap:8px">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#10b981" stroke-width="2" style="flex-shrink:0;margin-top:1px"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Password must be at least <strong style="color:var(--text)">8 characters</strong>.
                </li>
                <li style="display:flex;align-items:flex-start;gap:8px">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#f59e0b" stroke-width="2" style="flex-shrink:0;margin-top:1px"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Share credentials with the user <strong style="color:var(--text)">securely</strong>. Passwords are hashed.
                </li>
                <li style="display:flex;align-items:flex-start;gap:8px">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#6366f1" stroke-width="2" style="flex-shrink:0;margin-top:1px"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    All creation actions are <strong style="color:var(--text)">logged</strong> in the Activity Monitor.
                </li>
            </ul>
        </div>

        <div class="card">
            <div class="card-title">Quick Stats</div>
            <?php
            $total = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
            $active= (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user' AND status='active'")->fetchColumn();
            ?>
            <div style="display:flex;flex-direction:column;gap:10px">
                <div style="display:flex;justify-content:space-between;font-size:.88rem">
                    <span style="color:var(--muted)">Total Users</span>
                    <span style="font-weight:700;color:var(--text)"><?php echo number_format($total); ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:.88rem">
                    <span style="color:var(--muted)">Active Users</span>
                    <span style="font-weight:700;color:#10b981"><?php echo number_format($active); ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:.88rem">
                    <span style="color:var(--muted)">Inactive Users</span>
                    <span style="font-weight:700;color:#ef4444"><?php echo number_format($total - $active); ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePwd(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    const show  = input.type === 'password';
    input.type  = show ? 'text' : 'password';
    icon.innerHTML = show
        ? `<path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>`
        : `<path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>`;
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
