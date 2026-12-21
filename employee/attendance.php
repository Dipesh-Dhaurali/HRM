<?php
/**
 * Employee attendance - check in, check out and personal history.
 *
 * Rules:
 *  - one attendance record per employee per day
 *  - check-in creates the record, check-out completes it
 *  - working hours are calculated automatically
 *  - an employee is never marked absent just because they have not checked out
 */
require_once __DIR__ . '/../includes/functions.php';

$user  = require_role('employee');
$today = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = post('action');

    $stmt = $pdo->prepare('SELECT * FROM attendance WHERE employee_id = ? AND attendance_date = ? LIMIT 1');
    $stmt->execute([$user['id'], $today]);
    $existing = $stmt->fetch() ?: null;

    if ($action === 'check_in') {
        if ($existing) {
            set_flash('warning', 'You have already checked in today at ' . format_time($existing['check_in']) . '.');
        } else {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO attendance (employee_id, attendance_date, check_in, status)
                     VALUES (:employee_id, :attendance_date, :check_in, :status)'
                );
                $stmt->execute([
                    ':employee_id'     => $user['id'],
                    ':attendance_date' => $today,
                    ':check_in'        => date('H:i:s'),
                    ':status'          => 'Present',
                ]);

                set_flash('success', 'Checked in successfully at ' . date('h:i A') . '. Have a productive day!');
            } catch (PDOException $e) {
                set_flash('danger', 'Check-in failed: an attendance record for today already exists.');
            }
        }
    } elseif ($action === 'check_out') {
        if (!$existing) {
            set_flash('warning', 'You must check in before you can check out.');
        } elseif ($existing['check_out'] !== null) {
            set_flash('warning', 'You have already checked out today at ' . format_time($existing['check_out']) . '.');
        } else {
            $check_out   = date('H:i:s');
            $total_hours = calculate_hours($existing['check_in'], $check_out, $today);
            $status      = $total_hours >= full_day_hours() ? 'Present' : 'Half Day';

            $stmt = $pdo->prepare(
                'UPDATE attendance
                 SET check_out = :check_out, total_hours = :total_hours, status = :status
                 WHERE id = :id AND employee_id = :employee_id AND check_out IS NULL'
            );
            $stmt->execute([
                ':check_out'    => $check_out,
                ':total_hours'  => $total_hours,
                ':status'       => $status,
                ':id'           => $existing['id'],
                ':employee_id'  => $user['id'],
            ]);

            set_flash('success', 'Checked out at ' . date('h:i A') . '. Working hours today: ' . number_format($total_hours, 2) . ' hrs (' . $status . ').');
        }
    }

    redirect('employee/attendance.php');
}

/* ---------------------- Today's record ---------------------- */
$stmt = $pdo->prepare('SELECT * FROM attendance WHERE employee_id = ? AND attendance_date = ? LIMIT 1');
$stmt->execute([$user['id'], $today]);
$today_attendance = $stmt->fetch() ?: null;

/* ---------------------- History ---------------------- */
$stmt = $pdo->prepare(
    'SELECT attendance_date, check_in, check_out, total_hours, status
     FROM attendance WHERE employee_id = ?
     ORDER BY attendance_date DESC LIMIT 120'
);
$stmt->execute([$user['id']]);
$records = $stmt->fetchAll();

$total_hours = 0.0;
foreach ($records as $record) {
    $total_hours += (float) $record['total_hours'];
}

$can_check_in  = $today_attendance === null;
$can_check_out = $today_attendance !== null && $today_attendance['check_out'] === null;

$page_title = 'My Attendance';
$layout     = 'app';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>My Attendance</h2>
        <p>Check in when you start working and check out when you finish.</p>
    </div>
    <span class="badge badge-soft bg-secondary align-self-center">
        <i class="bi bi-person me-1"></i><?= e($user['user_id']) ?> &middot; <?= e($user['department'] ?: 'No department') ?>
    </span>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="today-card h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                    <h3 class="mb-1"><i class="bi bi-fingerprint me-2"></i><?= e(date('l, d F Y')) ?></h3>
                    <div class="muted">Current time: <span data-clock><?= e(date('h:i:s A')) ?></span></div>
                </div>
                <?php if ($today_attendance): ?>
                    <span class="chip"><i class="bi bi-check-circle"></i><?= e($today_attendance['status']) ?></span>
                <?php else: ?>
                    <span class="chip"><i class="bi bi-hourglass-split"></i>Not checked in</span>
                <?php endif; ?>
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
                    <span>Total hours</span>
                    <strong><?= $today_attendance && $today_attendance['total_hours'] !== null
                        ? e(number_format((float) $today_attendance['total_hours'], 2))
                        : '--' ?></strong>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-3 mt-4">
                <form method="post" action="<?= e(url('employee/attendance.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="check_in">
                    <button type="submit" class="btn btn-check-clock btn-checkin" <?= $can_check_in ? '' : 'disabled' ?>>
                        <i class="bi bi-box-arrow-in-right me-2"></i>CHECK IN
                    </button>
                </form>

                <form method="post" action="<?= e(url('employee/attendance.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="check_out">
                    <button type="submit" class="btn btn-check-clock btn-checkout" <?= $can_check_out ? '' : 'disabled' ?>>
                        <i class="bi bi-box-arrow-right me-2"></i>CHECK OUT
                    </button>
                </form>
            </div>

            <?php if (!$today_attendance): ?>
                <p class="muted mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>You have not checked in today yet.</p>
            <?php elseif ($can_check_out): ?>
                <p class="muted mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Remember to check out before leaving the office.</p>
            <?php else: ?>
                <p class="muted mt-3 mb-0"><i class="bi bi-check2-circle me-1"></i>Your attendance for today is completed.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="row g-3">
            <div class="col-sm-6 col-lg-12">
                <div class="stat-card">
                    <div class="stat-top">
                        <span class="stat-icon c3"><i class="bi bi-calendar2-check"></i></span>
                    </div>
                    <div class="value"><?= count($records) ?></div>
                    <div class="label">Total attendance records</div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-12">
                <div class="stat-card">
                    <div class="stat-top">
                        <span class="stat-icon c4"><i class="bi bi-hourglass-split"></i></span>
                    </div>
                    <div class="value"><?= e(number_format($total_hours, 2)) ?></div>
                    <div class="label">Total hours recorded</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card-soft mt-4">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span><i class="bi bi-clock-history me-2 text-primary"></i>My attendance history</span>
        <div class="d-flex gap-2" data-table-tools="#attendanceHistory" data-table-count="#attendanceCount">
            <input type="search" class="form-control form-control-sm" style="min-width:200px"
                   data-table-search placeholder="Search date or status">
        </div>
    </div>

    <div class="table-wrap">
        <table class="table align-middle" id="attendanceHistory" data-table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Check-in</th>
                    <th>Check-out</th>
                    <th>Total hours</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$records): ?>
                <tr>
                    <td colspan="5" class="table-empty">
                        <i class="bi bi-inbox d-block fs-4 mb-1"></i>No attendance records yet - check in to create your first record.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($records as $record): ?>
                    <tr data-search="<?= e(strtolower($record['attendance_date'] . ' ' . format_date($record['attendance_date']) . ' ' . $record['status'])) ?>"
                        data-status="<?= e($record['status']) ?>">
                        <td class="text-nowrap"><?= e(format_date($record['attendance_date'])) ?></td>
                        <td class="text-nowrap"><?= e(format_time($record['check_in'])) ?></td>
                        <td class="text-nowrap"><?= e(format_time($record['check_out'])) ?></td>
                        <td class="text-nowrap"><?= $record['total_hours'] !== null ? e(format_hours($record['total_hours'])) : '<span class="text-muted">--</span>' ?></td>
                        <td><span class="badge badge-soft bg-<?= e(attendance_badge($record['status'])) ?>"><?= e($record['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
