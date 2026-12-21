<?php
/**
 * HR / Admin login
 */
require_once __DIR__ . '/../includes/functions.php';

if (is_logged_in()) {
    redirect(dashboard_page((string) user_role()));
}

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email    = strtolower(post('email'));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $errors[] = 'Invalid email or password.';
        } elseif ($user['role'] !== 'hr') {
            $errors[] = 'This account is registered as an Employee. Please use the Employee login page.';
        } else {
            login_user($user);
            set_flash('success', 'Welcome back, ' . $user['name'] . '!');
            redirect('hr/dashboard.php');
        }
    }
}

$page_title = 'HR Login';
$layout     = 'public';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrap">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="auth-card">
                    <div class="auth-head">
                        <span class="brand-mark"><i class="bi bi-shield-lock"></i></span>
                        <span class="role-pill hr"><i class="bi bi-shield-check"></i> HR / Admin</span>
                        <h1 class="mt-3">HR Login</h1>
                        <p>Sign in to view company attendance and leave records.</p>
                    </div>

                    <?= render_errors($errors) ?>

                    <form method="post" action="<?= e(url('auth/login_hr.php')) ?>" novalidate>
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label class="form-label" for="email">Email address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email"
                                       value="<?= e($email) ?>" placeholder="hr@company.com" required autofocus>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="password">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-key"></i></span>
                                <input type="password" class="form-control" id="password" name="password"
                                       placeholder="Your password" required>
                                <button class="btn btn-outline-secondary pw-toggle" type="button"
                                        data-pw-toggle="#password" aria-label="Show password"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-brand w-100 btn-lg">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Login as HR
                        </button>
                    </form>

                    <p class="auth-switch mb-0">
                        No HR account yet?
                        <a href="<?= e(url('auth/register_hr.php')) ?>" class="fw-semibold">Register with a registration code</a>
                    </p>
                    <p class="auth-switch mt-2 mb-0">
                        Are you an employee?
                        <a href="<?= e(url('auth/login_employee.php')) ?>" class="fw-semibold">Employee login</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
