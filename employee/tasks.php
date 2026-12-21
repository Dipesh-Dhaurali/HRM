<?php
/**
 * Employee - My Tasks (Daily Task Report).
 * Employees see only the tasks assigned to them and can mark each one as
 * completed (instantly) or incomplete (with a reason).
 */
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('employee');

/* ---------------------- Complete / incomplete ---------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action       = post('action');
    $assignment_id = (int) post('assignment_id');

    if ($assignment_id > 0 && in_array($action, ['complete', 'incomplete'], true)) {
        if ($action === 'complete') {
            $stmt = $pdo->prepare(
                "UPDATE task_assignments
                    SET status = 'Completed', feedback = NULL, completed_at = NOW()
                  WHERE id = :id AND employee_id = :employee_id"
            );
            $stmt->execute([':id' => $assignment_id, ':employee_id' => $user['id']]);
            $ok  = 'Task marked as completed.';
        } else {
            $reason = post('feedback');
            if (mb_strlen($reason) < 3) {
                set_flash('danger', 'Please provide a short reason for marking the task incomplete.');
                redirect('employee/tasks.php');
            }
            if (mb_strlen($reason) > 500) {
                $reason = mb_substr($reason, 0, 500);
            }
            $stmt = $pdo->prepare(
                "UPDATE task_assignments
                    SET status = 'Incomplete', feedback = :feedback, completed_at = NULL
                  WHERE id = :id AND employee_id = :employee_id"
            );
            $stmt->execute([':feedback' => $reason, ':id' => $assignment_id, ':employee_id' => $user['id']]);
            $ok = 'Task marked as incomplete.';
        }

        set_flash($stmt->rowCount() ? 'success' : 'warning',
            $stmt->rowCount() ? $ok : 'That task could not be updated.');
    } else {
        set_flash('danger', 'Invalid task action.');
    }

    redirect('employee/tasks.php');
}

/* ---------------------- My assigned tasks ---------------------- */
$stmt = $pdo->prepare(
    'SELECT ta.id AS assignment_id, ta.status, ta.feedback, ta.completed_at,
            t.title, t.description, t.frequency, t.created_at
       FROM task_assignments ta
       INNER JOIN tasks t ON t.id = ta.task_id
      WHERE ta.employee_id = ?
      ORDER BY (ta.status = \'Pending\') DESC, t.created_at DESC, t.id DESC'
);
$stmt->execute([$user['id']]);
$tasks = $stmt->fetchAll();

$counts = ['Pending' => 0, 'Completed' => 0, 'Incomplete' => 0];
foreach ($tasks as $task) {
    if (isset($counts[$task['status']])) {
        $counts[$task['status']]++;
    }
}

$page_title = 'My Tasks';
$layout     = 'app';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>My Tasks</h2>
        <p>Tasks assigned to you by HR. Mark each one as completed or explain why it is incomplete.</p>
    </div>
    <span class="badge badge-soft bg-<?= $counts['Pending'] ? 'warning' : 'success' ?> align-self-center">
        <i class="bi bi-hourglass-split me-1"></i><?= $counts['Pending'] ?> pending
    </span>
</div>

<div class="row g-3 mb-3">
    <div class="col-4">
        <div class="stat-card text-center">
            <div class="value fs-3"><?= $counts['Pending'] ?></div>
            <div class="label">Pending</div>
        </div>
    </div>
    <div class="col-4">
        <div class="stat-card text-center">
            <div class="value fs-3"><?= $counts['Completed'] ?></div>
            <div class="label">Completed</div>
        </div>
    </div>
    <div class="col-4">
        <div class="stat-card text-center">
            <div class="value fs-3"><?= $counts['Incomplete'] ?></div>
            <div class="label">Incomplete</div>
        </div>
    </div>
</div>

<div class="card-soft">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span><i class="bi bi-clipboard-check me-2 text-primary"></i>Assigned to me</span>
        <div class="d-flex flex-wrap gap-2" data-table-tools="#taskTable">
            <input type="search" class="form-control form-control-sm" style="min-width:180px"
                   data-table-search placeholder="Search task">
            <select class="form-select form-select-sm" data-table-filter="frequency" style="min-width:130px">
                <option value="all">All frequencies</option>
                <option value="Daily">Daily</option>
                <option value="Weekly">Weekly</option>
            </select>
            <select class="form-select form-select-sm" data-table-filter="status" style="min-width:140px">
                <option value="all">All statuses</option>
                <option value="Pending">Pending</option>
                <option value="Completed">Completed</option>
                <option value="Incomplete">Incomplete</option>
            </select>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table align-middle" id="taskTable" data-table>
            <thead>
                <tr>
                    <th>Task</th>
                    <th>Frequency</th>
                    <th>Assigned on</th>
                    <th>Status</th>
                    <th>Feedback</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$tasks): ?>
                <tr>
                    <td colspan="6" class="table-empty">
                        <i class="bi bi-inbox d-block fs-4 mb-1"></i>No tasks have been assigned to you yet.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($tasks as $task): ?>
                    <tr data-search="<?= e(strtolower($task['title'] . ' ' . $task['frequency'] . ' ' . $task['status'] . ' ' . (string) $task['description'])) ?>"
                        data-frequency="<?= e($task['frequency']) ?>"
                        data-status="<?= e($task['status']) ?>">
                        <td style="min-width:220px;max-width:340px">
                            <strong class="d-block"><?= e($task['title']) ?></strong>
                            <?php if ($task['description']): ?>
                                <span class="small text-muted d-inline-block text-truncate" style="max-width:300px"
                                      title="<?= e($task['description']) ?>"><?= e($task['description']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-soft bg-<?= $task['frequency'] === 'Daily' ? 'info' : 'primary' ?>">
                                <?= e($task['frequency']) ?>
                            </span>
                        </td>
                        <td class="text-nowrap"><?= e(format_date($task['created_at'])) ?></td>
                        <td class="text-nowrap">
                            <span class="badge badge-soft bg-<?= e(task_badge($task['status'])) ?>"><?= e($task['status']) ?></span>
                            <?php if ($task['status'] === 'Completed' && $task['completed_at']): ?>
                                <div class="small text-muted mt-1"><?= e(format_date($task['completed_at'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td style="min-width:160px;max-width:260px">
                            <?php if ($task['feedback']): ?>
                                <span class="d-inline-block text-truncate" style="max-width:240px"
                                      title="<?= e($task['feedback']) ?>"><?= e($task['feedback']) ?></span>
                            <?php else: ?>
                                <span class="text-muted">&mdash;</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <form method="post" action="<?= e(url('employee/tasks.php')) ?>" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="complete">
                                <input type="hidden" name="assignment_id" value="<?= (int) $task['assignment_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-success" <?= $task['status'] === 'Completed' ? 'disabled' : '' ?>>
                                    <i class="bi bi-check2"></i> Complete
                                </button>
                            </form>
                            <button type="button" class="btn btn-sm btn-outline-danger ms-1"
                                    data-bs-toggle="modal" data-bs-target="#incompleteModal"
                                    data-assignment-id="<?= (int) $task['assignment_id'] ?>"
                                    data-task-title="<?= e($task['title']) ?>"
                                    <?= $task['status'] === 'Incomplete' ? 'disabled' : '' ?>>
                                <i class="bi bi-x-lg"></i> Incomplete
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Incomplete reason modal -->
<div class="modal fade" id="incompleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="<?= e(url('employee/tasks.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="incomplete">
                <input type="hidden" name="assignment_id" id="incompleteAssignmentId" value="">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-exclamation-octagon me-2 text-danger"></i>Mark task incomplete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-3 small text-muted" id="incompleteSummary"></p>
                    <label class="form-label" for="incompleteReason">Reason</label>
                    <textarea class="form-control" id="incompleteReason" name="feedback" rows="3" maxlength="500"
                              placeholder="Why could you not complete this task?" required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-send me-1"></i>Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('incompleteModal');
    if (!modal) {
        return;
    }
    modal.addEventListener('show.bs.modal', function (event) {
        var btn = event.relatedTarget;
        if (!btn) {
            return;
        }
        document.getElementById('incompleteAssignmentId').value = btn.getAttribute('data-assignment-id') || '';
        document.getElementById('incompleteSummary').textContent = 'Task: ' + btn.getAttribute('data-task-title');
        document.getElementById('incompleteReason').value = '';
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
