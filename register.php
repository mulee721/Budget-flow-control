<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Already logged in
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'] ?? 'user';
    redirect(in_array($role, ['admin','super_admin']) ? 'admin/index.php' : 'dashboard.php');
}

$errors   = [];
$username = '';
$email    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors['general'] = "Security token mismatch. Please refresh and try again.";
    } else {
        $username         = clean_input($_POST['username']         ?? '');
        $email            = clean_input($_POST['email']            ?? '');
        $password         = $_POST['password']                     ?? '';
        $confirm_password = $_POST['confirm_password']             ?? '';

        // Username
        $u_err = validate_username($username);
        if ($u_err) $errors['username'] = $u_err;

        // Email — required for password reset
        if (empty($email)) {
            $errors['email'] = "Email address is required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "Enter a valid email address.";
        }

        // Password
        if (empty($password)) {
            $errors['password'] = "Password is required.";
        } elseif (strlen($password) < 8) {
            $errors['password'] = "Password must be at least 8 characters.";
        }

        // Confirm password
        if (empty($errors['password'])) {
            if (empty($confirm_password)) {
                $errors['confirm_password'] = "Please confirm your password.";
            } elseif ($password !== $confirm_password) {
                $errors['confirm_password'] = "Passwords do not match.";
            }
        }

        // Uniqueness checks
        if (empty($errors)) {
            $chk = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $chk->execute([$username]);
            if ($chk->fetch()) $errors['username'] = "That username is already taken.";

            $chk2 = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $chk2->execute([$email]);
            if ($chk2->fetch()) $errors['email'] = "That email is already registered.";
        }

        // Create account
        if (empty($errors)) {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                try {
                    $pdo->prepare("INSERT INTO users (username, password, email, role, status) VALUES (?, ?, ?, 'user', 'active')")
                        ->execute([$username, $hash, $email]);
                } catch (PDOException $e) {
                    $pdo->prepare("INSERT INTO users (username, password, email) VALUES (?, ?, ?)")
                        ->execute([$username, $hash, $email]);
                }
                $new_id = (int)$pdo->lastInsertId();
                try {
                    $pdo->prepare("INSERT IGNORE INTO user_settings (user_id, theme, currency) VALUES (?, 'dark', 'ETB')")
                        ->execute([$new_id]);
                } catch (PDOException $e) {}

                $_SESSION['reg_success'] = "Account created! You can now sign in.";
                redirect('login.php');
            } catch (PDOException $e) {
                $errors['general'] = "Something went wrong. Please try again.";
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
    <title>Create Account — BudgetFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-primary:#fff; --bg-secondary:#f8fafc; --bg-tertiary:#f1f5f9;
            --text-primary:#0f172a; --text-secondary:#334155; --text-tertiary:#64748b;
            --accent-cyan:#0891b2; --accent-teal:#0d9488;
            --border-color:#cbd5e1; --input-bg:#ffffff; --input-border:#0891b2;
        }
        html[data-theme="dark"] {
            --bg-primary:#0f172a; --bg-secondary:#1e293b; --bg-tertiary:#334155;
            --text-primary:#f1f5f9; --text-secondary:#cbd5e1; --text-tertiary:#94a3b8;
            --accent-cyan:#06b6d4; --accent-teal:#14b8a6;
            --border-color:#334155; --input-bg:rgba(6,182,212,.08); --input-border:#06b6d4;
        }
        * { transition:background-color 300ms,color 300ms,border-color 300ms; }
        body { font-family:'Inter',sans-serif; background:var(--bg-primary); color:var(--text-primary); margin:0; }
        .gradient-text { background:linear-gradient(135deg,var(--accent-cyan),var(--accent-teal)); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
        .auth-card { background:#ffffff; border:1px solid #cbd5e1; box-shadow:0 4px 24px rgba(0,0,0,.07); }
        html[data-theme="dark"] .auth-card { background:#1e293b; border-color:#334155; }

        .auth-input { background:#ffffff; border:2px solid #94a3b8; color:#0f172a; width:100%; padding:11px 14px; border-radius:10px; font-size:.95rem; font-family:inherit; outline:none; transition:all 150ms; }
        html[data-theme="dark"] .auth-input { background:rgba(6,182,212,.08); border-color:#06b6d4; color:#f1f5f9; }
        .auth-input::placeholder { color:#94a3b8; }
        html[data-theme="dark"] .auth-input::placeholder { color:#64748b; }
        .auth-input:focus { border-color:#0891b2; box-shadow:0 0 0 3px rgba(8,145,178,.15); background:#f0f9ff; }
        html[data-theme="dark"] .auth-input:focus { background:rgba(6,182,212,.12); box-shadow:0 0 0 3px rgba(6,182,212,.2); }
        .auth-input.is-error { border-color:#ef4444; box-shadow:0 0 0 3px rgba(239,68,68,.1); background:#fff5f5; }
        html[data-theme="dark"] .auth-input.is-error { background:rgba(239,68,68,.06); }

        .btn-submit { background:linear-gradient(135deg,#0891b2,#0d9488); color:#fff; border:none; font-weight:700; cursor:pointer; width:100%; padding:13px; border-radius:10px; font-size:.95rem; font-family:inherit; box-shadow:0 6px 24px rgba(8,145,178,.3); transition:all 150ms; letter-spacing:.01em; }
        .btn-submit:hover:not(:disabled) { transform:translateY(-2px); filter:brightness(1.08); box-shadow:0 10px 32px rgba(8,145,178,.45); }
        .btn-submit:disabled { opacity:.45; cursor:not-allowed; }
        .header { background:#ffffff; border-bottom:1px solid #e2e8f0; }
        html[data-theme="dark"] .header { background:#0f172a; border-color:#1e293b; }
        .theme-btn { background:#f1f5f9; border:1px solid #cbd5e1; color:#334155; width:38px; height:38px; border-radius:8px; display:flex; align-items:center; justify-content:center; cursor:pointer; transition:all 150ms; }
        html[data-theme="dark"] .theme-btn { background:#1e293b; border-color:#334155; color:#cbd5e1; }
        .theme-btn:hover { border-color:#0891b2; color:#0891b2; }
        .field-error { color:#dc2626; font-size:.78rem; margin-top:5px; display:flex; align-items:center; gap:4px; font-weight:500; }
        .banner-error { background:#fef2f2; border:1px solid #fca5a5; color:#dc2626; border-radius:10px; padding:12px 14px; font-size:.88rem; margin-bottom:20px; }
        html[data-theme="dark"] .banner-error { background:rgba(239,68,68,.08); border-color:rgba(239,68,68,.3); color:#ef4444; }
        .strength-track { height:5px; border-radius:999px; background:#e2e8f0; overflow:hidden; margin-top:8px; }
        html[data-theme="dark"] .strength-track { background:#334155; }
        .strength-fill { height:100%; border-radius:999px; transition:width .3s,background .3s; width:0%; }
        .input-wrap { position:relative; }
        .eye-btn { position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:#94a3b8; padding:2px; display:flex; align-items:center; }
        .eye-btn:hover { color:#0891b2; }
        .input-wrap .auth-input { padding-right:42px; }
        .form-label { display:block; font-size:.875rem; font-weight:700; color:#1e293b; margin-bottom:6px; }
        html[data-theme="dark"] .form-label { color:#cbd5e1; }
    </style>
</head>
<body class="min-h-screen flex flex-col">

    <!-- Header -->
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
                <h1 class="text-3xl font-bold mb-2">Create Account</h1>
                <p style="color:var(--text-secondary)">Set up your BudgetFlow account</p>
            </div>

            <div class="auth-card rounded-2xl p-8">

                <?php if (isset($errors['general'])): ?>
                    <div class="banner-error"><?php echo htmlspecialchars($errors['general']); ?></div>
                <?php endif; ?>

                <form method="POST" novalidate id="regForm" style="display:flex;flex-direction:column;gap:18px">
                    <?php csrf_field(); ?>

                    <!-- Username -->
                    <div>
                        <label class="form-label">Username <span style="color:#ef4444">*</span></label>
                        <input type="text" name="username" id="username"
                               value="<?php echo htmlspecialchars($username); ?>"
                               autocomplete="username" spellcheck="false"
                               maxlength="30" placeholder="Choose a username"
                               class="auth-input <?php echo isset($errors['username']) ? 'is-error' : ''; ?>">
                        <?php if (isset($errors['username'])): ?>
                        <p class="field-error">
                            <svg width="12" height="12" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            <?php echo htmlspecialchars($errors['username']); ?>
                        </p>
                        <?php endif; ?>
                        <p style="font-size:.72rem;color:var(--text-tertiary);margin-top:4px">3–30 characters. Letters, numbers, _ or - only.</p>
                    </div>

                    <!-- Email -->
                    <div>
                        <label class="form-label">Email Address <span style="color:#ef4444">*</span></label>
                        <input type="email" name="email" id="email"
                               value="<?php echo htmlspecialchars($email); ?>"
                               autocomplete="email"
                               placeholder="you@example.com"
                               class="auth-input <?php echo isset($errors['email']) ? 'is-error' : ''; ?>">
                        <?php if (isset($errors['email'])): ?>
                        <p class="field-error">
                            <svg width="12" height="12" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            <?php echo htmlspecialchars($errors['email']); ?>
                        </p>
                        <?php endif; ?>
                        <p style="font-size:.72rem;color:var(--text-tertiary);margin-top:4px">Used to recover your account if you forget your password.</p>
                    </div>

                    <!-- Password -->
                    <div>
                        <label class="form-label">Password <span style="color:#ef4444">*</span></label>
                        <div class="input-wrap">
                            <input type="password" name="password" id="password"
                                   autocomplete="new-password"
                                   placeholder="Minimum 8 characters"
                                   class="auth-input <?php echo isset($errors['password']) ? 'is-error' : ''; ?>"
                                   oninput="checkStrength(this.value)">
                            <button type="button" class="eye-btn" onclick="togglePwd('password','eye1')" tabindex="-1">
                                <svg id="eye1" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                        <div class="strength-track" id="strengthTrack" style="display:none"><div class="strength-fill" id="strengthFill"></div></div>
                        <p id="strengthLabel" style="font-size:.72rem;margin-top:4px;display:none"></p>
                        <?php if (isset($errors['password'])): ?>
                        <p class="field-error">
                            <svg width="12" height="12" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            <?php echo htmlspecialchars($errors['password']); ?>
                        </p>
                        <?php endif; ?>
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label class="form-label">Confirm Password <span style="color:#ef4444">*</span></label>
                        <div class="input-wrap">
                            <input type="password" name="confirm_password" id="confirm_password"
                                   autocomplete="new-password"
                                   placeholder="Re-enter your password"
                                   class="auth-input <?php echo isset($errors['confirm_password']) ? 'is-error' : ''; ?>"
                                   oninput="checkMatch()">
                            <button type="button" class="eye-btn" onclick="togglePwd('confirm_password','eye2')" tabindex="-1">
                                <svg id="eye2" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                        <p id="matchMsg" class="field-error" style="display:none">
                            <svg width="12" height="12" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            Passwords do not match.
                        </p>
                        <?php if (isset($errors['confirm_password'])): ?>
                        <p class="field-error">
                            <svg width="12" height="12" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            <?php echo htmlspecialchars($errors['confirm_password']); ?>
                        </p>
                        <?php endif; ?>
                    </div>

                    <button type="submit" id="submitBtn" class="btn-submit mt-1" disabled>
                        Create Account
                    </button>
                </form>

                <div class="text-center mt-6 text-sm" style="color:var(--text-secondary)">
                    Already have an account?
                    <a href="login.php" style="color:var(--accent-cyan);font-weight:600;text-decoration:none"> Sign in</a>
                </div>
            </div>

            <p class="text-center text-xs mt-6" style="color:var(--text-tertiary)">
                &copy; <?php echo date('Y'); ?> BudgetFlow &mdash; Your finances, simplified.
            </p>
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
    function checkMatch(){const p=document.getElementById('password').value;const c=document.getElementById('confirm_password').value;const m=document.getElementById('matchMsg');const i=document.getElementById('confirm_password');if(!c){m.style.display='none';i.classList.remove('is-error');checkSubmit();return;}if(p!==c){m.style.display='flex';i.classList.add('is-error');}else{m.style.display='none';i.classList.remove('is-error');}checkSubmit();}
    function checkSubmit(){const u=document.getElementById('username').value.trim();const e=document.getElementById('email').value.trim();const p=document.getElementById('password').value;const c=document.getElementById('confirm_password').value;document.getElementById('submitBtn').disabled=!(u.length>=3&&e.length>0&&p.length>=8&&p===c);}
    document.getElementById('username').addEventListener('input',checkSubmit);
    document.getElementById('email').addEventListener('input',checkSubmit);
    document.addEventListener('DOMContentLoaded',()=>{initTheme();checkSubmit();});
    </script>
</body>
</html>
