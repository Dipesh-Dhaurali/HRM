<?php
/**
 * HR / Admin registration - protected by a configurable registration code.
 */
require_once __DIR__ . '/../includes/functions.php';

if (is_logged_in()) {
    redirect(dashboard_page((string) user_role()));
}

$errors = [];
$form   = ['name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $form['name']  = post('name');
    $form['email'] = strtolower(post('email'));
    $password      = (string) ($_POST['password'] ?? '');
    $confirm       = (string) ($_POST['confirm_password'] ?? '');
    $hr_code       = post('hr_code');

    if (mb_strlen($form['name']) < 3) {
        $errors[] = 'Full name must contain at least 3 characters.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Password and confirm password do not match.';
    }
    if ($hr_code === '' || !hash_equals(HR_REGISTRATION_CODE, $hr_code)) {
        $errors[] = 'Invalid HR registration code. HR accounts can only be created by authorised staff.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
        $stmt->execute([$form['email']]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'That email address is already registered. Please log in instead.';
        }
    }

    if (!$errors) {
        try {
            $user_id = generate_user_id('hr');

            $stmt = $pdo->prepare(
                'INSERT INTO users (user_id, name, email, phone, department, password, role)
                 VALUES (:user_id, :name, :email, NULL, :department, :password, :role)'
            );
            $stmt->execute([
                ':user_id'    => $user_id,
                ':name'       => $form['name'],
                ':email'      => $form['email'],
                ':department' => 'Human Resources',
                ':password'   => password_hash($password, PASSWORD_DEFAULT),
                ':role'       => 'hr',
            ]);

            set_flash('success', 'HR account created successfully. Your HR ID is ' . $user_id . '. You can now log in.');
            redirect('auth/login_hr.php');
        } catch (PDOException $e) {
            $errors[] = 'Registration failed because of a database error. Please try again.';
        }
    }
}

$page_title = 'HR Registration';
$layout     = 'public';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrap">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="auth-card">
                    <div class="auth-head">
                        <span class="brand-mark"><i class="bi bi-shield-check"></i></span>
                        <span class="role-pill hr"><i class="bi bi-shield-check"></i> HR / Admin</span>
                        <h1 class="mt-3">Create HR Account</h1>
                        <p>A valid HR registration code is required to continue.</p>
                    </div>

                    <?= render_errors($errors) ?>

                    <form method="post" action="<?= e(url('auth/register_hr.php')) ?>" novalidate>
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label class="form-label" for="name">Full name</label>
                            <input type="text" class="form-control" id="name" name="name"
                                   value="<?= e($form['name']) ?>" placeholder="e.g. Anita Sharma" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="email">Email address</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= e($form['email']) ?>" placeholder="hr@company.com" required>
                        </div>

                        <div class="row">
                            <div class="col-sm-6 mb-3">
                                <label class="form-label" for="password">Password</label>
                                <input type="password" class="form-control" id="password" name="password"
                                       placeholder="Min. 6 characters" required>
                            </div>
                            <div class="col-sm-6 mb-3">
                                <label class="form-label" for="confirm_password">Confirm password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                       placeholder="Repeat password" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="hr_code">HR registration code</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-key-fill"></i></span>
                                <input type="password" class="form-control" id="hr_code" name="hr_code"
                                       placeholder="Provided by the system administrator" required>
                                <button class="btn btn-outline-secondary pw-toggle" type="button"
                                        data-pw-toggle="#hr_code" aria-label="Show code"><i class="bi bi-eye"></i></button>
                            </div>
                            <div class="form-text">The registration code is configured in <code>config/database.php</code>.</div>
                        </div>

                        <button type="submit" class="btn btn-brand w-100 btn-lg">
                            <i class="bi bi-person-plus me-2"></i>Register HR account
                        </button>
                    </form>

                    <p class="auth-switch mb-0">
                        Already registered?
                        <a href="<?= e(url('auth/login_hr.php')) ?>" class="fw-semibold">Login as HR</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
