# CampusCare – University Problem Reporting System

CampusCare is a PHP and MySQL web application for Jamhuriya University of Science and Technology. Students report campus problems, such as broken equipment or a Wi-Fi failure. Admins review the reports and assign them to staff, and staff resolve them. On screen the system is called **JustCampusCare**, as in the Figma design.

Coursework project for **Web Application Development – PHP & MySQL**, class CA23s, Faculty of Computer Science & IT.

## Group members

- Sumaya Abdirizak Ali
- Nasteha Abdirahmaan Ali
- Yasser Liibaan Abdullahi

## Objectives

- Give students one place to report campus problems and follow their progress.
- Help admins review reports, assign them to staff and manage users, categories and the home page.
- Give staff a clear list of their tasks and a way to record progress.
- Practise PHP and MySQL: forms, validation, sessions, cookies, access control, and SELECT, INSERT, UPDATE and DELETE statements.

## Technologies

| Technology | Used for |
|---|---|
| PHP (PDO) | Pages, validation, sessions and cookies, access control |
| MySQL / MariaDB | All data, including the text of the home page |
| HTML | Page structure |
| CSS | One external style sheet, `assets/css/style.css` |
| JavaScript | Menus, show password, form reset, live search, session warning |

No framework or library is needed.

## Main features

- Public home page whose content is stored in the database and managed by an admin
- Registration with validation, a profile picture and a Reset button
- Login with username or email, password, Remember Me, Sign Up and Forgot Password
- Password reset with a one-time link
- Separate dashboards for students, admins and staff
- Reports with an image, status, progress timeline, updates and notifications
- Automatic logout after 5 minutes without activity
- Search, filters and pages in the lists

## Installation

You need XAMPP with PHP 7.4 or newer (Apache and MySQL/MariaDB) and a modern web browser.

1. Put the project in `C:\xampp\htdocs\CampusCare`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Import the database (next section).
4. Open <http://localhost/CampusCare/>.

## Database

**New computer:**

1. Open <http://localhost/phpmyadmin>.
2. Create an empty database named `campuscare_db` with the collation `utf8mb4_unicode_ci`.
3. Select it, open **Import**, choose `database/campuscare_db.sql` and start the import.

**You already have `campuscare_db` from before 30 December 2026:** export a backup, then import `database/upgrade_home_and_password_reset.sql`. It keeps your records. Without it the home page and the password reset do not work.

**You still have the first version** (the `users` table has a `full_name` column): export a backup, import `database/upgrade_from_first_version.sql`, and then `database/upgrade_home_and_password_reset.sql`.

Connection settings are in `config/database.php`. The defaults match XAMPP: host `localhost`, user `root`, empty password.

| Table | Purpose | Linked to |
|---|---|---|
| `users` | Students, admins and staff | – |
| `categories` | Types of problem | – |
| `reports` | Problems reported by students | `users`, `categories` |
| `assignments` | Which staff member handles a report | `reports`, `users` |
| `updates` | Status changes and comments on a report | `reports`, `users` |
| `notifications` | Messages to a user | `users` |
| `remember_tokens` | "Remember me" logins | `users` |
| `password_resets` | Open password reset requests | `users` |
| `site_contents` | Content of the public home page | – |

When you change the database, change `campuscare_db.sql` as well, so that teammates get the same structure. Export it without real accounts, `remember_tokens` or `password_resets` rows: the repository is public.

## Default login

Demo accounts:

| User type | Username | Password |
|---|---|---|
| Student | `student` | `Student@2026` |
| Admin | `admin` | `Admin@2026` |
| Staff | `staff` | `Staff@2026` |

These passwords are public, and the names, emails and phone numbers of these accounts are invented. Delete the demo accounts before putting the project online.

The registration page creates Student accounts only. It shows User ID, User type and User status, but they cannot be changed there. An admin adds Student and Staff accounts in **Manage Users**. To create an Admin account (or the first Staff account), run this in a command window in the project folder:

```
C:\xampp\php\php.exe database\create_account.php
```

It cannot be opened in a browser. To deactivate an account, use **Manage Users**, which sets its `user_status` to `Not Active`. The user is signed out on the next page they open.

## Login rules

- A session ends after **5 minutes** without activity. A warning appears one minute before.
- **Remember me** keeps a user signed in for 30 days after closing the browser. If the 5-minute limit is reached while the browser is open, the user must enter the password again.
- **Logout** destroys the session and deletes both cookies.
- Passwords are stored only as a hash, made with `password_hash()`.

## Forgotten password

XAMPP does not send email without extra settings, so an admin gives the reset link to the user:

1. The user opens **Forgot Password?** and enters a username or email. The answer is the same whether the account exists or not.
2. Every active admin gets a notification. In **Password Resets**, the admin first makes sure who is asking, and then chooses **Create Link**.
3. The admin gives the link to the user. It works once, for 60 minutes, and is shown to the admin only once.
4. The user opens the link and chooses a new password. All "Remember me" logins of the account end.

Nobody sees the old or the new password, and the database stores only a hash of the link's secret part. To try this on one computer, open the link in a private window, because a signed-in user cannot use it.

An admin who forgot their password can ask another admin. If there is none, run `C:\xampp\php\php.exe database\reset_password.php` in the project folder.

# Modules

`COURSEWORK_CHECKLIST.md` shows the status of each coursework requirement.

## Student module

| Page | What it does |
|---|---|
| `student/dashboard.php` | Totals and the five latest reports |
| `student/report-problem.php` | Submit a report, with an optional image |
| `student/my-reports.php` | Own reports, with search, status filter and pages |
| `student/report-details.php` | One report: details, image, progress, updates |
| `student/edit-report.php`, `student/delete-report.php` | Change or delete an untouched report |
| `student/report-image.php` | Sends a report image to its owner |
| `student/notifications.php` | Own notifications |
| `student/profile.php` | Personal details, picture and password |

Rules that the Admin and Staff modules must follow:

- **When a report is locked:** a student can edit or delete a report only while it is `Pending` and nobody has reviewed it, been assigned to it or added an update.
- **Under Review:** this is a step in the timeline, not a status in the database. It shows when `reviewed_at` is filled in, so the Admin module must set `reviewed_by` and `reviewed_at` when an admin reviews a report.
- **Updates:** save each status change or comment in `updates`. The student sees all of them, so do not store private notes there.
- **Notifications:** add a row to `notifications` when the student should know about a change.
- **Report images:** `uploads/reports/` is closed to browsers. Other modules need their own page like `student/report-image.php`, with their own access check.

## Admin module

| Page | What it does |
|---|---|
| `admin/dashboard.php` | Totals, latest reports, reports requiring attention, activity and staff progress |
| `admin/reports.php` | All reports, with search and filters by status, category and date |
| `admin/report-details.php` | One report: accept, reject, assign, change status, feedback and history |
| `admin/report-image.php` | Sends a report image to admins |
| `admin/users.php` | Search, add, edit, activate, deactivate and delete accounts |
| `admin/user-details.php` | One account and its reports |
| `admin/categories.php` | Add, edit and delete categories |
| `admin/home-content.php` | Add, edit and delete the content of the public home page |
| `admin/password-resets.php` | Create reset links for users who forgot their password |
| `admin/notifications.php` | Own notifications |

The functions are in `includes/admin.php`, `includes/home.php` and `includes/password-reset.php`.

**Home page:** the banner, photo text, steps heading, About and Contact exist once at most. Steps and extra sections can be added as often as needed, and their order is a number. A deleted part disappears from the page and can be added again. The photo itself is the file `assets/images/campus.webp`.

How a report moves:

1. A new report is `Pending`. Every active admin gets a notification.
2. **Accept** fills in `reviewed_by` and `reviewed_at`. The status stays `Pending`. **Reject** needs a reason and is final.
3. An accepted report can be assigned to an active staff member. Assigning does not change the status.
4. `Pending` → `In Progress` → `Resolved`. An admin can reopen a resolved report.

Rules that the Admin and Staff modules share:

- A staff member's tasks are the rows in `assignments` with their `staff_id` and `is_active = 1`. A reassigned report keeps its old rows with `is_active = 0`. Do not set `is_active` to 0 when a task is resolved.
- Accepted and assigned reports are still `Pending` until the staff member starts, so the task list must include `Pending`.
- Put the report number (`JC-104`) in notification messages. The admin page uses it to link to the report.
- A user with reports, tasks or updates cannot be deleted, only deactivated. A category in use cannot be deleted.

## Staff module

| Page | What it does |
|---|---|
| `staff/dashboard.php` | Totals, latest tasks and status overview |
| `staff/assigned-reports.php` | Own tasks, with search, status filter and pages |
| `staff/task-details.php` | One task: details, image, history and the progress form |
| `staff/task-image.php` | Sends a report image to the staff member it is assigned to |
| `staff/completed-tasks.php` | Own resolved tasks with the completion date |
| `staff/task-history.php` | Current and earlier assignments, with the staff member's own updates |
| `staff/notifications.php` | Own notifications |
| `staff/profile.php` | Personal details, picture and password |

The functions are in `includes/staff.php`.

- Staff see and change only reports that are assigned to them now. They cannot claim, reject or reopen a report.
- `Pending` → `In Progress` → `Resolved`. Resolving needs a note, and a resolved task is locked until an admin reopens it.
- The completion date is the time of the `Resolved` row in `updates`. There is no separate column for it.

## Folder structure

```
CampusCare/
├── assets/
│   ├── css/style.css       The shared design; colours and sizes are at the top
│   ├── fonts/              Inter font and its licence
│   ├── images/             University seal and home page photo
│   └── js/main.js          Mobile menus, show password, form reset, session warning
├── config/
│   ├── app.php             Settings, dashboards and sidebar links
│   └── database.php        Database connection ($conn)
├── database/
│   ├── campuscare_db.sql   Complete database for a new computer
│   ├── upgrade_home_and_password_reset.sql   For a database from before 30 December 2026
│   ├── upgrade_from_first_version.sql
│   ├── create_account.php  Creates Admin and Staff accounts (command line only)
│   ├── reset_password.php  Sets a new password (command line only)
│   ├── copy_of_firstdb/    Old copy, not used. Do not import it
│   └── backups/            Database backups. Do not share these files
├── includes/
│   ├── init.php            Load this first on every page
│   ├── auth.php            Login, session, Remember me and access control
│   ├── functions.php       URLs, messages, form fields, validation, pictures
│   ├── reports.php         Report queries, rules, form and table
│   ├── admin.php           Admin functions: review, assignment, users, categories
│   ├── staff.php           Staff functions: tasks and progress updates
│   ├── home.php            Home page content
│   ├── password-reset.php  Password reset requests and links
│   ├── helpers.php         Small functions used by Admin and Staff
│   ├── icons.php           Icons from the design
│   ├── header.php          Start of every page
│   ├── navigation.php      Public header and horizontal navigation
│   ├── sidebar.php         Workspace sidebar
│   ├── brand.php           Seal and name
│   └── footer.php          End of every page
├── student/                Student module
├── admin/                  Admin module
├── staff/                  Staff module
├── uploads/profiles/       Profile pictures
├── uploads/reports/        Report images (not open to browsers)
├── index.php               Public home page
├── register.php            Student registration
├── login.php, logout.php
├── forgot-password.php     Asks for a password reset
├── reset-password.php      Choose a new password with a reset link
├── session.php             Session check used by main.js
├── workspace.php           Shown after login until a dashboard exists
└── test_db.php             Database connection check
```

## Adding a module page

Put module pages in `student/`, `admin/` or `staff/`. The expected file names are in `config/app.php`. A sidebar link is grey until its file exists.

```php
<?php
require_once __DIR__ . '/../includes/init.php';
require_role('student');            // or 'admin', 'staff', or several types

$pageTitle = 'My Reports';
$pageSubtitle = 'Follow the problems you have reported.';
// Also available: $pageHeading, $pageActions, $backLink, $activePage (see includes/header.php)
require APP_ROOT . '/includes/header.php';
?>

<div class="card card-body">Page content</div>

<?php require APP_ROOT . '/includes/footer.php'; ?>
```

- **Access:** every module page must call `require_role()`. Without it, the page is open to everyone.
- **Database:** use `$conn` with prepared statements.
- **Signed-in user:** `current_user()` returns `user_id`, `first_name`, `last_name`, `username`, `email`, `profile_picture` and `user_type`.
- **Printing data:** use `e($value)`. For links, use `url('student/my-reports.php')`.
- **Forms:** use `render_field()` and `render_select()`, put `<?= csrf_field() ?>` inside every `method="post"` form, and call `verify_csrf('student/this-page.php')` before saving.
- **Report status label:** `<span class="status status-pending">Pending</span>` (also `status-in-progress`, `status-resolved`, `status-rejected`).
