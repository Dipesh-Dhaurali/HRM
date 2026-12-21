<?php
/**
 * Employee dashboard - personal overview.
 */
require_once __DIR__ . '/../includes/functions.php';

$user  = require_role('employee');
$today = date('Y-m-d');

$stmt = $pdo->prepare('SELECT * FROM attendance WHERE employee_id = ? AND attendance_date = ? LIMIT 1');
$stmt->execute([$user['id'], $today]);
$today_attendance = $stmt->fetch() ?: null;

$stmt = $pdo->prepare('SELECT COUNT(*) FROM attendance WHERE employee_id = ?');
$stmt->execute([$user['id']]);
$total_attendance = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM leave_applications WHERE employee_id = ?');
$stmt->execute([$user['id']]);
$total_leaves = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_applications WHERE employee_id = ? AND status = 'Pending'");
$stmt->execute([$user['id']]);
$pending_leaves = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    'SELECT attendance_date, check_in, check_out, total_hours, status
     FROM attendance WHERE employee_id = ?
     ORDER BY attendance_date DESC LIMIT 5'
);
$stmt->execute([$user['id']]);
$recent_attendance = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT leave_type, start_date, end_date, status, created_at
     FROM leave_applications WHERE employee_id = ?
     ORDER BY created_at DESC, id DESC LIMIT 5'
);
$stmt->execute([$user['id']]);
$recent_leaves = $stmt->fetchAll();

// Human readable status of today's attendance sheet.
if (!$today_attendance) {
    $today_status = ['label' => 'Not checked in yet', 'class' => 'secondary'];
} elseif ($today_attendance['check_out'] === null) {
    $today_status = ['label' => 'Checked in - working', 'class' => 'info'];
} else {
    $today_status = ['label' => 'Day completed', 'class' => attendance_badge($today_attendance['status'])];
}

/* ---------------------- Attendance performance (this month) ---------------------- */
$month_start  = date('Y-m-01');
$month_end    = date('Y-m-t');
$working_days = working_days($month_start, $month_end);

$stmt = $pdo->prepare(
    "SELECT SUM(CASE WHEN status = 'Present'  THEN 1 ELSE 0 END) AS present_days,
            SUM(CASE WHEN status = 'Half Day' THEN 1 ELSE 0 END) AS half_days
     FROM attendance
     WHERE employee_id = ? AND attendance_date BETWEEN ? AND ?"
);
$stmt->execute([$user['id'], $month_start, $month_end]);
$month_stats   = $stmt->fetch() ?: [];
$month_present = (int) ($month_stats['present_days'] ?? 0);
$month_half    = (int) ($month_stats['half_days'] ?? 0);
$month_absent  = max(0, $working_days - $month_present - $month_half);
$month_rate    = attendance_rate($month_present, $month_half, $working_days);

/* Daily working hours for the last 14 days (gaps filled with 0). */
$line_start = date('Y-m-d', strtotime('-13 days'));
$stmt = $pdo->prepare(
    'SELECT attendance_date, total_hours FROM attendance
     WHERE employee_id = ? AND attendance_date BETWEEN ? AND ?'
);
$stmt->execute([$user['id'], $line_start, $today]);
$hours_map = [];
foreach ($stmt->fetchAll() as $rec) {
    $hours_map[$rec['attendance_date']] = $rec['total_hours'] !== null ? (float) $rec['total_hours'] : 0.0;
}
$line_labels = [];
$line_hours  = [];
for ($i = 13; $i >= 0; $i--) {
    $day           = date('Y-m-d', strtotime('-' . $i . ' days'));
    $line_labels[] = date('d M', strtotime($day));
    $line_hours[]  = $hours_map[$day] ?? 0.0;
}

$page_title = 'Employee Dashboard';
$layout     = 'app';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Welcome, <?= e($user['name']) ?> 👋</h2>
        <p>Your attendance and leave summary for today, <?= e(date('l, d F Y')) ?>.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(url('employee/attendance.php')) ?>" class="btn btn-outline-brand">
            <i class="bi bi-fingerprint me-1"></i>Attendance
        </a>
        <a href="<?= e(url('employee/leaves.php')) ?>" class="btn btn-brand">
            <i class="bi bi-envelope-paper me-1"></i>Apply for leave
        </a>
    </div>
</div>

<div class="row g-3 g-lg-4">
    <div class="col-lg-5">
        <div class="today-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h3 class="mb-1"><i class="bi bi-calendar2-week me-2"></i>Today</h3>
                    <div class="muted"><?= e(date('d M Y')) ?> &middot; <span data-clock><?= e(date('h:i:s A')) ?></span></div>
                </div>
                <span class="chip"><i class="bi bi-dot"></i><?= e($today_status['label']) ?></span>
            </div>

            <div class="today-times">
                <div>
                    <span>Check-in</span>
                    <strong><?= e($today_attendance ? format_time($today_attendance['check_in']) : '--:--') ?></strong>
                </div>
                <div>
                    <span>Check-out</span>
                    <strong><?= e($today_attendance ? format_time($today_attendance['check_out']) : '--:--') ?></strong>
                </div>
                <div>
                    <span>Working hours</span>
                    <strong><?= $today_attendance && $today_attendance['total_hours'] !== null
                        ? e(number_format((float) $today_attendance['total_hours'], 2)) . ' hrs'
                        : '--' ?></strong>
                </div>
            </div>

            <a href="<?= e(url('employee/attendance.php')) ?>" class="btn btn-light btn-check-clock mt-4">
                <i class="bi bi-fingerprint me-2"></i>Go to check in / check out
            </a>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="row g-3 g-lg-4">
            <div class="col-sm-6">
                <div class="stat-card">
                    <div class="stat-top">
                        <span class="stat-icon c3"><i class="bi bi-calendar2-check"></i></span>
                    </div>
                    <div class="value"><?= $total_attendance ?></div>
                    <div class="label">My attendance records</div>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="stat-card">
                    <div class="stat-top">
                        <span class="stat-icon c4"><i class="bi bi-envelope-paper"></i></span>
                        <span class="badge badge-soft bg-warning"><?= $pending_leaves ?> pending</span>
                    </div>
                    <div class="value"><?= $total_leaves ?></div>
                    <div class="label">My leave applications</div>
                </div>
            </div>
            <div class="col-12">
                <div class="card-soft">
                    <div class="card-body">
                        <ul class="info-list">
                            <li><span>Employee ID</span><span><?= e($user['user_id']) ?></span></li>
                            <li><span>Department</span><span><?= e($user['department'] ?: '--') ?></span></li>
                            <li><span>Email</span><span><?= e($user['email']) ?></span></li>
                            <li><span>Phone</span><span><?= e($user['phone'] ?: '--') ?></span></li>
                            <li><span>Full day threshold</span><span><?= e(rtrim(rtrim(number_format(full_day_hours(), 2), '0'), '.')) ?> hrs</span></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mt-1">
    <div class="col-lg-6">
        <div class="card-soft h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-clock-history me-2 text-primary"></i>Recent attendance</span>
                <a href="<?= e(url('employee/attendance.php')) ?>" class="small fw-semibold">View all</a>
            </div>
            <div class="table-wrap">
                <table class="table align-middle">
                    <thead>
                        <tr><th>Date</th><th>In</th><th>Out</th><th>Hours</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    <?php if (!$recent_attendance): ?>
                        <tr><td colspan="5" class="table-empty"><i class="bi bi-inbox d-block fs-4 mb-1"></i>No attendance records yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent_attendance as $row): ?>
                            <tr>
                                <td class="text-nowrap"><?= e(format_date($row['attendance_date'])) ?></td>
                                <td class="text-nowrap"><?= e(format_time($row['check_in'])) ?></td>
                                <td class="text-nowrap"><?= e(format_time($row['check_out'])) ?></td>
                                <td class="text-nowrap"><?= $row['total_hours'] !== null ? e(format_hours($row['total_hours'])) : '<span class="text-muted">--</span>' ?></td>
                                <td><span class="badge badge-soft bg-<?= e(attendance_badge($row['status'])) ?>"><?= e($row['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card-soft h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-journal-text me-2 text-primary"></i>Recent leave applications</span>
                <a href="<?= e(url('employee/leaves.php')) ?>" class="small fw-semibold">View all</a>
            </div>
            <div class="table-wrap">
                <table class="table align-middle">
                    <thead>
                        <tr><th>Type</th><th>Start</th><th>End</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    <?php if (!$recent_leaves): ?>
                        <tr><td colspan="4" class="table-empty"><i class="bi bi-inbox d-block fs-4 mb-1"></i>You have not applied for leave yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent_leaves as $row): ?>
                            <tr>
                                <td><?= e($row['leave_type']) ?></td>
                                <td class="text-nowrap"><?= e(format_date($row['start_date'])) ?></td>
                                <td class="text-nowrap"><?= e(format_date($row['end_date'])) ?></td>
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

<div class="card-soft mt-4">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span><i class="bi bi-graph-up-arrow me-2 text-primary"></i>My attendance performance</span>
        <span class="small text-muted"><?= e(date('F Y')) ?> &middot; <?= (int) $working_days ?> working days</span>
    </div>
    <div class="card-body">
        <div class="row g-3 mb-1">
            <div class="col-6 col-lg-3">
                <div class="stat-card text-center">
                    <div class="value fs-3"><?= e(number_format($month_rate, 1)) ?>%</div>
                    <div class="label">Attendance rate</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card text-center">
                    <div class="value fs-3"><?= $month_present ?></div>
                    <div class="label">Present days</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card text-center">
                    <div class="value fs-3"><?= $month_half ?></div>
                    <div class="label">Half days</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card text-center">
                    <div class="value fs-3"><?= $month_absent ?></div>
                    <div class="label">Absent days</div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-5">
                <h6 class="mb-3">This month at a glance</h6>
                <div style="position:relative;height:280px"><canvas id="empMonthDoughnut"></canvas></div>
            </div>
            <div class="col-lg-7">
                <h6 class="mb-3">Daily working hours (last 14 days)</h6>
                <div style="position:relative;height:280px"><canvas id="empHoursLine"></canvas></div>
            </div>
        </div>
    </div>
</div>

<script>
window.HRMS_CHARTS = window.HRMS_CHARTS || [];
window.HRMS_CHARTS.push({
    id: 'empMonthDoughnut',
    config: {
        type: 'doughnut',
        data: {
            labels: ['Present', 'Half Day', 'Absent'],
            datasets: [{
                data: [<?= (int) $month_present ?>, <?= (int) $month_half ?>, <?= (int) $month_absent ?>],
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
window.HRMS_CHARTS.push({
    id: 'empHoursLine',
    config: {
        type: 'line',
        data: {
            labels: <?= json_encode($line_labels) ?>,
            datasets: [{
                label: 'Working hours',
                data: <?= json_encode($line_hours) ?>,
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99,102,241,0.15)',
                fill: true,
                tension: 0.3,
                pointRadius: 3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, title: { display: true, text: 'Hours' } } }
        }
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
