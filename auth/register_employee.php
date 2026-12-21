<?php
/**
 * Employee registration
 */
require_once __DIR__ . '/../includes/functions.php';

if (is_logged_in()) {
    redirect(dashboard_page((string) user_role()));
}

$departments = [
    'Human Resources', 'Information Technology', 'Finance', 'Marketing',
    'Sales', 'Operations', 'Customer Support', 'Administration',
];

$errors = [];
$form   = ['name' => '', 'email' => '', 'phone' => '', 'department' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $form['name']       = post('name');
    $form['email']      = strtolower(post('email'));
    $form['phone']      = post('phone');
    $form['department'] = post('department');
    $password           = (string) ($_POST['password'] ?? '');
    $confirm            = (string) ($_POST['confirm_password'] ?? '');

    if (mb_strlen($form['name']) < 3) {
        $errors[] = 'Full name must contain at least 3 characters.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $form['phone'])) {
        $errors[] = 'Please enter a valid phone number (7 to 20 digits).';
    }
    if ($form['department'] === '') {
        $errors[] = 'Please select or type your department.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Password and confirm password do not match.';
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
            $user_id = generate_user_id('employee');

            $stmt = $pdo->prepare(
                'INSERT INTO users (user_id, name, email, phone, department, password, role)
                 VALUES (:user_id, :name, :email, :phone, :department, :password, :role)'
            );
            $stmt->execute([
                ':user_id'    => $user_id,
                ':name'       => $form['name'],
                ':email'      => $form['email'],
                ':phone'      => $form['phone'],
                ':department' => $form['department'],
                ':password'   => password_hash($password, PASSWORD_DEFAULT),
                ':role'       => 'employee',
            ]);

            set_flash('success', 'Registration successful. Your Employee ID is ' . $user_id . '. Please log in to continue.');
            redirect('auth/login_employee.php');
        } catch (PDOException $e) {
            $errors[] = 'Registration failed because of a database error. Please try again.';
        }
    }
}

$page_title = 'Employee Registration';
$layout     = 'public';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrap">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-9 col-lg-6">
                <div class="auth-card">
                    <div class="auth-head">
                        <span class="brand-mark"><i class="bi bi-person-badge"></i></span>
                        <span class="role-pill employee"><i class="bi bi-person"></i> Employee</span>
                        <h1 class="mt-3">Create Employee Account</h1>
                        <p>Your Employee ID is generated automatically after registration.</p>
                    </div>

                    <?= render_errors($errors) ?>

                    <form method="post" action="<?= e(url('auth/register_employee.php')) ?>" novalidate>
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label class="form-label" for="name">Full name</label>
                            <input type="text" class="form-control" id="name" name="name"
                                   value="<?= e($form['name']) ?>" placeholder="e.g. Ramesh Thapa" required>
                        </div>

                        <div class="row">
                            <div class="col-sm-6 mb-3">
                                <label class="form-label" for="email">Email address</label>
                                <input type="email" class="form-control" id="email" name="email"
                                       value="<?= e($form['email']) ?>" placeholder="you@company.com" required>
                            </div>
                            <div class="col-sm-6 mb-3">
                                <label class="form-label" for="phone">Phone number</label>
                                <input type="text" class="form-control" id="phone" name="phone"
                                       value="<?= e($form['phone']) ?>" placeholder="98XXXXXXXX" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="department">Department</label>
                            <input type="text" class="form-control" id="department" name="department"
                                   list="departmentList" value="<?= e($form['department']) ?>"
                                   placeholder="Select or type a department" required>
                            <datalist id="departmentList">
                                <?php foreach ($departments as $department): ?>
                                    <option value="<?= e($department) ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>

                        <div class="row">
                            <div class="col-sm-6 mb-4">
                                <label class="form-label" for="password">Password</label>
                                <input type="password" class="form-control" id="password" name="password"
                                       placeholder="Min. 6 characters" required>
                            </div>
                            <div class="col-sm-6 mb-4">
                                <label class="form-label" for="confirm_password">Confirm password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                       placeholder="Repeat password" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-brand w-100 btn-lg">
                            <i class="bi bi-person-plus me-2"></i>Register employee account
                        </button>
                    </form>

                    <p class="auth-switch mb-0">
                        Already registered?
                        <a href="<?= e(url('auth/login_employee.php')) ?>" class="fw-semibold">Login as employee</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
