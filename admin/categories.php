<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$admin_id = $_SESSION['user_id'];
$success = $error = '';

function log_admin($pdo, $aid, $action, $target=null) {
    $pdo->prepare("INSERT INTO activity_log (admin_id,action,target,ip_address) VALUES (?,?,?,?)")
        ->execute([$aid, $action, $target, $_SERVER['REMOTE_ADDR']??null]);
}

// Add category
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['add_category'])) {
    if (!validate_csrf_token($_POST['csrf_token']??'')) { $error="Security error."; }
    else {
        $name  = clean_input($_POST['cat_name']??'');
        $icon  = clean_input($_POST['cat_icon']??'📁');
        $color = clean_input($_POST['cat_color']??'#6366f1');
        if (!empty($name)) {
            try {
                $pdo->prepare("INSERT INTO categories (name,icon,color) VALUES (?,?,?)")->execute([$name,$icon,$color]);
                log_admin($pdo,$admin_id,"added category","category:$name");
                $success = "Category added.";
            } catch (PDOException $e) { $error = "Category already exists."; }
        } else { $error = "Name is required."; }
    }
}
// Archive (soft delete via archived column — add if missing)
if (isset($_GET['archive_id']) && validate_csrf_token($_GET['csrf_token']??'')) {
    $cid = (int)$_GET['archive_id'];
    // Try to set archived flag; if column doesn't exist, skip gracefully
    try {
        $pdo->prepare("UPDATE categories SET archived=NOT archived WHERE id=?")->execute([$cid]);
        log_admin($pdo,$admin_id,"toggled archive on category","category:$cid");
        $success = "Category updated.";
    } catch (PDOException $e) { $error = "Run update_schema_v3.sql first to add archived column."; }
}
// Edit name
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['edit_category'])) {
    if (!validate_csrf_token($_POST['csrf_token']??'')) { $error="Security error."; }
    else {
        $cid  = (int)$_POST['cat_id'];
        $name = clean_input($_POST['cat_name']??'');
        $icon = clean_input($_POST['cat_icon']??'');
        $color= clean_input($_POST['cat_color']??'');
        if (!empty($name)) {
            $pdo->prepare("UPDATE categories SET name=?,icon=?,color=? WHERE id=?")->execute([$name,$icon,$color,$cid]);
            log_admin($pdo,$admin_id,"edited category","category:$cid");
            $success = "Category updated.";
        }
    }
}

// Try fetching with optional icon/color/archived columns
try {
    $categories = $pdo->query("SELECT *, COALESCE(icon,'📁') as icon, COALESCE(color,'#6366f1') as color, COALESCE(archived,0) as archived FROM categories ORDER BY name")->fetchAll();
} catch (PDOException $e) {
    $categories = $pdo->query("SELECT *, '📁' as icon, '#6366f1' as color, 0 as archived FROM categories ORDER BY name")->fetchAll();
}

$csrf = generate_csrf_token();
include __DIR__ . '/../includes/header.php';
?>
<h1 style="display:none">Categories</h1>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:12px">
    <div>
        <h2 style="font-size:1.3rem;font-weight:700;color:var(--text);margin:0">Category Management</h2>
        <p style="color:var(--muted);font-size:.84rem;margin:4px 0 0">Add, edit, or archive default transaction categories.</p>
    </div>
</div>

<?php if ($success): ?><div style="background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);color:#10b981;padding:10px 16px;border-radius:10px;margin-bottom:16px;font-size:.84rem"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
<?php if ($error):   ?><div style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);color:#ef4444;padding:10px 16px;border-radius:10px;margin-bottom:16px;font-size:.84rem"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start">
    <div class="card">
        <table class="data-table">
            <thead><tr><th>Icon</th><th>Name</th><th>Color</th><th>Status</th><th style="text-align:right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($categories as $c): ?>
                <tr id="row-<?php echo $c['id']; ?>">
                    <td style="font-size:1.2rem"><?php echo htmlspecialchars($c['icon']); ?></td>
                    <td style="font-weight:500;color:var(--text)"><?php echo htmlspecialchars($c['name']); ?></td>
                    <td><span style="display:inline-flex;align-items:center;gap:6px"><span style="width:14px;height:14px;border-radius:50%;background:<?php echo htmlspecialchars($c['color']); ?>;display:inline-block"></span><?php echo htmlspecialchars($c['color']); ?></span></td>
                    <td><?php echo $c['archived'] ? '<span class="badge badge-gray">Archived</span>' : '<span class="badge badge-green">Active</span>'; ?></td>
                    <td style="text-align:right;white-space:nowrap">
                        <button onclick="openEdit(<?php echo htmlspecialchars(json_encode($c)); ?>)" class="btn btn-ghost btn-sm">Edit</button>
                        <a href="?archive_id=<?php echo $c['id']; ?>&csrf_token=<?php echo urlencode($csrf); ?>"
                           onclick="return confirm('Toggle archive status?')"
                           class="btn btn-ghost btn-sm"><?php echo $c['archived'] ? 'Unarchive' : 'Archive'; ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Add form -->
    <div class="card">
        <div class="card-title">Add Category</div>
        <form method="POST" style="display:flex;flex-direction:column;gap:14px">
            <?php csrf_field(); ?>
            <div><label class="form-label">Name</label><input type="text" name="cat_name" class="form-input" required placeholder="e.g. Groceries"></div>
            <div><label class="form-label">Icon (emoji)</label><input type="text" name="cat_icon" class="form-input" placeholder="📁" maxlength="4"></div>
            <div><label class="form-label">Color</label><input type="color" name="cat_color" value="#6366f1" class="form-input" style="height:40px;cursor:pointer"></div>
            <button type="submit" name="add_category" class="btn btn-primary" style="width:100%;justify-content:center">Add Category</button>
        </form>
    </div>
</div>

<!-- Edit modal -->
<div id="edit-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:200;align-items:center;justify-content:center">
    <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;padding:28px;width:360px;max-width:95vw">
        <h3 style="margin:0 0 20px;color:var(--text)">Edit Category</h3>
        <form method="POST" style="display:flex;flex-direction:column;gap:14px">
            <?php csrf_field(); ?>
            <input type="hidden" name="cat_id" id="edit-id">
            <div><label class="form-label">Name</label><input type="text" name="cat_name" id="edit-name" class="form-input" required></div>
            <div><label class="form-label">Icon</label><input type="text" name="cat_icon" id="edit-icon" class="form-input" maxlength="4"></div>
            <div><label class="form-label">Color</label><input type="color" name="cat_color" id="edit-color" class="form-input" style="height:40px;cursor:pointer"></div>
            <div style="display:flex;gap:10px">
                <button type="submit" name="edit_category" class="btn btn-primary" style="flex:1;justify-content:center">Save</button>
                <button type="button" onclick="closeEdit()" class="btn btn-ghost">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEdit(c) {
    document.getElementById('edit-id').value    = c.id;
    document.getElementById('edit-name').value  = c.name;
    document.getElementById('edit-icon').value  = c.icon;
    document.getElementById('edit-color').value = c.color;
    document.getElementById('edit-modal').style.display = 'flex';
}
function closeEdit() { document.getElementById('edit-modal').style.display = 'none'; }
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
