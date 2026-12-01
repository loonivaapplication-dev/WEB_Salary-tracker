# International Student Part-Time Salary Calculator

A PHP + MySQL web app where international students record their part-time work
hours, save an hourly wage and see their earnings (weekly, monthly, full history).
Administrators can manage user accounts.

Student ID: 20253698

## Folder structure

```
index.php                  Sends you to the dashboard or the sign-in page
includes/
  db.php                   Database, session, CSRF, login checks and shared helpers
  header.php, footer.php   Shared page layout and navigation
auth/                      Member 1 - register.php, login.php, logout.php, profile.php
work/                      Member 2 - add_work.php, edit_work.php, delete_work.php, calculator.php
reports/                   Member 3 - dashboard.php, history.php, weekly_summary.php, monthly_summary.php
admin/                     Member 4 - admin.php, manage_users.php, edit_user.php, delete_user.php
assets/css/style.css       The only stylesheet
database/
  schema.sql               Creates the whole database (import this)
  upgrade_existing_db.sql  Only for databases made from the old separate .sql files
  admin_queries.sql        Handy administrator queries
```

## Setup

1. Install PHP 8.1 or newer and MySQL 8 / MariaDB (for example XAMPP).
2. Import the database: `mysql -u root -p < database/schema.sql`
3. Put the project folder in your web root (for example `htdocs`) and open
   `http://localhost/<folder>/` in a browser.
4. If your MySQL login is not `root` with an empty password, set the environment
   variables `SALARY_DB_USER`, `SALARY_DB_PASSWORD` (and `SALARY_DB_DSN` if needed).
5. Register an account, then make it an administrator with:
   `UPDATE Users SET role = 'admin' WHERE email = 'your-email@example.com';`
