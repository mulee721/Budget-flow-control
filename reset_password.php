<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (isset($_SESSION['user_id'])) redirect('dashboard.php');

// Must have come from verify step
if (empty($_SESSION['reset_user_id'])) redirect('forgot_password.php');

$uid   = (int)$_SESSION['reset_user_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Security token mismatch. Refresh and try again.";
    } else {
        $password = $_POST['password']         ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (strlen($password) < 8) {
            $error = "Password must be at least 8 characters.";
        } elseif ($password !== $confirm) {
            $error = "Passwords do not match.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
                ->execute([$hash, $uid]);

            // Clean up session
            unset($_SESSION['reset_user_id']);

            $_SESSION['reg_success'] = "Password reset successfully! Please sign in.";
            redirect('login.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password — BudgetFlow</title>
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
        .auth-input.is-error { border-color:#ef4444; }
        .btn-submit { background:linear-gradient(135deg,var(--accent-cyan),var(--accent-teal)); color:#fff; border:none; font-weight:600; cursor:pointer; width:100%; padding:12px; border-radius:10px; font-size:.95rem; font-family:inherit; box-shadow:0 8px 32px rgba(6,182,212,.25); transition:all 150ms; }
        .btn-submit:hover:not(:disabled) { transform:translateY(-2px); filter:brightness(1.08); }
        .btn-submit:disabled { opacity:.5; cursor:not-allowed; }
        .header { background:var(--bg-primary); border-bottom:1px solid var(--border-color); }
        .theme-btn { background:var(--bg-secondary); border:1px solid var(--border-color); color:var(--text-primary); width:38px; height:38px; border-radius:8px; display:flex; align-items:center; justify-content:center; cursor:pointer; }
        .strength-track { height:4px; border-radius:999px; background:var(--border-color); overflow:hidden; margin-top:8px; }
        .strength-fill { height:100%; border-radius:999px; transition:width .3s,background .3s; width:0%; }
        .input-wrap { position:relative; }
        .eye-btn { position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:var(--text-tertiary); padding:2px; display:flex; align-items:center; }
        .input-wrap .auth-input { padding-right:42px; }
        .form-label { display:block; font-size:.85rem; font-weight:600; color:var(--text-secondary); margin-bottom:6px; }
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
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
                <h1 class="text-3xl font-bold mb-2">Set New Password</h1>
                <p style="color:var(--text-secondary)">Choose a strong password for your account.</p>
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

                    <!-- New Password -->
                    <div>
                        <label class="form-label">New Password <span style="color:#ef4444">*</span></label>
                        <div class="input-wrap">
                            <input type="password" name="password" id="password"
                                   autocomplete="new-password"
                                   placeholder="Minimum 8 characters"
                                   class="auth-input"
                                   oninput="checkStrength(this.value)" required>
                            <button type="button" class="eye-btn" onclick="togglePwd('password','eye1')" tabindex="-1">
                                <svg id="eye1" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                        <div class="strength-track" id="strengthTrack" style="display:none"><div class="strength-fill" id="strengthFill"></div></div>
                        <p id="strengthLabel" style="font-size:.72rem;margin-top:4px;display:none"></p>
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label class="form-label">Confirm Password <span style="color:#ef4444">*</span></label>
                        <div class="input-wrap">
                            <input type="password" name="confirm_password" id="confirm_password"
                                   autocomplete="new-password"
                                   placeholder="Re-enter your password"
                                   class="auth-input"
                                   oninput="checkMatch()" required>
                            <button type="button" class="eye-btn" onclick="togglePwd('confirm_password','eye2')" tabindex="-1">
                                <svg id="eye2" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                        <p id="matchMsg" style="color:#ef4444;font-size:.75rem;margin-top:4px;display:none;align-items:center;gap:4px">
                            Passwords do not match.
                        </p>
                    </div>

                    <button type="submit" id="submitBtn" class="btn-submit" disabled>
                        Reset Password
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
    function initTheme(){const t=getCookie('theme')||'light';setTheme(t);}
    function toggleTheme(){const c=document.documentElement.getAttribute('data-theme')||'light';setTheme(c==='light'?'dark':'light');}
    function setTheme(t){document.documentElement.setAttribute('data-theme',t);setCookie('theme',t,365);const i=document.getElementById('themeIcon');i.setAttribute('viewBox','0 0 24 24');i.innerHTML=t==='dark'?'<circle cx="12" cy="12" r="5" fill="currentColor"/><line x1="12" y1="2" x2="12" y2="4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="12" y1="20" x2="12" y2="22" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="2" y1="12" x2="4" y2="12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="20" y1="12" x2="22" y2="12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>':'<path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z" fill="currentColor"/>';}
    function setCookie(n,v,d){const e=new Date();e.setTime(e.getTime()+(d*864e5));document.cookie=n+'='+v+';expires='+e.toUTCString()+';path=/;SameSite=Lax';}
    function getCookie(n){const eq=n+'=',ca=document.cookie.split(';');for(let c of ca){c=c.trim();if(c.indexOf(eq)===0)return c.substring(eq.length);}return null;}
    function togglePwd(id,eyeId){const inp=document.getElementById(id);const eye=document.getElementById(eyeId);const show=inp.type==='password';inp.type=show?'text':'password';eye.innerHTML=show?`<path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>`:`<path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>`;}
    const levels=[{label:'Too short',color:'#ef4444',w:'20%'},{label:'Weak',color:'#f97316',w:'40%'},{label:'Fair',color:'#eab308',w:'60%'},{label:'Good',color:'#22c55e',w:'80%'},{label:'Strong',color:'#10b981',w:'100%'}];
    function checkStrength(val){const tr=document.getElementById('strengthTrack');const fi=document.getElementById('strengthFill');const lb=document.getElementById('strengthLabel');if(!val){tr.style.display='none';lb.style.display='none';checkSubmit();return;}tr.style.display='block';lb.style.display='block';let s=0;if(val.length>=8)s++;if(/[A-Z]/.test(val))s++;if(/[0-9]/.test(val))s++;if(/[^A-Za-z0-9]/.test(val))s++;const lv=levels[s]||levels[0];fi.style.width=lv.w;fi.style.background=lv.color;lb.textContent=lv.label;lb.style.color=lv.color;checkSubmit();}
    function checkMatch(){const p=document.getElementById('password').value;const c=document.getElementById('confirm_password').value;const m=document.getElementById('matchMsg');if(!c){m.style.display='none';checkSubmit();return;}if(p!==c){m.style.display='flex';}else{m.style.display='none';}checkSubmit();}
    function checkSubmit(){const p=document.getElementById('password').value;const c=document.getElementById('confirm_password').value;document.getElementById('submitBtn').disabled=!(p.length>=8&&p===c);}
    document.addEventListener('DOMContentLoaded',initTheme);
    </script>
</body>
</html>
