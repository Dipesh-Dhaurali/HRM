<?php
/**
 * HR dashboard - overview of the whole workforce, including a month-by-month
 * attendance performance graph (working days vs days actually attended).
 */
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('hr');

$total_employees  = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'employee'")->fetchColumn();
$total_hr         = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'hr'")->fetchColumn();
$total_attendance = (int) $pdo->query('SELECT COUNT(*) FROM attendance')->fetchColumn();
$total_leaves     = (int) $pdo->query('SELECT COUNT(*) FROM leave_applications')->fetchColumn();
$pending_leaves   = (int) $pdo->query("SELECT COUNT(*) FROM leave_applications WHERE status = 'Pending'")->fetchColumn();

$present_today = (int) $pdo->query("SELECT COUNT(*) FROM attendance WHERE attendance_date = CURDATE()")->fetchColumn();

/* ---------------------- Attendance performance ---------------------- */
$month = get('month');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}
$month_start  = $month . '-01';
$month_end    = date('Y-m-t', strtotime($month_start));
$working_days = working_days($month_start, $month_end);

$stmt = $pdo->prepare(
    "SELECT u.name, u.user_id,
            SUM(CASE WHEN a.status = 'Present'  THEN 1 ELSE 0 END) AS present_days,
            SUM(CASE WHEN a.status = 'Half Day' THEN 1 ELSE 0 END) AS half_days
     FROM users u
     LEFT JOIN attendance a
            ON a.employee_id = u.id
           AND a.attendance_date BETWEEN :start AND :end
     WHERE u.role = 'employee'
     GROUP BY u.id
     ORDER BY u.name"
);
$stmt->execute([':start' => $month_start, ':end' => $month_end]);
$rows = $stmt->fetchAll();

$chart_labels  = [];
$chart_present = [];
$chart_absent  = [];
$org_present   = 0;
$org_half      = 0;

foreach ($rows as $row) {
    $present  = (float) $row['present_days'];
    $half     = (float) $row['half_days'];
    $attended = $present + ($half * 0.5);
    $absent   = max(0, $working_days - $attended);

    $chart_labels[]  = $row['name'];
    $chart_present[] = round($attended, 1);
    $chart_absent[]  = round($absent, 1);

    $org_present += $present;
    $org_half    += $half;
}

$org_absent  = max(0, ($working_days * count($rows)) - $org_present - $org_half);
$org_rate    = attendance_rate($org_present, $org_half, $working_days * max(1, count($rows)));

/* ---------------------- Recent activity ---------------------- */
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
                <span class="badge badge-soft bg-warning"><?= $pending_leaves ?> pending</span>
            </div>
            <div class="value"><?= $total_leaves ?></div>
            <div class="label">Leave applications</div>
        </div>
    </div>
</div>

<!-- Attendance performance -->
<div class="card-soft mt-4">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span><i class="bi bi-bar-chart-line me-2 text-primary"></i>Attendance performance</span>
        <form class="d-flex align-items-center gap-2" method="get" action="<?= e(url('hr/dashboard.php')) ?>">
            <label class="form-label mb-0 small text-muted" for="month">Month</label>
            <input type="month" class="form-control form-control-sm" id="month" name="month"
                   value="<?= e($month) ?>" onchange="this.form.submit()">
        </form>
    </div>
    <div class="card-body">
        <div class="row g-3 mb-1">
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="label">Average attendance rate</div>
                    <div class="value"><?= e(number_format($org_rate, 1)) ?>%</div>
                    <div class="label"><?= (int) $working_days ?> working days in <?= e(date('F Y', strtotime($month_start))) ?></div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="row g-3">
                    <div class="col-4">
                        <div class="stat-card text-center">
                            <div class="value fs-3"><?= (int) $org_present ?></div>
                            <div class="label">Present days</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="stat-card text-center">
                            <div class="value fs-3"><?= (int) $org_half ?></div>
                            <div class="label">Half days</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="stat-card text-center">
                            <div class="value fs-3"><?= (int) $org_absent ?></div>
                            <div class="label">Absent days</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!$rows): ?>
            <div class="table-empty"><i class="bi bi-inbox d-block fs-4 mb-1"></i>No employee accounts to chart yet.</div>
        <?php else: ?>
            <div class="row g-4">
                <div class="col-xl-8">
                    <h6 class="mb-3">Days attended vs absent per employee</h6>
                    <div style="position:relative;height:340px">
                        <canvas id="hrAttendanceBar"></canvas>
                    </div>
                </div>
                <div class="col-xl-4">
                    <h6 class="mb-3">Organisation-wide distribution</h6>
                    <div style="position:relative;height:340px">
                        <canvas id="hrAttendanceDoughnut"></canvas>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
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

<?php if ($rows): ?>
<script>
window.HRMS_CHARTS = window.HRMS_CHARTS || [];
window.HRMS_CHARTS.push({
    id: 'hrAttendanceBar',
    config: {
        type: 'bar',
        data: {
            labels: <?= json_encode($chart_labels) ?>,
            datasets: [
                { label: 'Days attended', data: <?= json_encode($chart_present) ?>, backgroundColor: '#6366f1' },
                { label: 'Days absent',   data: <?= json_encode($chart_absent) ?>,  backgroundColor: '#e2e8f0' }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { stacked: true },
                y: { stacked: true, beginAtZero: true, title: { display: true, text: 'Days (' + <?= (int) $working_days ?> + ' working days)' } }
            }
        }
    }
});
window.HRMS_CHARTS.push({
    id: 'hrAttendanceDoughnut',
    config: {
        type: 'doughnut',
        data: {
            labels: ['Present', 'Half Day', 'Absent'],
            datasets: [{
                data: [<?= (int) $org_present ?>, <?= (int) $org_half ?>, <?= (int) $org_absent ?>],
                backgroundColor: ['#22c55e', '#f59e0b', '#ef4444']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    }
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
