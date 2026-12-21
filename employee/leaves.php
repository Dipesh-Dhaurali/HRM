<?php
/**
 * Employee leave - submit an application and follow its status.
 * Employees can only ever see their own applications.
 */
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('employee');

$leave_types = ['Sick Leave', 'Casual Leave', 'Annual Leave', 'Other'];

$errors = [];
$form   = [
    'leave_type' => $leave_types[0],
    'start_date' => '',
    'end_date'   => '',
    'reason'     => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $form['leave_type'] = post('leave_type');
    $form['start_date'] = post('start_date');
    $form['end_date']   = post('end_date');
    $form['reason']     = post('reason');

    $is_date = static fn(string $value): bool => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $value);

    if (!in_array($form['leave_type'], $leave_types, true)) {
        $errors[] = 'Please choose a valid leave type.';
    }
    if (!$is_date($form['start_date'])) {
        $errors[] = 'Please choose a valid start date.';
    }
    if (!$is_date($form['end_date'])) {
        $errors[] = 'Please choose a valid end date.';
    }
    if (!$errors && $form['end_date'] < $form['start_date']) {
        $errors[] = 'The end date cannot be earlier than the start date.';
    }
    if (mb_strlen($form['reason']) < 5) {
        $errors[] = 'Please describe the reason for your leave (at least 5 characters).';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO leave_applications (employee_id, leave_type, start_date, end_date, reason, status)
                 VALUES (:employee_id, :leave_type, :start_date, :end_date, :reason, :status)'
            );
            $stmt->execute([
                ':employee_id' => $user['id'],
                ':leave_type'  => $form['leave_type'],
                ':start_date'  => $form['start_date'],
                ':end_date'    => $form['end_date'],
                ':reason'      => $form['reason'],
                ':status'      => 'Pending',
            ]);

            set_flash('success', 'Your ' . $form['leave_type'] . ' application has been submitted and is pending review.');
            redirect('employee/leaves.php');
        } catch (PDOException $e) {
            $errors[] = 'The application could not be saved. Please try again.';
        }
    }
}

/* ---------------------- My applications ---------------------- */
$stmt = $pdo->prepare(
    'SELECT leave_type, start_date, end_date, reason, status, hr_remark, reviewed_at, created_at
     FROM leave_applications WHERE employee_id = ?
     ORDER BY created_at DESC, id DESC'
);
$stmt->execute([$user['id']]);
$applications = $stmt->fetchAll();

$counts = ['Pending' => 0, 'Approved' => 0, 'Rejected' => 0];
foreach ($applications as $application) {
    if (isset($counts[$application['status']])) {
        $counts[$application['status']]++;
    }
}

$page_title = 'My Leave Applications';
$layout     = 'app';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>My Leave Applications</h2>
        <p>Submit a new leave request and keep track of every application you made.</p>
    </div>
    <span class="badge badge-soft bg-secondary align-self-center">
        <i class="bi bi-person me-1"></i><?= e($user['user_id']) ?>
    </span>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card-soft">
            <div class="card-header"><i class="bi bi-plus-circle me-2 text-primary"></i>Apply for leave</div>
            <div class="card-body">
                <?= render_errors($errors) ?>

                <form method="post" action="<?= e(url('employee/leaves.php')) ?>" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label" for="leave_type">Leave type</label>
                        <select class="form-select" id="leave_type" name="leave_type" required>
                            <?php foreach ($leave_types as $type): ?>
                                <option value="<?= e($type) ?>" <?= $form['leave_type'] === $type ? 'selected' : '' ?>>
                                    <?= e($type) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-sm-6 mb-3">
                            <label class="form-label" for="start_date">Start date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date"
                                   value="<?= e($form['start_date']) ?>" required>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <label class="form-label" for="end_date">End date</label>
                            <input type="date" class="form-control" id="end_date" name="end_date"
                                   value="<?= e($form['end_date']) ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="reason">Reason</label>
                        <textarea class="form-control" id="reason" name="reason" rows="4"
                                  placeholder="Briefly explain why you need this leave" required><?= e($form['reason']) ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-brand w-100">
                        <i class="bi bi-send me-2"></i>Submit application
                    </button>
                </form>
            </div>
        </div>

        <div class="row g-3 mt-1">
            <div class="col-4">
                <div class="stat-card text-center">
                    <div class="value fs-3"><?= $counts['Pending'] ?></div>
                    <div class="label">Pending</div>
                </div>
            </div>
            <div class="col-4">
                <div class="stat-card text-center">
                    <div class="value fs-3"><?= $counts['Approved'] ?></div>
                    <div class="label">Approved</div>
                </div>
            </div>
            <div class="col-4">
                <div class="stat-card text-center">
                    <div class="value fs-3"><?= $counts['Rejected'] ?></div>
                    <div class="label">Rejected</div>
                </div>
            </div>
        </div>

        <div class="alert alert-info app-alert mt-3">
            <i class="bi bi-info-circle-fill me-2"></i>
            <span>New requests are always stored with a <strong>Pending</strong> status until HR reviews them.</span>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card-soft h-100">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span><i class="bi bi-journal-text me-2 text-primary"></i>My applications</span>
                <div class="d-flex gap-2" data-table-tools="#leaveTable">
                    <input type="search" class="form-control form-control-sm" style="min-width:180px"
                           data-table-search placeholder="Search type or status">
                    <select class="form-select form-select-sm" data-table-filter="status" style="min-width:130px">
                        <option value="all">All statuses</option>
                        <option value="Pending">Pending</option>
                        <option value="Approved">Approved</option>
                        <option value="Rejected">Rejected</option>
                    </select>
                </div>
            </div>

            <div class="table-wrap">
                <table class="table align-middle" id="leaveTable" data-table>
                    <thead>
                        <tr>
                            <th>Leave type</th>
                            <th>Start</th>
                            <th>End</th>
                            <th>Reason</th>
                            <th>Applied on</th>
                            <th>Status</th>
                            <th>HR remark</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$applications): ?>
                        <tr>
                            <td colspan="7" class="table-empty">
                                <i class="bi bi-envelope-open d-block fs-4 mb-1"></i>You have not submitted any leave application yet.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($applications as $application): ?>
                            <tr data-search="<?= e(strtolower($application['leave_type'] . ' ' . $application['status'] . ' ' . $application['reason'] . ' ' . (string) $application['hr_remark'])) ?>"
                                data-status="<?= e($application['status']) ?>">
                                <td class="fw-semibold"><?= e($application['leave_type']) ?></td>
                                <td class="text-nowrap"><?= e(format_date($application['start_date'])) ?></td>
                                <td class="text-nowrap"><?= e(format_date($application['end_date'])) ?></td>
                                <td style="min-width:180px;max-width:280px">
                                    <span class="d-inline-block text-truncate" style="max-width:260px" title="<?= e($application['reason']) ?>">
                                        <?= e($application['reason']) ?>
                                    </span>
                                </td>
                                <td class="text-nowrap"><?= e(format_date($application['created_at'])) ?></td>
                                <td class="text-nowrap">
                                    <span class="badge badge-soft bg-<?= e(leave_badge($application['status'])) ?>"><?= e($application['status']) ?></span>
                                    <?php if ($application['status'] !== 'Pending' && $application['reviewed_at']): ?>
                                        <div class="small text-muted mt-1"><?= e(format_date($application['reviewed_at'])) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="min-width:160px;max-width:260px">
                                    <?php if ($application['hr_remark']): ?>
                                        <span class="d-inline-block text-truncate" style="max-width:240px"
                                              title="<?= e($application['hr_remark']) ?>"><?= e($application['hr_remark']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">--</span>
                                    <?php endif; ?>
                                </td>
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
