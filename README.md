# BudgetFlow — Personal Finance Manager

A full-stack PHP/MySQL personal finance web application with a Super Admin system and individual user dashboards.

---

## Project Structure

```
Budget-flow-control/
│
├── index.php               # Landing page
├── login.php               # Login (all roles)
├── register.php            # User registration
├── logout.php              # Session destroy
│
├── dashboard.php           # User: Overview
├── view_all.php            # User: Transactions
├── create.php              # User: Add transaction
├── update.php              # User: Edit transaction
├── delete.php              # User: Delete transaction
├── budgets.php             # User: Monthly budgets
├── savings.php             # User: Savings goals
├── search.php              # User: Search
├── report.php              # User: Reports & charts
├── notifications.php       # User: Alerts
├── settings.php            # User: Profile & preferences
├── export.php              # User: CSV export
│
├── admin/                  # Super Admin area
│   ├── index.php           # Dashboard overview
│   ├── create_user.php     # Create user accounts
│   ├── users.php           # Manage users
│   ├── analytics.php       # System analytics
│   ├── reports.php         # Financial reports
│   ├── activity_log.php    # Audit trail
│   ├── announcements.php   # Notifications
│   ├── categories.php      # Category management
│   ├── settings.php        # System settings
│   └── auth_check.php      # Admin-only guard
│
├── includes/               # Shared PHP includes
│   ├── db.php              # PDO database connection
│   ├── functions.php       # Helpers (CSRF, validation…)
│   ├── auth_check.php      # User session guard
│   ├── header.php          # Sidebar nav + topbar
│   └── footer.php          # Scripts + closing tags
│
├── database/               # SQL migration files
│   ├── setup.sql           # Initial schema
│   ├── super_admin_migration.sql  # Adds role/status columns
│   └── update_schema*.sql  # Incremental migrations
│
├── assets/
│   ├── css/
│   │   ├── style.css       # Dashboard styles (legacy)
│   │   └── landing.css     # Landing page styles (legacy)
│   └── img/
│       └── budgetflow-logo.png
│
├── api/                    # Legacy API endpoints (unused)
│
├── docs/                   # Developer documentation
│   ├── AUTH_QUICKSTART.md
│   ├── RBAC_GUIDE.md
│   └── …
│
└── README.md
```

---

## Setup

1. Import `database/setup.sql` into MySQL (creates `budgetflow_db`)
2. Run `database/super_admin_migration.sql` via phpMyAdmin
3. Set super admin role in DB:
   ```sql
   ALTER TABLE users MODIFY COLUMN role ENUM('user','admin','super_admin','suspended') DEFAULT 'user';
   UPDATE users SET role='super_admin' WHERE username='superadmin';
   ```
4. Configure DB credentials in `includes/db.php`
5. Visit `http://localhost/Budget-flow-control/`

---

## Roles

| Role | Access |
|------|--------|
| `super_admin` | Full admin dashboard — manage users, categories, system settings |
| `user` | Personal dashboard — transactions, budgets, savings, reports |

---

## User Dashboard Pages

| Nav Label | File | Actions |
|-----------|------|---------|
| Overview | dashboard.php | Balance, income, expenses, savings, recent transactions |
| Transactions | view_all.php | Add, edit, delete; filter; export CSV |
| Budgets | budgets.php | Monthly limits per category; progress bars |
| Savings | savings.php | Goals with target, deadline, progress rings |
| Search | search.php | Filter by keyword, category, date, type |
| Reports | report.php | Charts, date range, CSV download |
| Alerts | notifications.php | Read, mark as read, clear budget warnings |
| Settings | settings.php | Profile, password, currency, theme |

---

## Admin Dashboard Pages

| Nav Label | File | Actions |
|-----------|------|---------|
| Overview | admin/index.php | Platform KPIs, growth chart, recent users |
| Add User | admin/create_user.php | Create new user accounts |
| Users | admin/users.php | View, edit, activate/deactivate, delete |
| Analytics | admin/analytics.php | System-wide stats, charts |
| Reports | admin/reports.php | Financial data across all users |
| Activity | admin/activity_log.php | Full admin audit trail |
| Announcements | admin/announcements.php | Send notifications to users |
| Settings | admin/settings.php | App name, currency, maintenance mode |
