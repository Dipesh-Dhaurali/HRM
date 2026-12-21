<?php
/**
 * HR - Daily Task Report.
 * HR creates tasks (Daily / Weekly), assigns them to one or more employees
 * (Select2 multi-select) and can review each employee's feedback and status.
 */
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('hr');

/* ------------------ Employees (used by Select2 + validation) ------------------ */
$employees = $pdo->query(
    "SELECT id, user_id, name, department FROM users WHERE role = 'employee' ORDER BY name"
)->fetchAll();
$valid_employee_ids = array_map(static fn(array $e): int => (int) $e['id'], $employees);

/* ------------------------------ Create / update / delete ------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action  = post('action');
    $task_id = (int) post('task_id');

    if ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM tasks WHERE id = :id');
        $stmt->execute([':id' => $task_id]);
        set_flash($stmt->rowCount() ? 'success' : 'warning',
            $stmt->rowCount() ? 'Task deleted successfully.' : 'Task not found.');
        redirect('hr/tasks.php');
    }

    if (in_array($action, ['create', 'update'], true)) {
        $title       = post('title');
        $description = post('description');
        $frequency   = post('frequency');

        if (mb_strlen($title) > 150) {
            $title = mb_substr($title, 0, 150);
        }

        // Only allow real employee ids coming from the users table.
        $assignees = array_values(array_intersect(
            array_map('intval', (array) ($_POST['employees'] ?? [])),
            $valid_employee_ids
        ));

        $errors = [];
        if ($title === '') {
            $errors[] = 'Task title is required.';
        }
        if (!in_array($frequency, ['Daily', 'Weekly'], true)) {
            $errors[] = 'Select a valid frequency.';
        }
        if (!$assignees) {
            $errors[] = 'Assign the task to at least one employee.';
        }
        if ($action === 'update') {
            $check = $pdo->prepare('SELECT COUNT(*) FROM tasks WHERE id = :id');
            $check->execute([':id' => $task_id]);
            if (!$check->fetchColumn()) {
                $errors[] = 'That task no longer exists.';
            }
        }

        if ($errors) {
            set_flash('danger', implode(' ', $errors));
            redirect('hr/tasks.php');
        }

        if ($action === 'create') {
            $stmt = $pdo->prepare(
                'INSERT INTO tasks (title, description, frequency, created_by) VALUES (:title, :description, :frequency, :created_by)'
            );
            $stmt->execute([
                ':title'       => $title,
                ':description' => $description !== '' ? $description : null,
                ':frequency'   => $frequency,
                ':created_by'  => $user['id'],
            ]);
            $task_id = (int) $pdo->lastInsertId();
            $message = 'Task created and assigned to ' . count($assignees) . ' employee(s).';
        } else {
            $stmt = $pdo->prepare(
                'UPDATE tasks SET title = :title, description = :description, frequency = :frequency WHERE id = :id'
            );
            $stmt->execute([
                ':title'       => $title,
                ':description' => $description !== '' ? $description : null,
                ':frequency'   => $frequency,
                ':id'          => $task_id,
            ]);
            $message = 'Task updated successfully.';
        }

        // Reconcile assignments: drop removed employees, add new ones.
        $current = $pdo->prepare('SELECT employee_id FROM task_assignments WHERE task_id = :id');
        $current->execute([':id' => $task_id]);
        $current_ids = array_map('intval', $current->fetchAll(PDO::FETCH_COLUMN));

        $remove = array_diff($current_ids, $assignees);
        if ($remove) {
            $in = implode(',', array_fill(0, count($remove), '?'));
            $del = $pdo->prepare("DELETE FROM task_assignments WHERE task_id = ? AND employee_id IN ($in)");
            $del->execute(array_merge([$task_id], array_values($remove)));
        }

        $insert = $pdo->prepare('INSERT IGNORE INTO task_assignments (task_id, employee_id) VALUES (:task_id, :employee_id)');
        foreach (array_diff($assignees, $current_ids) as $employee_id) {
            $insert->execute([':task_id' => $task_id, ':employee_id' => $employee_id]);
        }

        set_flash('success', $message);
        redirect('hr/tasks.php');
    }

    set_flash('danger', 'Invalid task action.');
    redirect('hr/tasks.php');
}

/* ------------------------------ Filters ------------------------------ */
$search    = get('q');
$frequency = get('frequency');
$status    = get('status');

$where  = [];
$params = [];

if ($search !== '') {
    $where[] = '(t.title LIKE :q_title OR u.name LIKE :q_name OR u.user_id LIKE :q_id)';
    $like = '%' . $search . '%';
    $params[':q_title'] = $like;
    $params[':q_name']  = $like;
    $params[':q_id']    = $like;
}
if (in_array($frequency, ['Daily', 'Weekly'], true)) {
    $where[]              = 't.frequency = :frequency';
    $params[':frequency'] = $frequency;
}
if (in_array($status, ['Pending', 'Completed', 'Incomplete'], true)) {
    $where[]           = 'ta.status = :status';
    $params[':status'] = $status;
}

$sql = 'SELECT ta.id AS assignment_id, ta.status, ta.feedback, ta.completed_at, ta.updated_at,
               t.id AS task_id, t.title, t.description, t.frequency, t.created_at,
               u.name, u.user_id, u.department
          FROM task_assignments ta
          INNER JOIN tasks t ON t.id = ta.task_id
          INNER JOIN users u ON u.id = ta.employee_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . " ORDER BY (ta.status = 'Pending') DESC, t.created_at DESC, t.id DESC, u.name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Map each task id -> assigned employee ids (used to pre-fill the edit modal).
$task_employees = [];
foreach ($pdo->query('SELECT task_id, employee_id FROM task_assignments') as $map) {
    $task_employees[(int) $map['task_id']][] = (int) $map['employee_id'];
}

$pending = 0;
foreach ($rows as $row) {
    if ($row['status'] === 'Pending') {
        $pending++;
    }
}

$page_title = 'Daily Tasks';
$layout     = 'app';
$extra_head = '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">'
    . '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Daily Task Report</h2>
        <p>Create tasks, assign them to employees and review their feedback.</p>
    </div>
    <div class="d-flex align-items-center gap-2 align-self-center">
        <span class="badge badge-soft bg-<?= $pending ? 'warning' : 'success' ?>">
            <i class="bi bi-hourglass-split me-1"></i><?= $pending ?> pending
        </span>
        <button type="button" class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#taskModal">
            <i class="bi bi-plus-lg me-1"></i>New task
        </button>
    </div>
</div>

<form class="filter-bar mb-3" method="get" action="<?= e(url('hr/tasks.php')) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-lg-6">
            <label class="form-label" for="q">Search task or employee</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" id="q" name="q" value="<?= e($search) ?>"
                       placeholder="Task title, employee name or ID">
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <label class="form-label" for="frequency">Frequency</label>
            <select class="form-select" id="frequency" name="frequency">
                <option value="">All frequencies</option>
                <option value="Daily" <?= $frequency === 'Daily' ? 'selected' : '' ?>>Daily</option>
                <option value="Weekly" <?= $frequency === 'Weekly' ? 'selected' : '' ?>>Weekly</option>
            </select>
        </div>
        <div class="col-sm-6 col-lg-3">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All statuses</option>
                <?php foreach (['Pending', 'Completed', 'Incomplete'] as $option): ?>
                    <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 d-flex gap-2 mt-2">
            <button type="submit" class="btn btn-brand"><i class="bi bi-funnel me-1"></i>Apply filters</button>
            <a href="<?= e(url('hr/tasks.php')) ?>" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="card-soft">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span><i class="bi bi-clipboard-check me-2 text-primary"></i>Assigned tasks</span>
        <span class="small text-muted">
            <?= count($rows) ?> assignment<?= count($rows) === 1 ? '' : 's' ?> &middot; <?= $pending ?> pending
        </span>
    </div>

    <div class="table-wrap">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Task</th>
                    <th>Frequency</th>
                    <th>Employee</th>
                    <th>Assigned on</th>
                    <th>Status</th>
                    <th>Feedback</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr>
                    <td colspan="7" class="table-empty">
                        <i class="bi bi-inbox d-block fs-4 mb-1"></i>
                        No tasks yet. Click <strong>New task</strong> to create one.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td style="min-width:220px;max-width:340px">
                            <strong class="d-block"><?= e($row['title']) ?></strong>
                            <?php if ($row['description']): ?>
                                <span class="small text-muted d-inline-block text-truncate" style="max-width:300px"
                                      title="<?= e($row['description']) ?>"><?= e($row['description']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-soft bg-<?= $row['frequency'] === 'Daily' ? 'info' : 'primary' ?>">
                                <?= e($row['frequency']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="emp-cell">
                                <span class="avatar avatar-sm"><?= e(strtoupper(substr($row['name'], 0, 1))) ?></span>
                                <div>
                                    <strong class="d-block"><?= e($row['name']) ?></strong>
                                    <span class="small text-muted"><?= e($row['user_id']) ?></span>
                                </div>
                            </div>
                        </td>
                        <td class="text-nowrap"><?= e(format_date($row['created_at'])) ?></td>
                        <td style="min-width:130px">
                            <span class="badge badge-soft bg-<?= e(task_badge($row['status'])) ?>"><?= e($row['status']) ?></span>
                            <?php if ($row['status'] === 'Completed' && $row['completed_at']): ?>
                                <div class="small text-muted mt-1"><?= e(format_date($row['completed_at'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td style="min-width:160px;max-width:260px">
                            <?php if ($row['feedback']): ?>
                                <span class="small d-inline-block text-truncate" style="max-width:240px"
                                      title="<?= e($row['feedback']) ?>"><?= e($row['feedback']) ?></span>
                            <?php else: ?>
                                <span class="text-muted small">&mdash;</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-secondary"
                                    data-bs-toggle="modal" data-bs-target="#feedbackModal"
                                    data-title="<?= e($row['title']) ?>"
                                    data-description="<?= e($row['description'] ?? '') ?>"
                                    data-employee="<?= e($row['name'] . ' (' . $row['user_id'] . ')') ?>"
                                    data-frequency="<?= e($row['frequency']) ?>"
                                    data-assigned="<?= e(format_date($row['created_at'])) ?>"
                                    data-updated="<?= e(format_date($row['updated_at'])) ?>"
                                    data-status="<?= e($row['status']) ?>"
                                    data-badge="<?= e(task_badge($row['status'])) ?>"
                                    data-feedback="<?= e($row['feedback'] ?? '') ?>"
                                    title="View feedback">
                                <i class="bi bi-chat-left-text"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary ms-1"
                                    data-bs-toggle="modal" data-bs-target="#taskModal"
                                    data-task-id="<?= (int) $row['task_id'] ?>"
                                    data-title="<?= e($row['title']) ?>"
                                    data-description="<?= e($row['description'] ?? '') ?>"
                                    data-frequency="<?= e($row['frequency']) ?>"
                                    data-employees="<?= e(implode(',', $task_employees[$row['task_id']] ?? [])) ?>"
                                    title="Edit task">
                                <i class="bi bi-pencil-square"></i>
                            </button>
                            <form method="post" action="<?= e(url('hr/tasks.php')) ?>" class="d-inline"
                                  data-confirm="Delete this task and all its assignments?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="task_id" value="<?= (int) $row['task_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger ms-1" title="Delete task">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create / edit task modal -->
<div class="modal fade" id="taskModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form method="post" action="<?= e(url('hr/tasks.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" id="taskAction" value="create">
                <input type="hidden" name="task_id" id="taskIdField" value="">
                <div class="modal-header">
                    <h5 class="modal-title" id="taskModalLabel"><i class="bi bi-plus-circle me-2 text-primary"></i>New task</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label" for="taskTitleField">Task title</label>
                            <input type="text" class="form-control" id="taskTitleField" name="title"
                                   maxlength="150" placeholder="e.g. Submit daily progress report" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="taskFreqField">Frequency</label>
                            <select class="form-select" id="taskFreqField" name="frequency" required>
                                <option value="Daily">Daily</option>
                                <option value="Weekly">Weekly</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="taskDescField">Description <span class="text-muted">(optional)</span></label>
                            <textarea class="form-control" id="taskDescField" name="description" rows="3"
                                      placeholder="Short instructions for the employee"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="taskEmployees">Assign to employees</label>
                            <select class="form-select" id="taskEmployees" name="employees[]" multiple="multiple" required>
                                <?php foreach ($employees as $employee): ?>
                                    <option value="<?= (int) $employee['id'] ?>">
                                        <?= e($employee['name'] . ' (' . $employee['user_id'] . ($employee['department'] ? ' - ' . $employee['department'] : '') . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!$employees): ?>
                                <div class="form-text text-danger">No employee accounts found. Register employees first.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand"><i class="bi bi-check2 me-1"></i>Save task</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Feedback modal -->
<div class="modal fade" id="feedbackModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-chat-left-text me-2 text-primary"></i>Task feedback</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <h6 id="fbTitle" class="mb-1"></h6>
                <p id="fbDescription" class="text-muted small mb-3"></p>
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted fw-normal">Employee</dt>
                    <dd class="col-7 mb-2" id="fbEmployee"></dd>
                    <dt class="col-5 text-muted fw-normal">Frequency</dt>
                    <dd class="col-7 mb-2" id="fbFrequency"></dd>
                    <dt class="col-5 text-muted fw-normal">Assigned on</dt>
                    <dd class="col-7 mb-2" id="fbAssigned"></dd>
                    <dt class="col-5 text-muted fw-normal">Status</dt>
                    <dd class="col-7 mb-2" id="fbStatus"></dd>
                    <dt class="col-5 text-muted fw-normal">Last update</dt>
                    <dd class="col-7 mb-0" id="fbUpdated"></dd>
                </dl>
                <div class="mt-3">
                    <div class="small text-muted mb-1">Employee feedback / reason</div>
                    <div class="border rounded-3 p-3 bg-light" id="fbFeedback"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
jQuery(function ($) {
    $('#taskEmployees').select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: 'Select one or more employees',
        dropdownParent: $('#taskModal')
    });

    // Fill the create / edit modal.
    document.getElementById('taskModal').addEventListener('show.bs.modal', function (event) {
        var btn = event.relatedTarget;
        var editing = btn && btn.hasAttribute('data-task-id');
        var attr = function (key) { return btn ? (btn.getAttribute('data-' + key) || '') : ''; };

        document.getElementById('taskModalLabel').innerHTML = editing
            ? '<i class="bi bi-pencil-square me-2 text-primary"></i>Edit task'
            : '<i class="bi bi-plus-circle me-2 text-primary"></i>New task';
        document.getElementById('taskAction').value      = editing ? 'update' : 'create';
        document.getElementById('taskIdField').value     = editing ? attr('task-id') : '';
        document.getElementById('taskTitleField').value  = editing ? attr('title') : '';
        document.getElementById('taskDescField').value   = editing ? attr('description') : '';
        document.getElementById('taskFreqField').value   = editing ? attr('frequency') : 'Daily';

        var ids = editing ? attr('employees').split(',').filter(Boolean) : [];
        $('#taskEmployees').val(ids).trigger('change');
    });

    // Fill the feedback modal.
    document.getElementById('feedbackModal').addEventListener('show.bs.modal', function (event) {
        var btn = event.relatedTarget;
        var get = function (key) { return btn ? (btn.getAttribute('data-' + key) || '') : ''; };

        document.getElementById('fbTitle').textContent = get('title');
        var desc = document.getElementById('fbDescription');
        desc.textContent = get('description');
        desc.style.display = get('description') ? '' : 'none';
        document.getElementById('fbEmployee').textContent  = get('employee');
        document.getElementById('fbFrequency').textContent = get('frequency');
        document.getElementById('fbAssigned').textContent  = get('assigned');
        document.getElementById('fbUpdated').textContent   = get('updated') || '-';
        document.getElementById('fbStatus').innerHTML =
            '<span class="badge badge-soft bg-' + (get('badge') || 'secondary') + '">' + get('status') + '</span>';
        document.getElementById('fbFeedback').textContent = get('feedback') || 'No feedback provided yet.';
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
