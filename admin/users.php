<?php
/**
 * admin/users.php  –  User Management (Super Admin only)
 * Create, view, edit, activate/deactivate, delete users.
 * Only role='user' accounts are managed here (not other super_admins).
 */
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$admin_id = $_SESSION['user_id'];
$success  = $error = '';

/* ── Helpers ────────────────────────────────────────────────────────────── */
function log_action(PDO $pdo, int $admin_id, string $action, ?string $target = null, ?string $detail = null): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $pdo->prepare("INSERT INTO activity_log (admin_id,action,target,detail,ip_address) VALUES (?,?,?,?,?)")
        ->execute([$admin_id, $action, $target, $detail, $ip]);
}

/* ── POST: Create new user ──────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Security token mismatch.";
    } else {
        $uname = clean_input($_POST['username']  ?? '');
        $email = clean_input($_POST['email']     ?? '');
        $pass  = $_POST['password'] ?? '';

        $uerr = validate_username($uname);
        if ($uerr)              { $error = $uerr; }
        elseif (strlen($pass) < 8) { $error = "Password must be at least 8 characters."; }
        else {
            // Uniqueness check
            $chk = $pdo->prepare("SELECT id FROM users WHERE username=?");
            $chk->execute([$uname]);
            if ($chk->fetch()) {
                $error = "Username \"$uname\" is already taken.";
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $pdo->prepare("INSERT INTO users (username,password,email,role,status) VALUES (?,?,?,'user','active')")
                    ->execute([$uname, $hash, $email ?: null]);
                $new_id = (int)$pdo->lastInsertId();
                // Default settings row
                $pdo->prepare("INSERT IGNORE INTO user_settings (user_id,theme,currency) VALUES (?,?,?)")
                    ->execute([$new_id, 'dark', 'ETB']);
                log_action($pdo, $admin_id, "created user", "user:$new_id", "username=$uname");
                $success = "User account for <strong>" . htmlspecialchars($uname) . "</strong> created.";
            }
        }
    }
}

/* ── POST: Edit user ────────────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user'])) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Security token mismatch.";
    } else {
        $tid   = (int)($_POST['user_id']  ?? 0);
        $email = clean_input($_POST['email'] ?? '');
        $pass  = $_POST['new_password'] ?? '';

        if ($tid > 0) {
            // Verify target is a plain user (never touch super_admin)
            $target = $pdo->prepare("SELECT role FROM users WHERE id=?");
            $target->execute([$tid]); $target = $target->fetch();
            if ($target && $target['role'] !== 'super_admin') {
                if (!empty($pass)) {
                    if (strlen($pass) < 8) {
                        $error = "New password must be at least 8 characters.";
                    } else {
                        $hash = password_hash($pass, PASSWORD_DEFAULT);
                        $pdo->prepare("UPDATE users SET email=?,password=? WHERE id=?")->execute([$email ?: null, $hash, $tid]);
                        log_action($pdo, $admin_id, "edited user (with password reset)", "user:$tid");
                        $success = "User updated (password changed).";
                    }
                } else {
                    $pdo->prepare("UPDATE users SET email=? WHERE id=?")->execute([$email ?: null, $tid]);
                    log_action($pdo, $admin_id, "edited user", "user:$tid");
                    $success = "User updated.";
                }
            }
        }
    }
}

/* ── GET: Toggle active/inactive ────────────────────────────────────────── */
if (isset($_GET['toggle_id']) && validate_csrf_token($_GET['csrf_token'] ?? '')) {
    $tid = (int)$_GET['toggle_id'];
    $target = $pdo->prepare("SELECT role, status FROM users WHERE id=?");
    $target->execute([$tid]); $target = $target->fetch();
    if ($target && $target['role'] !== 'super_admin') {
        $new_status = $target['status'] === 'active' ? 'inactive' : 'active';
        $pdo->prepare("UPDATE users SET status=? WHERE id=?")->execute([$new_status, $tid]);
        log_action($pdo, $admin_id, "set user status to $new_status", "user:$tid");
        $success = "User " . ($new_status === 'active' ? 'activated' : 'deactivated') . ".";
    }
}

/* ── GET: Delete user ───────────────────────────────────────────────────── */
if (isset($_GET['delete_id']) && validate_csrf_token($_GET['csrf_token'] ?? '')) {
    $tid = (int)$_GET['delete_id'];
    $target = $pdo->prepare("SELECT username, role FROM users WHERE id=?");
    $target->execute([$tid]); $target = $target->fetch();
    if ($target && $target['role'] !== 'super_admin') {
        $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$tid]);
        log_action($pdo, $admin_id, "deleted user", "user:$tid", "username={$target['username']}");
        $success = "User <strong>" . htmlspecialchars($target['username']) . "</strong> permanently deleted.";
    }
}

/* ── Fetch users ────────────────────────────────────────────────────────── */
$search = clean_input($_GET['search'] ?? '');
$where  = $search ? "WHERE u.role='user' AND u.username LIKE :q" : "WHERE u.role='user'";
$params = $search ? [':q' => "%$search%"] : [];
$stmt   = $pdo->prepare("
    SELECT u.*,
           (SELECT COUNT(*) FROM transactions t WHERE t.user_id=u.id) AS txn_count,
           (SELECT MAX(created_at) FROM transactions WHERE user_id=u.id) AS last_txn
    FROM users u $where ORDER BY u.created_at DESC
");
$stmt->execute($params);
$users = $stmt->fetchAll();
$csrf  = generate_csrf_token();
include __DIR__ . '/../includes/header.php';
?>
<h1 style="display:none">User Management</h1>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px">
    <div>
        <h2 style="font-size:1.5rem;font-weight:800;color:var(--text);margin:0">User Management</h2>
        <p style="color:var(--muted);font-size:.88rem;margin:4px 0 0"><?php echo count($users); ?> registered user<?php echo count($users) !== 1 ? 's' : ''; ?></p>
    </div>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
        <form method="GET" style="display:flex;gap:8px">
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                   placeholder="Search username…" class="form-input" style="width:220px">
            <button class="btn btn-ghost btn-sm">Search</button>
            <?php if ($search): ?><a href="users.php" class="btn btn-ghost btn-sm">Clear</a><?php endif; ?>
        </form>
        <button onclick="document.getElementById('create-modal').style.display='flex'"
                class="btn btn-primary">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            New User
        </button>
    </div>
</div>

<?php if ($success): ?>
    <div style="background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);color:#10b981;padding:12px 16px;border-radius:10px;margin-bottom:20px;font-size:.88rem">
        <?php echo $success; ?>
    </div>
<?php endif; ?>
<?php if ($error): ?>
    <div style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);color:#ef4444;padding:12px 16px;border-radius:10px;margin-bottom:20px;font-size:.88rem">
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<!-- Users Table -->
<div class="card">
    <div style="overflow-x:auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Transactions</th>
                    <th>Last Active</th>
                    <th>Joined</th>
                    <th style="text-align:right">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($users)): ?>
                <tr><td colspan="7" style="text-align:center;padding:32px;color:var(--muted)">No users yet. Create the first one.</td></tr>
            <?php endif; ?>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px">
                            <div style="width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#06b6d4,#0d9488);display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:700;color:#fff;flex-shrink:0">
                                <?php echo strtoupper(substr($u['username'], 0, 1)); ?>
                            </div>
                            <div>
                                <div style="font-weight:600;color:var(--text)"><?php echo htmlspecialchars($u['username']); ?></div>
                                <div style="font-size:.7rem;color:var(--muted)">ID #<?php echo $u['id']; ?></div>
                            </div>
                        </div>
                    </td>
                    <td style="color:var(--muted);font-size:.82rem"><?php echo htmlspecialchars($u['email'] ?? '—'); ?></td>
                    <td>
                        <?php if ($u['status'] === 'active'): ?>
                            <span class="badge badge-green">Active</span>
                        <?php else: ?>
                            <span class="badge badge-red">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:.85rem"><?php echo number_format($u['txn_count']); ?></td>
                    <td style="color:var(--muted);font-size:.8rem"><?php echo $u['last_txn'] ? date('M d, Y', strtotime($u['last_txn'])) : '—'; ?></td>
                    <td style="color:var(--muted);font-size:.8rem"><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                    <td style="text-align:right;white-space:nowrap">
                        <!-- Edit -->
                        <button onclick='openEdit(<?php echo json_encode(["id"=>$u["id"],"email"=>$u["email"]??""]) ?>)'
                                class="btn btn-ghost btn-sm">Edit</button>
                        <!-- Toggle active -->
                        <a href="?toggle_id=<?php echo $u['id']; ?>&csrf_token=<?php echo urlencode($csrf); ?>"
                           onclick="return confirm('<?php echo $u['status']==='active' ? 'Deactivate' : 'Activate'; ?> this user?')"
                           class="btn btn-ghost btn-sm">
                            <?php echo $u['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>
                        </a>
                        <!-- Delete -->
                        <a href="?delete_id=<?php echo $u['id']; ?>&csrf_token=<?php echo urlencode($csrf); ?>"
                           onclick="return confirm('Permanently delete this user and ALL their financial data? This cannot be undone.')"
                           class="btn btn-danger btn-sm">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ── Create User Modal ─────────────────────────────────────────────────── -->
<div id="create-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:200;align-items:center;justify-content:center">
    <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;padding:32px;width:420px;max-width:95vw;box-shadow:0 20px 60px rgba(0,0,0,.3)">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px">
            <h3 style="margin:0;color:var(--text);font-size:1.2rem;font-weight:700">Create New User</h3>
            <button onclick="document.getElementById('create-modal').style.display='none'"
                    style="background:none;border:none;font-size:1.4rem;cursor:pointer;color:var(--muted);line-height:1">×</button>
        </div>
        <form method="POST" style="display:flex;flex-direction:column;gap:16px">
            <?php csrf_field(); ?>
            <div>
                <label class="form-label">Username <span style="color:var(--expense)">*</span></label>
                <input type="text" name="username" class="form-input" required
                       placeholder="e.g. john_doe" minlength="3" maxlength="30">
                <p style="font-size:.72rem;color:var(--muted);margin-top:4px">3–30 chars, letters, numbers, _ or - only.</p>
            </div>
            <div>
                <label class="form-label">Email (optional)</label>
                <input type="email" name="email" class="form-input" placeholder="user@example.com">
            </div>
            <div>
                <label class="form-label">Password <span style="color:var(--expense)">*</span></label>
                <input type="password" name="password" class="form-input" required minlength="8"
                       placeholder="Minimum 8 characters">
            </div>
            <div style="display:flex;gap:10px;margin-top:4px">
                <button type="submit" name="create_user" class="btn btn-primary" style="flex:1;justify-content:center">Create Account</button>
                <button type="button" onclick="document.getElementById('create-modal').style.display='none'"
                        class="btn btn-ghost">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- ── Edit User Modal ───────────────────────────────────────────────────── -->
<div id="edit-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:200;align-items:center;justify-content:center">
    <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;padding:32px;width:420px;max-width:95vw;box-shadow:0 20px 60px rgba(0,0,0,.3)">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px">
            <h3 style="margin:0;color:var(--text);font-size:1.2rem;font-weight:700">Edit User</h3>
            <button onclick="document.getElementById('edit-modal').style.display='none'"
                    style="background:none;border:none;font-size:1.4rem;cursor:pointer;color:var(--muted);line-height:1">×</button>
        </div>
        <form method="POST" style="display:flex;flex-direction:column;gap:16px">
            <?php csrf_field(); ?>
            <input type="hidden" name="user_id" id="edit-uid">
            <div>
                <label class="form-label">Email</label>
                <input type="email" name="email" id="edit-email" class="form-input" placeholder="user@example.com">
            </div>
            <div>
                <label class="form-label">New Password <span style="color:var(--muted)">(leave blank to keep)</span></label>
                <input type="password" name="new_password" class="form-input" placeholder="Min 8 characters">
            </div>
            <div style="display:flex;gap:10px;margin-top:4px">
                <button type="submit" name="edit_user" class="btn btn-primary" style="flex:1;justify-content:center">Save Changes</button>
                <button type="button" onclick="document.getElementById('edit-modal').style.display='none'"
                        class="btn btn-ghost">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEdit(u) {
    document.getElementById('edit-uid').value   = u.id;
    document.getElementById('edit-email').value = u.email;
    document.getElementById('edit-modal').style.display = 'flex';
}
// Close on backdrop click
['create-modal','edit-modal'].forEach(id=>{
    document.getElementById(id).addEventListener('click',function(e){
        if(e.target===this) this.style.display='none';
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
