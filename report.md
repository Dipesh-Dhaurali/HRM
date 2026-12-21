# HRMS — Human Resource Management System

## Complete Project Report

> A detailed, section-by-section documentation of the **HRMS** project — covering the
> project overview, the full technology stack, the database design, the total number of
> project users, and an in-depth walk-through of **every employee feature** and **every HR
> feature**, including the exact performance-review formulas, the Select2 employee search,
> and the top-3 leaderboard logic.

---

## Table of Contents

1. [About the Project](#1-about-the-project)
2. [Technology Stack](#2-technology-stack)
3. [Project Structure (Folder & File Map)](#3-project-structure-folder--file-map)
4. [Database Structure (Full Schema)](#4-database-structure-full-schema)
5. [Total Project Users (HR + Employees)](#5-total-project-users-hr--employees)
6. [Roles, Authentication & Security](#6-roles-authentication--security)
7. [Public / Landing Pages](#7-public--landing-pages)
8. [Employee Features (In Depth)](#8-employee-features-in-depth)
9. [HR Features (In Depth)](#9-hr-features-in-depth)
10. [The Performance Review Engine (Deep Dive)](#10-the-performance-review-engine-deep-dive)
11. [Shared Components & Design System](#11-shared-components--design-system)
12. [Security Features Summary](#12-security-features-summary)
13. [How to Install & Run](#13-how-to-install--run)

---

## 1. About the Project

**HRMS** (Human Resource Management System) is a lightweight, self-contained web application
built for small teams and, in its current form, designed as a complete **academic / real-world
practice project**. It centralises the two daily operations that most small HR departments
struggle with — **attendance tracking** and **leave management** — and adds a modern
**Daily Task Report (DTR)** module plus a data-driven **Employee Performance Review** engine
that automatically scores every employee.

The application is intentionally built with **native PHP 8 and MySQL**, **without any PHP
framework** (no Laravel, no Symfony, no MVC router). Every page is a plain `.php` file that
acts as its own controller: it loads the shared helper library, checks the current user's
role, runs its SQL queries (through PDO prepared statements), and renders HTML using the
shared header/sidebar/navbar/footer includes. This keeps the codebase easy to read, easy to
host on any LAMP/WAMP/XAMPP/Laragon stack, and perfect for demonstrating core web-development
concepts such as sessions, role-based access control, CSRF protection, password hashing,
prepared statements, and responsive UI design.

The system has **two completely separate experiences** behind a single shared codebase:

- **HR / Admin experience** — an overview of the whole organisation, company-wide attendance
  and leave review, task (DTR) creation and assignment, and the employee performance review
  dashboard with a top-3 leaderboard.
- **Employee experience** — a personal dashboard, one-click check-in / check-out, leave
  application submission, and a personal task list where each assigned task can be marked
  completed or incomplete.

Both experiences share one **design system** (Bootstrap 5 + a single custom stylesheet), one
**JavaScript layer** (vanilla JS + Chart.js + Select2), and one **authentication system**.
The visual design is fully responsive: a collapsible sidebar on the dashboard pages, stacked
cards on mobile, and adaptive data tables.

**Guiding principle:** *"less code, high reuse."* Features are implemented with the smallest
amount of code that fully solves the problem, and logic that is needed in more than one place
is extracted into reusable helpers (for example, the single `performance_score()` function
that powers both the leaderboard and the individual performance breakdown).

---

## 2. Technology Stack

### 2.1 Backend

| Component | Technology | Details |
|---|---|---|
| Language | **PHP 8** (native, procedural) | No framework, no composer dependencies, no MVC router. Each page is its own controller. |
| Database access | **PDO** (`PDO` with the `mysql` driver) | `ATTR_ERRMODE = ERRMODE_EXCEPTION`, `ATTR_DEFAULT_FETCH_MODE = FETCH_ASSOC`, `ATTR_EMULATE_PREPARES = false` (real server-side prepared statements). |
| Database | **MySQL** (InnoDB, `utf8mb4` / `utf8mb4_unicode_ci`) | Database name: `hrms_db`. |
| Sessions | Native PHP sessions | `session_start()` in the shared library; session id regenerated on login; CSRF token stored in the session. |
| Password security | `password_hash()` / `password_verify()` with `PASSWORD_DEFAULT` (bcrypt) | Plain-text passwords are never stored. |
| Timezone | `Asia/Kathmandu` | Set via `date_default_timezone_set(APP_TIMEZONE)`. |
| Server | Apache (XAMPP / WAMP / Laragon / any LAMP stack) | Standard `http://localhost/HRM/` deployment. |

### 2.2 Frontend

| Component | Technology | Version | How it is loaded |
|---|---|---|---|
| CSS framework | **Bootstrap** | 5.3.3 | CDN (`cdn.jsdelivr.net`) in `includes/header.php`. |
| Icons | **Bootstrap Icons** | 1.11.3 | CDN in `includes/header.php`. |
| Charts | **Chart.js** | 4.4.3 | CDN (`chart.umd.min.js`) in `includes/footer.php`. |
| Dropdown / Modal / Alerts | **Bootstrap JS bundle** | 5.3.3 | CDN in `includes/footer.php`. |
| Advanced select boxes | **Select2** (+ select2-bootstrap-5-theme) | 4.1.0-rc.0 + 1.3.0 | CDN, loaded **per page** through the `$extra_head` hook (only on pages that need it). |
| jQuery | **jQuery** | 3.7.1 | CDN, loaded per page (required by Select2). |
| Custom CSS | **`assets/css/style.css`** | — | One shared stylesheet loaded by the header on every page. |
| Custom JS | **`assets/js/script.js`** | — | Pure vanilla JavaScript (no dependency), loaded by the footer on every page. |

### 2.3 Design philosophy of the stack

- **CDN-first frontend** — no build step, no `npm`, no bundler. The project runs by simply
  copying the folder into a web root and importing the SQL file.
- **Page-scoped assets** — Select2 and jQuery are only loaded on the two pages that use them
  (`hr/tasks.php` and `hr/review.php`) via the `$extra_head` variable, so the rest of the site
  stays lightweight.
- **Chart contract** — every page pushes its chart configuration into the global
  `window.HRMS_CHARTS` array (`{ id, config }`), and a single `initCharts()` function in
  `script.js` renders them all on `DOMContentLoaded`.

---

## 3. Project Structure (Folder & File Map)

```
HRM/
├── index.php                     → Public landing page (hero, features, roles, how-it-works, CTA)
├── database.sql                  → Full database schema + demo data (drop & recreate)
├── LICENSE
├── .gitignore
│
├── config/
│   └── database.php              → DB credentials, app constants, PDO connection
│
├── includes/
│   ├── functions.php             → Global helpers: auth, CSRF, flash, formatting, scoring, schema upgrade
│   ├── header.php                → Shared <head> + opens the layout (app shell or public)
│   ├── footer.php                → Closes the layout + loads Bootstrap JS / Chart.js / script.js
│   ├── sidebar.php               → Role-based dashboard sidebar (HR menu vs Employee menu)
│   └── navbar.php                → Top bar (dashboard mode) or public marketing navbar (public mode)
│
├── auth/
│   ├── login_hr.php              → HR login
│   ├── login_employee.php        → Employee login
│   ├── register_hr.php           → HR registration (requires registration code)
│   ├── register_employee.php     → Employee registration
│   └── logout.php                → Secure logout
│
├── hr/
│   ├── dashboard.php             → HR overview + attendance performance charts
│   ├── attendance.php            → All attendance records (read-only, filterable)
│   ├── leaves.php                → Approve / reject leave applications
│   ├── tasks.php                 → Daily Task Report (create/assign/edit/delete tasks)
│   └── review.php                → Employee Performance Review dashboard + top-3 leaderboard
│
├── employee/
│   ├── dashboard.php             → Personal overview + attendance performance
│   ├── attendance.php            → Check-in / check-out + history
│   ├── leaves.php                → Apply for leave + track status
│   └── tasks.php                 → My assigned tasks (complete / incomplete with reason)
│
├── assets/
│   ├── css/style.css             → The single custom design-system stylesheet
│   └── js/script.js              → Sidebar, alerts, table filter, confirm, clock, charts
│
└── media/
    ├── FrontPage.png             → Landing page hero illustration
    └── img.jpeg                  → Additional image asset
```

---

## 4. Database Structure (Full Schema)

**Database name:** `hrms_db`
**Engine:** InnoDB · **Charset:** `utf8mb4` · **Collation:** `utf8mb4_unicode_ci`

The schema is created by `database.sql`, which (for a clean re-run) drops the tables in
dependency order and recreates them, then inserts demo data. There is also a non-destructive
upgrade path in `functions.php` (`ensure_schema()`) that adds any missing tables/columns to an
**existing** installation using `CREATE TABLE IF NOT EXISTS` and nullable-column additions,
so old data is never lost.

The database has **five tables**:

### 4.1 `users` — both HR and Employee accounts

Holds every account in the system, distinguished by the `role` column. HR/Admin users and
employees live in the same table.

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED, PK, AUTO_INCREMENT | Internal primary key. |
| `user_id` | VARCHAR(20), UNIQUE | Human-readable ID generated by the app: `HR-0001` or `EMP-0001`. |
| `name` | VARCHAR(100) | Full name. |
| `email` | VARCHAR(150), UNIQUE | Used as the login identifier. |
| `phone` | VARCHAR(20), NULL | Contact number. |
| `department` | VARCHAR(100), NULL | Department (e.g. `Human Resources`, `Finance`). |
| `password` | VARCHAR(255) | `password_hash()` output (bcrypt) — never plain text. |
| `role` | ENUM('hr','employee'), default `employee` | Drives access control. Indexed (`idx_users_role`). |
| `created_at` | TIMESTAMP, default `CURRENT_TIMESTAMP` | Registration time. |

### 4.2 `attendance` — exactly one record per employee per day

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED, PK, AUTO_INCREMENT | |
| `employee_id` | INT UNSIGNED, FK → `users.id` | `ON DELETE CASCADE ON UPDATE CASCADE`. |
| `attendance_date` | DATE | The day. |
| `check_in` | TIME, NULL | Set on check-in. |
| `check_out` | TIME, NULL | Set on check-out. |
| `total_hours` | DECIMAL(5,2), NULL | Calculated automatically on check-out. |
| `status` | VARCHAR(20), default `Present` | `Present`, `Half Day`, or `Absent`. |
| `created_at` | TIMESTAMP, default `CURRENT_TIMESTAMP` | |

**Constraints & indexes:**
- `UNIQUE (employee_id, attendance_date)` — enforces "one record per employee per day".
- `idx_attendance_date` on `attendance_date` — speeds up date-range reporting.

### 4.3 `leave_applications` — employee leave requests

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED, PK, AUTO_INCREMENT | |
| `employee_id` | INT UNSIGNED, FK → `users.id` | `ON DELETE CASCADE`. |
| `leave_type` | VARCHAR(50) | `Sick Leave`, `Casual Leave`, `Annual Leave`, `Other`. |
| `start_date` | DATE | |
| `end_date` | DATE | |
| `reason` | TEXT | Employee's reason (min. 5 characters enforced). |
| `status` | ENUM('Pending','Approved','Rejected'), default `Pending` | |
| `reviewed_by` | INT UNSIGNED, NULL | `users.id` of the HR reviewer. |
| `reviewed_at` | DATETIME, NULL | When HR made the decision. |
| `hr_remark` | VARCHAR(255), NULL | Optional HR note (e.g. rejection reason). |
| `created_at` | TIMESTAMP, default `CURRENT_TIMESTAMP` | |

**Indexes:** `idx_leave_employee`, `idx_leave_status`, `idx_leave_created`, `idx_leave_reviewer`.

### 4.4 `tasks` — the Daily Task Report definitions (created by HR)

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED, PK, AUTO_INCREMENT | |
| `title` | VARCHAR(150) | Task title. |
| `description` | TEXT, NULL | Optional instructions. |
| `frequency` | ENUM('Daily','Weekly'), default `Daily` | Drives the DTR weighting in scoring. Indexed. |
| `created_by` | INT UNSIGNED, NULL | FK → `users.id` (the HR who created it), `ON DELETE SET NULL`. |
| `created_at` | TIMESTAMP, default `CURRENT_TIMESTAMP` | |

### 4.5 `task_assignments` — one row per task + employee (status & feedback)

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED, PK, AUTO_INCREMENT | |
| `task_id` | INT UNSIGNED, FK → `tasks.id` | `ON DELETE CASCADE`. |
| `employee_id` | INT UNSIGNED, FK → `users.id` | `ON DELETE CASCADE`. |
| `status` | ENUM('Pending','Completed','Incomplete'), default `Pending` | |
| `feedback` | TEXT, NULL | Reason given by the employee when marked **Incomplete**. |
| `completed_at` | DATETIME, NULL | When the employee marked it completed. |
| `updated_at` | TIMESTAMP, default `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | |

**Constraints:** `UNIQUE (task_id, employee_id)` — a task can only be assigned once to a given
employee. Indexes: `idx_ta_employee`, `idx_ta_status`.

### 4.6 Entity relationships (ER summary)

```
users (1) ───< attendance (N)            users.role = 'hr' | 'employee'
users (1) ───< leave_applications (N)    leave.reviewed_by → users.id (the HR reviewer)
users (1) ───< tasks (N)                 tasks.created_by  → users.id (the HR creator)
users (1) ───< task_assignments (N)
tasks (1) ───< task_assignments (N)      UNIQUE(task_id, employee_id)
```

All foreign keys use `ON DELETE CASCADE` (except `tasks.created_by`, which uses
`ON DELETE SET NULL` so deleting an HR user does not delete their tasks).

---

## 5. Total Project Users (HR + Employees)

The project ships with a seeded demo dataset (`database.sql`) **plus** the ability for anyone
to self-register. The **total number of accounts created by the demo seed is 6**:

| # | user_id | Name | Email | Department | Role |
|---|---|---|---|---|---|
| 1 | **HR-0001** | Anjali Karki | `hr@hrms.test` | Human Resources | **HR / Admin** |
| 2 | **EMP-0001** | Ramesh Thapa | `ramesh.thapa@hrms.test` | Information Technology | Employee |
| 3 | **EMP-0002** | Sunita Gurung | `sunita.gurung@hrms.test` | Finance | Employee |
| 4 | **EMP-0003** | Bikash Shrestha | `bikash.shrestha@hrms.test` | Marketing | Employee |
| 5 | **EMP-0004** | Priya Maharjan | `priya.maharjan@hrms.test` | Operations | Employee |
| 6 | **EMP-0005** | Dipesh Adhikari | `dipesh.adhikari@hrms.test` | Customer Support | Employee |

**Breakdown of the demo dataset:**

- **1 HR / Admin user** (`HR-0001`).
- **5 Employee users** (`EMP-0001` … `EMP-0005`).
- **Total: 6 user accounts.**
- **Shared demo password for every demo account:** `password123`.

**Supporting demo records:**

- **5 attendance records** — one per employee (some `Present`, some `Half Day`; one record
  remains open with no check-out to demonstrate the "working" state).
- **5 leave applications** — a mix of `Pending`, `Approved`, and `Rejected` so every badge
  and status state is visible.
- **2 tasks** — one `Daily` ("Submit daily progress report") and one `Weekly` ("Prepare weekly
  sync notes"), created by `HR-0001`.
- **5 task assignments** — a mix of `Completed` / `Incomplete` (with feedback) / `Pending`.

> Note: the demo count (6) is the *seed* count. Because the application supports open
> employee self-registration and code-protected HR registration, the real number of users
> grows with every registration. HR IDs and Employee IDs are generated automatically in the
> form `HR-000N` / `EMP-000N`.

---

## 6. Roles, Authentication & Security

### 6.1 The two roles

The entire application is built around two roles stored in `users.role`:

- **`hr`** — the HR/Admin. Sees company-wide data, approves leaves, creates tasks, and runs
  the performance review dashboard.
- **`employee`** — sees only their **own** attendance, leave, and task data.

### 6.2 Authentication helpers (`includes/functions.php`)

| Helper | Purpose |
|---|---|
| `current_user()` | Returns the logged-in user row from the session (cached per request); if the user no longer exists, the session is destroyed. |
| `is_logged_in()` | True when a user is signed in. |
| `user_role()` | Returns `"hr"` or `"employee"` (or `""` for guests). |
| `login_page($role)` | Returns the correct login URL for a role. |
| `dashboard_page($role)` | Returns the correct dashboard URL for a role. |
| `require_role($role)` | **The access guard.** Redirects guests to the login page and redirects users with the wrong role to their own dashboard; otherwise returns the user row. Every HR page calls `require_role('hr')` and every employee page calls `require_role('employee')`. |
| `login_user($user)` | Signs a user in: `session_regenerate_id(true)` + stores `user_id` and `user_role` in the session (prevents session fixation). |
| `generate_user_id($role)` | Generates the next unique `HR-000N` / `EMP-000N` id, looping until an unused candidate is found. |

### 6.3 CSRF protection

Every state-changing form is protected:

- `csrf_token()` — lazily creates and stores a 64-character hex token (`bin2hex(random_bytes(32))`) in the session.
- `csrf_field()` — outputs the hidden `<input name="csrf_token">` inside forms.
- `verify_csrf()` — compares the submitted token with the session token using **`hash_equals()`**
  (timing-safe). On failure it responds with **HTTP 419** and a friendly "Session expired" page.

### 6.4 Other input / output safety

- `e($value)` — HTML-escapes all output (`htmlspecialchars` with `ENT_QUOTES`) to prevent XSS.
- `clean()` / `post()` / `get()` — trim and strip control characters from input.
- All SQL uses **PDO prepared statements** with bound parameters (no string concatenation of
  user input into queries).

### 6.5 Flash messages & alerts

- `set_flash($type, $message)` — queues a message in the session.
- `render_flashes()` — renders queued messages as dismissible Bootstrap alerts (auto-dismiss
  after 5 seconds for `success` / `info`).
- `render_errors($errors)` — renders a validation-error list as one danger alert.

---

## 7. Public / Landing Pages

These pages use `$layout = 'public'`, which renders the **marketing navbar** and
**public footer** instead of the dashboard shell.

### 7.1 `index.php` — Landing page

The default page of the application. If a user is already signed in, they are immediately
redirected to their role's dashboard (`dashboard_page()`).

Sections:

1. **Hero** — headline "Manage Your Workforce **Smarter**", a lead paragraph, primary CTAs
   (*Register as HR*, *Register as Employee*), quick login links, and three hero statistics:
   *2 User roles*, *1-click Check in/out*, and the configurable full-day threshold
   (*8 hrs*, from `FULL_DAY_HOURS`). A hero illustration (`media/FrontPage.png`) sits beside
   floating "Attendance recorded" and "Leave request" cards.
2. **Core modules (Features grid)** — six feature cards: *Attendance tracking*, *Leave
   management*, *Role based access*, *Live dashboards*, *Search & filter*, *Responsive design*.
3. **Two experiences, one system (Roles)** — side-by-side cards describing what the HR/Admin
   sees versus what the Employee sees.
4. **How it works** — a four-step flow: *1 Register → 2 Login → 3 Record the day → 4 Monitor*.
5. **CTA band** — a final call to action with *Employee sign up* and *HR sign up* buttons.

### 7.2 `auth/login_hr.php` — HR login

- Guests only (logged-in users are redirected to their dashboard).
- Validates the email format and a non-empty password.
- Looks the user up by email and verifies with `password_verify()`.
- If the credentials are valid **but the account is an Employee**, it shows a helpful message
  directing them to the Employee login page.
- On success: `login_user()` → flash welcome → redirect to `hr/dashboard.php`.
- Includes a **show/hide password toggle** and cross-links to HR registration and Employee login.

### 7.3 `auth/login_employee.php` — Employee login

Identical structure to the HR login, but the role check is inverted: an HR account trying to
log in here is redirected to the HR login page. On success it redirects to
`employee/dashboard.php`.

### 7.4 `auth/register_hr.php` — HR registration (code-protected)

- Requires: full name (≥ 3 chars), valid email, password (≥ 6 chars), matching confirm
  password, **and a valid HR registration code**.
- The registration code is compared with **`hash_equals(HR_REGISTRATION_CODE, $hr_code)`**
  (default code: `HRMS-HR-2026`, configurable in `config/database.php`). This prevents
  unauthorised users from creating admin accounts.
- Checks that the email is not already registered.
- Generates the next `HR-000N` id, hashes the password, inserts the user with
  `department = 'Human Resources'` and `role = 'hr'`, then redirects to the HR login page
  with a success message showing the new HR ID.
- Includes a show/hide toggle for the registration code field.

### 7.5 `auth/register_employee.php` — Employee registration

- Requires: full name (≥ 3 chars), valid email, a valid phone number
  (`/^[0-9+\-\s()]{7,20}$/`), a department, password (≥ 6 chars), and matching confirmation.
- Department input uses an HTML `<datalist>` preloaded with eight departments
  (Human Resources, Information Technology, Finance, Marketing, Sales, Operations,
  Customer Support, Administration) — the user can pick one or type a custom value.
- Checks for a duplicate email, generates the next `EMP-000N` id, hashes the password, inserts
  the user with `role = 'employee'`, then redirects to the Employee login page.

### 7.6 `auth/logout.php` — Secure logout

- If reached by POST, it verifies the CSRF token.
- Clears the session data, regenerates the session id (keeping a fresh anonymous session so the
  logout flash survives), sets a success flash, and redirects to the landing page.

---

## 8. Employee Features (In Depth)

Employee pages all call `require_role('employee')` and use `$layout = 'app'` (the dashboard
shell with sidebar + topbar). The employee sidebar menu is:

**Dashboard · My Attendance · My Leaves · My Tasks** — and a footer block with the user's
avatar, name/ID, and a logout button.

### 8.1 `employee/dashboard.php` — Personal overview

The first screen an employee sees after logging in.

**Data loaded:**
- Today's attendance row (if any).
- Total attendance records for the user.
- Total leave applications and how many are **Pending**.
- The 5 most recent attendance records and the 5 most recent leave applications.
- This month's present / half / absent counts and the attendance rate.
- Daily working hours for the **last 14 days** (missing days filled with 0).

**What it shows:**

1. **Page head** — greeting ("Welcome, {name} 👋") with quick buttons to *Attendance* and
   *Apply for leave*.
2. **Today card** — a live clock (`data-clock`), a status chip that is one of:
   *Not checked in yet* / *Checked in – working* / *Day completed*; check-in, check-out and
   working-hours values for today; and a button linking to the check-in page.
3. **Stat cards** — *My attendance records* and *My leave applications* (with a "pending" badge).
4. **Info list** — Employee ID, Department, Email, Phone, and the Full-day threshold
   (from `FULL_DAY_HOURS`).
5. **Recent attendance table** — Date, In, Out, Hours, Status (colour-coded badges).
6. **Recent leave applications table** — Type, Start, End, Status badges.
7. **My attendance performance** — this month at a glance: attendance rate %, present days,
   half days, and absent days, plus two charts:
   - **Doughnut** (`#empMonthDoughnut`) — Present / Half Day / Absent distribution for the month.
   - **Line** (`#empHoursLine`) — daily working hours over the last 14 days.

The month's attendance rate is computed with the shared `attendance_rate($present, $half, $working_days)`
helper, where `working_days` counts Monday–Friday in the month via `working_days($start, $end)`.

### 8.2 `employee/attendance.php` — Check-in / check-out + history

The core daily-use page. Two buttons, one row of data per day.

**Rules enforced by the code:**
- One attendance record per employee per day.
- **Check-in** creates the record (only if none exists for today).
- **Check-out** completes the record (only if a check-in exists and no check-out yet).
- Working hours are calculated automatically on check-out.
- An employee is **never** marked absent merely because they haven't checked out.

**Check-in logic (`action = check_in`):**
- If a record already exists → warning "You have already checked in today at {time}."
- Otherwise it inserts a row with `attendance_date = today`, `check_in = now`, `status = 'Present'`,
  and shows a success toast ("Have a productive day!").
- If a duplicate somehow slips through, the `UNIQUE(employee_id, attendance_date)` constraint
  throws a `PDOException` that is caught and shown as a friendly danger message.

**Check-out logic (`action = check_out`):**
- If there is no check-in → warning "You must check in before you can check out."
- If already checked out → warning showing the earlier check-out time.
- Otherwise it computes `total_hours = calculate_hours(check_in, check_out, date)` and sets
  the status to **`Present`** if `total_hours >= FULL_DAY_HOURS` (8), otherwise **`Half Day`**.
  The `UPDATE` is guarded by `... AND check_out IS NULL` to prevent double-processing.

**What it shows:**
- **Today card** — the date, a live clock, a status chip (*Not checked in* or the current
  status), and the In / Out / Total-hours values, with the two big buttons:
  - **CHECK IN** — enabled only when today has no record.
  - **CHECK OUT** — enabled only when today has a record without a check-out.
- Contextual hint text below the buttons ("You have not checked in today yet." /
  "Remember to check out before leaving the office." / "Your attendance for today is completed.").
- **Stat cards** — Total attendance records and Total hours recorded (sum of `total_hours`).
- **My attendance history** — last 120 records, with a live search box
  (`data-table-tools` / `data-table-search`) that filters by date or status.

### 8.3 `employee/leaves.php` — Apply for leave + track status

**Apply form (left column):**
- Fields: **Leave type** (Sick Leave / Casual Leave / Annual Leave / Other — defaults to the
  first), **Start date**, **End date**, and **Reason**.
- Validation rules:
  - Leave type must be one of the four allowed values.
  - Start and end dates must be valid `YYYY-MM-DD` dates.
  - End date cannot be earlier than the start date.
  - Reason must be at least **5 characters**.
- On success it inserts a new `leave_applications` row with `status = 'Pending'`, flashes a
  success message, and redirects back to the same page.
- Any DB error is caught and shown as a validation error.

**My applications (below):**
- Three count cards: **Pending**, **Approved**, **Rejected**.
- A table of every application the employee has made (Type, Dates, Reason, Status), including
  the **HR remark** (`hr_remark`) and the **reviewed date** (`reviewed_at`) once HR has acted.
- A live search box (`data-table-search`) plus a status filter dropdown
  (`data-table-filter="status"`) to narrow the list without a page reload.

Employees can **only ever see their own** applications — every query is scoped by
`employee_id = $user['id']`.

### 8.4 `employee/tasks.php` — My assigned tasks (Daily Task Report)

This is the employee side of the DTR module.

**What it shows:**
- **Count cards** — Pending / Completed / Incomplete totals.
- **Assigned to me** — a table of every task assigned to the employee (Task title +
  description, Frequency badge, Assigned-on date, Status badge, Feedback, and Actions).
- A **live table toolbar** (`data-table-tools`, `data-table-search`) with a search box and two
  filters: **Frequency** (Daily/Weekly) and **Status** (Pending/Completed/Incomplete). Each row
  carries `data-search`, `data-frequency` and `data-status` attributes that the shared
  `initTableFilters()` in `script.js` uses to filter instantly on the client side.

**Actions (each guarded by `AND employee_id = $user['id']`):**
- **Complete** — sets `status = 'Completed'`, clears feedback, and stores `completed_at = NOW()`.
  The button is disabled once the task is already completed.
- **Incomplete** — opens a modal asking for a **reason** (min. 3 chars, max 500). On submit it
  sets `status = 'Incomplete'`, stores the reason in `feedback`, and clears `completed_at`.
  The button is disabled once the task is already incomplete.

The feedback an employee enters here flows directly into the HR **Performance Review** page
(see section 10) as the "Incomplete task feedback".

---

## 9. HR Features (In Depth)

HR pages all call `require_role('hr')` and use the dashboard shell. The HR sidebar menu is:

**Dashboard · Attendance · Leave Applications · Daily Tasks · Performance Review** — plus the
same footer block with the HR user's avatar, name/ID, and logout.

### 9.1 `hr/dashboard.php` — Organisation overview + attendance performance

The HR home screen, giving a company-wide snapshot.

**Top stat cards (4):**
1. **Registered employees** — total employee count, with a "N present today" badge.
2. **HR / Admin users** — total HR account count.
3. **Attendance records** — total rows in `attendance`.
4. **Leave applications** — total rows, with a "N pending" badge.

**Attendance performance panel:**
- A **month picker** (`<input type="month">`, submitted via `?month=YYYY-MM`, defaulting to the
  current month).
- Computes the number of **working days** in that month with `working_days($month_start, $month_end)`
  (Monday–Friday count).
- Per-employee attendance for the month (present days and half days), from which it derives
  days attended (`present + half × 0.5`) and days absent (`working_days − attended`).
- **Average attendance rate** for the organisation (`attendance_rate`).
- Three summary tiles: **Present days**, **Half days**, **Absent days**.
- **Chart 1 — Stacked bar** (`#hrAttendanceBar`): "Days attended" vs "Days absent" for each
  employee (stacked, Y-axis titled with the number of working days in the month).
- **Chart 2 — Doughnut** (`#hrAttendanceDoughnut`): organisation-wide Present / Half Day / Absent
  distribution.

**Recent activity (two tables, side by side):**
- **Recent attendance** — latest 5 records: Employee (avatar + ID), Department, Date, In → Out,
  Hours, Status.
- **Recent leave applications** — latest 5: Employee, Type, Dates, Status.

### 9.2 `hr/attendance.php` — All attendance records (read-only)

A read-only, fully filterable view of every attendance record in the organisation.

- **Page head** carries a "Read-only view" badge.
- **Filter bar** (GET form) supports:
  - **Search** across employee name, employee ID, or status.
  - **Department** (dropdown populated from distinct employee departments).
  - **Status** (Present / Half Day).
  - **From / To** date range.
  - *Apply filters* and *Reset* buttons.
- **Attendance list table** columns: Employee ID, Employee name (avatar), Department, Date,
  Check-in, Check-out, Total hours, Status. The header shows the number of matching records and
  the **sum of total hours** across them.

HR cannot edit or delete attendance here — the page is deliberately read-only.

### 9.3 `hr/leaves.php` — Approve / reject leave applications

The decision-making page for leave requests.

**Approve / reject flow:**
- HR clicks **Approve** or **Reject** on a pending application. Reject opens a modal
  (`#rejectModal`) that asks for an **optional HR remark**.
- The action is submitted by POST with CSRF verification.
- The remark is trimmed to 255 characters.
- The update is safely guarded:
  ```sql
  UPDATE leave_applications
     SET status = :status, reviewed_by = :reviewed_by,
         reviewed_at = NOW(), hr_remark = :remark
   WHERE id = :id AND status = 'Pending'
  ```
  The `AND status = 'Pending'` clause prevents double decisions and preserves history. If no row
  was affected, HR sees a warning ("That application has already been reviewed.").
- After a successful decision, a flash message confirms it and the list is reloaded.

**Filter bar** supports: search (name / employee ID / reason), **Leave type**, **Status**,
**From**, **To**.

**Table** shows: Employee, Type, Dates, Reason, Status badge, HR remark, Reviewed date, and the
Approve / Reject actions. Pending applications are sorted to the top
(`ORDER BY (status = 'Pending') DESC, created_at DESC`). The header shows a pending count badge.

### 9.4 `hr/tasks.php` — Daily Task Report management (create / assign / edit / delete)

The HR side of the DTR module — this is where the tasks that feed the performance score are
created and assigned.

**Create / edit task (modal `#taskModal`):**
- Fields: **Title** (required, max 150), **Frequency** (Daily / Weekly, required),
  **Description** (optional), and **Assign to employees** — a **Select2 multi-select**
  (`#taskEmployees`) with `dropdownParent: $('#taskModal')` so it renders correctly inside the
  Bootstrap modal. The Select2 theme is `bootstrap-5`.
- Validation: title required, frequency must be Daily/Weekly, and at least one assignee is
  required. Assignee ids are sanitised through `array_intersect()` with the real employee ids
  so no forged id can be submitted.
- The **New task** button and the per-row **Edit** button both open the same modal; the modal's
  `show.bs.modal` handler pre-fills the fields from the button's `data-*` attributes and
  switches the form between `create` and `update`.

**Assignment reconciliation (on create/update):**
- On create: inserts the task (with `created_by = HR id`), then inserts one `task_assignments`
  row per assignee.
- On update: compares the current assignees with the submitted ones and
  **removes** unselected employees (`DELETE ... WHERE task_id = ? AND employee_id IN (...)`)
  and **adds** newly selected ones (`INSERT IGNORE ...`). This keeps the assignment list exactly
  in sync with the modal selection without duplicating rows.

**Delete task:**
- Deletes the task (and, via `ON DELETE CASCADE`, all its assignments), protected by a
  `data-confirm="Delete this task and all its assignments?"` confirmation dialog.

**Feedback modal (`#feedbackModal`):**
- Each row has a "View feedback" button that opens a modal showing the task's title,
  description, employee, frequency, assigned date, status, last update, and the employee's
  **feedback / reason** for marking it incomplete.

**Filter bar:** search (task title / employee name / employee ID), **Frequency**, **Status**.

**Table** columns: Task (title + description), Frequency badge, Employee (avatar + ID),
Assigned on, Status (with completion date when completed), Feedback, and the Actions
(View feedback · Edit · Delete). Pending rows sort first. The header shows assignment and
pending counts.

### 9.5 `hr/review.php` — Employee Performance Review

*(This is the flagship feature — it is documented in full detail in section 10.)*

A single page that acts as both the **HR review dashboard** and a **JSON endpoint**. On load it
computes scores for every employee and renders:
- A highlighted **Select2 employee search** at the top.
- The auto-computed **top-3 performer leaderboard**.
- (After a search) a full AJAX-loaded **performance breakdown** for the selected employee.

---

## 10. The Performance Review Engine (Deep Dive)

This section explains `hr/review.php` exactly as requested — the page, the 40% / 60% split,
the formulas, the Select2 search button, and the top-3 leaderboard.

### 10.1 Where it lives and how it is opened

- **Page:** `hr/review.php`
- **Menu entry:** *Performance Review* in the HR sidebar (icon `bi-award`).
- **Access:** guarded by `require_role('hr')` — only HR/Admin can open it.

### 10.2 The review window

The review always covers the **latest 30 calendar days** (configurable):

```php
$window_end   = date('Y-m-d');
$window_start = date('Y-m-d', strtotime('-' . (REVIEW_PERIOD_DAYS - 1) . ' days'));
```

Constants (in `config/database.php`):

- `REVIEW_PERIOD_DAYS = 30` — the review window length in days.
- `REVIEW_WORKING_DAYS = 26` — the assumed number of **working days** in that window
  (30 days − 4 holidays ≈ a 6-day working week).
- `DTR_WEEKLY_WEIGHT = 6` — how many "daily units" a completed **Weekly** task counts as.

The page header shows this window, e.g. *"… – … · 26 working days"*.

### 10.3 The scoring model — Attendance (40%) + DTR (60%)

Every employee's **overall performance** is a score out of **100**, made of two weighted parts:

| Component | Weight | Max points |
|---|---|---|
| **Attendance** | 40% | 40 |
| **Daily Task Report (DTR)** | 60% | 60 |
| **Overall** | 100% | 100 |

Both parts are produced by the single shared helper `performance_score($attendance, $dtr, $working_days)`
in `includes/functions.php`. Using one function guarantees the **leaderboard** and the
**individual detail view** always show identical numbers.

#### 10.3.1 Attendance component (40 points)

Inputs per employee, collected over the window:
- `present` — number of days with status `Present`.
- `half` — number of days with status `Half Day`.
- `leave` — number of **approved leave days** that fall inside the window (counted per-day and
  clipped to the window boundaries).

**Step 1 — applicable (effective) days.** Approved leave is *excluded* from the denominator so
that approved leave never penalises the employee:

```
effective_days = max(1, working_days − approved_leave_days)
             = max(1, 26 − approved_leave_days)
```

**Step 2 — days actually attended.** A full `Present` day counts as **1**, a `Half Day` counts
as **0.5**:

```
attended = present + (half × 0.5)
```

**Step 3 — attendance percentage (capped at 100):**

```
attendance_pct = min( 100 , (attended / effective_days) × 100 )   (rounded to 1 decimal)
```

**Step 4 — attendance score out of 40:**

```
attendance_score = attendance_pct × 0.40     (rounded to 1 decimal)
```

**Step 5 — absent days (display only):**

```
absent_days = max(0, effective_days − attended)
```

#### 10.3.2 Daily Task Report component (60 points)

Inputs per employee, built from `task_assignments` joined to `tasks`:
- `total` — sum of the weights of all tasks assigned to the employee.
- `completed` — sum of the weights of tasks with status `Completed`.
- `incomplete` / `pending` — likewise for the other two statuses.
- `feedback` — a list of `{ title, reason }` for every **Incomplete** task whose feedback is
  non-empty.

**Weighting rule** (`dtr_weight()`): a **Weekly** task counts as **`DTR_WEEKLY_WEIGHT` = 6**
daily units, and a **Daily** task counts as **1** unit.

```
weight(task) = frequency === 'Weekly' ? 6 : 1
```

So each assignment adds its weight to `total` and to its status bucket (`completed`,
`incomplete`, or `pending`).

**Step 1 — DTR completion percentage (capped at 100; 0 when nothing is assigned):**

```
dtr_pct = total > 0 ? min( 100 , (completed / total) × 100 ) : 0    (rounded to 1 decimal)
```

**Step 2 — DTR score out of 60:**

```
dtr_score = dtr_pct × 0.60     (rounded to 1 decimal)
```

#### 10.3.3 Overall score and grade

```
overall = round(attendance_score + dtr_score, 1)      // out of 100
```

**Grade thresholds** (`performance_grade()` / `grade_badge()`):

| Overall score | Grade | Badge colour |
|---|---|---|
| ≥ 90 | **Excellent** | `success` (green) |
| ≥ 80 | **Very Good** | `info` (cyan) |
| ≥ 70 | **Good** | `primary` (indigo) |
| ≥ 60 | **Average** | `warning` (amber) |
| < 60 | **Needs Improvement** | `danger` (red) |

**Worked example.** An employee has 24 present days, 2 half days, 0 approved leave, and was
assigned one completed Weekly task plus one pending Daily task:

- `effective_days = 26`, `attended = 24 + 2×0.5 = 25`
- `attendance_pct = 25 / 26 × 100 = 96.2%` → `attendance_score = 96.2 × 0.40 = 38.5 / 40`
- DTR: Weekly = 6 units + Daily = 1 unit → `total = 7`; completed = 6 → `dtr_pct = 6/7 × 100 = 85.7%`
  → `dtr_score = 85.7 × 0.60 = 51.4 / 60`
- `overall = 38.5 + 51.4 = 89.9` → grade **"Very Good"**.

### 10.4 The data the page gathers

Three queries feed the whole page (all scoped to employee accounts):

1. **Attendance aggregate** — per employee, `present_days` and `half_days` within the window:
   ```sql
   SELECT u.id,
          SUM(CASE WHEN a.status = 'Present'  THEN 1 ELSE 0 END) AS present_days,
          SUM(CASE WHEN a.status = 'Half Day' THEN 1 ELSE 0 END) AS half_days
     FROM users u
     LEFT JOIN attendance a
            ON a.employee_id = u.id
           AND a.attendance_date BETWEEN :start AND :end
    WHERE u.role = 'employee'
    GROUP BY u.id, u.name
   ```
2. **Approved leave days** — every Approved application overlapping the window is expanded
   **day by day**, clipped to the window with `max()` / `min()` of the start/end timestamps, and
   counted per employee.
3. **DTR** — every `task_assignments` row joined to its task; each is weighted by frequency and
   bucketed by status; incomplete rows with feedback are collected for display.

The list of employees is loaded separately (`WHERE role = 'employee' ORDER BY name`), and each is
passed through `performance_score()` to build a `$results[employee_id]` map.

### 10.5 The Select2 employee search (the "button")

At the top of the page (centred, inside an highlighted card) is the search control:

```html
<select class="form-select form-select-lg" id="employeeSearch"> … </select>
```

Initialised with jQuery + Select2:

```js
$('#employeeSearch').select2({
    theme: 'bootstrap-5',
    width: '100%',
    placeholder: 'Type an employee name or ID...',
    allowClear: true
})
```

- Options are every employee (`name (user_id)`) so HR can search by typing a **name or ID**.
- `allowClear: true` adds the small **×** that clears the selection.

**What happens when an employee is picked (the `change` handler):**

1. **If cleared (nothing selected):** the result panel is hidden, the leaderboard
   (`#topPerformers`) is shown again, and the placeholder returns to its default text.
2. **If an employee is selected:**
   - **Focus mode:** the leaderboard card is hidden
     (`$('#topPerformers').addClass('d-none')`) — while reviewing one person, only that person's
     details are shown.
   - The placeholder shows a **spinner** ("Loading performance...").
   - An **AJAX GET** is fired to `hr/review.php?ajax=performance&employee_id=<id>` (no page
     reload), expecting JSON.
   - On success, `renderPerformance(res)` fills in the whole breakdown.
   - On failure, the placeholder shows a red error message.

### 10.6 The AJAX JSON endpoint

The same `hr/review.php` file also serves JSON. **Before any page output**, it checks:

```php
if (get('ajax') === 'performance') {
    header('Content-Type: application/json');
    $employee_id = (int) get('employee_id');
    if (!isset($results[$employee_id])) {
        echo json_encode(['ok' => false, 'message' => 'Employee not found.']);
        exit;
    }
    // … returns ok, employee, window and the full metrics object …
}
```

It returns:
- `ok` — boolean.
- `employee` — `{ id, name, user_id, department }`.
- `window` — `{ start, end, working_days }`.
- `metrics` — the complete output of `performance_score()` (working/effective/present/half/leave/
  absent days, `attendance_pct`, `attendance_score`, `dtr_total/completed/incomplete/pending`,
  `dtr_pct`, `dtr_score`, `overall`, `grade`, `grade_badge`, plus `id/name/user_id/department/
  feedback`).

### 10.7 The individual performance breakdown (rendered by `renderPerformance`)

When data arrives, the result panel (`#reviewResult`) becomes visible and shows:

1. **Header card**
   - Employee avatar (initial), name, and "user_id · department".
   - **Overall performance** progress bar (`#rvBar`) coloured by grade, with the big overall %
     (`#rvOverall`) and the grade badge (`#rvGrade`).
   - A summary line: *Attendance X/40 · DTR Y/60 · Last 26 working days (dates)*.
   - A **doughnut chart** (`#reviewDetailChart`) with three slices — *Attendance (40%)*,
     *DTR (60%)*, and *Missed* — so the point split is visible at a glance. The chart is
     **created once and then updated in place** (`detailChart.update()`) on subsequent searches.
2. **Attendance card (40%)** — six mini-stat tiles: Working days, Present, Half day, Absent,
   Approved leave, and the attendance %, plus an "Attendance score: X / 40" tag.
3. **Daily Task Report card (60%)** — five mini-stat tiles: Assigned units, Completed, Incomplete,
   Pending, and the Completion %, plus the note *"A completed Weekly task counts as 6 daily
   units, a Daily task as 1."* and a "DTR score: X / 60" tag.
4. **Incomplete task feedback card** — one row per incomplete task, showing the **task title** and
   the **employee's reason**; or a friendly "No incomplete tasks with feedback." message.

### 10.8 The Top-3 performer leaderboard (default view)

While **no employee is selected**, the page shows the **Top performing employees** card
(`#topPerformers`), which is computed server-side on load:

**Ranking logic** (in PHP):

```php
$ranking = array_values($results);
usort($ranking, fn($a, $b) => $b['overall'] <=> $a['overall'] ?: strcmp($a['name'], $b['name']));
$top_three = array_slice($ranking, 0, 3);
```

- Employees are sorted by **`overall` percentage, highest first**.
- Ties are broken **alphabetically by name** (deterministic ordering).
- Only the **top 3** are taken.

**Visual leaderboard:**
- Three **rank cards** (`col-md-4`), each showing:
  - A rank badge **#1 / #2 / #3**.
  - A trophy crown icon on **#1**, and the #1 card gets the `rank-1` highlight class.
  - An avatar coloured by rank (gold `#f59e0b`, silver `#94a3b8`, bronze `#b45309`).
  - Name, user ID and department.
  - The big **overall %**, the **grade badge**, and a line *"Attendance X/40 · DTR Y/60"*.
- **Overall performance comparison** — a **bar chart** (`#reviewTop3Chart`, pushed into
  `window.HRMS_CHARTS`) plotting each of the top three employees' overall percentage (Y-axis 0–100).

If there are no employee accounts, the card shows an empty state ("No employee accounts to rank yet.").

**Focus mode (interaction with the search):** picking an employee hides this entire leaderboard
so the HR reviewer sees only the selected employee's detail; clearing the search brings the
leaderboard back.

---

## 11. Shared Components & Design System

### 11.1 `includes/header.php`

- Loads `functions.php` (which loads the DB config, starts the session, sets the timezone).
- Resolves `$page_title`, `$layout` (`app` or `public`), the current user, and flash messages.
- Outputs `<head>` with the page title, meta description, **Bootstrap CSS**, **Bootstrap Icons**,
  and the custom `style.css` (cache-busted via `asset_url()`).
- Provides the **`$extra_head`** hook (line 27) so any page can inject extra `<head>` markup —
  this is how Select2's CSS is loaded only on the pages that need it.
- Opens either the **app shell** (`app-body` → `.app-shell` with sidebar + topbar + `.app-content`)
  or the **public layout**.

### 11.2 `includes/footer.php`

- Closes the layout opened by the header (app shell vs public), renders the appropriate footer
  (an app footer with the copyright + signed-in user, or a four-column public footer with module
  and "get started" links).
- Loads the **Bootstrap JS bundle**, **Chart.js 4.4.3**, and **`assets/js/script.js`**.

### 11.3 `includes/sidebar.php`

- Builds the menu from the logged-in user's **role**:
  - **HR:** Dashboard, Attendance, Leave Applications, Daily Tasks, Performance Review.
  - **Employee:** Dashboard, My Attendance, My Leaves, My Tasks.
- Highlights the **active** link (by comparing the current script basename).
- Shows the brand block (with "HR / Admin panel" or "Employee panel"), a user card
  (avatar + name + ID), and a logout button (POST form with CSRF).
- Includes a mobile **backdrop** for the collapsible sidebar.

### 11.4 `includes/navbar.php`

- In **app** mode: the top bar with a sidebar-toggle button (mobile), the page title and today's
  date, a role chip ("HR / Admin" or "Employee"), and a user dropdown (email + logout).
- In **public** mode: the marketing navbar (Home / Features / How it works, *HR Login*,
  *Employee Login*, and a *Register* dropdown linking to both registration pages).

### 11.5 `assets/css/style.css`

One custom stylesheet layered on top of Bootstrap 5, defining the whole design system,
including (among many others): `.app-shell`, `.app-sidebar`, `.sidebar-link`, `.app-topbar`,
`.page-head`, `.card-soft`, `.stat-card` (+ `.stat-icon` colour variants `c2`–`c4`),
`.badge-soft` (+ `bg-*`), `.emp-cell` / `.avatar`, `.today-card`, `.today-times`, `.chip`,
`.info-list`, `.filter-bar`, `.table-wrap`, `.table-empty`, `.empty-state`, `.btn-brand` /
`.btn-outline-brand`, `.hero` / `.hero-stats` / `.float-card`, `.feature-card`, `.role-card`,
`.step-card`, `.cta-band`, `.mini-stat`, `.score-tag`, `.rank-card` (+ `.rank-1`, `.rank-badge`,
`.rank-crown`), `.feedback-row`, and `.progress` / `.progress-bar` styling.

### 11.6 `assets/js/script.js`

Pure vanilla JavaScript, initialised on `DOMContentLoaded`:

| Function | Responsibility |
|---|---|
| `initSidebar()` | Mobile sidebar open/close + backdrop; closes on link click below 992px. |
| `initPasswordToggles()` | Show/hide password fields via `[data-pw-toggle]`. |
| `initAutoDismissAlerts()` | Auto-dismisses success/info alerts after 5 seconds. |
| `initTableFilters()` | Client-side table search + filter using the `[data-table-tools]` contract (`[data-table-search]`, `[data-table-filter="field"]`, row `data-search` / `data-<field>`). |
| `initConfirmForms()` | Adds a `confirm()` prompt to `form[data-confirm]` (e.g. deleting a task). |
| `initClock()` | Live clock for `[data-clock]` elements (updates every second). |
| `initCharts()` | Renders every chart declared in `window.HRMS_CHARTS` (`{ id, config }`). |

### 11.7 Charts inventory

| Page | Canvas ID | Type | Shows |
|---|---|---|---|
| `hr/dashboard.php` | `hrAttendanceBar` | Stacked bar | Days attended vs absent per employee. |
| `hr/dashboard.php` | `hrAttendanceDoughnut` | Doughnut | Present / Half Day / Absent organisation-wide. |
| `employee/dashboard.php` | `empMonthDoughnut` | Doughnut | This month's Present / Half / Absent. |
| `employee/dashboard.php` | `empHoursLine` | Line | Daily working hours (last 14 days). |
| `hr/review.php` | `reviewDetailChart` | Doughnut | Selected employee's 40% / 60% / Missed split. |
| `hr/review.php` | `reviewTop3Chart` | Bar | Top-3 overall performance comparison. |

---

## 12. Security Features Summary

| Feature | Implementation |
|---|---|
| Password storage | `password_hash()` (bcrypt) — no plain-text passwords. |
| Login verification | `password_verify()`, with email-format and role checks per login page. |
| Session security | `session_regenerate_id(true)` on login/logout (anti session-fixation). |
| Access control | `require_role('hr' | 'employee')` on every protected page. |
| HR registration | Protected by a **secret registration code** compared with `hash_equals()`. |
| CSRF protection | Session token + `csrf_field()` in every form + `verify_csrf()` (HTTP 419 on failure, using timing-safe `hash_equals`). |
| SQL injection | All queries use **PDO prepared statements** with bound parameters; emulation disabled. |
| XSS | All output passed through `e()` (`htmlspecialchars`, `ENT_QUOTES`). |
| Input hygiene | `clean()` strips control characters; explicit type/format validation per field. |
| Data isolation | Employee queries are always scoped by `employee_id = $user['id']`; HR attendance is read-only. |
| Safe deletes | Bulk deletes/cascades rely on foreign-key `ON DELETE CASCADE`; UI requires `data-confirm`. |
| Non-destructive upgrade | `ensure_schema()` only ever *adds* missing tables/columns. |

---

## 13. How to Install & Run

1. **Start MySQL** (XAMPP / WAMP / Laragon control panel, or the `mysqld` service).
2. **Import the database** — either via phpMyAdmin's *Import* tab, or from the CLI:
   ```
   mysql -u root -p < database.sql
   ```
   This creates `hrms_db`, all five tables, and the demo data (6 users).
3. **Check the credentials** in `config/database.php` — the defaults are
   `host 127.0.0.1`, user `root`, empty password (typical for XAMPP/WAMP).
4. **Open the project** in a browser:
   ```
   http://localhost/HRM/index.php
   ```
5. **Log in with a demo account** (password `password123` for all):
   - HR: `hr@hrms.test` (HR-0001)
   - Employee: e.g. `ramesh.thapa@hrms.test` (EMP-0001)

### Configuration constants (`config/database.php`)

| Constant | Default | Meaning |
|---|---|---|
| `DB_HOST` / `DB_NAME` / `DB_USER` / `DB_PASS` / `DB_CHARSET` | `127.0.0.1` / `hrms_db` / `root` / *(empty)* / `utf8mb4` | Database connection. |
| `APP_NAME` | `HRMS` | Application name. |
| `APP_TAGLINE` | `Human Resource Management System` | Sub-title. |
| `APP_TIMEZONE` | `Asia/Kathmandu` | Application timezone. |
| `HR_REGISTRATION_CODE` | `HRMS-HR-2026` | Secret code required to register an HR account. |
| `FULL_DAY_HOURS` | `8` | Hours at/above which a day counts as `Present` (otherwise `Half Day`). |
| `REVIEW_PERIOD_DAYS` | `30` | Performance review window length (days). |
| `REVIEW_WORKING_DAYS` | `26` | Assumed working days within the review window. |
| `DTR_WEEKLY_WEIGHT` | `6` | Daily units a completed Weekly task contributes to the DTR score. |

---

*End of report.*
