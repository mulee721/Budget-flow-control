<?php
/**
 * includes/auth_check.php
 * Guards regular-user pages.
 * Admins (super_admin or admin) are redirected to admin area.
 */
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: /Budget-flow-control/login.php');
    exit;
}

// Refresh role and status from DB
if (isset($pdo)) {
    try {
        $r = $pdo->prepare("SELECT role, COALESCE(status,'active') AS status FROM users WHERE id=?");
        $r->execute([$_SESSION['user_id']]);
        $row = $r->fetch();
        if ($row) {
            $_SESSION['role']   = $row['role'];
            $_SESSION['status'] = $row['status'];
        }
    } catch (PDOException $e) {
        // columns may not exist — keep session values
    }
}

$_role   = $_SESSION['role']   ?? 'user';
$_status = $_SESSION['status'] ?? 'active';

// Admins must use the admin area
if (in_array($_role, ['super_admin', 'admin'])) {
    header('Location: /Budget-flow-control/admin/index.php');
    exit;
}

// Suspended / inactive users are blocked
if ($_status === 'inactive' || $_role === 'suspended') {
    session_destroy();
    header('Location: /Budget-flow-control/login.php?err=suspended');
    exit;
}
