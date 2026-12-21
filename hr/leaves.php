<?php
/**
 * HR - leave applications submitted by all employees (read-only).
 * The structure is ready for a future approval / rejection workflow.
 */
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('hr');

/* ------------------------- Filters ------------------------- */
$search    = get('q');
$leaveType = get('leave_type');
$status    = get('status');
$from      = get('from');
$to        = get('to');

$is_date = static fn(string $value): bool => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $value);

$where  = [];
$params = [];

if ($search !== '') {
    $where[] = '(u.name LIKE :search_name OR u.user_id LIKE :search_id OR l.reason LIKE :search_reason)';
    $like = '%' . $search . '%';
    $params[':search_name']   = $like;
    $params[':search_id']     = $like;
    $params[':search_reason'] = $like;
}
if ($leaveType !== '') {
    $where[]            = 'l.leave_type = :leave_type';
    $params[':leave_type'] = $leaveType;
}
if ($status !== '') {
    $where[]          = 'l.status = :status';
    $params[':status'] = $status;
}
if ($is_date($from)) {
    $where[]        = 'l.start_date >= :from';
    $params[':from'] = $from;
}
if ($is_date($to)) {
    $where[]      = 'l.end_date <= :to';
    $params[':to'] = $to;
}

$sql = 'SELECT l.leave_type, l.start_date, l.end_date, l.reason, l.status, l.created_at,
               u.name, u.user_id, u.department
        FROM leave_applications l
        INNER JOIN users u ON u.id = l.employee_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . ' ORDER BY l.created_at DESC, l.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$applications = $stmt->fetchAll();

$pending = 0;
foreach ($applications as $application) {
    if ($application['status'] === 'Pending') {
        $pending++;
    }
}

$leave_types = ['Sick Leave', 'Casual Leave', 'Annual Leave', 'Other'];

$page_title = 'Leave Applications';
$layout     = 'app';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Leave Applications</h2>
        <p>Review all leave requests submitted by employees.</p>
    </div>
    <span class="badge badge-soft bg-secondary align-self-center">
        <i class="bi bi-eye me-1"></i>Read-only view
    </span>
</div>

<div class="alert alert-info app-alert mb-3">
    <i class="bi bi-tools me-2"></i>
    <span>Leave approval and rejection will be enabled in a future release. Requests are stored with a <strong>Pending</strong> status.</span>
</div>

<form class="filter-bar mb-3" method="get" action="<?= e(url('hr/leaves.php')) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-lg-4">
            <label class="form-label" for="q">Search employee or reason</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" id="q" name="q" value="<?= e($search) ?>"
                       placeholder="Name, employee ID or reason">
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="leave_type">Leave type</label>
            <select class="form-select" id="leave_type" name="leave_type">
                <option value="">All types</option>
                <?php foreach ($leave_types as $type): ?>
                    <option value="<?= e($type) ?>" <?= $leaveType === $type ? 'selected' : '' ?>><?= e($type) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All statuses</option>
                <?php foreach (['Pending', 'Approved', 'Rejected'] as $option): ?>
                    <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-lg-2">
            <label class="form-label" for="from">From date</label>
            <input type="date" class="form-control" id="from" name="from" value="<?= e($from) ?>">
        </div>
        <div class="col-6 col-lg-2">
            <label class="form-label" for="to">To date</label>
            <input type="date" class="form-control" id="to" name="to" value="<?= e($to) ?>">
        </div>
        <div class="col-12 d-flex gap-2 mt-2">
            <button type="submit" class="btn btn-brand"><i class="bi bi-funnel me-1"></i>Apply filters</button>
            <a href="<?= e(url('hr/leaves.php')) ?>" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="card-soft">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span><i class="bi bi-journal-text me-2 text-primary"></i>All leave applications</span>
        <span class="small text-muted">
            <?= count($applications) ?> application<?= count($applications) === 1 ? '' : 's' ?>
            &middot; <?= $pending ?> pending
        </span>
    </div>

    <div class="table-wrap">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Employee name</th>
                    <th>Employee ID</th>
                    <th>Department</th>
                    <th>Leave type</th>
                    <th>Start date</th>
                    <th>End date</th>
                    <th>Reason</th>
                    <th>Applied on</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$applications): ?>
                <tr>
                    <td colspan="9" class="table-empty">
                        <i class="bi bi-inbox d-block fs-4 mb-1"></i>
                        No leave applications match your filters.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($applications as $row): ?>
                    <tr>
                        <td>
                            <div class="emp-cell">
                                <span class="avatar avatar-sm"><?= e(strtoupper(substr($row['name'], 0, 1))) ?></span>
                                <strong><?= e($row['name']) ?></strong>
                            </div>
                        </td>
                        <td class="fw-semibold"><?= e($row['user_id']) ?></td>
                        <td><?= e($row['department'] ?: '--') ?></td>
                        <td><?= e($row['leave_type']) ?></td>
                        <td class="text-nowrap"><?= e(format_date($row['start_date'])) ?></td>
                        <td class="text-nowrap"><?= e(format_date($row['end_date'])) ?></td>
                        <td style="min-width:200px;max-width:320px">
                            <span class="d-inline-block text-truncate" style="max-width:300px" title="<?= e($row['reason']) ?>">
                                <?= e($row['reason']) ?>
                            </span>
                        </td>
                        <td class="text-nowrap"><?= e(format_date($row['created_at'])) ?></td>
                        <td><span class="badge badge-soft bg-<?= e(leave_badge($row['status'])) ?>"><?= e($row['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
