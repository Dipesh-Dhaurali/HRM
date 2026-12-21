<?php
/**
 * HR dashboard - overview of the whole workforce (read-only).
 */
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('hr');

$total_employees  = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'employee'")->fetchColumn();
$total_hr         = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'hr'")->fetchColumn();
$total_attendance = (int) $pdo->query('SELECT COUNT(*) FROM attendance')->fetchColumn();
$total_leaves     = (int) $pdo->query('SELECT COUNT(*) FROM leave_applications')->fetchColumn();

$present_today = (int) $pdo->query("SELECT COUNT(*) FROM attendance WHERE attendance_date = CURDATE()")->fetchColumn();

$recent_attendance = $pdo->query(
    'SELECT a.attendance_date, a.check_in, a.check_out, a.total_hours, a.status, u.name, u.user_id, u.department
     FROM attendance a
     INNER JOIN users u ON u.id = a.employee_id
     ORDER BY a.attendance_date DESC, a.check_in DESC
     LIMIT 5'
)->fetchAll();

$recent_leaves = $pdo->query(
    'SELECT l.leave_type, l.start_date, l.end_date, l.status, l.created_at, u.name, u.user_id
     FROM leave_applications l
     INNER JOIN users u ON u.id = l.employee_id
     ORDER BY l.created_at DESC, l.id DESC
     LIMIT 5'
)->fetchAll();

$page_title = 'HR Dashboard';
$layout     = 'app';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Welcome, <?= e($user['name']) ?></h2>
        <p>Here is what is happening across the organisation today.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(url('hr/attendance.php')) ?>" class="btn btn-outline-brand">
            <i class="bi bi-calendar2-check me-1"></i>Attendance
        </a>
        <a href="<?= e(url('hr/leaves.php')) ?>" class="btn btn-brand">
            <i class="bi bi-journal-text me-1"></i>Leave applications
        </a>
    </div>
</div>

<div class="row g-3 g-lg-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-icon"><i class="bi bi-people"></i></span>
                <span class="badge badge-soft bg-success"><?= $present_today ?> present today</span>
            </div>
            <div class="value"><?= $total_employees ?></div>
            <div class="label">Registered employees</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-icon c2"><i class="bi bi-shield-check"></i></span>
            </div>
            <div class="value"><?= $total_hr ?></div>
            <div class="label">HR / Admin users</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-icon c3"><i class="bi bi-calendar2-check"></i></span>
            </div>
            <div class="value"><?= $total_attendance ?></div>
            <div class="label">Attendance records</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-icon c4"><i class="bi bi-envelope-paper"></i></span>
            </div>
            <div class="value"><?= $total_leaves ?></div>
            <div class="label">Leave applications</div>
        </div>
    </div>
</div>

<div class="alert alert-info app-alert mt-4">
    <i class="bi bi-info-circle-fill me-2"></i>
    <span>HR access is <strong>read-only</strong> in this version. Attendance and leave records can be reviewed but not modified, and leave approval is disabled.</span>
</div>

<div class="row g-4 mt-1">
    <div class="col-xl-7">
        <div class="card-soft h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-clock-history me-2 text-primary"></i>Recent attendance</span>
                <a href="<?= e(url('hr/attendance.php')) ?>" class="small fw-semibold">View all</a>
            </div>
            <div class="table-wrap">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Date</th>
                            <th>In / Out</th>
                            <th>Hours</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$recent_attendance): ?>
                        <tr><td colspan="6" class="table-empty"><i class="bi bi-inbox d-block fs-4 mb-1"></i>No attendance records yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent_attendance as $row): ?>
                            <tr>
                                <td>
                                    <div class="emp-cell">
                                        <span class="avatar avatar-sm"><?= e(strtoupper(substr($row['name'], 0, 1))) ?></span>
                                        <span><strong><?= e($row['name']) ?></strong><small><?= e($row['user_id']) ?></small></span>
                                    </div>
                                </td>
                                <td><?= e($row['department'] ?: '--') ?></td>
                                <td><?= e(format_date($row['attendance_date'])) ?></td>
                                <td class="text-nowrap"><?= e(format_time($row['check_in'])) ?> &rarr; <?= e(format_time($row['check_out'])) ?></td>
                                <td class="text-nowrap"><?= $row['total_hours'] !== null ? e(format_hours($row['total_hours'])) : '<span class="text-muted">In progress</span>' ?></td>
                                <td><span class="badge badge-soft bg-<?= e(attendance_badge($row['status'])) ?>"><?= e($row['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="card-soft h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-journal-text me-2 text-primary"></i>Recent leave applications</span>
                <a href="<?= e(url('hr/leaves.php')) ?>" class="small fw-semibold">View all</a>
            </div>
            <div class="table-wrap">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Type</th>
                            <th>Dates</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$recent_leaves): ?>
                        <tr><td colspan="4" class="table-empty"><i class="bi bi-inbox d-block fs-4 mb-1"></i>No leave applications yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent_leaves as $row): ?>
                            <tr>
                                <td>
                                    <div class="emp-cell">
                                        <span class="avatar avatar-sm"><?= e(strtoupper(substr($row['name'], 0, 1))) ?></span>
                                        <span><strong><?= e($row['name']) ?></strong><small><?= e($row['user_id']) ?></small></span>
                                    </div>
                                </td>
                                <td><?= e($row['leave_type']) ?></td>
                                <td class="text-nowrap"><small><?= e(format_date($row['start_date'])) ?><br><?= e(format_date($row['end_date'])) ?></small></td>
                                <td><span class="badge badge-soft bg-<?= e(leave_badge($row['status'])) ?>"><?= e($row['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
