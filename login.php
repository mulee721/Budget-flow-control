<?php
// login.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Already logged in — go straight to dashboard
if (isset($_SESSION['user_id'])) {
    redirect('dashboard.php');
}

$errors   = [];
$username = '';
$success  = $_SESSION['reg_success'] ?? '';
unset($_SESSION['reg_success']);

// --- Brute-force throttle: max 5 attempts per 15 minutes per IP ---
$ip            = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$attempt_key   = 'login_attempts_' . md5($ip);
$lockout_key   = 'login_lockout_'  . md5($ip);
$max_attempts  = 5;
$lockout_secs  = 900; // 15 minutes

$locked_until = $_SESSION[$lockout_key] ?? 0;
$is_locked    = (time() < $locked_until);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Block immediately if still locked out
    if ($is_locked) {
        $remaining = ceil(($locked_until - time()) / 60);
        $errors['login'] = "Too many failed attempts. Please wait {$remaining} minute(s) before trying again.";
    }

    // CSRF check
    elseif (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors['login'] = "Security token mismatch. Please refresh and try again.";
    }

    else {
        $username = clean_input($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        // Field-level validation
        if (empty($username)) {
            $errors['username'] = "Username is required.";
        }
        if (empty($password)) {
            $errors['password'] = "Password is required.";
        }

        if (empty($errors)) {
            // Use COALESCE to handle missing role/status columns gracefully
            try {
                $stmt = $pdo->prepare("SELECT id, username, password,
                    COALESCE(role, 'user') AS role,
                    COALESCE(status, 'active') AS status
                    FROM users WHERE username = ?");
                $stmt->execute([$username]);
            } catch (PDOException $e) {
                // Fallback: columns don't exist yet — select without them
                $stmt = $pdo->prepare("SELECT id, username, password FROM users WHERE username = ?");
                $stmt->execute([$username]);
            }
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {

                // Block inactive / suspended users before creating session
                $status = $user['status'] ?? 'active';
                $role   = $user['role']   ?? 'user';                if ($status === 'inactive' || $role === 'suspended') {
                    $errors['login'] = "Your account has been deactivated. Please contact the administrator.";
                } else {
                    // Successful login — reset attempt counter
                    unset($_SESSION[$attempt_key], $_SESSION[$lockout_key]);

                    // Regenerate session ID to prevent fixation
                    session_regenerate_id(true);

                    $_SESSION['user_id']  = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role']     = $role;
                    $_SESSION['status']   = $status;

                    // Route by role
                    if ($role === 'super_admin' || $role === 'admin') {
                        redirect('admin/index.php');
                    }
                    redirect('dashboard.php');
                }
            } else {
                // Increment attempt counter
                $_SESSION[$attempt_key] = ($_SESSION[$attempt_key] ?? 0) + 1;
                $remaining_attempts     = $max_attempts - $_SESSION[$attempt_key];

                if ($_SESSION[$attempt_key] >= $max_attempts) {
                    $_SESSION[$lockout_key] = time() + $lockout_secs;
                    unset($_SESSION[$attempt_key]);
                    $errors['login'] = "Too many failed attempts. Your account access is locked for 15 minutes.";
                } elseif ($remaining_attempts === 1) {
                    $errors['login'] = "Invalid username or password. <strong>1 attempt remaining</strong> before lockout.";
                } else {
                    $errors['login'] = "Invalid username or password. {$remaining_attempts} attempts remaining.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — BudgetFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            /* Light Theme */
            --bg-primary: #ffffff;
            --bg-secondary: #f8fafc;
            --bg-tertiary: #f1f5f9;
            --text-primary: #0f172a;
            --text-secondary: #1e293b;
            --text-tertiary: #64748b;
            --accent-cyan: #0891b2;
            --accent-teal: #0d9488;
            --border-color: #cbd5e1;
            --input-bg: #ffffff;
            --input-border: #94a3b8;
        }

        html[data-theme="dark"] {
            /* Dark Theme */
            --bg-primary: #0f172a;
            --bg-secondary: #1e293b;
            --bg-tertiary: #334155;
            --text-primary: #f1f5f9;
            --text-secondary: #cbd5e1;
            --text-tertiary: #94a3b8;
            --accent-cyan: #06b6d4;
            --accent-teal: #14b8a6;
            --border-color: #334155;
            --input-bg: rgba(6, 182, 212, 0.1);
            --input-border: #06b6d4;
        }

        * {
            transition: background-color 300ms ease, color 300ms ease, border-color 300ms ease;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-primary);
            color: var(--text-primary);
        }

        .gradient-text {
            background: linear-gradient(135deg, var(--accent-cyan) 0%, var(--accent-teal) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .auth-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 16px rgba(0, 0, 0, 0.06);
        }

        html[data-theme="dark"] .auth-card {
            background: #1e293b;
            border-color: #334155;
        }

        .auth-input {
            background: #ffffff;
            border: 2px solid #94a3b8;
            color: #0f172a;
            transition: all 150ms ease;
        }

        html[data-theme="dark"] .auth-input {
            background: rgba(6, 182, 212, 0.08);
            border-color: #06b6d4;
            color: #f1f5f9;
        }

        .auth-input::placeholder {
            color: #94a3b8;
        }

        .auth-input:focus {
            outline: none;
            border-color: #0891b2;
            background: #f0f9ff;
            box-shadow: 0 0 0 3px rgba(8, 145, 178, 0.15);
        }

        html[data-theme="dark"] .auth-input:focus {
            background: rgba(6, 182, 212, 0.12);
            box-shadow: 0 0 0 3px rgba(6, 182, 212, 0.2);
        }

        .auth-input.is-error {
            border-color: #ef4444;
            background: #fff5f5;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
        }

        .btn-submit {
            background: linear-gradient(135deg, var(--accent-cyan) 0%, var(--accent-teal) 100%);
            color: white;
            transition: all 150ms ease;
            box-shadow: 0 8px 32px rgba(6, 182, 212, 0.3);
            border: none;
            font-weight: 600;
        }

        .btn-submit:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 12px 48px rgba(6, 182, 212, 0.5);
            filter: brightness(1.15);
        }

        .btn-submit:active:not(:disabled) {
            transform: translateY(-1px);
        }

        .btn-submit:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .banner-error {
            background: #fef2f2;
            border: 1px solid #fca5a5;
            color: #dc2626;
        }

        html[data-theme="dark"] .banner-error {
            background: rgba(239, 68, 68, 0.1);
            border-color: rgba(239, 68, 68, 0.3);
            color: #ef4444;
        }

        .banner-success {
            background: #f0fdf4;
            border: 1px solid #86efac;
            color: #16a34a;
        }

        html[data-theme="dark"] .banner-success {
            background: rgba(34, 197, 94, 0.1);
            border-color: rgba(34, 197, 94, 0.3);
            color: #22c55e;
        }

        .field-error {
            color: #dc2626;
            font-size: 0.75rem;
            font-weight: 500;
            margin-top: 0.3rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .theme-toggle-btn {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #334155;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 150ms ease;
        }

        html[data-theme="dark"] .theme-toggle-btn {
            background: #1e293b;
            border-color: #334155;
            color: #cbd5e1;
        }

        .theme-toggle-btn:hover {
            border-color: #0891b2;
            color: #0891b2;
        }

        .nav-link {
            color: var(--text-secondary);
            transition: color 150ms ease;
        }

        .nav-link:hover {
            color: var(--text-primary);
        }

        .header {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
        }

        html[data-theme="dark"] .header {
            background: #0f172a;
            border-color: #1e293b;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col items-center justify-center px-4">

    <!-- Minimal Header with Theme Toggle -->
    <header class="header w-full border-b">
        <nav class="max-w-7xl mx-auto px-6 py-4 flex items-center justify-between">
            <a href="index.php" class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-cyan-400 to-teal-500 flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <span class="text-lg font-bold gradient-text">BudgetFlow</span>
            </a>
            <button onclick="toggleTheme()" class="theme-toggle-btn" id="themeToggle" title="Toggle theme">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" id="themeIcon">
                    <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z" fill="currentColor"/>
                </svg>
            </button>
        </nav>
    </header>

    <!-- Main Content -->
    <div class="flex-1 w-full flex items-center justify-center px-4 py-10">
        <div class="relative w-full max-w-md">

            <!-- Brand -->
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold mb-2">Sign In</h1>
                <p style="color: var(--text-secondary);">Access your account to manage your finances</p>
            </div>

            <!-- Card -->
            <div class="auth-card rounded-2xl p-8">

                <!-- Info: registration closed -->
                <?php if (($_GET['info'] ?? '') === 'registration_closed'): ?>
                <div style="background:rgba(59,130,246,.1);border:1px solid rgba(59,130,246,.3);color:#3b82f6;padding:12px 16px;border-radius:10px;margin-bottom:20px;font-size:.88rem;display:flex;align-items:center;gap:8px">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" d="M12 8v4m0 4h.01"/></svg>
                    Public registration is not available. Contact the administrator for an account.
                </div>
                <?php endif; ?>

                <!-- Suspended account message -->
                <?php if (($_GET['err'] ?? '') === 'suspended'): ?>
                <div style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);color:#ef4444;padding:12px 16px;border-radius:10px;margin-bottom:20px;font-size:.88rem;display:flex;align-items:center;gap:8px">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    Your account has been deactivated. Contact the administrator.
                </div>
                <?php endif; ?>

                <!-- Success banner (after register) -->
                <?php if ($success): ?>
                    <div class="banner-success rounded-xl px-4 py-3 mb-6 flex items-start gap-3 text-sm">
                        <svg class="w-4 h-4 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span><?php echo htmlspecialchars($success); ?></span>
                    </div>
                <?php endif; ?>

                <!-- General / lockout error banner -->
                <?php if (isset($errors['login'])): ?>
                    <div class="banner-error rounded-xl px-4 py-3 mb-6 flex items-start gap-3 text-sm" role="alert" aria-live="assertive">
                        <svg class="w-4 h-4 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <span><?php echo $errors['login']; ?></span>
                    </div>
                <?php endif; ?>

                <form action="login.php" method="POST" novalidate id="loginForm" class="space-y-5">
                    <?php csrf_field(); ?>

                    <!-- Username -->
                    <div>
                        <label for="username" class="block text-sm font-medium mb-1.5">Username</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="<?php echo htmlspecialchars($username); ?>"
                            autocomplete="username"
                            spellcheck="false"
                            placeholder="Enter your username"
                            class="auth-input w-full rounded-xl px-4 py-3 text-sm <?php echo isset($errors['username']) ? 'is-error' : ''; ?>"
                            aria-describedby="username-error"
                            <?php echo $is_locked ? 'disabled' : ''; ?>
                        >
                        <?php if (isset($errors['username'])): ?>
                            <p class="field-error" id="username-error" role="alert">
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></path></svg>
                                <?php echo htmlspecialchars($errors['username']); ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="login-password" class="block text-sm font-medium mb-1.5">Password</label>
                        <div class="relative">
                            <input
                                type="password"
                                id="login-password"
                                name="password"
                                autocomplete="current-password"
                                placeholder="Enter your password"
                                class="auth-input w-full rounded-xl px-4 py-3 pr-12 text-sm <?php echo isset($errors['password']) ? 'is-error' : ''; ?>"
                                aria-describedby="password-error"
                                <?php echo $is_locked ? 'disabled' : ''; ?>
                            >
                            <button type="button" onclick="togglePwd('login-password','eye-login')"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 hover:opacity-70 transition p-1 rounded"
                                    aria-label="Toggle password visibility" tabindex="-1"
                                    style="color: var(--text-secondary);">
                                <svg id="eye-login" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                        <?php if (isset($errors['password'])): ?>
                            <p class="field-error" id="password-error" role="alert">
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></path></svg>
                                <?php echo htmlspecialchars($errors['password']); ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <!-- Submit -->
                    <button type="submit" id="submitBtn" class="btn-submit w-full py-3 rounded-xl text-sm font-semibold mt-2 <?php echo $is_locked ? 'opacity-50 cursor-not-allowed' : ''; ?>"
                            <?php echo $is_locked ? 'disabled' : ''; ?>>
                        Sign In
                    </button>

                    <div class="text-right">
                        <a href="forgot_password.php" style="font-size:.82rem;color:var(--accent-cyan);text-decoration:none">Forgot password?</a>
                    </div>
                </form>

                <div class="text-center mt-6 text-sm" style="color:var(--text-secondary)">
                    Don't have an account?
                    <a href="register.php" style="color:var(--accent-cyan);font-weight:600;text-decoration:none"> Create one</a>
                </div>
            </div>

            <!-- Footer note -->
            <p class="text-center text-xs mt-6" style="color: var(--text-tertiary);">
                &copy; <?php echo date('Y'); ?> BudgetFlow &mdash; Your finances, simplified.
            </p>
        </div>
    </div>

    <script>
        // Initialize theme on page load
        function initTheme() {
            const savedTheme = getCookie('theme') || 'light';
            setTheme(savedTheme);
        }

        // Toggle theme
        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme') || 'light';
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            setTheme(newTheme);
        }

        // Set theme
        function setTheme(theme) {
            const html = document.documentElement;
            html.setAttribute('data-theme', theme);
            setCookie('theme', theme, 365);
            updateThemeIcon(theme);
        }

        // Update theme icon
        function updateThemeIcon(theme) {
            const icon = document.getElementById('themeIcon');
            if (theme === 'dark') {
                icon.innerHTML = '<circle cx="12" cy="12" r="5" fill="currentColor"/><line x1="12" y1="2" x2="12" y2="4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="12" y1="20" x2="12" y2="22" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="2" y1="12" x2="4" y2="12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="20" y1="12" x2="22" y2="12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>';
            } else {
                icon.innerHTML = '<path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z" fill="currentColor"/>';
            }
        }

        // Cookie utilities
        function setCookie(name, value, days) {
            const date = new Date();
            date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
            const expires = "expires=" + date.toUTCString();
            document.cookie = name + "=" + value + ";" + expires + ";path=/;SameSite=Lax";
        }

        function getCookie(name) {
            const nameEQ = name + "=";
            const cookies = document.cookie.split(';');
            for (let cookie of cookies) {
                cookie = cookie.trim();
                if (cookie.indexOf(nameEQ) === 0) {
                    return cookie.substring(nameEQ.length);
                }
            }
            return null;
        }

        // Toggle password visibility
        function togglePwd(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            icon.innerHTML = show
                ? `<path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m0 0L9.88 9.88"/>`
                : `<path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>`;
        }

        // Client-side: disable submit when both fields are empty
        (function () {
            const form = document.getElementById('loginForm');
            const btn = document.getElementById('submitBtn');
            const uInput = document.getElementById('username');
            const pInput = document.getElementById('login-password');
            if (!form || !btn) return;

            function checkReady() {
                btn.disabled = !(uInput.value.trim() && pInput.value.trim());
            }
            uInput.addEventListener('input', checkReady);
            pInput.addEventListener('input', checkReady);
            checkReady();
        })();

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', initTheme);
    </script>

</body>
</html>
