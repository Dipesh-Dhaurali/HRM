<?php
/**
 * HR - attendance records of all employees (read-only, searchable + filterable).
 */
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('hr');

/* ------------------------- Filters ------------------------- */
$search     = get('q');
$department = get('department');
$status     = get('status');
$from       = get('from');
$to         = get('to');

$is_date = static fn(string $value): bool => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $value);

$where  = [];
$params = [];

if ($search !== '') {
    $where[] = '(u.name LIKE :search_name OR u.user_id LIKE :search_id OR a.status LIKE :search_status)';
    $like = '%' . $search . '%';
    $params[':search_name']   = $like;
    $params[':search_id']     = $like;
    $params[':search_status'] = $like;
}
if ($department !== '') {
    $where[]              = 'u.department = :department';
    $params[':department'] = $department;
}
if ($status !== '') {
    $where[]          = 'a.status = :status';
    $params[':status'] = $status;
}
if ($is_date($from)) {
    $where[]        = 'a.attendance_date >= :from';
    $params[':from'] = $from;
}
if ($is_date($to)) {
    $where[]      = 'a.attendance_date <= :to';
    $params[':to'] = $to;
}

$sql = 'SELECT a.attendance_date, a.check_in, a.check_out, a.total_hours, a.status,
               u.name, u.user_id, u.department
        FROM attendance a
        INNER JOIN users u ON u.id = a.employee_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . ' ORDER BY a.attendance_date DESC, a.check_in DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

$total_hours = array_sum(array_map(static fn(array $r): float => (float) $r['total_hours'], $records));

$departments = $pdo->query(
    "SELECT DISTINCT department FROM users
     WHERE role = 'employee' AND department IS NOT NULL AND department <> ''
     ORDER BY department"
)->fetchAll(PDO::FETCH_COLUMN);

$page_title = 'Attendance Records';
$layout     = 'app';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Attendance Records</h2>
        <p>Track check-in, check-out and working hours of every employee.</p>
    </div>
    <span class="badge badge-soft bg-secondary align-self-center">
        <i class="bi bi-eye me-1"></i>Read-only view
    </span>
</div>

<form class="filter-bar mb-3" method="get" action="<?= e(url('hr/attendance.php')) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-lg-4">
            <label class="form-label" for="q">Search employee or status</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" id="q" name="q" value="<?= e($search) ?>"
                       placeholder="Name, employee ID or status">
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="department">Department</label>
            <select class="form-select" id="department" name="department">
                <option value="">All departments</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?= e($dept) ?>" <?= $department === $dept ? 'selected' : '' ?>><?= e($dept) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All statuses</option>
                <?php foreach (['Present', 'Half Day'] as $option): ?>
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
            <a href="<?= e(url('hr/attendance.php')) ?>" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="card-soft">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span><i class="bi bi-calendar2-check me-2 text-primary"></i>Attendance list</span>
        <span class="small text-muted">
            <?= count($records) ?> record<?= count($records) === 1 ? '' : 's' ?> found
            &middot; total <?= e(format_hours($total_hours)) ?>
        </span>
    </div>

    <div class="table-wrap">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Employee ID</th>
                    <th>Employee name</th>
                    <th>Department</th>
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
                    <td colspan="8" class="table-empty">
                        <i class="bi bi-inbox d-block fs-4 mb-1"></i>
                        No attendance records match your filters.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($records as $row): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($row['user_id']) ?></td>
                        <td>
                            <div class="emp-cell">
                                <span class="avatar avatar-sm"><?= e(strtoupper(substr($row['name'], 0, 1))) ?></span>
                                <strong><?= e($row['name']) ?></strong>
                            </div>
                        </td>
                        <td><?= e($row['department'] ?: '--') ?></td>
                        <td class="text-nowrap"><?= e(format_date($row['attendance_date'])) ?></td>
                        <td class="text-nowrap"><?= e(format_time($row['check_in'])) ?></td>
                        <td class="text-nowrap"><?= e(format_time($row['check_out'])) ?></td>
                        <td class="text-nowrap">
                            <?= $row['total_hours'] !== null
                                ? e(format_hours($row['total_hours']))
                                : '<span class="text-muted">Not checked out</span>' ?>
                        </td>
                        <td><span class="badge badge-soft bg-<?= e(attendance_badge($row['status'])) ?>"><?= e($row['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
