# CampusDesk — Student Management System

CampusDesk is a beginner-friendly PHP and MySQL application for managing a small school's student accounts, teachers, courses, attendance, and examination results. It has separate administrator, teacher, and student experiences and a GitHub Actions pipeline for checks and FTP deployment to InfinityFree.

> **Before using real data:** This starter is intended for learning and small deployments. Use HTTPS, replace the sample passwords, keep database credentials private, back up the database, and review your institution's privacy requirements.

## Features

- **Administrator:** create, update, view, and delete student and teacher accounts; manage courses, course assignments, and enrollments; review attendance and results.
- **Teacher:** see students in assigned courses, record/update attendance, and record/update marks for enrolled students.
- **Student:** self-register with a student number, sign in, update their profile, and view enrolled courses, attendance, and results.
- Secure password hashing/verification, PDO prepared statements, session ID renewal, role checks, CSRF tokens on forms, output escaping, server-side validation, and cascading relational constraints.
- Responsive Bootstrap 5 layout, mobile sidebar, searchable data tables, and course-aware student selectors.
- GitHub Actions CI checks PHP syntax, required files, and focused smoke tests. A successful push to `main` can deploy site files over FTP.

## Technologies

PHP 8.1+, MySQL/MariaDB, PDO, HTML5, CSS3, vanilla JavaScript, Bootstrap 5, Bootstrap Icons, and GitHub Actions.

## Project structure

```text
student-management-system/
├── index.html                 # Static redirect for basic hosting setups
├── index.php                  # Application entry point
├── login.php                  # Sign in
├── register.php               # Student self-registration
├── logout.php                 # CSRF-protected sign out
├── dashboard.php              # Role-based overview
├── students.php               # Student directory and admin CRUD
├── teachers.php               # Admin teacher CRUD
├── courses.php                # Courses, assignments, and enrollment
├── attendance.php             # Attendance entry and views
├── results.php                # Marks entry and results views
├── profile.php                # Personal details and password
├── config/
│   ├── database.php           # PDO connection (reads private settings)
│   ├── .htaccess              # Blocks direct web access to configuration
│   └── local.example.php      # Safe template; copy to ignored local.php
├── includes/
│   ├── .htaccess              # Blocks direct web access to PHP helpers
│   ├── auth.php               # Session, roles, CSRF, escaping, flash helpers
│   ├── header.php
│   ├── sidebar.php
│   └── footer.php
├── assets/
│   ├── css/style.css
│   ├── js/script.js
│   └── images/
├── database/
│   ├── .htaccess              # Blocks direct download of SQL files
│   └── student_management.sql
├── tests/
│   ├── check_structure.php
│   └── run.php
├── .github/workflows/cicd.yml
├── .gitignore
└── README.md
```

## Local setup

1. Install a PHP 8.1+ web stack such as XAMPP, WampServer, or Laragon. Ensure PHP has `pdo_mysql` and `mbstring` enabled.
2. Put this project folder under the local web server's document root (for example, `htdocs` in XAMPP).
3. Start Apache and MySQL.
4. In phpMyAdmin, create a database named `student_management`, select it, then import [`database/student_management.sql`](database/student_management.sql).
5. Copy `config/local.example.php` to `config/local.php`. Set the database host, database name, username, and password for your local MySQL installation. `local.php` is git-ignored:

   ```php
   <?php
   return [
       'host' => 'localhost',
       'name' => 'student_management',
       'user' => 'root',
       'password' => '',
   ];
   ```

   Do not commit this file or put real credentials in `database.php`. The connection also accepts `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` environment variables.
6. Browse to `http://localhost/student-management-system/`.
7. Sample accounts after importing the SQL:

   | Role | Email | Password |
   |---|---|---|
   | Admin | `admin@example.com` | `password` |
   | Teacher | `teacher@example.com` | `password` |
   | Student | `student@example.com` | `password` |

   These are public demo credentials, not secure defaults. Change each password immediately via **My profile**, or remove the sample users before making the site public. New passwords must be 10–72 bytes because the default PHP password algorithm currently uses bcrypt. Administrator and teacher accounts should be created by the administrator; public registration only creates student accounts.

### Database setup and relationships

Select or create a database before importing the SQL. The script creates seven InnoDB tables: `users`, `students`, `teachers`, `courses`, `enrollments`, `attendance`, and `results`. Each student/teacher profile is linked to one user account. Courses can be assigned to a teacher; enrollment links students to courses. Attendance and results belong to an enrolled student and course. Deleting a user or course follows the foreign-key rules in the SQL (teacher deletion leaves a course unassigned).

The script uses `CREATE TABLE IF NOT EXISTS` and `INSERT IGNORE` for its demo seed, so importing it again does not intentionally drop tables or replace rows. It is an initial setup script, **not a schema migration tool**. Back up production data and make schema changes deliberately.

### phpMyAdmin import (local or hosted)

1. Select the database in phpMyAdmin. If it does not exist, create it first.
2. Choose **Import**, select `database/student_management.sql`, keep the SQL format, and click **Import/Go**.
3. Confirm the seven tables appear. The SQL does not create or select a database; choose the target database in phpMyAdmin before importing. Do not expect FTP deployment to create or update a database.

## GitHub and CI/CD

1. Create an empty GitHub repository.
2. Open a terminal in the **project directory** (so `.github/workflows/cicd.yml` is at the repository root), initialize Git if needed, and push the project to a branch named `main`.
3. On a push to `main` or a pull request targeting `main`, the `ci` job checks required files, runs `php -l` on every PHP file, and runs the smoke tests. A failure blocks deployment.
4. Only a successful push to `main` starts the `deploy` job. Pull requests run CI but never receive FTP credentials or deploy.
5. For FTP deployment, add these repository **Settings → Secrets and variables → Actions** secrets:

   | Secret | Value |
   |---|---|
   | `FTP_SERVER` | FTP hostname shown in the InfinityFree account/client area |
   | `FTP_USERNAME` | FTP username shown there |
   | `FTP_PASSWORD` | FTP password shown there |
   | `FTP_SERVER_DIR` | Exact remote web-root path, usually ending in `htdocs/` |

   Use the values from your own hosting account. Do not write them into the workflow, PHP files, or README. `FTP_SERVER_DIR` is account-specific: connect with an FTP client and check the remote directory tree before setting it. Examples may look like `/htdocs/` or `/your-domain/htdocs/`; enter the actual path and include a trailing slash.
6. The workflow uploads the website files to that directory. It excludes Git metadata, workflows, tests, the SQL directory, README, `.env` files, and `config/local.php`. It does **not** run SQL or delete the remote directory (`dangerous-clean-slate: false`). Verify the target directory carefully before the first deployment.

The workflow deploys files only. Database creation, SQL import, credentials, and schema updates remain manual steps. Use the FTP secrets only for deployment; database credentials are not GitHub secrets in this starter because the web application reads a private server-side `config/local.php` or environment variables.

## InfinityFree deployment

### 1. Create the database

1. Sign in to InfinityFree and open the hosting account's control panel.
2. Open **MySQL Databases** and create a database plus a database user/password if the panel provides separate controls.
3. Copy the exact **database name**, **MySQL hostname**, **username**, and **password** shown by InfinityFree. Names often include an account prefix; do not use `localhost` unless the panel explicitly lists it.
4. Open the database's phpMyAdmin link from the hosting panel, select the database created in the control panel, and import `database/student_management.sql`. The SQL contains no `CREATE DATABASE` or `USE` statement, so it does not require database-creation privileges or a hard-coded database name.

### 2. Configure the web application

1. In your local project copy `config/local.example.php` to `config/local.php`.
2. Fill it with the InfinityFree database values:

   ```php
   <?php
   return [
       'host' => 'YOUR_INFINITYFREE_MYSQL_HOST',
       'name' => 'YOUR_PREFIXED_DATABASE_NAME',
       'user' => 'YOUR_DATABASE_USERNAME',
       'password' => 'YOUR_DATABASE_PASSWORD',
   ];
   ```

3. Keep `config/local.php` out of Git. Connect to the account over FTP and upload this file **once** to the deployed `config/` directory. The workflow excludes it on subsequent deployments so that it is not overwritten. Alternatively, configure the four `DB_*` environment variables if your host exposes PHP environment configuration.
4. In the hosting control panel, choose a supported PHP 8.1+ version and check that PDO MySQL and mbstring are enabled.

The `config/`, `includes/`, and SQL directories include Apache access rules to prevent direct browser requests to private configuration and helper files. The SQL directory is also omitted from FTP deployment.

### 3. Configure FTP deployment

1. Find the FTP hostname, username, and password in the InfinityFree client/control panel.
2. Confirm the target website directory using an FTP client; for many accounts it is an `htdocs` folder under the account root. Use the precise path in `FTP_SERVER_DIR`.
3. Add the four GitHub Actions secrets listed above. Never paste FTP or database credentials into a tracked file.
4. Push a small change to `main`. Open the repository's **Actions** tab and wait for both the CI and deployment jobs to pass.
5. Check the live domain. Sign in with a demo account only for initial testing, then change demo passwords. Test student registration, admin record creation, course enrollment, teacher attendance/marks entry, and the student read-only views.

FTP is not encrypted in transit on every shared-host configuration. Use only the hosting provider's supported FTP settings, protect GitHub secrets, and never reuse important passwords. If the provider offers secure FTP and the action/account support it, configure that deliberately rather than guessing connection settings.

## Common problems

| Problem | What to check |
|---|---|
| `Database settings are missing` | Create `config/local.php` on the server or set all four `DB_*` values. Ensure the file returns an array. |
| `#1005` / errno 150 while creating `teachers` | The existing `users.id` must have the same integer type and signedness as `teachers.user_id`, and `users` must use InnoDB. In phpMyAdmin, run `SHOW CREATE TABLE users;` and `SHOW TABLE STATUS LIKE 'users';`. For a fresh database, select the database and import the complete `database/student_management.sql` file so `users` is created first. For an existing database, make the `user_id` declaration in the `teachers` statement match `users.id` exactly (for example, use `INT NOT NULL` if `users.id` is `INT`, or `INT UNSIGNED NOT NULL` if it is `INT UNSIGNED`; keep `BIGINT UNSIGNED NOT NULL` only if `users.id` is `BIGINT UNSIGNED`). Make sure `users` uses InnoDB. Do not alter a populated `users.id` or its type blindly: other tables may already reference it. `CREATE TABLE IF NOT EXISTS` does not update an older `users` table. |
| `Unknown column 'name' in 'SELECT'` on login | The hosted `users` table is older than the application schema. Back up the database, select the correct database in phpMyAdmin, and run `SHOW COLUMNS FROM users;`. If it has no name column and no existing column containing users' names, run `ALTER TABLE users ADD COLUMN name VARCHAR(120) NOT NULL DEFAULT '';`. If it has a populated `full_name` column instead, rename it with `ALTER TABLE users CHANGE full_name name VARCHAR(120) NOT NULL;` (adjust the old column name if needed). Then fill in any blank names. Re-importing `student_management.sql` does not update existing tables because it uses `CREATE TABLE IF NOT EXISTS`. |
| `Call to undefined function current_user()` | The deployed `includes/auth.php` is missing or out of sync with `login.php`. Upload the project's `includes/auth.php` to the website's `htdocs/includes/` directory, overwriting the old copy, and make sure `login.php` and `includes/` are in the same deployed project root. If the matching file is already present, clear/restart PHP OPcache if your host provides that option. |
| `SQLSTATE[HY000] [2002]` / connection refused | Use the exact MySQL hostname supplied by InfinityFree; it is often not `localhost`. |
| `Access denied` / unknown database | Copy the prefixed database name, username, and password exactly. Import into the selected database. |
| Login says details were not recognized | Confirm the sample SQL was imported and the account is active. Demo password is lowercase `password`; change it after first sign-in. |
| PHP page displays source or downloads | Check that the domain is using a supported PHP version and the page has a `.php` extension. |
| HTTP 403/404 after deployment | Check `FTP_SERVER_DIR`, domain document root, file permissions, and that the project files (not an extra enclosing folder) are in `htdocs`. |
| CI fails PHP lint | Open the lint step in Actions and fix the reported filename and line; deployment is intentionally blocked. |
| CI passes but deployment fails | Check FTP secrets, remote directory spelling/trailing slash, account FTP access, and provider connection limits. |
| Registration reports duplicate data | Email addresses and student numbers must each be unique. |
| Styles or icons do not load | The page needs internet access for the Bootstrap, icon, and font CDNs; otherwise host local copies of those assets. |
| Changed the SQL but existing tables did not change | This file is not a migration runner. Back up the database and apply a reviewed migration manually. FTP does not run SQL. |

## Notes and next steps

- This starter intentionally does not include password reset email, audit logs, pagination, or schema migration tooling.
- Keep PHP errors out of public responses on the live site and review the host's error logs when troubleshooting.
- Back up the database before upgrades. Use HTTPS for all logins and staff activity.
