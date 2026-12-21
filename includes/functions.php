<?php
/**
 * HRMS - Global helpers
 *
 * Loads the database connection, starts the session and provides the shared
 * security / authentication / formatting helpers used across the project.
 */

require_once __DIR__ . '/../config/database.php';

date_default_timezone_set(APP_TIMEZONE);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* =========================================================
 * URL helpers
 * ======================================================= */

/**
 * Returns the application base path (e.g. "" for http://localhost/hrms or "/HRM" for a sub-folder).
 */
function app_base(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));

    foreach (['/auth', '/hr', '/employee'] as $sub) {
        if ($dir === $sub) {
            $dir = '';
            break;
        }
        if (str_ends_with($dir, $sub)) {
            $dir = substr($dir, 0, -strlen($sub));
            break;
        }
    }

    return rtrim($dir, '/');
}

/** Builds an absolute application URL from a relative path. */
function url(string $path = ''): string
{
    return app_base() . '/' . ltrim($path, '/');
}

/**
 * Builds a URL for a local asset (css/js) with a cache-busting version based
 * on the file's modified time, so browsers always load the latest copy.
 */
function asset_url(string $path): string
{
    $file = dirname(__DIR__) . '/' . ltrim($path, '/');
    $ver  = is_file($file) ? (string) filemtime($file) : '1';

    return url($path) . '?v=' . $ver;
}

/**
 * Resolves a stored upload path (e.g. the company logo) to a public URL.
 * Returns null when the path is empty or the file no longer exists, so the
 * view can fall back to a placeholder.
 */
function upload_url(?string $path): ?string
{
    if ($path === null || $path === '') {
        return null;
    }

    $file = dirname(__DIR__) . '/' . ltrim($path, '/');

    return is_file($file) ? asset_url($path) : null;
}

/** Sends a redirect response and stops the script. */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/* =========================================================
 * Output helpers
 * ======================================================= */

/** Escapes a value for safe HTML output (XSS protection). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Trims and strips control characters from user input. */
function clean(?string $value): string
{
    return trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string) $value));
}

/** Returns a POST value as a clean string. */
function post(string $key, string $default = ''): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? clean($_POST[$key]) : $default;
}

/** Returns a GET value as a clean string. */
function get(string $key, string $default = ''): string
{
    return isset($_GET[$key]) && is_string($_GET[$key]) ? clean($_GET[$key]) : $default;
}

/* =========================================================
 * CSRF protection
 * ======================================================= */

/** Returns (and lazily creates) the CSRF token for the current session. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/** Hidden CSRF input for forms. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Validates the CSRF token of the current POST request. */
function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || $token === '' || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        die(
            '<div style="font-family:system-ui,Segoe UI,Arial;max-width:560px;margin:60px auto;padding:24px;'
            . 'border:1px solid #fed7aa;background:#fff7ed;color:#7c2d12;border-radius:12px">'
            . '<h2 style="margin-top:0">Session expired</h2>'
            . '<p>The security token is invalid or has expired. Please go back and submit the form again.</p>'
            . '<p><a href="' . e(url('index.php')) . '">Return to home</a></p></div>'
        );
    }
}

/* =========================================================
 * Flash messages
 * ======================================================= */

/** Queues a flash message that is displayed on the next page load. */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Returns and clears all queued flash messages. */
function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return is_array($flashes) ? $flashes : [];
}

/** Renders all queued flash messages as Bootstrap alerts. */
function render_flashes(): string
{
    $icons = [
        'success' => 'check-circle-fill',
        'danger'  => 'exclamation-octagon-fill',
        'warning' => 'exclamation-triangle-fill',
        'info'    => 'info-circle-fill',
    ];

    $html = '';
    foreach (get_flashes() as $flash) {
        $type = array_key_exists($flash['type'], $icons) ? $flash['type'] : 'info';
        $html .= '<div class="alert alert-' . $type . ' alert-dismissible fade show app-alert" role="alert">'
            . '<i class="bi bi-' . $icons[$type] . ' me-2"></i>'
            . '<span>' . e($flash['message']) . '</span>'
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
            . '</div>';
    }

    return $html;
}

/** Renders a list of validation errors as one alert box. */
function render_errors(array $errors): string
{
    if (!$errors) {
        return '';
    }

    $html = '<div class="alert alert-danger app-alert" role="alert">'
        . '<div class="fw-semibold mb-1"><i class="bi bi-exclamation-octagon-fill me-2"></i>Please fix the following:</div><ul class="mb-0 ps-4">';
    foreach ($errors as $error) {
        $html .= '<li>' . e($error) . '</li>';
    }

    return $html . '</ul></div>';
}

/* =========================================================
 * Authentication
 * ======================================================= */

/** Returns the currently logged in user (from session) or null. */
function current_user(): ?array
{
    global $pdo;

    static $cached = false;
    static $user = null;

    if ($cached) {
        return $user;
    }
    $cached = true;

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $found = $stmt->fetch();

    if (!$found) {
        $_SESSION = [];
        session_destroy();
        return null;
    }

    $user = $found;

    return $user;
}

/** True when a user is signed in. */
function is_logged_in(): bool
{
    return current_user() !== null;
}

/** Returns the role ("hr" / "employee") of the logged in user, or "" for guests. */
function user_role(): string
{
    $user = current_user();

    return $user['role'] ?? '';
}

/** Returns the login page of a given role. */
function login_page(string $role): string
{
    return $role === 'hr' ? 'auth/login_hr.php' : 'auth/login_employee.php';
}

/** Returns the dashboard page of a given role. */
function dashboard_page(string $role): string
{
    return $role === 'hr' ? 'hr/dashboard.php' : 'employee/dashboard.php';
}

/**
 * Guards a page so only authenticated users with the given role can open it.
 * Returns the current user record on success, redirects otherwise.
 */
function require_role(string $role): array
{
    $user = current_user();

    if (!$user) {
        set_flash('warning', 'Please log in to continue.');
        redirect(login_page($role));
    }

    if ($user['role'] !== $role) {
        set_flash('danger', 'Access denied. You are not authorised to open that page.');
        redirect(dashboard_page($user['role']));
    }

    return $user;
}

/** Signs a user in: regenerates the session id and stores the user id. */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_role'] = $user['role'];
}

/** Generates the next unique user_id (HR-0001 / EMP-0001) for a role. */
function generate_user_id(string $role): string
{
    global $pdo;

    $prefix = $role === 'hr' ? 'HR' : 'EMP';

    $stmt = $pdo->prepare('SELECT user_id FROM users WHERE role = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$role]);
    $last = $stmt->fetchColumn();

    $next = 1;
    if ($last && preg_match('/(\d+)$/', (string) $last, $matches)) {
        $next = (int) $matches[1] + 1;
    }

    $check = $pdo->prepare('SELECT COUNT(*) FROM users WHERE user_id = ?');

    do {
        $candidate = $prefix . '-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        $check->execute([$candidate]);
        $exists = (int) $check->fetchColumn() > 0;
        $next++;
    } while ($exists);

    return $candidate;
}

/* =========================================================
 * Formatting helpers
 * ======================================================= */

function format_date(?string $date): string
{
    return $date ? date('d M Y', strtotime($date)) : '--';
}

function format_time(?string $time): string
{
    return $time ? date('h:i A', strtotime($time)) : '--';
}

function format_hours($hours): string
{
    return $hours !== null && $hours !== '' ? number_format((float) $hours, 2) . ' hrs' : '--';
}

/** Badge class for an attendance status. */
function attendance_badge(?string $status): string
{
    $map = [
        'Present'  => 'success',
        'Half Day' => 'warning',
        'Absent'   => 'danger',
    ];

    return $map[$status] ?? 'secondary';
}

/** Badge class for a leave application status. */
function leave_badge(?string $status): string
{
    $map = [
        'Pending'  => 'warning',
        'Approved' => 'success',
        'Rejected' => 'danger',
    ];

    return $map[$status] ?? 'secondary';
}

/** Badge class for a Daily Task Report task status. */
function task_badge(?string $status): string
{
    $map = [
        'Pending'    => 'warning',
        'Completed'  => 'success',
        'Incomplete' => 'danger',
    ];

    return $map[$status] ?? 'secondary';
}

/** Calculates worked hours between two times (H:i:s) on the same day. */
function calculate_hours(string $checkIn, string $checkOut, string $date): float
{
    $in  = strtotime($date . ' ' . $checkIn);
    $out = strtotime($date . ' ' . $checkOut);

    if (!$in || !$out || $out < $in) {
        return 0.0;
    }

    return round(($out - $in) / 3600, 2);
}

/** Human readable size of the worked day, based on the configurable threshold. */
function hours_label($hours): string
{
    if ($hours === null || $hours === '') {
        return '<span class="text-muted">In progress</span>';
    }

    return format_hours($hours);
}

/* =========================================================
 * HR Settings - dynamic configuration
 *
 * These helpers read the optional HR Settings records and always fall back to
 * the built-in defaults, so the application keeps working exactly as before
 * whenever the settings tables are missing, empty or invalid.
 * ======================================================= */

/** Built-in leave types, used when no active leave policy is configured. */
function default_leave_types(): array
{
    return ['Sick Leave', 'Casual Leave', 'Annual Leave', 'Other'];
}

/**
 * Active leave policies from HR Settings. Returns an empty array (not an
 * error) when the table is missing or has no active rows.
 */
function leave_policies(): array
{
    global $pdo;

    try {
        return $pdo->query('SELECT * FROM leave_policies WHERE is_active = 1 ORDER BY policy_name ASC')->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * Leave types offered to employees / HR, driven by the active leave policies.
 * Falls back to the built-in list when none are configured.
 */
function leave_types(): array
{
    $types = [];
    foreach (leave_policies() as $policy) {
        $type = trim((string) ($policy['leave_type'] ?? ''));
        if ($type !== '') {
            $types[$type] = true;
        }
    }

    return $types ? array_keys($types) : default_leave_types();
}

/**
 * Leave types offered inside the HR policy modal. Always includes the built-in
 * list so HR can still create a policy for any base type, plus any custom
 * types already in use.
 */
function leave_type_options(): array
{
    return array_values(array_unique(array_merge(default_leave_types(), leave_types())));
}

/**
 * Current work schedule. Falls back to Monday - Friday, 09:00 - 17:00 when no
 * schedule is configured.
 */
function work_schedule(): array
{
    global $pdo;

    try {
        $row = $pdo->query('SELECT * FROM work_schedule WHERE id = 1')->fetch() ?: [];
    } catch (Throwable $e) {
        $row = [];
    }

    $days = array_values(array_filter(
        array_map('intval', explode(',', (string) ($row['working_days'] ?? ''))),
        static fn(int $d): bool => $d >= 1 && $d <= 7
    ));
    if (!$days) {
        $days = [1, 2, 3, 4, 5];
    }

    $open  = (string) ($row['office_open_time'] ?? '');
    $close = (string) ($row['office_close_time'] ?? '');

    return [
        'days'  => $days,
        'open'  => $open !== '' ? $open : '09:00:00',
        'close' => $close !== '' ? $close : '17:00:00',
    ];
}

/**
 * Holiday dates (Y-m-d) within a date range. Returns an empty array when the
 * holidays table is missing or has no matching rows.
 */
function holiday_dates(string $start, string $end): array
{
    global $pdo;

    try {
        $stmt = $pdo->prepare('SELECT holiday_date FROM holidays WHERE holiday_date BETWEEN :s AND :e');
        $stmt->execute([':s' => $start, ':e' => $end]);

        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * Expected hours for a full working day, derived from the office open/close
 * times. Falls back to the FULL_DAY_HOURS constant when unavailable.
 */
function full_day_hours(): float
{
    $schedule = work_schedule();
    $open     = strtotime('1970-01-01 ' . $schedule['open']);
    $close    = strtotime('1970-01-01 ' . $schedule['close']);

    if ($open !== false && $close !== false && $close > $open) {
        $hours = ($close - $open) / 3600;
        if ($hours > 0) {
            return round($hours, 2);
        }
    }

    return (float) FULL_DAY_HOURS;
}

/* =========================================================
 * Attendance analytics
 * ======================================================= */

/**
 * Counts the working days between two dates (inclusive), using the HR Settings
 * work schedule and skipping configured holidays. Falls back to Monday - Friday
 * with no holidays when no schedule is configured, matching the original
 * behaviour. Used as the denominator of the attendance rate so weekends and
 * holidays do not unfairly lower an employee's figure.
 */
function working_days(string $start, string $end): int
{
    $cursor = strtotime($start);
    $last   = strtotime($end);

    if ($cursor === false || $last === false || $cursor > $last) {
        return 0;
    }

    $schedule = work_schedule();
    $holidays = holiday_dates(date('Y-m-d', $cursor), date('Y-m-d', $last));

    $days = 0;
    while ($cursor <= $last) {
        if (in_array((int) date('N', $cursor), $schedule['days'], true)
            && !in_array(date('Y-m-d', $cursor), $holidays, true)) {
            $days++;
        }
        $cursor = strtotime('+1 day', $cursor);
    }

    return $days;
}

/**
 * Attendance rate as a percentage (0 - 100).
 * A full "Present" day counts as 1 and a "Half Day" counts as 0.5.
 */
function attendance_rate(float $present_days, float $half_days, int $working_days): float
{
    if ($working_days <= 0) {
        return 0.0;
    }

    $attended = $present_days + ($half_days * 0.5);

    return min(100.0, round($attended / $working_days * 100, 1));
}

/* =========================================================
 * Performance review
 * ======================================================= */

/**
 * Daily Task Report weight of a task frequency.
 * A Weekly task is worth DTR_WEEKLY_WEIGHT daily occurrences, a Daily task 1.
 */
function dtr_weight(?string $frequency): int
{
    return $frequency === 'Weekly' ? DTR_WEEKLY_WEIGHT : 1;
}

/** Grade label for an overall performance score (0 - 100). */
function performance_grade(float $score): string
{
    if ($score >= 90) {
        return 'Excellent';
    }
    if ($score >= 80) {
        return 'Very Good';
    }
    if ($score >= 70) {
        return 'Good';
    }
    if ($score >= 60) {
        return 'Average';
    }

    return 'Needs Improvement';
}

/** Bootstrap badge colour suffix for a performance grade. */
function grade_badge(float $score): string
{
    if ($score >= 90) {
        return 'success';
    }
    if ($score >= 80) {
        return 'info';
    }
    if ($score >= 70) {
        return 'primary';
    }
    if ($score >= 60) {
        return 'warning';
    }

    return 'danger';
}

/**
 * Builds the full performance breakdown for one employee.
 *
 * Attendance (40%) + Daily Task Report (60%) = overall score (0 - 100).
 * A single source of truth so the leaderboard and the per-employee detail
 * always use identical scoring rules.
 *
 * @param array $attendance ['present' => int, 'half' => int, 'leave' => int]
 * @param array $dtr        ['total' => float, 'completed' => float, 'incomplete' => float, 'pending' => float]
 * @param int   $working_days applicable working days in the review window
 */
function performance_score(array $attendance, array $dtr, int $working_days = REVIEW_WORKING_DAYS): array
{
    $present = (float) ($attendance['present'] ?? 0);
    $half    = (float) ($attendance['half'] ?? 0);
    $leave   = (int) ($attendance['leave'] ?? 0);

    // Approved leave is excluded from the applicable days so it never penalises.
    $effective = max(1, $working_days - $leave);
    $attended  = $present + ($half * 0.5);

    $attendance_pct   = min(100.0, round($attended / $effective * 100, 1));
    $attendance_score = round($attendance_pct * 0.40, 1);

    $total     = (float) ($dtr['total'] ?? 0);
    $completed = (float) ($dtr['completed'] ?? 0);

    $dtr_pct   = $total > 0 ? min(100.0, round($completed / $total * 100, 1)) : 0.0;
    $dtr_score = round($dtr_pct * 0.60, 1);

    $overall = round($attendance_score + $dtr_score, 1);

    return [
        'working_days'     => $working_days,
        'effective_days'   => $effective,
        'present_days'     => (int) $present,
        'half_days'        => (int) $half,
        'leave_days'       => $leave,
        'absent_days'      => max(0, (int) round($effective - $attended)),
        'attendance_pct'   => $attendance_pct,
        'attendance_score' => $attendance_score,
        'dtr_total'        => round($total, 1),
        'dtr_completed'    => round($completed, 1),
        'dtr_incomplete'   => round((float) ($dtr['incomplete'] ?? 0), 1),
        'dtr_pending'      => round((float) ($dtr['pending'] ?? 0), 1),
        'dtr_pct'          => $dtr_pct,
        'dtr_score'        => $dtr_score,
        'overall'          => $overall,
        'grade'            => performance_grade($overall),
        'grade_badge'      => grade_badge($overall),
    ];
}

/* =========================================================
 * Non-destructive schema upgrade
 * ======================================================= */

/**
 * Adds the leave-review columns to an existing installation the first time
 * they are needed. Only nullable columns are added, so no existing data is
 * ever modified or deleted. Safe to run repeatedly.
 */
function ensure_schema(): void
{
    global $pdo;

    static $ran = false;
    if ($ran) {
        return;
    }
    $ran = true;

    try {
        // Daily Task Report tables. CREATE TABLE IF NOT EXISTS only ever adds
        // missing tables, so an existing installation is upgraded without
        // touching any current data.
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `tasks` (
                `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title`       VARCHAR(150) NOT NULL,
                `description` TEXT         NULL,
                `frequency`   ENUM('Daily','Weekly') NOT NULL DEFAULT 'Daily',
                `created_by`  INT UNSIGNED DEFAULT NULL,
                `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_tasks_frequency` (`frequency`),
                KEY `idx_tasks_creator` (`created_by`),
                CONSTRAINT `fk_tasks_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
                    ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `task_assignments` (
                `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `task_id`      INT UNSIGNED NOT NULL,
                `employee_id`  INT UNSIGNED NOT NULL,
                `status`       ENUM('Pending','Completed','Incomplete') NOT NULL DEFAULT 'Pending',
                `feedback`     TEXT         NULL,
                `completed_at` DATETIME     DEFAULT NULL,
                `updated_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_task_employee` (`task_id`, `employee_id`),
                KEY `idx_ta_employee` (`employee_id`),
                KEY `idx_ta_status` (`status`),
                CONSTRAINT `fk_ta_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk_ta_employee` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`)
                    ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        // HR Settings tables. Self-contained, database-driven configuration.
        // CREATE TABLE IF NOT EXISTS only adds missing tables on upgrade.
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `company_profile` (
                `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `company_name`   VARCHAR(150) NOT NULL DEFAULT '',
                `logo_path`      VARCHAR(255) DEFAULT NULL,
                `address`        VARCHAR(255) DEFAULT NULL,
                `contact_number` VARCHAR(30)  DEFAULT NULL,
                `email`          VARCHAR(150) DEFAULT NULL,
                `website`        VARCHAR(150) DEFAULT NULL,
                `updated_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `leave_policies` (
                `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `policy_name`   VARCHAR(120) NOT NULL,
                `leave_type`    VARCHAR(50)  NOT NULL,
                `total_days`    INT          NOT NULL DEFAULT 0,
                `description`   TEXT         NULL,
                `is_paid`       TINYINT(1)   NOT NULL DEFAULT 1,
                `carry_forward` TINYINT(1)   NOT NULL DEFAULT 0,
                `is_active`     TINYINT(1)   NOT NULL DEFAULT 1,
                `created_by`    INT UNSIGNED DEFAULT NULL,
                `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_leave_policy_name` (`policy_name`),
                KEY `idx_leave_policy_creator` (`created_by`),
                CONSTRAINT `fk_leave_policy_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
                    ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `company_policies` (
                `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title`          VARCHAR(150) NOT NULL,
                `category`       VARCHAR(80)  DEFAULT NULL,
                `content`        TEXT         NULL,
                `effective_date` DATE         DEFAULT NULL,
                `is_active`      TINYINT(1)   NOT NULL DEFAULT 1,
                `created_by`     INT UNSIGNED DEFAULT NULL,
                `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_company_policy_creator` (`created_by`),
                CONSTRAINT `fk_company_policy_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
                    ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `departments` (
                `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name`       VARCHAR(100) NOT NULL,
                `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_department_name` (`name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `designations` (
                `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name`       VARCHAR(100) NOT NULL,
                `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_designation_name` (`name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `work_schedule` (
                `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `working_days`      VARCHAR(30) NOT NULL DEFAULT '1,2,3,4,5',
                `office_open_time`  TIME        NOT NULL DEFAULT '09:00:00',
                `office_close_time` TIME        NOT NULL DEFAULT '17:00:00',
                `updated_at`        TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `holidays` (
                `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `holiday_date` DATE         NOT NULL,
                `title`        VARCHAR(150) NOT NULL,
                `description`  TEXT         NULL,
                `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_holiday_date` (`holiday_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        // Seed the single-row defaults only when empty, so the application keeps
        // its original behaviour until HR customises the settings.
        if ((int) $pdo->query('SELECT COUNT(*) FROM work_schedule')->fetchColumn() === 0) {
            $pdo->exec(
                "INSERT INTO `work_schedule` (`id`, `working_days`, `office_open_time`, `office_close_time`)
                 VALUES (1, '1,2,3,4,5', '09:00:00', '17:00:00')"
            );
        }

        if ((int) $pdo->query('SELECT COUNT(*) FROM leave_policies')->fetchColumn() === 0) {
            $pdo->exec(
                "INSERT INTO `leave_policies` (`policy_name`, `leave_type`, `total_days`, `description`, `is_paid`, `carry_forward`, `is_active`) VALUES
                    ('Sick Leave Policy',   'Sick Leave',   12, 'Paid sick leave for medical reasons.', 1, 0, 1),
                    ('Casual Leave Policy', 'Casual Leave', 10, 'Paid casual leave for personal matters.', 1, 0, 1),
                    ('Annual Leave Policy', 'Annual Leave', 18, 'Paid annual leave.', 1, 1, 1),
                    ('Other Leave Policy',  'Other',         0, 'Miscellaneous leave.', 0, 0, 1)"
            );
        }
    } catch (PDOException $e) {
        // Keep the application working with the existing schema.
    }

    if (!empty($_SESSION['hrms_schema_ready'])) {
        return;
    }

    try {
        $columns = $pdo->query('SHOW COLUMNS FROM leave_applications')->fetchAll(PDO::FETCH_COLUMN);

        $add = [];
        if (!in_array('reviewed_by', $columns, true)) {
            $add[] = 'ADD COLUMN reviewed_by INT UNSIGNED DEFAULT NULL';
        }
        if (!in_array('reviewed_at', $columns, true)) {
            $add[] = 'ADD COLUMN reviewed_at DATETIME DEFAULT NULL';
        }
        if (!in_array('hr_remark', $columns, true)) {
            $add[] = 'ADD COLUMN hr_remark VARCHAR(255) DEFAULT NULL';
        }

        if ($add) {
            $pdo->exec('ALTER TABLE leave_applications ' . implode(', ', $add));
        }

        $_SESSION['hrms_schema_ready'] = true;
    } catch (PDOException $e) {
        // Keep the application working with the existing schema.
    }
}

ensure_schema();
