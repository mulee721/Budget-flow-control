<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Determine current page for active nav highlight
$current_page = basename($_SERVER['PHP_SELF']);

// Refresh role from DB on every request
if (isset($_SESSION['user_id']) && isset($pdo)) {
    try {
        // Try with role column first
        $r = $pdo->prepare("SELECT role FROM users WHERE id=?");
        $r->execute([$_SESSION['user_id']]);
        $row = $r->fetch();
        if ($row && isset($row['role'])) {
            $_SESSION['role'] = $row['role'];
        }
    } catch (PDOException $e) {
        // role column missing â€” do nothing, keep session value
    }
}

// Determine admin status: check session role OR whether we're inside the admin/ folder
$_session_role = $_SESSION['role'] ?? 'user';
$_in_admin_dir = (strpos($_SERVER['SCRIPT_FILENAME'], DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR) !== false);
$is_admin = in_array($_session_role, ['super_admin', 'admin']) || $_in_admin_dir;

// Fetch unread notification count (only if logged in)
$unread_count = 0;
if (isset($_SESSION['user_id']) && isset($pdo)) {
    $n = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $n->execute([$_SESSION['user_id']]);
    $unread_count = (int) $n->fetchColumn();
}

// Fetch user theme preference
$theme = 'dark';
if (isset($_SESSION['user_id']) && isset($pdo)) {
    $ts = $pdo->prepare("SELECT theme FROM user_settings WHERE user_id = ?");
    $ts->execute([$_SESSION['user_id']]);
    $row = $ts->fetch();
    if ($row) $theme = $row['theme'];
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BudgetFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary:       #4F46E5;
            --primary-hover: #4338CA;
            --sidebar:       #0F172A;
            --bg:            #F8FAFC;
            --card:          #FFFFFF;
            --border:        #E2E8F0;
            --text:          #1E293B;
            --muted:         #64748B;
            --income:        #10B981;
            --expense:       #EF4444;
            --savings:       #3B82F6;
            --warning:       #F59E0B;
        }
        [data-theme="dark"] {
            --bg:     #0B1120;
            --card:   #111827;
            --border: #1F2937;
            --text:   #E5E7EB;
            --muted:  #9CA3AF;
        }

        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            margin: 0;
        }

        /* â”€â”€ Sidebar â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
        #sidebar {
            position: fixed;
            top: 0; left: 0;
            height: 100vh;
            width: 240px;
            background: var(--sidebar);
            display: flex;
            flex-direction: column;
            z-index: 50;
            transition: transform .25s ease;
        }
        #sidebar.collapsed { transform: translateX(-240px); }

        .sidebar-brand {
            padding: 20px 20px 16px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }
        .sidebar-brand a {
            display: flex; align-items: center; gap: 10px;
            text-decoration: none;
        }
        .brand-icon {
            width: 34px; height: 34px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ef4444, #dc2626);
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(239,68,68,.3);
            font-weight: 800;
            font-size: 0.65rem;
            color: #fff;
            letter-spacing: -0.5px;
        }
        .brand-name {
            font-size: 1.1rem; font-weight: 800;
            color: #e2e8f0;
            letter-spacing: -0.5px;
        }

        .nav-section {
            padding: 12px 12px 4px;
            font-size: .65rem; font-weight: 600;
            text-transform: uppercase; letter-spacing: .08em;
            color: #475569;
        }
        .nav-items { flex: 1; overflow-y: auto; padding: 4px 10px 10px; }
        .nav-link {
            display: flex; align-items: center; gap: 10px;
            padding: 9px 12px;
            border-radius: 10px;
            text-decoration: none;
            font-size: .84rem; font-weight: 500;
            color: #94a3b8;
            transition: background .15s, color .15s;
            margin-bottom: 2px;
            position: relative;
        }
        .nav-link:hover      { background: rgba(255,255,255,0.05); color: #e2e8f0; }
        .nav-link.active     { background: rgba(79,70,229,.2); color: #818cf8; }
        .nav-link .nav-icon  { width: 18px; height: 18px; flex-shrink: 0; }
        .nav-badge {
            margin-left: auto;
            background: var(--expense);
            color: #fff;
            font-size: .65rem; font-weight: 700;
            padding: 1px 6px; border-radius: 999px;
            min-width: 18px; text-align: center;
        }

        .sidebar-footer {
            padding: 12px 10px;
            border-top: 1px solid rgba(255,255,255,0.06);
        }
        .user-pill {
            display: flex; align-items: center; gap: 10px;
            padding: 8px 10px; border-radius: 10px;
            background: rgba(255,255,255,0.04);
        }
        .user-avatar {
            width: 32px; height: 32px; border-radius: 50%;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            display: flex; align-items: center; justify-content: center;
            font-size: .75rem; font-weight: 700; color: #fff;
            flex-shrink: 0;
        }
        .user-name   { font-size: .8rem; font-weight: 600; color: #e2e8f0; }
        .user-role   { font-size: .7rem; color: #64748b; }
        .logout-btn  {
            margin-left: auto;
            color: #ef4444;
            display: flex; align-items: center;
            text-decoration: none;
            transition: color .15s;
        }
        .logout-btn:hover { color: #fca5a5; }

        /* â”€â”€ Top bar â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
        #topbar {
            position: fixed;
            top: 0; left: 240px; right: 0;
            height: 60px;
            background: var(--card);
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center;
            padding: 0 24px;
            z-index: 40;
            transition: left .25s;
        }
        #topbar.full { left: 0; }

        .topbar-toggle {
            background: none; border: none; cursor: pointer;
            color: var(--muted); padding: 4px; border-radius: 6px;
            display: flex; align-items: center;
            transition: color .15s;
        }
        .topbar-toggle:hover { color: var(--text); }
        .page-title { font-size: 1rem; font-weight: 600; margin-left: 14px; color: var(--text); }

        .topbar-right { margin-left: auto; display: flex; align-items: center; gap: 12px; }
        .icon-btn {
            position: relative;
            width: 36px; height: 36px; border-radius: 10px;
            background: none; border: 1px solid var(--border);
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; color: var(--muted); text-decoration: none;
            transition: background .15s, color .15s;
        }
        .icon-btn:hover { background: rgba(99,102,241,.08); color: var(--primary); }
        .notif-dot {
            position: absolute; top: 5px; right: 5px;
            width: 8px; height: 8px; border-radius: 50%;
            background: var(--expense);
            border: 2px solid var(--card);
        }

        /* â”€â”€ Main content area â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
        #main-content {
            margin-left: 240px;
            margin-top: 60px;
            padding: 28px 28px 48px;
            min-height: calc(100vh - 60px);
            transition: margin-left .25s;
        }
        #main-content.full { margin-left: 0; }

        /* â”€â”€ Card system â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 20px 24px;
        }
        [data-theme="dark"] .card {
            background: #111827;
            border-color: #1F2937;
        }
        .card-title {
            font-size: .95rem; font-weight: 600;
            color: var(--text); margin-bottom: 16px;
            display: flex; align-items: center; gap: 8px;
        }

        /* â”€â”€ Stat cards â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
        .stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px,1fr)); gap: 16px; margin-bottom: 24px; }
        .stat-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 18px 20px;
            display: flex; align-items: flex-start; gap: 14px;
        }
        [data-theme="dark"] .stat-card { background: #111827; border-color: #1F2937; }
        .stat-icon {
            width: 42px; height: 42px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .stat-label { font-size: .75rem; color: var(--muted); font-weight: 500; }
        .stat-value { font-size: 1.45rem; font-weight: 700; color: var(--text); line-height: 1.2; margin-top: 2px; }
        .stat-sub   { font-size: .72rem; color: var(--muted); margin-top: 4px; }
        .stat-up    { color: var(--income); }
        .stat-down  { color: var(--expense); }

        /* â”€â”€ Balance hero card â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
        .balance-card {
            background: linear-gradient(135deg, #4F46E5 0%, #7C3AED 100%);
            border-radius: 16px;
            padding: 28px 28px;
            color: #fff;
            position: relative; overflow: hidden;
        }
        .balance-card::before {
            content: '';
            position: absolute; top: -40px; right: -40px;
            width: 180px; height: 180px; border-radius: 50%;
            background: rgba(255,255,255,0.08);
        }
        .balance-card::after {
            content: '';
            position: absolute; bottom: -60px; right: 60px;
            width: 140px; height: 140px; border-radius: 50%;
            background: rgba(255,255,255,0.05);
        }
        .balance-label { font-size: .78rem; font-weight: 500; opacity: .75; text-transform: uppercase; letter-spacing: .06em; }
        .balance-amount { font-size: 2.4rem; font-weight: 800; letter-spacing: -.02em; margin-top: 4px; }
        .balance-row { display: flex; gap: 24px; margin-top: 20px; }
        .balance-item-label { font-size: .72rem; opacity: .7; }
        .balance-item-val   { font-size: .95rem; font-weight: 600; margin-top: 2px; }

        /* â”€â”€ Progress bars â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
        .progress-track {
            width: 100%; height: 8px; border-radius: 999px;
            background: rgba(0,0,0,0.08);
            overflow: hidden;
        }
        [data-theme="dark"] .progress-track { background: rgba(255,255,255,0.08); }
        .progress-fill {
            height: 100%; border-radius: 999px;
            transition: width .6s cubic-bezier(.4,0,.2,1);
        }
        .progress-green  { background: var(--income); }
        .progress-amber  { background: var(--warning); }
        .progress-red    { background: var(--expense); }
        .progress-blue   { background: var(--savings); }
        .progress-indigo { background: var(--primary); }

        /* â”€â”€ Tables â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
        .data-table { width: 100%; border-collapse: collapse; font-size: .84rem; }
        .data-table th {
            text-align: left; padding: 10px 14px;
            font-size: .72rem; font-weight: 600; text-transform: uppercase;
            letter-spacing: .05em; color: var(--muted);
            border-bottom: 1px solid var(--border);
        }
        .data-table td {
            padding: 12px 14px;
            border-bottom: 1px solid var(--border);
            color: var(--text);
        }
        .data-table tr:last-child td { border-bottom: none; }
        .data-table tr:hover td { background: rgba(99,102,241,.03); }
        [data-theme="dark"] .data-table tr:hover td { background: rgba(255,255,255,.02); }

        /* â”€â”€ Badges â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
        .badge {
            display: inline-flex; align-items: center;
            padding: 2px 10px; border-radius: 999px;
            font-size: .72rem; font-weight: 600;
        }
        .badge-green  { background: rgba(16,185,129,.12); color: #10b981; }
        .badge-red    { background: rgba(239,68,68,.12);  color: #ef4444; }
        .badge-amber  { background: rgba(245,158,11,.12); color: #f59e0b; }
        .badge-blue   { background: rgba(59,130,246,.12); color: #3b82f6; }
        .badge-indigo { background: rgba(99,102,241,.12); color: #6366f1; }
        .badge-gray   { background: rgba(100,116,139,.12); color: #64748b; }

        /* â”€â”€ Buttons â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
        .btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 16px; border-radius: 10px;
            font-size: .84rem; font-weight: 600;
            cursor: pointer; border: none; text-decoration: none;
            transition: transform .12s, box-shadow .12s, filter .12s;
        }
        .btn:hover { transform: translateY(-1px); filter: brightness(1.07); }
        .btn:active { transform: none; }
        .btn-primary { background: var(--primary); color: #fff; box-shadow: 0 4px 14px rgba(79,70,229,.35); }
        .btn-danger  { background: var(--expense);  color: #fff; }
        .btn-ghost   { background: transparent; border: 1px solid var(--border); color: var(--text); }
        .btn-sm      { padding: 5px 12px; font-size: .78rem; }

        /* â”€â”€ Form inputs â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
        .form-input, .form-select {
            width: 100%; padding: 9px 14px;
            background: var(--bg); color: var(--text);
            border: 1.5px solid var(--border);
            border-radius: 10px; font-size: .84rem;
            transition: border-color .15s, box-shadow .15s;
            font-family: inherit;
        }
        [data-theme="dark"] .form-input,
        [data-theme="dark"] .form-select { background: #0f172a; }
        .form-input:focus, .form-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(79,70,229,.15);
        }
        .form-label { display: block; font-size: .78rem; font-weight: 500; color: var(--muted); margin-bottom: 5px; }

        /* â”€â”€ Amount colors â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
        .amount-income  { color: var(--income);  font-weight: 600; }
        .amount-expense { color: var(--expense); font-weight: 600; }

        /* â”€â”€ Circular progress (savings) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
        .ring-container { position: relative; display: inline-flex; align-items: center; justify-content: center; }
        .ring-container svg { transform: rotate(-90deg); }
        .ring-bg   { fill: none; stroke: rgba(99,102,241,.1); }
        .ring-fill { fill: none; stroke-linecap: round; transition: stroke-dashoffset .8s cubic-bezier(.4,0,.2,1); }
        .ring-label { position: absolute; text-align: center; }

        /* â”€â”€ Responsive â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
        @media (max-width: 768px) {
            #sidebar { transform: translateX(-240px); }
            #sidebar.open { transform: translateX(0); }
            #topbar { left: 0; }
            #main-content { margin-left: 0; }
            .stat-grid { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 480px) {
            .stat-grid { grid-template-columns: 1fr; }
            #main-content { padding: 16px 14px 48px; }
        }

        /* Overlay for mobile sidebar */
        #sidebar-overlay {
            display: none;
            position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 45;
        }
        #sidebar-overlay.show { display: block; }
    </style>
</head>
<body>

<?php if (isset($_SESSION['user_id'])): ?>

<!-- â”€â”€ Sidebar â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ -->
<aside id="sidebar">
    <!-- Brand -->
    <div class="sidebar-brand">
        <a href="<?php echo $is_admin ? '/admin/index.php' : '/dashboard.php'; ?>">
            <div class="brand-icon">BF</div>
            <span class="brand-name">BudgetFlow</span>
        </a>
    </div>

    <!-- Nav items -->
    <div class="nav-items">
        <?php if ($is_admin): ?>
        <!-- â”€â”€ SUPER ADMIN Navigation â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ -->
        <a href="/admin/index.php"
           class="nav-link <?php echo $current_page === 'index.php' ? 'active' : ''; ?>">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
                <rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
            </svg>
            Overview
        </a>

        <a href="/admin/create_user.php"
           class="nav-link <?php echo $current_page === 'create_user.php' ? 'active' : ''; ?>">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
            </svg>
            Add User
        </a>

        <a href="/admin/users.php"
           class="nav-link <?php echo $current_page === 'users.php' ? 'active' : ''; ?>">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            Users
        </a>

        <a href="/admin/analytics.php"
           class="nav-link <?php echo $current_page === 'analytics.php' ? 'active' : ''; ?>">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
            </svg>
            Analytics
        </a>

        <a href="/admin/reports.php"
           class="nav-link <?php echo $current_page === 'reports.php' ? 'active' : ''; ?>">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/>
            </svg>
            Reports
        </a>

        <a href="/admin/activity_log.php"
           class="nav-link <?php echo $current_page === 'activity_log.php' ? 'active' : ''; ?>">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
            </svg>
            Activity
        </a>

        <a href="/admin/announcements.php"
           class="nav-link <?php echo $current_page === 'announcements.php' ? 'active' : ''; ?>">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
            </svg>
            Announcements
        </a>

        <a href="/admin/settings.php"
           class="nav-link <?php echo $current_page === 'settings.php' ? 'active' : ''; ?>">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>
            Settings
        </a>

        <?php else: ?>
        <!-- â”€â”€ REGULAR USER Navigation â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ -->
        <a href="/dashboard.php"
           class="nav-link <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            Overview
        </a>
        <a href="/view_all.php"
           class="nav-link <?php echo in_array($current_page, ['view_all.php','create.php','update.php','delete.php']) ? 'active' : ''; ?>">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            Transactions
        </a>
        <a href="/budgets.php"
           class="nav-link <?php echo $current_page === 'budgets.php' ? 'active' : ''; ?>">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            Budgets
        </a>
        <a href="/savings.php"
           class="nav-link <?php echo $current_page === 'savings.php' ? 'active' : ''; ?>">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            Savings
        </a>
        <a href="/search.php"
           class="nav-link <?php echo $current_page === 'search.php' ? 'active' : ''; ?>">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            Search
        </a>
        <a href="/report.php"
           class="nav-link <?php echo $current_page === 'report.php' ? 'active' : ''; ?>">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
            Reports
        </a>
        <a href="/notifications.php"
           class="nav-link <?php echo $current_page === 'notifications.php' ? 'active' : ''; ?>">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
            Alerts
            <?php if ($unread_count > 0): ?>
                <span class="nav-badge"><?php echo $unread_count; ?></span>
            <?php endif; ?>
        </a>
        <a href="/settings.php"
           class="nav-link <?php echo $current_page === 'settings.php' ? 'active' : ''; ?>">
            <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><circle cx="12" cy="12" r="3"/></svg>
            Settings
        </a>

        <?php endif; // end $is_admin nav ?>
    </div>

    <!-- User pill -->
    <div class="sidebar-footer">
        <div class="user-pill">
            <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)); ?></div>
            <div>
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?></div>
                <div class="user-role"><?php echo $is_admin ? 'Super Admin' : 'User'; ?></div>            </div>
            <a href="/logout.php" class="logout-btn" title="Logout">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
            </a>
        </div>
    </div>
</aside>

<!-- Sidebar overlay (mobile) -->
<div id="sidebar-overlay" onclick="toggleSidebar()"></div>

<!-- â”€â”€ Top bar â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ -->
<header id="topbar">
    <button class="topbar-toggle" onclick="toggleSidebar()" aria-label="Toggle sidebar">
        <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
    </button>
    <span class="page-title" id="page-title-text"></span>

    <div class="topbar-right">
        <!-- Theme toggle -->
        <button class="icon-btn" onclick="toggleTheme()" title="Toggle theme" aria-label="Toggle theme">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" id="theme-icon">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707M17.657 17.657l-.707-.707M6.343 6.343l-.707-.707M12 7a5 5 0 100 10A5 5 0 0012 7z"/>
            </svg>
        </button>
        <!-- Notifications -->
        <a href="/notifications.php" class="icon-btn" title="Notifications">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
            </svg>
            <?php if ($unread_count > 0): ?>
                <span class="notif-dot"></span>
            <?php endif; ?>
        </a>
        <!-- User avatar -->
        <a href="/settings.php" class="user-avatar" style="width:32px;height:32px;font-size:.72rem;text-decoration:none;">
            <?php echo strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)); ?>
        </a>
    </div>
</header>

<!-- â”€â”€ Main content â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ -->
<main id="main-content">

<?php endif; ?>

<script>
// â”€â”€ Sidebar toggle â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
function toggleSidebar() {
    const sb  = document.getElementById('sidebar');
    const tb  = document.getElementById('topbar');
    const mc  = document.getElementById('main-content');
    const ov  = document.getElementById('sidebar-overlay');
    const mob = window.innerWidth <= 768;
    if (mob) {
        sb.classList.toggle('open');
        ov.classList.toggle('show');
    } else {
        sb.classList.toggle('collapsed');
        tb.classList.toggle('full');
        mc.classList.toggle('full');
    }
}

// â”€â”€ Set page title from <h1> or document.title â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
document.addEventListener('DOMContentLoaded', function () {
    const h1 = document.querySelector('h1');
    const el = document.getElementById('page-title-text');
    if (el && h1) el.textContent = h1.textContent.trim();
});

// â”€â”€ Theme toggle â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
function toggleTheme() {
    const html  = document.documentElement;
    const theme = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-theme', theme);
    // Persist via fetch (best-effort, no blocking)
    fetch('/api/settings.php?action=theme&value=' + theme);
}
</script>
