<?php
/**
 * HR - Employee Performance Review.
 *
 * One HR dashboard: a Select2 employee search loads that employee's full
 * performance breakdown (AJAX, no page reload) and a leaderboard shows the
 * top three performers over the latest 30 days.
 *
 * Overall = Attendance (40%) + Daily Task Report (60%), both produced by the
 * shared performance_score() helper so the leaderboard and the individual
 * detail always use identical scoring rules.
 */
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('hr');

/* ------------------------------ Review window ------------------------------ */
$window_end   = date('Y-m-d');
$window_start = date('Y-m-d', strtotime('-' . (REVIEW_PERIOD_DAYS - 1) . ' days'));

/* ------------------------------ Attendance aggregates ------------------------------ */
$attendance_stmt = $pdo->prepare(
    "SELECT u.id,
            SUM(CASE WHEN a.status = 'Present'  THEN 1 ELSE 0 END) AS present_days,
            SUM(CASE WHEN a.status = 'Half Day' THEN 1 ELSE 0 END) AS half_days
       FROM users u
       LEFT JOIN attendance a
              ON a.employee_id = u.id
             AND a.attendance_date BETWEEN :start AND :end
      WHERE u.role = 'employee'
      GROUP BY u.id, u.name"
);
$attendance_stmt->execute([':start' => $window_start, ':end' => $window_end]);

$attendance_map = [];
foreach ($attendance_stmt as $row) {
    $attendance_map[(int) $row['id']] = [
        'present' => (int) $row['present_days'],
        'half'    => (int) $row['half_days'],
    ];
}

/* ------------------------------ Approved leave days ------------------------------ */
$leave_stmt = $pdo->prepare(
    "SELECT employee_id, start_date, end_date
       FROM leave_applications
      WHERE status = 'Approved'
        AND start_date <= :end
        AND end_date   >= :start"
);
$leave_stmt->execute([':start' => $window_start, ':end' => $window_end]);

$leave_days = []; // employee id => approved leave days inside the window
foreach ($leave_stmt as $row) {
    $employee_id = (int) $row['employee_id'];
    $from = max(strtotime($row['start_date']), strtotime($window_start));
    $to   = min(strtotime($row['end_date']),   strtotime($window_end));

    for ($day = $from; $day <= $to; $day = strtotime('+1 day', $day)) {
        $leave_days[$employee_id] = ($leave_days[$employee_id] ?? 0) + 1;
    }
}

/* ------------------------------ DTR (frequency weighted) ------------------------------ */
$dtr_stmt = $pdo->query(
    "SELECT ta.employee_id, ta.status, ta.feedback, t.title, t.frequency
       FROM task_assignments ta
       INNER JOIN tasks t ON t.id = ta.task_id"
);

$dtr_map = [];
foreach ($dtr_stmt as $row) {
    $employee_id = (int) $row['employee_id'];
    $weight      = dtr_weight($row['frequency']); // Daily = 1, Weekly = 6
    $bucket      = strtolower($row['status']);    // completed / incomplete / pending

    $dtr_map[$employee_id]['total'] = ($dtr_map[$employee_id]['total'] ?? 0) + $weight;
    $dtr_map[$employee_id][$bucket] = ($dtr_map[$employee_id][$bucket] ?? 0) + $weight;

    if ($row['status'] === 'Incomplete' && trim((string) $row['feedback']) !== '') {
        $dtr_map[$employee_id]['feedback'][] = ['title' => $row['title'], 'reason' => $row['feedback']];
    }
}

/* ------------------------------ Employees + scores ------------------------------ */
$employees = $pdo->query(
    "SELECT id, user_id, name, department FROM users WHERE role = 'employee' ORDER BY name"
)->fetchAll();

$results = [];
foreach ($employees as $employee) {
    $employee_id = (int) $employee['id'];

    $attendance          = $attendance_map[$employee_id] ?? ['present' => 0, 'half' => 0];
    $attendance['leave'] = $leave_days[$employee_id] ?? 0;

    $metrics = performance_score($attendance, $dtr_map[$employee_id] ?? []);

    $metrics['id']         = $employee_id;
    $metrics['name']       = $employee['name'];
    $metrics['user_id']    = $employee['user_id'];
    $metrics['department'] = $employee['department'];
    $metrics['feedback']   = $dtr_map[$employee_id]['feedback'] ?? [];

    $results[$employee_id] = $metrics;
}

/* ------------------------------ Leaderboard (top 3) ------------------------------ */
$ranking = array_values($results);
usort($ranking, static function (array $a, array $b): int {
    return $b['overall'] <=> $a['overall'] ?: strcmp($a['name'], $b['name']);
});
$top_three = array_slice($ranking, 0, 3);

/* ------------------------------ AJAX: one employee's breakdown ------------------------------ */
if (get('ajax') === 'performance') {
    header('Content-Type: application/json');

    $employee_id = (int) get('employee_id');

    if (!isset($results[$employee_id])) {
        echo json_encode(['ok' => false, 'message' => 'Employee not found.']);
        exit;
    }

    $metrics = $results[$employee_id];

    echo json_encode([
        'ok'       => true,
        'employee' => [
            'id'         => $metrics['id'],
            'name'       => $metrics['name'],
            'user_id'    => $metrics['user_id'],
            'department' => $metrics['department'],
        ],
        'window'   => [
            'start'        => format_date($window_start),
            'end'          => format_date($window_end),
            'working_days' => REVIEW_WORKING_DAYS,
        ],
        'metrics'  => $metrics,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$page_title = 'Performance Review';
$layout     = 'app';
$extra_head = '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">'
    . '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Employee Performance Review</h2>
        <p>Attendance (40%) + Daily Task Report (60%) over the last <?= (int) REVIEW_PERIOD_DAYS ?> days.</p>
    </div>
    <span class="badge badge-soft bg-info align-self-center">
        <i class="bi bi-calendar-week me-1"></i><?= e(format_date($window_start)) ?> &ndash; <?= e(format_date($window_end)) ?>
        &middot; <?= (int) REVIEW_WORKING_DAYS ?> working days
    </span>
</div>

<!-- Highlighted employee search (top centre) -->
<div class="card-soft mb-4">
    <div class="card-body">
        <div class="row justify-content-center">
            <div class="col-lg-7 text-center">
                <label class="form-label d-block mb-2" for="employeeSearch">
                    <i class="bi bi-person-badge me-1 text-primary"></i>Search employee to review
                </label>
                <select class="form-select form-select-lg" id="employeeSearch">
                    <option value=""></option>
                    <?php foreach ($employees as $employee): ?>
                        <option value="<?= (int) $employee['id'] ?>">
                            <?= e($employee['name'] . ' (' . $employee['user_id'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Search by employee name or ID. The full breakdown loads without leaving this page.</div>
                <?php if (!$employees): ?>
                    <div class="form-text text-danger">No employee accounts found. Register employees first.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div id="reviewPlaceholder" class="empty-state">
    <i class="bi bi-person-badge"></i>
    Pick an employee above to see their performance breakdown.
</div>

<!-- AJAX result panel -->
<div id="reviewResult" class="d-none">
    <div class="card-soft mb-4">
        <div class="card-body">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <div class="emp-cell mb-3">
                        <span class="avatar" id="rvAvatar">?</span>
                        <div>
                            <strong class="d-block fs-5" id="rvName">--</strong>
                            <span class="small text-muted" id="rvMeta">--</span>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small text-muted fw-semibold">Overall performance</span>
                        <span id="rvGrade" class="badge badge-soft bg-primary">--</span>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="progress flex-grow-1" style="height:14px" role="progressbar" aria-label="Overall performance">
                            <div class="progress-bar" id="rvBar" style="width:0%"></div>
                        </div>
                        <span class="fs-4 fw-bold" id="rvOverall">0%</span>
                    </div>
                    <div class="small text-muted mt-2">
                        <i class="bi bi-calendar2-check me-1"></i>Attendance <strong id="rvAttScore">0</strong>/40
                        &middot;
                        <i class="bi bi-clipboard-check ms-2 me-1"></i>DTR <strong id="rvDtrScore">0</strong>/60
                        &middot; <span id="rvWindow"></span>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div style="position:relative;height:210px" class="mt-3 mt-lg-0">
                        <canvas id="reviewDetailChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Attendance -->
        <div class="col-lg-6">
            <div class="card-soft h-100">
                <div class="card-header">
                    <span><i class="bi bi-calendar2-check me-2 text-primary"></i>Attendance
                        <span class="text-muted fw-normal small">(40%)</span></span>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-4"><div class="mini-stat"><div class="value" id="rvWorking">0</div><div class="label">Working days</div></div></div>
                        <div class="col-4"><div class="mini-stat"><div class="value" id="rvPresent">0</div><div class="label">Present</div></div></div>
                        <div class="col-4"><div class="mini-stat"><div class="value" id="rvHalf">0</div><div class="label">Half day</div></div></div>
                        <div class="col-4"><div class="mini-stat"><div class="value" id="rvAbsent">0</div><div class="label">Absent</div></div></div>
                        <div class="col-4"><div class="mini-stat"><div class="value" id="rvLeave">0</div><div class="label">Approved leave</div></div></div>
                        <div class="col-4"><div class="mini-stat"><div class="value" id="rvAttPct">0%</div><div class="label">Attendance</div></div></div>
                    </div>
                    <div class="score-tag mt-3">
                        <span>Attendance score</span><strong id="rvAttScoreBox">0 / 40</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daily Task Report -->
        <div class="col-lg-6">
            <div class="card-soft h-100">
                <div class="card-header">
                    <span><i class="bi bi-clipboard-check me-2 text-primary"></i>Daily Task Report
                        <span class="text-muted fw-normal small">(60%)</span></span>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-4"><div class="mini-stat"><div class="value" id="rvDtrTotal">0</div><div class="label">Assigned units</div></div></div>
                        <div class="col-4"><div class="mini-stat"><div class="value" id="rvDtrCompleted">0</div><div class="label">Completed</div></div></div>
                        <div class="col-4"><div class="mini-stat"><div class="value" id="rvDtrIncomplete">0</div><div class="label">Incomplete</div></div></div>
                        <div class="col-4"><div class="mini-stat"><div class="value" id="rvDtrPending">0</div><div class="label">Pending</div></div></div>
                        <div class="col-6"><div class="mini-stat"><div class="value" id="rvDtrPct">0%</div><div class="label">Completion</div></div></div>
                    </div>
                    <div class="form-text">A completed Weekly task counts as <?= (int) DTR_WEEKLY_WEIGHT ?> daily units, a Daily task as 1.</div>
                    <div class="score-tag mt-3">
                        <span>DTR score</span><strong id="rvDtrScoreBox">0 / 60</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Incomplete task feedback -->
    <div class="card-soft mt-4">
        <div class="card-header">
            <span><i class="bi bi-chat-left-text me-2 text-primary"></i>Incomplete task feedback</span>
        </div>
        <div class="card-body" id="rvFeedback"></div>
    </div>
</div>

<!-- Top performers -->
<div class="card-soft mt-4" id="topPerformers">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span><i class="bi bi-trophy me-2 text-primary"></i>Top performing employees</span>
        <span class="small text-muted">Last <?= (int) REVIEW_PERIOD_DAYS ?> days</span>
    </div>
    <div class="card-body">
        <?php if (!$top_three): ?>
            <div class="empty-state"><i class="bi bi-people"></i>No employee accounts to rank yet.</div>
        <?php else: ?>
            <div class="row g-3 mb-4">
                <?php $medals = ['#f59e0b', '#94a3b8', '#b45309']; ?>
                <?php foreach ($top_three as $index => $row): ?>
                    <div class="col-md-4">
                        <div class="rank-card <?= $index === 0 ? 'rank-1' : '' ?>">
                            <span class="rank-badge">#<?= $index + 1 ?></span>
                            <?php if ($index === 0): ?>
                                <span class="rank-crown"><i class="bi bi-trophy-fill"></i></span>
                            <?php endif; ?>
                            <div class="d-flex align-items-center gap-3 mt-3">
                                <span class="avatar" style="background: <?= e($medals[$index] ?? '#64748b') ?>">
                                    <?= e(strtoupper(substr($row['name'], 0, 1))) ?>
                                </span>
                                <div class="min-w-0">
                                    <strong class="d-block text-truncate"><?= e($row['name']) ?></strong>
                                    <span class="small text-muted text-truncate d-block">
                                        <?= e($row['user_id']) ?><?= $row['department'] ? ' &middot; ' . e($row['department']) : '' ?>
                                    </span>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between align-items-end mt-3">
                                <span class="fs-3 fw-bold"><?= e(number_format($row['overall'], 1)) ?>%</span>
                                <span class="badge badge-soft bg-<?= e($row['grade_badge']) ?>"><?= e($row['grade']) ?></span>
                            </div>
                            <div class="small text-muted mt-1">
                                Attendance <?= e(number_format($row['attendance_score'], 1)) ?>/40
                                &middot; DTR <?= e(number_format($row['dtr_score'], 1)) ?>/60
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <h6 class="mb-3">Overall performance comparison</h6>
            <div style="position:relative;height:300px">
                <canvas id="reviewTop3Chart"></canvas>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
jQuery(function ($) {
    var endpoint = <?= json_encode(url('hr/review.php')) ?>;
    var detailChart = null;
    var $placeholder = $('#reviewPlaceholder');
    var placeholderHtml = $placeholder.html();

    $('#employeeSearch').select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: 'Type an employee name or ID...',
        allowClear: true
    }).on('change', function () {
        var employeeId = $(this).val();

        if (!employeeId) {
            $('#reviewResult').addClass('d-none');
            $('#topPerformers').removeClass('d-none');
            $placeholder.removeClass('d-none').html(placeholderHtml);
            return;
        }

        // Focus mode: while one employee is selected, hide the leaderboard.
        $('#topPerformers').addClass('d-none');

        $placeholder.removeClass('d-none').html(
            '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Loading performance...'
        );

        $.ajax({
            url: endpoint,
            data: { ajax: 'performance', employee_id: employeeId },
            dataType: 'json'
        }).done(function (res) {
            if (!res || !res.ok) {
                $('#reviewResult').addClass('d-none');
                $placeholder.html('<span class="text-danger">' + ((res && res.message) || 'Unable to load data.') + '</span>');
                return;
            }
            renderPerformance(res);
        }).fail(function () {
            $('#reviewResult').addClass('d-none');
            $placeholder.html('<span class="text-danger">Could not load performance data. Please try again.</span>');
        });
    });

    function renderPerformance(res) {
        var m = res.metrics;

        $placeholder.addClass('d-none');
        $('#reviewResult').removeClass('d-none');

        $('#rvAvatar').text((res.employee.name || '?').charAt(0).toUpperCase());
        $('#rvName').text(res.employee.name);
        $('#rvMeta').text(res.employee.user_id + (res.employee.department ? ' \u00b7 ' + res.employee.department : ''));

        $('#rvOverall').text(m.overall + '%');
        $('#rvBar').attr('class', 'progress-bar bg-' + m.grade_badge).css('width', Math.min(100, m.overall) + '%');
        $('#rvGrade').text(m.grade).attr('class', 'badge badge-soft bg-' + m.grade_badge);
        $('#rvAttScore').text(m.attendance_score);
        $('#rvDtrScore').text(m.dtr_score);
        $('#rvWindow').text('Last ' + res.window.working_days + ' working days (' + res.window.start + ' \u2013 ' + res.window.end + ')');

        $('#rvWorking').text(m.working_days);
        $('#rvPresent').text(m.present_days);
        $('#rvHalf').text(m.half_days);
        $('#rvAbsent').text(m.absent_days);
        $('#rvLeave').text(m.leave_days);
        $('#rvAttPct').text(m.attendance_pct + '%');
        $('#rvAttScoreBox').text(m.attendance_score + ' / 40');

        $('#rvDtrTotal').text(m.dtr_total);
        $('#rvDtrCompleted').text(m.dtr_completed);
        $('#rvDtrIncomplete').text(m.dtr_incomplete);
        $('#rvDtrPending').text(m.dtr_pending);
        $('#rvDtrPct').text(m.dtr_pct + '%');
        $('#rvDtrScoreBox').text(m.dtr_score + ' / 60');

        var $feedback = $('#rvFeedback').empty();
        if (!m.feedback || !m.feedback.length) {
            $('<div class="text-muted small"></div>')
                .append($('<i class="bi bi-check2-circle me-1"></i>'))
                .append(document.createTextNode('No incomplete tasks with feedback.'))
                .appendTo($feedback);
        } else {
            m.feedback.forEach(function (item) {
                var $row = $('<div class="feedback-row"></div>');
                $('<div class="fw-semibold"></div>').text(item.title).appendTo($row);
                $('<div class="small text-muted"></div>').text(item.reason).appendTo($row);
                $feedback.append($row);
            });
        }

        var chartData = [
            m.attendance_score,
            m.dtr_score,
            Math.max(0, Math.round((100 - m.overall) * 10) / 10)
        ];

        if (detailChart) {
            detailChart.data.datasets[0].data = chartData;
            detailChart.update();
        } else {
            detailChart = new Chart(document.getElementById('reviewDetailChart'), {
                type: 'doughnut',
                data: {
                    labels: ['Attendance (40%)', 'DTR (60%)', 'Missed'],
                    datasets: [{ data: chartData, backgroundColor: ['#4f46e5', '#06b6d4', '#e2e8f0'], borderWidth: 0 }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                        tooltip: { callbacks: { label: function (c) { return c.label + ': ' + c.parsed + ' pts'; } } }
                    }
                }
            });
        }
    }
});
</script>

<?php if ($top_three): ?>
<script>
window.HRMS_CHARTS = window.HRMS_CHARTS || [];
window.HRMS_CHARTS.push({
    id: 'reviewTop3Chart',
    config: {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($top_three, 'name')) ?>,
            datasets: [{
                label: 'Overall performance (%)',
                data: <?= json_encode(array_column($top_three, 'overall')) ?>,
                backgroundColor: ['#4f46e5', '#7c3aed', '#06b6d4'],
                borderRadius: 10,
                maxBarThickness: 72
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    ticks: { callback: function (value) { return value + '%'; } }
                },
                x: { grid: { display: false } }
            },
            plugins: { legend: { display: false } }
        }
    }
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
