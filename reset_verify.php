<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (isset($_SESSION['user_id'])) redirect('dashboard.php');

// Must have come from forgot_password.php
if (empty($_SESSION['reset_email'])) redirect('forgot_password.php');

$email = $_SESSION['reset_email'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Security token mismatch. Refresh and try again.";
    } else {
        // Combine 6 individual digit inputs into one code
        $digits = '';
        for ($i = 1; $i <= 6; $i++) {
            $digits .= preg_replace('/\D/', '', $_POST["d$i"] ?? '');
        }
        $code = substr($digits, 0, 6);

        if (strlen($code) !== 6) {
            $error = "Please enter all 6 digits.";
        } else {
            // Find user by email
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND status = 'active'");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user) {
                $error = "No account found for this email.";
            } else {
                // Validate token
                $stmt = $pdo->prepare("
                    SELECT id FROM password_reset_tokens
                    WHERE user_id = ? AND token = ? AND used = 0 AND expires_at > NOW()
                    ORDER BY created_at DESC LIMIT 1
                ");
                $stmt->execute([$user['id'], $code]);
                $token = $stmt->fetch();

                if (!$token) {
                    $error = "Invalid or expired code. Please request a new one.";
                } else {
                    // Mark token as used and store user_id for reset step
                    $pdo->prepare("UPDATE password_reset_tokens SET used = 1 WHERE id = ?")
                        ->execute([$token['id']]);

                    $_SESSION['reset_user_id'] = $user['id'];
                    unset($_SESSION['reset_email']);
                    redirect('reset_password.php');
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
    <title>Enter Reset Code — BudgetFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --bg-primary:#fff; --bg-secondary:#f8fafc; --text-primary:#0f172a; --text-secondary:#475569; --text-tertiary:#94a3b8; --accent-cyan:#0891b2; --accent-teal:#0d9488; --border-color:#e2e8f0; --input-bg:rgba(8,145,178,.06); --input-border:#0891b2; }
        html[data-theme="dark"] { --bg-primary:#0f172a; --bg-secondary:#1e293b; --text-primary:#f1f5f9; --text-secondary:#cbd5e1; --text-tertiary:#94a3b8; --accent-cyan:#06b6d4; --accent-teal:#14b8a6; --border-color:#334155; --input-bg:rgba(6,182,212,.08); --input-border:#06b6d4; }
        * { transition:background-color 300ms,color 300ms,border-color 300ms; }
        body { font-family:'Inter',sans-serif; background:var(--bg-primary); color:var(--text-primary); margin:0; }
        .gradient-text { background:linear-gradient(135deg,var(--accent-cyan),var(--accent-teal)); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
        .auth-card { background:var(--bg-secondary); border:1px solid var(--border-color); box-shadow:0 4px 32px rgba(0,0,0,.08); }
        .digit-input {
            width:52px; height:60px; text-align:center; font-size:1.5rem; font-weight:700;
            background:var(--input-bg); border:2px solid var(--input-border);
            color:var(--text-primary); border-radius:12px; outline:none;
            transition:all 150ms; font-family:inherit;
        }
        .digit-input:focus { border-color:var(--accent-cyan); box-shadow:0 0 0 3px rgba(6,182,212,.2); transform:scale(1.05); }
        .digit-input.filled { border-color:var(--accent-teal); }
        .btn-submit { background:linear-gradient(135deg,var(--accent-cyan),var(--accent-teal)); color:#fff; border:none; font-weight:600; cursor:pointer; width:100%; padding:12px; border-radius:10px; font-size:.95rem; font-family:inherit; box-shadow:0 8px 32px rgba(6,182,212,.25); transition:all 150ms; }
        .btn-submit:hover:not(:disabled) { transform:translateY(-2px); filter:brightness(1.08); }
        .btn-submit:disabled { opacity:.5; cursor:not-allowed; }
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
            <button onclick="toggleTheme()" class="theme-btn">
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
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h1 class="text-3xl font-bold mb-2">Check Your Email</h1>
                <p style="color:var(--text-secondary)">We sent a 6-digit code to</p>
                <p style="color:var(--accent-cyan);font-weight:600;margin-top:4px"><?php echo htmlspecialchars($email); ?></p>
                <p style="color:var(--text-tertiary);font-size:.82rem;margin-top:8px">Code expires in 15 minutes</p>
            </div>

            <div class="auth-card rounded-2xl p-8">

                <?php if ($error): ?>
                <div style="background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.3);color:#ef4444;border-radius:10px;padding:12px 14px;font-size:.85rem;margin-bottom:20px;display:flex;align-items:center;gap:8px">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <?php echo htmlspecialchars($error); ?>
                </div>
                <?php endif; ?>

                <form method="POST" id="codeForm" style="display:flex;flex-direction:column;gap:24px">
                    <?php csrf_field(); ?>

                    <div>
                        <label style="display:block;font-size:.85rem;font-weight:600;color:var(--text-secondary);margin-bottom:16px;text-align:center">
                            Enter your 6-digit code
                        </label>
                        <div style="display:flex;gap:10px;justify-content:center">
                            <?php for ($i = 1; $i <= 6; $i++): ?>
                            <input type="text" name="d<?php echo $i; ?>" id="d<?php echo $i; ?>"
                                   class="digit-input" maxlength="1"
                                   inputmode="numeric" pattern="[0-9]"
                                   autocomplete="one-time-code"
                                   required>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <button type="submit" id="submitBtn" class="btn-submit" disabled>
                        Verify Code
                    </button>
                </form>

                <div class="text-center mt-6 text-sm" style="color:var(--text-secondary)">
                    Didn't receive the code?
                    <a href="forgot_password.php" style="color:var(--accent-cyan);font-weight:600;text-decoration:none"> Resend</a>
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

    // Auto-advance between digit boxes, handle paste, backspace
    const inputs = Array.from(document.querySelectorAll('.digit-input'));

    inputs.forEach((inp, idx) => {
        inp.addEventListener('input', e => {
            const val = inp.value.replace(/\D/g,'');
            inp.value = val.slice(-1);
            inp.classList.toggle('filled', inp.value !== '');
            if (inp.value && idx < 5) inputs[idx + 1].focus();
            checkReady();
        });

        inp.addEventListener('keydown', e => {
            if (e.key === 'Backspace' && !inp.value && idx > 0) {
                inputs[idx - 1].focus();
                inputs[idx - 1].value = '';
                inputs[idx - 1].classList.remove('filled');
                checkReady();
            }
        });

        // Handle paste of full code
        inp.addEventListener('paste', e => {
            e.preventDefault();
            const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g,'').slice(0,6);
            pasted.split('').forEach((ch, i) => {
                if (inputs[i]) {
                    inputs[i].value = ch;
                    inputs[i].classList.add('filled');
                }
            });
            if (inputs[Math.min(pasted.length, 5)]) inputs[Math.min(pasted.length, 5)].focus();
            checkReady();
        });
    });

    function checkReady() {
        const all = inputs.every(i => i.value.match(/[0-9]/));
        document.getElementById('submitBtn').disabled = !all;
    }

    document.addEventListener('DOMContentLoaded', () => { initTheme(); inputs[0].focus(); });
    </script>
</body>
</html>
