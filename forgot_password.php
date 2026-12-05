<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (isset($_SESSION['user_id'])) redirect('dashboard.php');

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Security token mismatch. Refresh and try again.";
    } else {
        $email = clean_input($_POST['email'] ?? '');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Enter a valid email address.";
        } else {
            // Look up user by email
            $stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ? AND status = 'active'");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            // Always show success to prevent email enumeration
            if ($user) {
                // Delete any existing unused tokens for this user
                $pdo->prepare("DELETE FROM password_reset_tokens WHERE user_id = ? AND used = 0")
                    ->execute([$user['id']]);

                // Generate 6-digit code
                $code      = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $expires   = date('Y-m-d H:i:s', strtotime('+15 minutes'));

                $pdo->prepare("INSERT INTO password_reset_tokens (user_id, token, expires_at) VALUES (?, ?, ?)")
                    ->execute([$user['id'], $code, $expires]);

                // Send email
                $to      = $email;
                $subject = "BudgetFlow — Your Password Reset Code";
                $body    = "Hi {$user['username']},\n\n"
                         . "Your 6-digit password reset code is:\n\n"
                         . "  {$code}\n\n"
                         . "This code expires in 15 minutes.\n"
                         . "If you did not request this, ignore this email.\n\n"
                         . "— BudgetFlow Team";

                $headers = "From: no-reply@budgetflow.app\r\n"
                         . "Reply-To: no-reply@budgetflow.app\r\n"
                         . "X-Mailer: PHP/" . phpversion();

                mail($to, $subject, $body, $headers);
            }

            // Store email in session for next step
            $_SESSION['reset_email'] = $email;
            redirect('reset_verify.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — BudgetFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --bg-primary:#fff; --bg-secondary:#f8fafc; --text-primary:#0f172a; --text-secondary:#475569; --text-tertiary:#94a3b8; --accent-cyan:#0891b2; --accent-teal:#0d9488; --border-color:#e2e8f0; --input-bg:rgba(8,145,178,.06); --input-border:#0891b2; }
        html[data-theme="dark"] { --bg-primary:#0f172a; --bg-secondary:#1e293b; --text-primary:#f1f5f9; --text-secondary:#cbd5e1; --text-tertiary:#94a3b8; --accent-cyan:#06b6d4; --accent-teal:#14b8a6; --border-color:#334155; --input-bg:rgba(6,182,212,.08); --input-border:#06b6d4; }
        * { transition:background-color 300ms,color 300ms,border-color 300ms; }
        body { font-family:'Inter',sans-serif; background:var(--bg-primary); color:var(--text-primary); margin:0; }
        .gradient-text { background:linear-gradient(135deg,var(--accent-cyan),var(--accent-teal)); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
        .auth-card { background:var(--bg-secondary); border:1px solid var(--border-color); box-shadow:0 4px 32px rgba(0,0,0,.08); }
        .auth-input { background:var(--input-bg); border:2px solid var(--input-border); color:var(--text-primary); width:100%; padding:11px 14px; border-radius:10px; font-size:.9rem; font-family:inherit; outline:none; transition:all 150ms; }
        .auth-input::placeholder { color:var(--text-tertiary); }
        .auth-input:focus { border-color:var(--accent-cyan); box-shadow:0 0 0 3px rgba(6,182,212,.15); }
        .btn-submit { background:linear-gradient(135deg,var(--accent-cyan),var(--accent-teal)); color:#fff; border:none; font-weight:600; cursor:pointer; width:100%; padding:12px; border-radius:10px; font-size:.95rem; font-family:inherit; box-shadow:0 8px 32px rgba(6,182,212,.25); transition:all 150ms; }
        .btn-submit:hover { transform:translateY(-2px); filter:brightness(1.08); }
        .header { background:var(--bg-primary); border-bottom:1px solid var(--border-color); }
        .theme-btn { background:var(--bg-secondary); border:1px solid var(--border-color); color:var(--text-primary); width:38px; height:38px; border-radius:8px; display:flex; align-items:center; justify-content:center; cursor:pointer; }
    </style>
</head>
<body class="min-h-screen flex flex-col">

    <header class="header w-full">
        <nav class="max-w-6xl mx-auto px-6 py-4 flex items-center justify-between">
            <a href="index.php" class="flex items-center gap-2">
                <div style="width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#ef4444,#dc2626);display:flex;align-items:center;justify-content:center;font-size:.65rem;font-weight:800;color:#fff">BF</div>
                <span class="text-lg font-bold gradient-text">BudgetFlow</span>
            </a>
            <button onclick="toggleTheme()" class="theme-btn" title="Toggle theme">
                <svg width="18" height="18" fill="currentColor" viewBox="0 0 20 20" id="themeIcon">
                    <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/>
                </svg>
            </button>
        </nav>
    </header>

    <div class="flex-1 flex items-center justify-center px-4 py-10">
        <div class="w-full max-w-md">

            <div class="text-center mb-8">
                <div style="width:60px;height:60px;background:rgba(8,145,178,.1);border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px">
                    <svg width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="var(--accent-cyan)" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                    </svg>
                </div>
                <h1 class="text-3xl font-bold mb-2">Forgot Password?</h1>
                <p style="color:var(--text-secondary)">Enter your email and we'll send a 6-digit reset code.</p>
            </div>

            <div class="auth-card rounded-2xl p-8">

                <?php if ($error): ?>
                <div style="background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.3);color:#ef4444;border-radius:10px;padding:12px 14px;font-size:.85rem;margin-bottom:20px;display:flex;align-items:center;gap:8px">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <?php echo htmlspecialchars($error); ?>
                </div>
                <?php endif; ?>

                <form method="POST" style="display:flex;flex-direction:column;gap:18px">
                    <?php csrf_field(); ?>
                    <div>
                        <label style="display:block;font-size:.85rem;font-weight:600;color:var(--text-secondary);margin-bottom:6px">
                            Email Address
                        </label>
                        <input type="email" name="email" class="auth-input" required
                               placeholder="you@example.com" autocomplete="email">
                    </div>
                    <button type="submit" class="btn-submit">
                        Send Reset Code
                    </button>
                </form>

                <div class="text-center mt-6 text-sm" style="color:var(--text-secondary)">
                    Remember your password?
                    <a href="login.php" style="color:var(--accent-cyan);font-weight:600;text-decoration:none"> Sign in</a>
                </div>
            </div>
        </div>
    </div>

    <script>
    function initTheme(){const t=getCookie('theme')||'light';setTheme(t);}
    function toggleTheme(){const c=document.documentElement.getAttribute('data-theme')||'light';setTheme(c==='light'?'dark':'light');}
    function setTheme(t){document.documentElement.setAttribute('data-theme',t);setCookie('theme',t,365);const i=document.getElementById('themeIcon');i.setAttribute('viewBox','0 0 24 24');i.innerHTML=t==='dark'?'<circle cx="12" cy="12" r="5" fill="currentColor"/><line x1="12" y1="2" x2="12" y2="4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="12" y1="20" x2="12" y2="22" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="2" y1="12" x2="4" y2="12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="20" y1="12" x2="22" y2="12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>':'<path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z" fill="currentColor"/>';}
    function setCookie(n,v,d){const e=new Date();e.setTime(e.getTime()+(d*864e5));document.cookie=n+'='+v+';expires='+e.toUTCString()+';path=/;SameSite=Lax';}
    function getCookie(n){const eq=n+'=',ca=document.cookie.split(';');for(let c of ca){c=c.trim();if(c.indexOf(eq)===0)return c.substring(eq.length);}return null;}
    document.addEventListener('DOMContentLoaded',initTheme);
    </script>
</body>
</html>
