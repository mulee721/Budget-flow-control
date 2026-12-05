<?php
/**
 * admin/auth_check.php
 * Guards every admin page.
 * Accepts role = 'super_admin' OR legacy role = 'admin'.
 */
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: /Budget-flow-control/login.php');
    exit;
}

// Refresh role from DB (handles cases where migration hasn't run yet)
if (isset($pdo)) {
    try {
        $r = $pdo->prepare("SELECT role FROM users WHERE id=?");
        $r->execute([$_SESSION['user_id']]);
        $row = $r->fetch();
        if ($row) $_SESSION['role'] = $row['role'];
    } catch (PDOException $e) {
        // columns may not exist — keep session value
    }
}

$_role = $_SESSION['role'] ?? 'user';

// Allow both 'super_admin' and legacy 'admin'
if (!in_array($_role, ['super_admin', 'admin'])) {
    header('Location: /Budget-flow-control/dashboard.php');
    exit;
}
