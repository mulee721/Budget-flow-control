<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/db.php';
require_once 'includes/functions.php';

$is_logged_in = isset($_SESSION['user_id']);
$user_role = $_SESSION['role'] ?? 'user';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BudgetFlow — Take Control of Your Money</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            /* Light Theme */
            --bg-primary: #ffffff;
            --bg-secondary: #f8fafc;
            --bg-tertiary: #f1f5f9;
            --text-primary: #0f172a;
            --text-secondary: #475569;
            --text-tertiary: #94a3b8;
            --accent-cyan: #0891b2;
            --accent-cyan-light: #cffafe;
            --accent-teal: #0d9488;
            --accent-teal-light: #ccfbf1;
            --border-color: #e2e8f0;
            --card-bg: rgba(6, 182, 212, 0.08);
            --card-border: #0891b2;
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
            --accent-cyan-light: #164e63;
            --accent-teal: #14b8a6;
            --accent-teal-light: #134e4a;
            --border-color: #334155;
            --card-bg: rgba(6, 182, 212, 0.12);
            --card-border: #06b6d4;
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

        .gradient-bg {
            background: linear-gradient(135deg, var(--bg-secondary) 0%, var(--bg-tertiary) 100%);
        }

        .card-glass {
            background: var(--card-bg);
            border: 2px solid var(--card-border);
            border-radius: 16px;
            transition: all 150ms ease;
        }

        .btn-gradient {
            background: linear-gradient(135deg, var(--accent-cyan) 0%, var(--accent-teal) 100%);
            color: white !important;
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 150ms ease;
            box-shadow: 0 8px 32px rgba(6, 182, 212, 0.3);
            border: none;
            font-weight: 600;
        }

        .btn-gradient:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 48px rgba(6, 182, 212, 0.5);
            filter: brightness(1.15);
            color: white !important;
        }

        .btn-outline {
            border: 2px solid var(--accent-cyan);
            color: var(--accent-cyan) !important;
            background: transparent;
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 150ms ease;
            font-weight: 600;
        }

        .btn-outline:hover {
            background: rgba(6, 182, 212, 0.15);
            transform: translateY(-2px);
            color: var(--accent-cyan) !important;
        }

        .stat-box {
            background: var(--card-bg);
            border: 2px solid var(--card-border);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            transition: all 150ms ease;
        }

        .stat-box:hover {
            transform: translateY(-5px);
        }

        .header {
            background: var(--bg-primary);
            border-bottom: 1px solid var(--border-color);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }

        .nav-link {
            color: var(--text-secondary);
            transition: color 150ms ease;
            text-decoration: none !important;
        }

        .nav-link:hover {
            color: var(--text-primary);
        }

        .theme-toggle-btn {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 150ms ease;
        }

        .theme-toggle-btn:hover {
            background: var(--bg-tertiary);
            border-color: var(--accent-cyan);
        }

        section {
            background: var(--bg-primary);
            color: var(--text-primary);
        }

        .hero-gradient-bg {
            position: relative;
            overflow: hidden;
        }

        .hero-gradient-bg::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, var(--accent-cyan) 0%, transparent 70%);
            opacity: 0.08;
            border-radius: 50%;
            filter: blur(80px);
        }

        .hero-gradient-bg::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, var(--accent-teal) 0%, transparent 70%);
            opacity: 0.08;
            border-radius: 50%;
            filter: blur(80px);
        }
    </style>
</head>
<body>

    <!-- Header Navigation -->
    <header class="header sticky top-0 z-50">
        <nav class="max-w-7xl mx-auto px-6 py-4 flex items-center justify-between">
            <!-- Logo -->
            <a href="index.php" class="flex items-center gap-2 group">
                <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-cyan-400 to-teal-500 flex items-center justify-center">
                    <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <span class="text-xl font-bold gradient-text">BudgetFlow</span>
            </a>

            <!-- Right Actions -->
            <div class="flex items-center gap-4">
                <button onclick="toggleTheme()" class="theme-toggle-btn" id="themeToggle" title="Toggle theme">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" id="themeIcon">
                        <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z" fill="currentColor"/>
                    </svg>
                </button>
                <?php if ($is_logged_in): ?>
                    <a href="<?php echo $user_role === 'super_admin' ? 'admin/index.php' : 'dashboard.php'; ?>" class="nav-link">Dashboard</a>
                    <a href="logout.php" class="nav-link">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="nav-link">Login</a>
                    <a href="register.php" class="btn-gradient px-6 py-2 rounded-lg">Get Started</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero-gradient-bg relative min-h-screen flex items-center">
        <div class="max-w-7xl mx-auto px-6 py-24 w-full">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <!-- Left Content -->
                <div>
                    <h1 class="text-5xl lg:text-6xl font-bold mb-6 leading-tight">
                        Take Control of Your <span class="gradient-text">Money</span>
                    </h1>
                    <p class="text-xl font-semibold mb-4" style="color: var(--accent-cyan);">Plan • Track • Save • Grow</p>
                    <p class="text-lg mb-8 max-w-lg" style="color: var(--text-secondary);">
                        BudgetFlow helps you manage your finances smartly with easy-to-use tools, beautiful insights and powerful analytics.
                    </p>
                    
                    <div class="mb-12">
                        <p style="font-size:1.05rem;line-height:1.8;color:var(--text-secondary);max-width:480px;border-left:3px solid var(--accent-cyan);padding-left:16px;">
                            "Every birr you track today builds the freedom you live tomorrow. 
                            Take control not just of your money, but of your future."
                        </p>
                    </div>

                    <!-- Stats -->
                    <div class="grid grid-cols-3 gap-4">
                        <div class="stat-box">
                            <div class="text-2xl font-bold gradient-text">50K+</div>
                            <div class="text-sm" style="color: var(--text-tertiary);">Happy Users</div>
                        </div>
                        <div class="stat-box">
                            <div class="text-2xl font-bold gradient-text">4.8★</div>
                            <div class="text-sm" style="color: var(--text-tertiary);">Rating</div>
                        </div>
                        <div class="stat-box">
                            <div class="text-2xl font-bold gradient-text">99.9%</div>
                            <div class="text-sm" style="color: var(--text-tertiary);">Uptime</div>
                        </div>
                    </div>
                </div>

                <!-- Right Side - Illustration -->
                <div class="relative h-96 lg:h-full flex items-center justify-center">
                    <svg viewBox="0 0 520 580" xmlns="http://www.w3.org/2000/svg" class="w-full max-w-lg" style="filter:drop-shadow(0 24px 48px rgba(6,182,212,0.18))">
                      <defs>
                        <linearGradient id="bg1" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#06b6d4" stop-opacity=".10"/><stop offset="100%" stop-color="#0d9488" stop-opacity=".06"/></linearGradient>
                        <linearGradient id="suit" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#1e3a5f"/><stop offset="100%" stop-color="#0f2340"/></linearGradient>
                        <linearGradient id="skin" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#f5c5a3"/><stop offset="100%" stop-color="#e8a882"/></linearGradient>
                        <linearGradient id="screen" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#0f2340"/><stop offset="100%" stop-color="#0a1628"/></linearGradient>
                        <linearGradient id="desk" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#d4a76a"/><stop offset="100%" stop-color="#b8894e"/></linearGradient>
                        <linearGradient id="chart1" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#06b6d4"/><stop offset="100%" stop-color="#0891b2"/></linearGradient>
                        <linearGradient id="chart2" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#14b8a6"/><stop offset="100%" stop-color="#0d9488"/></linearGradient>
                        <filter id="cardShadow"><feDropShadow dx="0" dy="4" stdDeviation="8" flood-color="#000" flood-opacity="0.18"/></filter>
                        <filter id="softShadow"><feDropShadow dx="2" dy="4" stdDeviation="6" flood-color="#000" flood-opacity="0.12"/></filter>
                      </defs>

                      <!-- Background glow circles -->
                      <circle cx="420" cy="90" r="90" fill="url(#bg1)"/>
                      <circle cx="80" cy="460" r="110" fill="url(#bg1)"/>

                      <!-- ── DESK ──────────────────────────────────────── -->
                      <rect x="30" y="390" width="460" height="22" rx="6" fill="url(#desk)"/>
                      <rect x="30" y="407" width="460" height="8" rx="3" fill="#9a6e3a" opacity=".5"/>
                      <!-- Desk legs -->
                      <rect x="70" y="412" width="18" height="80" rx="4" fill="#b8894e"/>
                      <rect x="432" y="412" width="18" height="80" rx="4" fill="#b8894e"/>

                      <!-- ── LAPTOP ─────────────────────────────────────── -->
                      <!-- Laptop base -->
                      <rect x="120" y="358" width="240" height="34" rx="6" fill="#2d3748" filter="url(#softShadow)"/>
                      <!-- Hinge line -->
                      <rect x="120" y="358" width="240" height="4" rx="2" fill="#1a202c"/>
                      <!-- Laptop screen back -->
                      <rect x="128" y="195" width="225" height="168" rx="10" fill="#2d3748" filter="url(#softShadow)"/>
                      <!-- Screen bezel -->
                      <rect x="136" y="204" width="209" height="152" rx="7" fill="#111827"/>
                      <!-- Screen display -->
                      <rect x="142" y="210" width="197" height="140" rx="5" fill="url(#screen)"/>

                      <!-- Dashboard UI on screen -->
                      <!-- Top bar -->
                      <rect x="142" y="210" width="197" height="20" rx="5" fill="#0f2340"/>
                      <circle cx="155" cy="220" r="4" fill="#ef4444" opacity=".8"/>
                      <circle cx="168" cy="220" r="4" fill="#f59e0b" opacity=".8"/>
                      <circle cx="181" cy="220" r="4" fill="#10b981" opacity=".8"/>
                      <rect x="200" y="216" width="80" height="8" rx="4" fill="#1e3a5f"/>

                      <!-- Balance card on screen -->
                      <rect x="150" y="237" width="80" height="38" rx="5" fill="#0f3460" opacity=".9"/>
                      <rect x="156" y="243" width="30" height="4" rx="2" fill="#94a3b8"/>
                      <rect x="156" y="251" width="52" height="7" rx="3" fill="#06b6d4"/>
                      <rect x="156" y="262" width="38" height="3" rx="1" fill="#10b981"/>

                      <!-- Mini chart bars on screen -->
                      <rect x="244" y="255" width="8" height="20" rx="2" fill="url(#chart1)" opacity=".9"/>
                      <rect x="256" y="248" width="8" height="27" rx="2" fill="url(#chart2)" opacity=".9"/>
                      <rect x="268" y="242" width="8" height="33" rx="2" fill="url(#chart1)" opacity=".9"/>
                      <rect x="280" y="250" width="8" height="25" rx="2" fill="url(#chart2)" opacity=".9"/>
                      <rect x="292" y="237" width="8" height="38" rx="2" fill="url(#chart1)" opacity=".9"/>
                      <rect x="304" y="244" width="8" height="31" rx="2" fill="url(#chart2)" opacity=".9"/>
                      <rect x="316" y="252" width="8" height="23" rx="2" fill="url(#chart1)" opacity=".9"/>

                      <!-- Bottom row on screen -->
                      <rect x="150" y="282" width="55" height="12" rx="3" fill="#1e3a5f"/>
                      <rect x="212" y="282" width="45" height="12" rx="3" fill="#1e3a5f"/>
                      <rect x="264" y="282" width="45" height="12" rx="3" fill="#1e3a5f"/>
                      <rect x="316" y="282" width="18" height="12" rx="3" fill="#06b6d4" opacity=".6"/>

                      <!-- Progress bars on screen -->
                      <rect x="150" y="300" width="186" height="5" rx="2" fill="#1e3a5f"/>
                      <rect x="150" y="300" width="140" height="5" rx="2" fill="#06b6d4"/>
                      <rect x="150" y="310" width="186" height="5" rx="2" fill="#1e3a5f"/>
                      <rect x="150" y="310" width="90" height="5" rx="2" fill="#14b8a6"/>
                      <rect x="150" y="320" width="186" height="5" rx="2" fill="#1e3a5f"/>
                      <rect x="150" y="320" width="162" height="5" rx="2" fill="#06b6d4"/>

                      <!-- Keyboard detail -->
                      <rect x="128" y="366" width="225" height="14" rx="3" fill="#374151"/>
                      <rect x="136" y="369" width="209" height="8" rx="2" fill="#1f2937"/>
                      <!-- Key rows -->
                      <?php
                      $keys = [[138,371,16,5],[159,371,12,5],[176,371,12,5],[193,371,12,5],[210,371,24,5],[239,371,12,5],[256,371,12,5],[273,371,12,5],[290,371,16,5],[311,371,10,5],[326,371,10,5]];
                      foreach($keys as $k): ?>
                      <rect x="<?=$k[0]?>" y="<?=$k[1]?>" width="<?=$k[2]?>" height="<?=$k[3]?>" rx="1" fill="#374151"/>
                      <?php endforeach; ?>

                      <!-- ── PERSON ─────────────────────────────────────── -->
                      <!-- Suit jacket body -->
                      <path d="M 170 390 C 150 350 148 310 160 280 L 200 265 L 240 265 L 280 280 C 292 310 290 350 310 390 Z" fill="url(#suit)" filter="url(#softShadow)"/>

                      <!-- White shirt / tie -->
                      <path d="M 220 270 L 210 310 L 220 390 L 230 310 Z" fill="#f8fafc"/>
                      <!-- Tie -->
                      <path d="M 220 275 L 215 300 L 220 310 L 225 300 Z" fill="#06b6d4"/>
                      <path d="M 215 300 L 213 350 L 220 358 L 227 350 L 225 300 Z" fill="#0891b2"/>

                      <!-- Collar / shirt -->
                      <path d="M 200 265 L 213 285 L 220 275 L 227 285 L 240 265" fill="none" stroke="#f8fafc" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>

                      <!-- Left arm on desk -->
                      <path d="M 165 285 C 145 300 128 335 125 370 L 165 370 C 165 345 172 320 180 300 Z" fill="url(#suit)"/>
                      <!-- Left hand -->
                      <ellipse cx="145" cy="376" rx="22" ry="12" fill="url(#skin)"/>
                      <!-- Fingers left -->
                      <ellipse cx="133" cy="370" rx="8" ry="5" rx="8" ry="5" fill="url(#skin)" transform="rotate(-15 133 370)"/>
                      <ellipse cx="123" cy="373" rx="8" ry="5" fill="url(#skin)" transform="rotate(-25 123 373)"/>

                      <!-- Right arm raised holding phone -->
                      <path d="M 275 285 C 295 270 320 255 340 235 L 325 218 C 308 238 290 255 272 265 Z" fill="url(#suit)"/>
                      <!-- Right hand -->
                      <ellipse cx="332" cy="225" rx="14" ry="20" fill="url(#skin)" transform="rotate(20 332 225)"/>

                      <!-- Phone in right hand -->
                      <rect x="316" y="168" width="38" height="66" rx="6" fill="#111827" stroke="#374151" stroke-width="1.5" filter="url(#cardShadow)"/>
                      <!-- Phone screen -->
                      <rect x="321" y="175" width="28" height="50" rx="3" fill="#0f2340"/>
                      <!-- Phone screen content -->
                      <rect x="324" y="179" width="22" height="6" rx="2" fill="#06b6d4"/>
                      <rect x="324" y="189" width="14" height="4" rx="2" fill="#94a3b8"/>
                      <!-- Mini chart on phone -->
                      <rect x="324" y="198" width="4" height="10" rx="1" fill="#06b6d4"/>
                      <rect x="330" y="194" width="4" height="14" rx="1" fill="#14b8a6"/>
                      <rect x="336" y="197" width="4" height="11" rx="1" fill="#06b6d4"/>
                      <rect x="342" y="192" width="4" height="16" rx="1" fill="#14b8a6"/>
                      <!-- Phone home indicator -->
                      <rect x="329" y="219" width="12" height="3" rx="2" fill="#374151"/>
                      <!-- Camera -->
                      <circle cx="335" cy="172" r="2" fill="#374151"/>

                      <!-- Neck -->
                      <rect x="208" y="232" width="24" height="38" rx="8" fill="url(#skin)"/>

                      <!-- Head -->
                      <ellipse cx="220" cy="195" rx="48" ry="52" fill="url(#skin)" filter="url(#softShadow)"/>

                      <!-- Hair — professional short cut -->
                      <path d="M 172 185 C 172 148 192 128 220 126 C 248 128 268 148 268 185 C 268 178 262 172 255 170 C 250 160 240 154 220 154 C 200 154 190 160 185 170 C 178 172 172 178 172 185 Z" fill="#2d1b0e"/>
                      <!-- Hair sides -->
                      <path d="M 172 185 C 170 175 172 160 180 155 C 183 165 182 175 182 185 Z" fill="#2d1b0e"/>
                      <path d="M 268 185 C 270 175 268 160 260 155 C 257 165 258 175 258 185 Z" fill="#2d1b0e"/>
                      <!-- Hair top shine -->
                      <path d="M 200 142 C 210 138 230 138 240 142 C 232 140 220 139 208 141 Z" fill="#5c3d2e" opacity=".6"/>

                      <!-- Ears -->
                      <ellipse cx="172" cy="193" rx="10" ry="14" fill="url(#skin)"/>
                      <ellipse cx="268" cy="193" rx="10" ry="14" fill="url(#skin)"/>
                      <path d="M 175 190 Q 173 193 175 196" stroke="#e8a882" stroke-width="1.5" fill="none"/>

                      <!-- Eyebrows -->
                      <path d="M 198 173 Q 207 169 216 171" stroke="#2d1b0e" stroke-width="2.5" fill="none" stroke-linecap="round"/>
                      <path d="M 224 171 Q 233 169 242 173" stroke="#2d1b0e" stroke-width="2.5" fill="none" stroke-linecap="round"/>

                      <!-- Eyes -->
                      <ellipse cx="207" cy="184" rx="10" ry="11" fill="white"/>
                      <circle cx="208" cy="185" r="7" fill="#3d2b1f"/>
                      <circle cx="208" cy="183" r="4" fill="#1a0f08"/>
                      <circle cx="211" cy="181" r="2" fill="white"/>
                      <path d="M 197 183 Q 207 179 217 183" stroke="#2d1b0e" stroke-width="1.5" fill="none"/>
                      <path d="M 197 185 Q 207 191 217 185" stroke="#c8a898" stroke-width="1" fill="none"/>

                      <ellipse cx="233" cy="184" rx="10" ry="11" fill="white"/>
                      <circle cx="234" cy="185" r="7" fill="#3d2b1f"/>
                      <circle cx="234" cy="183" r="4" fill="#1a0f08"/>
                      <circle cx="237" cy="181" r="2" fill="white"/>
                      <path d="M 223 183 Q 233 179 243 183" stroke="#2d1b0e" stroke-width="1.5" fill="none"/>
                      <path d="M 223 185 Q 233 191 243 185" stroke="#c8a898" stroke-width="1" fill="none"/>

                      <!-- Nose -->
                      <path d="M 220 192 C 218 198 214 202 213 206 C 216 208 224 208 227 206 C 226 202 222 198 220 192" fill="#e8a882"/>

                      <!-- Confident smile -->
                      <path d="M 207 215 Q 220 224 233 215" stroke="#c47a5a" stroke-width="2.5" fill="none" stroke-linecap="round"/>
                      <path d="M 208 215 Q 220 222 232 215 Q 226 220 220 221 Q 214 220 208 215 Z" fill="#e88080" opacity=".5"/>

                      <!-- Glasses (professional look) -->
                      <rect x="196" y="179" width="22" height="14" rx="5" fill="none" stroke="#4a3728" stroke-width="1.8"/>
                      <rect x="222" y="179" width="22" height="14" rx="5" fill="none" stroke="#4a3728" stroke-width="1.8"/>
                      <line x1="218" y1="185" x2="222" y2="185" stroke="#4a3728" stroke-width="1.8"/>
                      <line x1="174" y1="185" x2="196" y2="185" stroke="#4a3728" stroke-width="1.5"/>
                      <line x1="244" y1="185" x2="266" y2="185" stroke="#4a3728" stroke-width="1.5"/>

                      <!-- ── FLOATING CARDS ──────────────────────────────── -->
                      <!-- Balance card floating top right -->
                      <g filter="url(#cardShadow)" transform="translate(360, 100)">
                        <rect width="130" height="72" rx="12" fill="#0f172a" stroke="#1e3a5f" stroke-width="1"/>
                        <rect x="0" y="0" width="130" height="4" rx="2" fill="url(#chart1)"/>
                        <text x="12" y="22" font-size="9" fill="#94a3b8" font-family="Inter,sans-serif" font-weight="500">Your Balance</text>
                        <text x="12" y="40" font-size="17" fill="#06b6d4" font-family="Inter,sans-serif" font-weight="800">ETB 42,500</text>
                        <text x="12" y="58" font-size="8" fill="#10b981" font-family="Inter,sans-serif">▲ +12.4% this month</text>
                      </g>

                      <!-- Expense card floating left -->
                      <g filter="url(#cardShadow)" transform="translate(18, 220)">
                        <rect width="110" height="64" rx="12" fill="#0f172a" stroke="#1e3a5f" stroke-width="1"/>
                        <rect x="0" y="0" width="110" height="4" rx="2" fill="#ef4444"/>
                        <text x="10" y="22" font-size="9" fill="#94a3b8" font-family="Inter,sans-serif">Expenses</text>
                        <text x="10" y="38" font-size="14" fill="#ef4444" font-family="Inter,sans-serif" font-weight="700">ETB 8,240</text>
                        <text x="10" y="52" font-size="8" fill="#94a3b8" font-family="Inter,sans-serif">▼ -3.1%</text>
                      </g>

                      <!-- Savings goal card floating bottom right -->
                      <g filter="url(#cardShadow)" transform="translate(368, 300)">
                        <rect width="120" height="68" rx="12" fill="#0f172a" stroke="#1e3a5f" stroke-width="1"/>
                        <rect x="0" y="0" width="120" height="4" rx="2" fill="url(#chart2)"/>
                        <text x="10" y="22" font-size="9" fill="#94a3b8" font-family="Inter,sans-serif">Savings Goal</text>
                        <text x="10" y="38" font-size="13" fill="#14b8a6" font-family="Inter,sans-serif" font-weight="700">ETB 20,000</text>
                        <!-- Progress bar -->
                        <rect x="10" y="46" width="100" height="8" rx="4" fill="#1e3a5f"/>
                        <rect x="10" y="46" width="68" height="8" rx="4" fill="url(#chart2)"/>
                        <text x="10" y="63" font-size="8" fill="#94a3b8" font-family="Inter,sans-serif">68% reached</text>
                      </g>

                      <!-- Small notification badge -->
                      <g filter="url(#cardShadow)" transform="translate(355, 210)">
                        <rect width="92" height="36" rx="18" fill="#10b981"/>
                        <text x="12" y="23" font-size="10" fill="white" font-family="Inter,sans-serif" font-weight="600">✓ Budget set!</text>
                      </g>

                    </svg>
                </div>
            </div>
        </div>
    </section>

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
            icon.setAttribute('viewBox', '0 0 24 24');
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

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', initTheme);
    </script>

</body>
</html>
