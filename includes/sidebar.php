<?php
/**
 * Dashboard sidebar. Menu items are generated from the logged in user's role.
 */
$user = $user ?? current_user();

if ($user) {
    $role    = $user['role'];
    $current = basename($_SERVER['SCRIPT_NAME'] ?? '');

    $menu = $role === 'hr'
        ? [
            ['hr/dashboard.php', 'bi-speedometer2', 'Dashboard'],
            ['hr/attendance.php', 'bi-calendar2-check', 'Attendance'],
            ['hr/leaves.php', 'bi-journal-text', 'Leave Applications'],
            ['hr/tasks.php', 'bi-clipboard-check', 'Daily Tasks'],
            ['hr/review.php', 'bi-award', 'Performance Review'],
            ['hr/settings.php', 'bi-gear', 'HR Settings'],
        ]
        : [
            ['employee/dashboard.php', 'bi-speedometer2', 'Dashboard'],
            ['employee/attendance.php', 'bi-fingerprint', 'My Attendance'],
            ['employee/leaves.php', 'bi-envelope-paper', 'My Leaves'],
            ['employee/tasks.php', 'bi-clipboard-check', 'My Tasks'],
        ];
    ?>
    <aside class="app-sidebar" id="appSidebar">
        <div class="sidebar-brand">
            <span class="brand-mark"><i class="bi bi-people-fill"></i></span>
            <span class="brand-text">HRMS
                <small><?= $role === 'hr' ? 'HR / Admin panel' : 'Employee panel' ?></small>
            </span>
        </div>

        <nav class="sidebar-nav">
            <span class="sidebar-heading">Main menu</span>
            <?php foreach ($menu as [$path, $icon, $label]): ?>
                <a class="sidebar-link <?= $current === basename($path) ? 'active' : '' ?>" href="<?= e(url($path)) ?>">
                    <i class="bi <?= e($icon) ?>"></i><span><?= e($label) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-foot">
            <div class="sidebar-user">
                <span class="avatar avatar-sm"><?= e(strtoupper(substr((string) $user['name'], 0, 1))) ?></span>
                <div class="meta">
                    <strong><?= e($user['name']) ?></strong>
                    <span><?= e($user['user_id']) ?></span>
                </div>
            </div>
            <form method="post" action="<?= e(url('auth/logout.php')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-logout w-100">
                    <i class="bi bi-box-arrow-right me-1"></i>Logout
                </button>
            </form>
        </div>
    </aside>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
    <?php
}
