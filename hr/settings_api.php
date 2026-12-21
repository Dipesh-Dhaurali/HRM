<?php
/**
 * HR Settings - AJAX/JSON endpoint.
 *
 * A single dispatcher that handles every CRUD request made by hr/settings.php.
 * Requests are routed by the ?action= query parameter and always answer with
 * JSON so the page can update itself without a full reload.
 *
 *   GET  ?action=company.get        -> the company profile + rendered card
 *   POST ?action=company.save       -> create/update the single profile row
 *   POST ?action=company.removeLogo -> delete the stored logo
 *   ...  leave.*  policy.*  department.*  designation.*  schedule.*  holiday.*
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/settings_render.php';

header('Content-Type: application/json; charset=utf-8');

/* ----------------------------- Helpers ----------------------------- */

function api_out(array $payload, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function api_ok(array $extra = []): void
{
    api_out(['ok' => true] + $extra);
}

function api_fail(string $message, int $code = 400): void
{
    api_out(['ok' => false, 'message' => $message], $code);
}

/** True when the PDO exception is a duplicate-key (unique) violation. */
function is_duplicate_error(PDOException $e): bool
{
    return ($e->errorInfo[1] ?? null) === 1062;
}

/** Validates and stores an uploaded company logo. Returns [path|null, error|null]. */
function settings_handle_logo(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if (!isset($file['error']) || is_array($file['error'])) {
        return [null, 'Invalid upload request.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'The logo could not be uploaded. Please try again.'];
    }
    if ($file['size'] > UPLOAD_MAX_LOGO_KB * 1024) {
        return [null, 'The logo must be smaller than ' . UPLOAD_MAX_LOGO_KB . ' KB.'];
    }

    // Verify the file is a real image, not just named like one.
    $info = @getimagesize($file['tmp_name']);
    if ($info === false) {
        return [null, 'The uploaded file is not a valid image.'];
    }

    $allowed = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_GIF  => 'gif',
        IMAGETYPE_WEBP => 'webp',
    ];
    if (!isset($allowed[$info[2]])) {
        return [null, 'Only JPG, PNG, GIF or WEBP images are allowed.'];
    }

    $dir = dirname(__DIR__) . '/' . COMPANY_UPLOAD_DIR;
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return [null, 'The upload folder could not be created.'];
    }

    $name = 'company_' . bin2hex(random_bytes(8)) . '.' . $allowed[$info[2]];

    if (!@move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return [null, 'The logo could not be saved.'];
    }

    return [COMPANY_UPLOAD_DIR . '/' . $name, null];
}

/** Removes a logo file, but only if it lives inside the company upload folder. */
function settings_delete_logo_file(?string $path): void
{
    if ($path === null || $path === '') {
        return;
    }

    $base = realpath(dirname(__DIR__) . '/' . COMPANY_UPLOAD_DIR);
    $real = realpath(dirname(__DIR__) . '/' . ltrim($path, '/'));

    if ($base && $real && str_starts_with($real, $base) && is_file($real)) {
        @unlink($real);
    }
}

/* --------------------- List renderers (for AJAX) --------------------- */

function settings_leave_html(PDO $pdo): string
{
    $rows = $pdo->query('SELECT * FROM leave_policies ORDER BY is_active DESC, policy_name ASC')->fetchAll();
    return settings_leave_rows($rows);
}

function settings_policy_html(PDO $pdo): string
{
    $rows = $pdo->query('SELECT * FROM company_policies ORDER BY is_active DESC, title ASC')->fetchAll();
    return settings_policy_rows($rows);
}

function settings_department_html(PDO $pdo): string
{
    $rows = $pdo->query('SELECT * FROM departments ORDER BY name ASC')->fetchAll();
    return settings_name_rows($rows, 'department', 'No departments yet.');
}

function settings_designation_html(PDO $pdo): string
{
    $rows = $pdo->query('SELECT * FROM designations ORDER BY name ASC')->fetchAll();
    return settings_name_rows($rows, 'designation', 'No designations yet.');
}

function settings_holiday_html(PDO $pdo): string
{
    $rows = $pdo->query('SELECT * FROM holidays ORDER BY holiday_date ASC, id ASC')->fetchAll();
    return settings_holiday_rows($rows);
}

/* --------------------------- Access control --------------------------- */

$user = current_user();
if (!$user || $user['role'] !== 'hr') {
    api_fail('Unauthorized. HR access is required.', 403);
}

$action = get('action');

// Every mutating request must carry a valid CSRF token.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || $token === '' || !hash_equals(csrf_token(), $token)) {
        api_fail('Your session has expired. Please refresh the page and try again.', 419);
    }
}

/* ------------------------------ Routing ------------------------------ */

try {
    switch ($action) {

        /* --------------------------- Company --------------------------- */
        case 'company.get': {
            $profile = $pdo->query('SELECT * FROM company_profile WHERE id = 1')->fetch() ?: null;
            api_ok(['profile' => $profile, 'html' => settings_company_card($profile)]);
        }

        case 'company.save': {
            $name = trim(post('company_name'));
            if ($name === '') {
                api_fail('Company name is required.');
            }
            if (mb_strlen($name) > 150) {
                api_fail('Company name must be 150 characters or fewer.');
            }

            $email = trim(post('email'));
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                api_fail('Please enter a valid email address.');
            }

            $website = trim(post('website'));
            if (mb_strlen($website) > 150) {
                api_fail('Website must be 150 characters or fewer.');
            }

            $address = mb_substr(trim(post('address')), 0, 255);
            $contact = mb_substr(trim(post('contact_number')), 0, 30);

            $current  = $pdo->query('SELECT * FROM company_profile WHERE id = 1')->fetch() ?: null;
            $logoPath = $current['logo_path'] ?? null;

            [$newLogo, $logoError] = settings_handle_logo($_FILES['logo'] ?? []);
            if ($logoError !== null) {
                api_fail($logoError);
            }
            if ($newLogo !== null) {
                // Remove the previous logo only after the new one is saved.
                if (($current['logo_path'] ?? null) !== null) {
                    settings_delete_logo_file($current['logo_path']);
                }
                $logoPath = $newLogo;
            }

            $params = [
                ':name'    => $name,
                ':logo'    => $logoPath,
                ':address' => $address !== '' ? $address : null,
                ':contact' => $contact !== '' ? $contact : null,
                ':email'   => $email !== '' ? $email : null,
                ':website' => $website !== '' ? $website : null,
            ];

            if ($current) {
                $stmt = $pdo->prepare(
                    'UPDATE company_profile
                        SET company_name = :name, logo_path = :logo, address = :address,
                            contact_number = :contact, email = :email, website = :website
                      WHERE id = 1'
                );
                $stmt->execute($params);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO company_profile (id, company_name, logo_path, address, contact_number, email, website)
                     VALUES (1, :name, :logo, :address, :contact, :email, :website)'
                );
                $stmt->execute($params);
            }

            $profile = $pdo->query('SELECT * FROM company_profile WHERE id = 1')->fetch() ?: null;
            api_ok(['message' => 'Company profile updated.', 'html' => settings_company_card($profile)]);
        }

        case 'company.removeLogo': {
            $current = $pdo->query('SELECT * FROM company_profile WHERE id = 1')->fetch() ?: null;
            if ($current && !empty($current['logo_path'])) {
                settings_delete_logo_file($current['logo_path']);
                $pdo->exec('UPDATE company_profile SET logo_path = NULL WHERE id = 1');
            }
            $profile = $pdo->query('SELECT * FROM company_profile WHERE id = 1')->fetch() ?: null;
            api_ok(['message' => 'Company logo removed.', 'html' => settings_company_card($profile)]);
        }

        /* ------------------------ Leave policies ----------------------- */
        case 'leave.save': {
            $types = ['Sick Leave', 'Casual Leave', 'Annual Leave', 'Other'];

            $id     = (int) post('id');
            $policy = trim(post('policy_name'));
            $type   = post('leave_type');
            $days   = (int) post('total_days');
            $desc   = mb_substr(trim(post('description')), 0, 1000);

            if ($policy === '') {
                api_fail('Policy name is required.');
            }
            if (mb_strlen($policy) > 120) {
                api_fail('Policy name must be 120 characters or fewer.');
            }
            if (!in_array($type, $types, true)) {
                api_fail('Please choose a valid leave type.');
            }
            if ($days < 0 || $days > 365) {
                api_fail('Total days must be between 0 and 365.');
            }

            $params = [
                ':policy'  => $policy,
                ':type'    => $type,
                ':days'    => $days,
                ':desc'    => $desc !== '' ? $desc : null,
                ':paid'    => isset($_POST['is_paid']) ? 1 : 0,
                ':carry'   => isset($_POST['carry_forward']) ? 1 : 0,
                ':active'  => isset($_POST['is_active']) ? 1 : 0,
            ];

            try {
                if ($id > 0) {
                    $params[':id'] = $id;
                    $stmt = $pdo->prepare(
                        'UPDATE leave_policies
                            SET policy_name = :policy, leave_type = :type, total_days = :days,
                                description = :desc, is_paid = :paid, carry_forward = :carry,
                                is_active = :active
                          WHERE id = :id'
                    );
                    $stmt->execute($params);
                    $message = 'Leave policy updated.';
                } else {
                    $params[':creator'] = $user['id'];
                    $stmt = $pdo->prepare(
                        'INSERT INTO leave_policies
                            (policy_name, leave_type, total_days, description, is_paid, carry_forward, is_active, created_by)
                         VALUES (:policy, :type, :days, :desc, :paid, :carry, :active, :creator)'
                    );
                    $stmt->execute($params);
                    $message = 'Leave policy created.';
                }
            } catch (PDOException $e) {
                if (is_duplicate_error($e)) {
                    api_fail('A leave policy with this name already exists.');
                }
                throw $e;
            }

            api_ok(['message' => $message, 'html' => settings_leave_html($pdo)]);
        }

        case 'leave.delete': {
            $id = (int) post('id');
            if ($id < 1) {
                api_fail('Invalid leave policy.');
            }
            $stmt = $pdo->prepare('DELETE FROM leave_policies WHERE id = :id');
            $stmt->execute([':id' => $id]);
            api_ok(['message' => 'Leave policy deleted.', 'html' => settings_leave_html($pdo)]);
        }

        /* ----------------------- Company policies ---------------------- */
        case 'policy.save': {
            $id       = (int) post('id');
            $title    = trim(post('title'));
            $category = mb_substr(trim(post('category')), 0, 80);
            $content  = mb_substr(trim(post('content')), 0, 5000);
            $date     = trim(post('effective_date'));

            if ($title === '') {
                api_fail('Policy title is required.');
            }
            if (mb_strlen($title) > 150) {
                api_fail('Policy title must be 150 characters or fewer.');
            }
            if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                api_fail('Please choose a valid effective date.');
            }

            $params = [
                ':title'    => $title,
                ':category' => $category !== '' ? $category : null,
                ':content'  => $content !== '' ? $content : null,
                ':date'     => $date !== '' ? $date : null,
                ':active'   => isset($_POST['is_active']) ? 1 : 0,
            ];

            if ($id > 0) {
                $params[':id'] = $id;
                $stmt = $pdo->prepare(
                    'UPDATE company_policies
                        SET title = :title, category = :category, content = :content,
                            effective_date = :date, is_active = :active
                      WHERE id = :id'
                );
                $stmt->execute($params);
                $message = 'Company policy updated.';
            } else {
                $params[':creator'] = $user['id'];
                $stmt = $pdo->prepare(
                    'INSERT INTO company_policies
                        (title, category, content, effective_date, is_active, created_by)
                     VALUES (:title, :category, :content, :date, :active, :creator)'
                );
                $stmt->execute($params);
                $message = 'Company policy created.';
            }

            api_ok(['message' => $message, 'html' => settings_policy_html($pdo)]);
        }

        case 'policy.delete': {
            $id = (int) post('id');
            if ($id < 1) {
                api_fail('Invalid policy.');
            }
            $stmt = $pdo->prepare('DELETE FROM company_policies WHERE id = :id');
            $stmt->execute([':id' => $id]);
            api_ok(['message' => 'Company policy deleted.', 'html' => settings_policy_html($pdo)]);
        }

        /* ---------------- Departments & designations ------------------- */
        case 'department.save':
        case 'designation.save': {
            $isDepartment = $action === 'department.save';
            $table        = $isDepartment ? 'departments' : 'designations';
            $label        = $isDepartment ? 'Department' : 'Designation';
            $endpoint     = $isDepartment ? 'department' : 'designation';

            $id   = (int) post('id');
            $name = trim(post('name'));

            if ($name === '') {
                api_fail($label . ' name is required.');
            }
            if (mb_strlen($name) > 100) {
                api_fail($label . ' name must be 100 characters or fewer.');
            }

            try {
                if ($id > 0) {
                    $stmt = $pdo->prepare("UPDATE {$table} SET name = :name WHERE id = :id");
                    $stmt->execute([':name' => $name, ':id' => $id]);
                    $message = $label . ' updated.';
                } else {
                    $stmt = $pdo->prepare("INSERT INTO {$table} (name) VALUES (:name)");
                    $stmt->execute([':name' => $name]);
                    $message = $label . ' added.';
                }
            } catch (PDOException $e) {
                if (is_duplicate_error($e)) {
                    api_fail('This ' . strtolower($label) . ' already exists.');
                }
                throw $e;
            }

            $html = $isDepartment ? settings_department_html($pdo) : settings_designation_html($pdo);
            api_ok(['message' => $message, 'html' => $html, 'endpoint' => $endpoint]);
        }

        case 'department.delete':
        case 'designation.delete': {
            $isDepartment = $action === 'department.delete';
            $table        = $isDepartment ? 'departments' : 'designations';

            $id = (int) post('id');
            if ($id < 1) {
                api_fail('Invalid record.');
            }
            $stmt = $pdo->prepare("DELETE FROM {$table} WHERE id = :id");
            $stmt->execute([':id' => $id]);

            $html = $isDepartment ? settings_department_html($pdo) : settings_designation_html($pdo);
            api_ok([
                'message'  => ($isDepartment ? 'Department' : 'Designation') . ' deleted.',
                'html'     => $html,
                'endpoint' => $isDepartment ? 'department' : 'designation',
            ]);
        }

        /* ------------------------ Work schedule ------------------------ */
        case 'schedule.get': {
            $schedule = $pdo->query('SELECT * FROM work_schedule WHERE id = 1')->fetch() ?: null;
            api_ok(['schedule' => $schedule]);
        }

        case 'schedule.save': {
            $raw   = $_POST['working_days'] ?? [];
            $days  = [];
            if (is_array($raw)) {
                foreach ($raw as $day) {
                    $day = (int) $day;
                    if ($day >= 1 && $day <= 7 && !in_array($day, $days, true)) {
                        $days[] = $day;
                    }
                }
            }
            sort($days);

            if (!$days) {
                api_fail('Please select at least one working day.');
            }

            $open  = trim(post('office_open_time'));
            $close = trim(post('office_close_time'));
            $timeRe = '/^\d{2}:\d{2}$/';

            if (!preg_match($timeRe, $open) || !preg_match($timeRe, $close)) {
                api_fail('Please enter valid office opening and closing times.');
            }
            if ($open >= $close) {
                api_fail('The closing time must be later than the opening time.');
            }

            $params = [
                ':days'  => implode(',', $days),
                ':open'  => $open . ':00',
                ':close' => $close . ':00',
            ];

            $exists = (bool) $pdo->query('SELECT id FROM work_schedule WHERE id = 1')->fetch();
            if ($exists) {
                $stmt = $pdo->prepare(
                    'UPDATE work_schedule SET working_days = :days, office_open_time = :open, office_close_time = :close WHERE id = 1'
                );
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO work_schedule (id, working_days, office_open_time, office_close_time)
                     VALUES (1, :days, :open, :close)'
                );
            }
            $stmt->execute($params);

            api_ok(['message' => 'Working schedule saved.']);
        }

        /* --------------------------- Holidays -------------------------- */
        case 'holiday.save': {
            $id    = (int) post('id');
            $date  = trim(post('holiday_date'));
            $title = trim(post('title'));
            $desc  = mb_substr(trim(post('description')), 0, 1000);

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                api_fail('Please choose a valid holiday date.');
            }
            if ($title === '') {
                api_fail('Holiday title is required.');
            }
            if (mb_strlen($title) > 150) {
                api_fail('Holiday title must be 150 characters or fewer.');
            }

            $params = [
                ':date' => $date,
                ':title' => $title,
                ':desc' => $desc !== '' ? $desc : null,
            ];

            if ($id > 0) {
                $params[':id'] = $id;
                $stmt = $pdo->prepare(
                    'UPDATE holidays SET holiday_date = :date, title = :title, description = :desc WHERE id = :id'
                );
                $stmt->execute($params);
                $message = 'Holiday updated.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO holidays (holiday_date, title, description) VALUES (:date, :title, :desc)'
                );
                $stmt->execute($params);
                $message = 'Holiday added.';
            }

            api_ok(['message' => $message, 'html' => settings_holiday_html($pdo)]);
        }

        case 'holiday.delete': {
            $id = (int) post('id');
            if ($id < 1) {
                api_fail('Invalid holiday.');
            }
            $stmt = $pdo->prepare('DELETE FROM holidays WHERE id = :id');
            $stmt->execute([':id' => $id]);
            api_ok(['message' => 'Holiday deleted.', 'html' => settings_holiday_html($pdo)]);
        }

        default:
            api_fail('Unknown action.', 404);
    }
} catch (PDOException $e) {
    api_fail('A database error occurred. Please try again.', 500);
}
