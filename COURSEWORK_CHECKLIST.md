# Coursework checklist – Shared Setup, Student, Admin and Staff modules

Compared with the official coursework PDF (CA23s) on 26 December 2026.

| Requirement | Status | Where |
|---|---|---|
| PHP and MySQL | Done | Whole project, PDO with prepared statements |
| HTML page structure | Done | `includes/header.php`, `includes/footer.php` |
| External CSS for all pages | Done | `assets/css/style.css`, no inline styles |
| Home page: header and horizontal navigation | Done | `includes/navigation.php` |
| Home page: left sidebar | Done | `index.php`. Not in Figma, so built in the same style. Below the content on phones and small tablets |
| Home page: content area and footer | Done | `index.php`, `includes/footer.php` |
| Dynamic content from the database | Done | Home page text (`site_contents`) and categories |
| SELECT | Done | Login, home page, reports, profile, notifications, all Admin and Staff pages |
| INSERT | Done | Registration, new reports, users, categories, assignments, progress updates |
| UPDATE | Done | Edit report, profile, password, review and status of reports, users, categories |
| DELETE | Done | Delete an untouched report, an unused account or an unused category |
| Auto ID | Done | `users.user_id` |
| First Name, Last Name | Done | `users.first_name`, `users.last_name` |
| Sex | Done | `users.sex`: Female, Male, Prefer not to say (options from Figma) |
| Username, Email | Done | Unique in the database |
| Password | Done | `users.password_hash`, secure hash only |
| Phone | Done | `users.phone`. Required when registering, empty for accounts made before |
| Profile Picture | Done | `users.profile_picture`. Optional, as in Figma |
| User Type | Done | `users.user_type`: student, admin, staff |
| User Status | Done | `users.user_status`: Active, Not Active |
| Reset button on the registration form | Not done | `register.php` has only a submit button |
| Public registration creates Students only | Done | `register.php` |
| Secure creation of Admin and Staff | Done | Staff: `admin/users.php`. Admin: `database/create_account.php` |
| Dashboard (control panel) that manages activities and users | Done | `admin/` |
| Staff see only their own tasks | Done | `staff/`, checked again in every query and before every update |
| Dashboard manages all pages of the project | Partly | The home page text (`site_contents`) can only be changed in the database |
| Login with Username and Password | Done | `login.php`. Email is accepted too, as in Figma |
| Remember Me | Done | Secure cookie, 30 days |
| Sign Up and Forgot Password links | Done | `login.php` |
| Resetting a forgotten password | Partly | The page asks the user to contact the university. An online reset needs an email service |
| Cookies and sessions | Done | `includes/auth.php` |
| Logout destroys session and cookies | Done | `logout.php` |
| Session ends after 5 minutes, with notification | Done | Warning after 4 minutes, message after logout |
| Form validation | Done | Every form is checked on the server |
| Secure access control | Done | `require_login()`, `require_role()`, and a check that a report belongs to the student |
| Documentation | Partly | `README.md` and comments in the code. The group names are still missing in `README.md` |
