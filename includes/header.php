<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BudgetFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #0f172a; /* Slate 900 */
            color: #f8fafc;
        }
        .glass {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* --- Unified Hover Animations --- */

        /* Lift text on hover for all nav items */
        .nav-lift {
            display: inline-block;
        }

        /* Underline reveal animation for all nav items */
        .nav-underline {
            transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Lift text on hover */
        .group-hover\:translate-y-\[-2px\] {
            display: inline-block;
        }

        /* Underline reveal animation */
        .group\/relative span:nth-child(2) {
            transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Button shimmer overlay */
        .btn-primary {
            position: relative;
            z-index: 10;
            box-shadow: 0 0 20px rgba(59, 130, 246, 0.2);
        }
        .btn-primary:hover {
            box-shadow: 0 0 40px rgba(59, 130, 246, 0.5);
            transform: translateY(-2px);
            filter: brightness(1.1);
            animation: glow-pulse 2s ease-in-out infinite;
        }
        .btn-primary:active {
            transform: translateY(0);
            animation: none;
        }

        /* Glow pulse animation for Add Expense */
        @keyframes glow-pulse {
            0%, 100% {
                box-shadow: 0 0 20px rgba(59, 130, 246, 0.3),
                            0 0 40px rgba(99, 102, 241, 0.2);
                transform: scale(1);
            }
            50% {
                box-shadow: 0 0 40px rgba(59, 130, 246, 0.6),
                            0 0 80px rgba(168, 85, 247, 0.4);
                transform: scale(1.02);
            }
        }

        /* Logo gradient glow on hover */
        a[href="dashboard.php"].text-2xl {
            filter: drop-shadow(0 0 0 rgba(16, 185, 129, 0));
            transition: filter 0.3s ease, transform 0.3s ease;
        }
        a[href="dashboard.php"].text-2xl:hover {
            filter: drop-shadow(0 0 12px rgba(16, 185, 129, 0.6));
            transform: scale(1.05);
        }

        /* Active page indicator (underline) */
        .nav-link.active span:nth-child(2) {
            width: 100% !important;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900">

<?php if (isset($_SESSION['user_id'])): ?>
    <nav class="glass sticky top-0 z-50 border-b border-white/5 backdrop-blur-md bg-slate-900/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center gap-2">
                    <a href="dashboard.php" class="text-2xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-teal-400 to-blue-500 hover:from-teal-300 hover:to-blue-400 transition-all duration-300">
                        BudgetFlow
                    </a>
                </div>
                <div class="hidden md:block">
                    <div class="ml-10 flex items-baseline space-x-1">
                        <a href="dashboard.php" class="nav-link text-gray-300 hover:text-white px-4 py-2.5 rounded-xl text-sm font-medium transition-all duration-300 group relative">
                            <span class="group-hover:translate-y-[-2px] transition-transform duration-300">Dashboard</span>
                            <span class="absolute -bottom-1 left-1/2 -translate-x-1/2 w-0 h-0.5 bg-blue-500 group-hover:w-full transition-all duration-300 rounded-full"></span>
                        </a>
                        <a href="view_all.php" class="nav-link text-gray-300 hover:text-white px-4 py-2.5 rounded-xl text-sm font-medium transition-all duration-300 group relative">
                            <span class="group-hover:translate-y-[-2px] transition-transform duration-300">Transactions</span>
                            <span class="absolute -bottom-1 left-1/2 -translate-x-1/2 w-0 h-0.5 bg-blue-500 group-hover:w-full transition-all duration-300 rounded-full"></span>
                        </a>
                        <a href="create.php" class="nav-link text-gray-300 hover:text-white px-5 py-2.5 rounded-full text-sm font-medium transition-all duration-300 group relative">
                            <span class="nav-lift group-hover:translate-y-[-2px] transition-transform duration-300">Add Expense</span>
                            <span class="nav-underline absolute -bottom-1 left-1/2 -translate-x-1/2 w-0 h-0.5 bg-blue-500 group-hover:w-full transition-all duration-300 rounded-full"></span>
                        </a>
                        <a href="search.php" class="nav-link text-gray-300 hover:text-white px-4 py-2.5 rounded-xl text-sm font-medium transition-all duration-300 group relative">
                            <span class="group-hover:translate-y-[-2px] transition-transform duration-300">Search</span>
                            <span class="absolute -bottom-1 left-1/2 -translate-x-1/2 w-0 h-0.5 bg-blue-500 group-hover:w-full transition-all duration-300 rounded-full"></span>
                        </a>
                        <a href="report.php" class="nav-link text-gray-300 hover:text-white px-4 py-2.5 rounded-xl text-sm font-medium transition-all duration-300 group relative">
                            <span class="group-hover:translate-y-[-2px] transition-transform duration-300">Reports</span>
                            <span class="absolute -bottom-1 left-1/2 -translate-x-1/2 w-0 h-0.5 bg-blue-500 group-hover:w-full transition-all duration-300 rounded-full"></span>
                        </a>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <a href="logout.php" class="nav-link text-red-400 hover:text-red-300 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-300 group">
                        <span class="group-hover:translate-y-[-2px] transition-transform duration-300">Logout</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>
<?php endif; ?>

<main class="flex-grow container mx-auto px-4 py-8">
