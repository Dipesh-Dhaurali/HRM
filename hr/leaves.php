<?php
/**
 * HR - leave applications submitted by all employees.
 * HR can approve or reject pending requests. The decision (with an optional
 * remark) is stored and becomes visible on the employee's own account.
 */
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('hr');

/* ---------------------- Approve / reject ---------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action   = post('action');
    $leave_id = (int) post('leave_id');
    $remark   = post('hr_remark');
    $return   = post('return');

    if ($leave_id > 0 && in_array($action, ['approve', 'reject'], true)) {
        if (mb_strlen($remark) > 255) {
            $remark = mb_substr($remark, 0, 255);
        }

        $new_status = $action === 'approve' ? 'Approved' : 'Rejected';

        // Only pending rows can be reviewed: this prevents double decisions
        // and keeps the history of every application intact.
        $stmt = $pdo->prepare(
            "UPDATE leave_applications
                SET status = :status, reviewed_by = :reviewed_by,
                    reviewed_at = NOW(), hr_remark = :remark
              WHERE id = :id AND status = 'Pending'"
        );
        $stmt->execute([
            ':status'      => $new_status,
            ':reviewed_by' => $user['id'],
            ':remark'      => $remark !== '' ? $remark : null,
            ':id'          => $leave_id,
        ]);

        if ($stmt->rowCount() > 0) {
            set_flash('success', 'Leave application #' . $leave_id . ' was ' . strtolower($new_status) . '.');
        } else {
            set_flash('warning', 'That application has already been reviewed.');
        }
    } else {
        set_flash('danger', 'Invalid leave action.');
    }

    redirect('hr/leaves.php' . ($return !== '' ? '?' . ltrim($return, '?') : ''));
}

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

$sql = 'SELECT l.id, l.leave_type, l.start_date, l.end_date, l.reason, l.status,
               l.hr_remark, l.reviewed_at, l.created_at,
               u.name, u.user_id, u.department,
               r.name AS reviewer_name
        FROM leave_applications l
        INNER JOIN users u ON u.id = l.employee_id
        LEFT JOIN users r ON r.id = l.reviewed_by'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . " ORDER BY (l.status = 'Pending') DESC, l.created_at DESC, l.id DESC";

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
$return_qs   = $_SERVER['QUERY_STRING'] ?? '';

$page_title = 'Leave Applications';
$layout     = 'app';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Leave Applications</h2>
        <p>Review leave requests and approve or reject them.</p>
    </div>
    <span class="badge badge-soft bg-<?= $pending ? 'warning' : 'success' ?> align-self-center">
        <i class="bi bi-hourglass-split me-1"></i><?= $pending ?> pending
    </span>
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
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$applications): ?>
                <tr>
                    <td colspan="10" class="table-empty">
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
                        <td style="min-width:150px">
                            <span class="badge badge-soft bg-<?= e(leave_badge($row['status'])) ?>"><?= e($row['status']) ?></span>
                            <?php if ($row['status'] !== 'Pending' && $row['reviewed_at']): ?>
                                <div class="small text-muted mt-1">
                                    by <?= e($row['reviewer_name'] ?: 'HR') ?> &middot; <?= e(format_date($row['reviewed_at'])) ?>
                                </div>
                                <?php if ($row['hr_remark']): ?>
                                    <div class="small text-muted text-truncate" style="max-width:220px"
                                         title="<?= e($row['hr_remark']) ?>">&ldquo;<?= e($row['hr_remark']) ?>&rdquo;</div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <?php if ($row['status'] === 'Pending'): ?>
                                <form method="post" action="<?= e(url('hr/leaves.php')) ?>" class="d-inline"
                                      data-confirm="Approve this leave application?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="leave_id" value="<?= (int) $row['id'] ?>">
                                    <input type="hidden" name="return" value="<?= e($return_qs) ?>">
                                    <button type="submit" class="btn btn-sm btn-success">
                                        <i class="bi bi-check2"></i> Approve
                                    </button>
                                </form>
                                <button type="button" class="btn btn-sm btn-outline-danger ms-1"
                                        data-bs-toggle="modal" data-bs-target="#rejectModal"
                                        data-reject
                                        data-leave-id="<?= (int) $row['id'] ?>"
                                        data-employee="<?= e($row['name']) ?>"
                                        data-type="<?= e($row['leave_type']) ?>"
                                        data-return="<?= e($return_qs) ?>">
                                    <i class="bi bi-x-lg"></i> Reject
                                </button>
                            <?php else: ?>
                                <span class="text-muted small"><i class="bi bi-check2-all me-1"></i>Reviewed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Reject modal -->
<div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="<?= e(url('hr/leaves.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="leave_id" id="rejectLeaveId" value="">
                <input type="hidden" name="return" id="rejectReturn" value="">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-x-octagon me-2 text-danger"></i>Reject leave application</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-3" id="rejectSummary"></p>
                    <label class="form-label" for="rejectRemark">Remark <span class="text-muted">(optional)</span></label>
                    <textarea class="form-control" id="rejectRemark" name="hr_remark" rows="3" maxlength="255"
                              placeholder="Explain why this request is rejected..."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-x-lg me-1"></i>Reject</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('rejectModal');
    if (!modal) {
        return;
    }
    modal.addEventListener('show.bs.modal', function (event) {
        var btn = event.relatedTarget;
        if (!btn) {
            return;
        }
        document.getElementById('rejectLeaveId').value = btn.getAttribute('data-leave-id') || '';
        document.getElementById('rejectReturn').value = btn.getAttribute('data-return') || '';
        document.getElementById('rejectSummary').textContent =
            'Employee: ' + btn.getAttribute('data-employee') + ' \u00B7 ' + btn.getAttribute('data-type');
        document.getElementById('rejectRemark').value = '';
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
