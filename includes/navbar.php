<?php
/**
 * Top navigation bar.
 * Renders the public marketing navbar for landing / auth pages and the
 * dashboard topbar when $layout === 'app'.
 */
$layout  = $layout ?? 'public';
$user    = $user ?? current_user();
$current = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<?php if ($layout === 'app'): ?>
<header class="app-topbar">
    <button class="btn btn-icon btn-light d-lg-none" id="sidebarToggle" type="button" aria-label="Toggle navigation">
        <i class="bi bi-list"></i>
    </button>

    <div class="topbar-title">
        <h1><?= e($page_title) ?></h1>
        <p><i class="bi bi-calendar3 me-1"></i><?= e(date('l, d F Y')) ?></p>
    </div>

    <div class="ms-auto d-flex align-items-center gap-2 gap-sm-3">
        <span class="role-chip d-none d-sm-inline-flex">
            <i class="bi <?= ($user['role'] ?? '') === 'hr' ? 'bi-shield-check' : 'bi-person-badge' ?>"></i>
            <?= ($user['role'] ?? '') === 'hr' ? 'HR / Admin' : 'Employee' ?>
        </span>

        <div class="dropdown">
            <button class="btn user-menu dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="avatar avatar-sm"><?= e(strtoupper(substr((string) ($user['name'] ?? 'U'), 0, 1))) ?></span>
                <span class="d-none d-md-block text-start">
                    <strong><?= e($user['name'] ?? '') ?></strong>
                    <small><?= e($user['user_id'] ?? '') ?></small>
                </span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow">
                <li><span class="dropdown-item-text small text-muted"><?= e($user['email'] ?? '') ?></span></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="post" action="<?= e(url('auth/logout.php')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="bi bi-box-arrow-right me-2"></i>Logout
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
<?php else: ?>
<nav class="navbar navbar-expand-lg public-nav sticky-top">
    <div class="container">
        <a class="navbar-brand" href="<?= e(url('index.php')) ?>">
            <span class="brand-mark"><i class="bi bi-people-fill"></i></span>
            <span class="brand-text">HRMS<small><?= e(APP_TAGLINE) ?></small></span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-controls="publicNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="publicNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link" href="<?= e(url('index.php')) ?>">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(url('index.php#features')) ?>">Features</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(url('index.php#how')) ?>">How it works</a></li>
            </ul>

            <div class="d-flex flex-column flex-lg-row gap-2">
                <a class="btn btn-outline-brand" href="<?= e(url('auth/login_hr.php')) ?>">
                    <i class="bi bi-shield-lock me-1"></i>HR Login
                </a>
                <a class="btn btn-outline-brand" href="<?= e(url('auth/login_employee.php')) ?>">
                    <i class="bi bi-person me-1"></i>Employee Login
                </a>
                <div class="dropdown">
                    <button class="btn btn-brand dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-plus me-1"></i>Register
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li>
                            <a class="dropdown-item" href="<?= e(url('auth/register_hr.php')) ?>">
                                <i class="bi bi-shield-check me-2"></i>HR / Admin account
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= e(url('auth/register_employee.php')) ?>">
                                <i class="bi bi-person-badge me-2"></i>Employee account
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>
<?php endif; ?>
