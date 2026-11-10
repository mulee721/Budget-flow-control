# BudgetFlow

A student expense tracker built with PHP and MySQL.

## How to Run

### 1. Requirements
*   A localized server stack like **XAMPP**, **WAMP**, or **MAMP**.
    *   **PHP 8+**
    *   **MySQL Database**

### 2. Setup Database (Important!)

The database requires **three** SQL files to be imported in order:

1.  Start your MySQL module (e.g., via XAMPP Control Panel).
2.  Open your database management tool (usually [http://localhost/phpmyadmin](http://localhost/phpmyadmin)).
3.  Create a new empty database named `budgetflow_db`.
4.  Select the `budgetflow_db` database, then go to the **Import** tab.
5.  Import the files **in this exact order**:
    *   **1st**: `database/schema.sql` — creates `users`, `categories`, and `transactions` tables
    *   **2nd**: `database/update_schema.sql` — creates `budget_allocations` table
    *   **3rd**: `database/update_schema_v2.sql` — adds `category_id` and `is_deleted` columns

> **Easier option**: Import `database/setup.sql` which combines all steps into one file.

### 3. Setup Project
1.  Move this entire `Budget-flow-control` folder into your server's web root directory.
    *   **XAMPP**: `C:\xampp\htdocs\`
    *   **WAMP**: `C:\wamp64\www\`
2.  Configuration:
    *   Open `includes/db.php`.
    *   Ensure `$user` and `$pass` match your database credentials (default for XAMPP is user: `root`, password: empty).

### 4. Verify Database Connection
Before using the app, run the built-in database test:

*   Navigate to: `http://localhost/Budget-flow-control/test_db.php`
*   This verifies all tables exist, sample data is present, and read/write operations work.

### 5. Application Access
*   Open `http://localhost/Budget-flow-control/` to view the landing page.
*   Use **Get started** to create an account or **Log in** to access an existing account.

## Login Credentials
*   Users register their own accounts.
*   Once registered, use those credentials to login.

## Project Structure
```
Budget-flow-control/
├── index.php            # Public landing page
├── api/                 # JSON API endpoints
├── css/                 # App and landing page stylesheets
├── database/            # SQL schema files
├── html/                # Static HTML templates
├── includes/            # PHP includes (db, auth, functions, header, footer)
├── test_db.php          # Database connectivity test
├── create.php           # Add new transaction
├── dashboard.php        # Dashboard with budget allocations
├── login.php            # User login
├── logout.php           # User logout
├── register.php         # User registration
├── report.php           # Financial reports
├── search.php           # Transaction search/filter
├── update.php           # Edit transaction
├── view_all.php         # List all transactions
├── delete.php           # Delete transaction
├── export.php           # Export transactions to CSV
└── README.md
```
