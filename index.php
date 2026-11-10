<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_logged_in = isset($_SESSION['user_id']);
$primary_href = $is_logged_in ? 'dashboard.php' : 'register.php';
$primary_label = $is_logged_in ? 'Open your dashboard' : 'Get started';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Track income and expenses, organize transactions, plan budget allocations, and review spending reports—all in one clear, easy-to-use place with BudgetFlow.">
    <meta name="theme-color" content="#0f172a">
    <title>BudgetFlow — Make your money feel clear</title>
    <link rel="stylesheet" href="css/landing.css">
</head>
<body>
    <header class="site-header">
        <nav class="navigation page-width" aria-label="Main navigation">
            <a class="brand" href="index.php" aria-label="BudgetFlow home">
                <img class="brand-image" src="assets/budgetflow-logo.png" alt="">
            </a>

            <div class="nav-links">
                <a href="#features">Features</a>
                <a href="#how-it-works">How it works</a>
            </div>

            <div class="nav-actions">
                <?php if ($is_logged_in): ?>
                    <a class="nav-login" href="dashboard.php">Dashboard</a>
                <?php else: ?>
                    <a class="nav-login" href="login.php">Log in</a>
                <?php endif; ?>
                <a class="button button-small" href="<?php echo htmlspecialchars($primary_href, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($is_logged_in ? 'Go to app' : 'Get started', ENT_QUOTES, 'UTF-8'); ?>
                    <span aria-hidden="true">↗</span>
                </a>
            </div>
        </nav>
    </header>

    <main>
        <section class="hero page-width">
            <div class="hero-copy">
                <div class="eyebrow"><span class="eyebrow-dot"></span> Personal finance, made simple</div>
                <h1>Take control of your money.<br><span class="highlight">Make every decision count.</span></h1>
                <p class="hero-description">Track income, manage expenses, plan budgets, and gain clear insights into your finances all in one place. Make smarter financial decisions with BudgetFlow.</p>
                <div class="hero-actions">
                    <a class="button button-primary" href="<?php echo htmlspecialchars($primary_href, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php echo htmlspecialchars($is_logged_in ? 'Open your dashboard' : 'Get Started', ENT_QUOTES, 'UTF-8'); ?>
                        <span class="button-arrow" aria-hidden="true">↗</span>
                    </a>
                    <a class="text-link" href="#features">Explore Features <span aria-hidden="true">↓</span></a>
                </div>
                <div class="hero-note">
                    <span class="note-icon" aria-hidden="true">✓</span>
                    Your income, expenses, and budgets—all in one place.
                </div>
                <p class="hero-tagline">Your money. Your plan. Your control.</p>
            </div>

        </section>

        <section class="trust-strip page-width" aria-label="BudgetFlow benefits">
            <p>One place to <span>stay on top of it.</span></p>
            <div class="trust-items">
                <span><i aria-hidden="true">✓</i> Income and expenses</span>
                <span><i aria-hidden="true">✓</i> Category-based plans</span>
                <span><i aria-hidden="true">✓</i> Spending reports</span>
            </div>
        </section>

        <section class="features-section" id="features">
            <div class="page-width">
                <div class="section-heading">
                    <div>
                        <div class="eyebrow"><span class="eyebrow-dot"></span> Features</div>
                        <h2>Everything in its<br><span class="serif-accent">right place.</span></h2>
                    </div>
                    <p>Record income and expenses, create category-based budget allocations, and compare your actual spending with your plan.</p>
                </div>
                <div class="feature-grid">
                    <article class="feature-card">
                        <div class="feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none"><path d="M12 3v18m6-13.5c0-1.7-1.8-3-4-3h-4c-2.2 0-4 1.3-4 3s1.8 3 4 3h4c2.2 0 4 1.3 4 3s-1.8 3-4 3h-4c-2.2 0-4-1.3-4-3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                        </div>
                        <span class="feature-kicker">01 / Record income</span>
                        <h3>Income tracking</h3>
                        <p>Record incoming money with the Income category and include it in your account overview.</p>
                        <a class="feature-link" href="<?php echo htmlspecialchars($is_logged_in ? 'create.php' : 'register.php', ENT_QUOTES, 'UTF-8'); ?>">Add a transaction <span aria-hidden="true">↗</span></a>
                    </article>
                    <article class="feature-card">
                        <div class="feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none"><path d="M4 5.5h16v13H4zM8 9h8M8 12.5h5M8 16h3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="m16 15 1.5 1.5L20 14" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </div>
                        <span class="feature-kicker">02 / Organize spending</span>
                        <h3>Expense management</h3>
                        <p>Record expenses with categories, descriptions, and dates. Search transactions or export them as CSV.</p>
                        <a class="feature-link" href="<?php echo htmlspecialchars($is_logged_in ? 'view_all.php' : 'login.php', ENT_QUOTES, 'UTF-8'); ?>">View transactions <span aria-hidden="true">↗</span></a>
                    </article>
                    <article class="feature-card">
                        <div class="feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none"><path d="M4 6.5h16M6.5 4v5m11-5v5M5 10h14v10H5zM8 14h3m2 0h3m-8 3h3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </div>
                        <span class="feature-kicker">03 / Plan ahead</span>
                        <h3>Budget allocation</h3>
                        <p>Create allocations, assign an optional category, and mark planned items as paid from your dashboard.</p>
                        <a class="feature-link" href="<?php echo htmlspecialchars($is_logged_in ? 'dashboard.php' : 'login.php', ENT_QUOTES, 'UTF-8'); ?>">Plan your budget <span aria-hidden="true">↗</span></a>
                    </article>
                    <article class="feature-card">
                        <div class="feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none"><path d="M4 19V5m0 14h16M7 15l4-4 3 2 5-6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M16 7h3v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </div>
                        <span class="feature-kicker">04 / See the details</span>
                        <h3>Financial reports</h3>
                        <p>Review actual category spending alongside active or removed allocations linked to those categories.</p>
                        <a class="feature-link" href="<?php echo htmlspecialchars($is_logged_in ? 'report.php' : 'login.php', ENT_QUOTES, 'UTF-8'); ?>">Review reports <span aria-hidden="true">↗</span></a>
                    </article>
                </div>
            </div>
        </section>

        <section class="how-section page-width" id="how-it-works">
            <div class="how-intro">
                <div class="eyebrow"><span class="eyebrow-dot"></span> How it works</div>
                <h2>Simple enough<br>to <span class="serif-accent">stick with.</span></h2>
                <p>Build a useful picture of your finances in a few straightforward steps.</p>
                <a class="text-link how-link" href="<?php echo htmlspecialchars($primary_href, ENT_QUOTES, 'UTF-8'); ?>">Try BudgetFlow <span aria-hidden="true">↗</span></a>
            </div>
            <div class="steps">
                <article class="step">
                    <span class="step-number">01</span>
                    <div><h3>Create your account</h3><p>Register with a username and password to get started.</p></div>
                    <span class="step-check" aria-hidden="true">↗</span>
                </article>
                <article class="step">
                    <span class="step-number">02</span>
                    <div><h3>Track transactions</h3><p>Record income and expenses with a category, amount, and date.</p></div>
                    <span class="step-check" aria-hidden="true">↗</span>
                </article>
                <article class="step">
                    <span class="step-number">03</span>
                    <div><h3>Analyze spending</h3><p>Review actual spending by category alongside your budget allocations.</p></div>
                    <span class="step-check" aria-hidden="true">↗</span>
                </article>
            </div>
        </section>

        <section class="benefits-section">
            <div class="page-width benefits-panel">
                <div class="benefits-heading">
                    <div class="eyebrow"><span class="eyebrow-dot"></span> Why BudgetFlow</div>
                    <h2>A clearer routine for your <span class="serif-accent">everyday finances.</span></h2>
                </div>
                <div class="benefits-grid">
                    <article class="benefit-item">
                        <span class="benefit-number">01</span>
                        <h3>Keep records together</h3>
                        <p>Find your transactions, budget allocations, and reports in one account.</p>
                    </article>
                    <article class="benefit-item">
                        <span class="benefit-number">02</span>
                        <h3>Make spending easier to review</h3>
                        <p>Use categories to organize transactions and see where recorded expenses add up.</p>
                    </article>
                    <article class="benefit-item">
                        <span class="benefit-number">03</span>
                        <h3>Compare plans with activity</h3>
                        <p>Compare actual spending with category-linked budget allocations in your report.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="closing-section">
            <div class="closing-card page-width">
                <span class="closing-spark closing-spark-one" aria-hidden="true">✳</span>
                <span class="closing-spark closing-spark-two" aria-hidden="true">✦</span>
                <div class="eyebrow eyebrow-light"><span class="eyebrow-dot"></span> Get started with BudgetFlow</div>
                <h2>Start with the full<br>picture of <span>your money.</span></h2>
                <p>Record your transactions and budgets, then review your real activity whenever you need.</p>
                <a class="button button-light" href="<?php echo htmlspecialchars($primary_href, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($primary_label, ENT_QUOTES, 'UTF-8'); ?>
                    <span class="button-arrow" aria-hidden="true">↗</span>
                </a>
            </div>
        </section>
    </main>

    <footer class="site-footer page-width">
        <a class="brand footer-brand" href="index.php" aria-label="BudgetFlow home">
            <img class="brand-image" src="assets/budgetflow-logo.png" alt="">
        </a>
        <p>Income. Expenses. A plan you can review.</p>
        <a class="footer-login" href="<?php echo $is_logged_in ? 'dashboard.php' : 'login.php'; ?>">
            <?php echo $is_logged_in ? 'Go to your dashboard' : 'Already have an account? Log in'; ?>
        </a>
        <a class="footer-login" href="#features">Features</a>
        <span class="copyright">© <?php echo date('Y'); ?> BudgetFlow</span>
    </footer>
</body>
</html>
