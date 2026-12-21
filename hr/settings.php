<?php
/**
 * HR Settings - single, tabbed configuration page for the whole HRM system.
 *
 * Everything on this page is stored in the database and edited through
 * Bootstrap modals + AJAX (see hr/settings_api.php), so no full page reload is
 * ever needed. The data is deliberately self-contained so other modules can
 * reuse the saved configuration later.
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/settings_render.php';

$user = require_role('hr');

/* -------------------------- Load current data -------------------------- */
$company = $pdo->query('SELECT * FROM company_profile WHERE id = 1')->fetch() ?: null;

$leavePolicies = $pdo->query('SELECT * FROM leave_policies ORDER BY is_active DESC, policy_name ASC')->fetchAll();
$companyPolicies = $pdo->query('SELECT * FROM company_policies ORDER BY is_active DESC, title ASC')->fetchAll();
$departments = $pdo->query('SELECT * FROM departments ORDER BY name ASC')->fetchAll();
$designations = $pdo->query('SELECT * FROM designations ORDER BY name ASC')->fetchAll();
$holidays = $pdo->query('SELECT * FROM holidays ORDER BY holiday_date ASC, id ASC')->fetchAll();

$schedule = $pdo->query('SELECT * FROM work_schedule WHERE id = 1')->fetch() ?: null;

$workingDays = [];
if ($schedule && $schedule['working_days'] !== '') {
    $workingDays = array_map('intval', explode(',', (string) $schedule['working_days']));
}
if (!$workingDays) {
    $workingDays = [1, 2, 3, 4, 5];
}
$openTime  = $schedule ? substr((string) $schedule['office_open_time'], 0, 5) : '09:00';
$closeTime = $schedule ? substr((string) $schedule['office_close_time'], 0, 5) : '17:00';

$weekdays = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
$leaveTypes = ['Sick Leave', 'Casual Leave', 'Annual Leave', 'Other'];
$policyCategories = ['General', 'Attendance', 'Leave', 'Code of Conduct', 'Safety', 'IT & Security', 'Finance'];

$page_title = 'HR Settings';
$layout     = 'app';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>HR Settings</h2>
        <p>Manage your company profile, policies, departments and working schedule.</p>
    </div>
    <span class="badge badge-soft bg-primary align-self-center">
        <i class="bi bi-shield-lock me-1"></i>HR / Admin only
    </span>
</div>

<ul class="nav nav-pills settings-tabs mb-4" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-company" type="button" role="tab">
            <i class="bi bi-building me-1"></i>Company Profile
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-leave" type="button" role="tab">
            <i class="bi bi-calendar2-week me-1"></i>Leave Policies
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-policy" type="button" role="tab">
            <i class="bi bi-file-earmark-text me-1"></i>Company Policies
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-org" type="button" role="tab">
            <i class="bi bi-diagram-3 me-1"></i>Departments &amp; Designations
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-schedule" type="button" role="tab">
            <i class="bi bi-clock-history me-1"></i>Working Schedule
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-holiday" type="button" role="tab">
            <i class="bi bi-calendar-heart me-1"></i>Holidays
        </button>
    </li>
</ul>

<div class="tab-content">

    <!-- ------------------------- Company profile ------------------------- -->
    <div class="tab-pane fade show active" id="tab-company" role="tabpanel">
        <div class="card-soft">
            <div class="card-header">
                <i class="bi bi-building me-2 text-primary"></i>Company profile
            </div>
            <div class="card-body" id="companyCard">
                <?= settings_company_card($company) ?>
            </div>
        </div>
    </div>

    <!-- -------------------------- Leave policies ------------------------- -->
    <div class="tab-pane fade" id="tab-leave" role="tabpanel">
        <div class="card-soft">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-calendar2-week me-2 text-primary"></i>Leave policies</span>
                <button type="button" class="btn btn-sm btn-brand" data-bs-toggle="modal" data-bs-target="#leaveModal">
                    <i class="bi bi-plus-lg me-1"></i>Add policy
                </button>
            </div>
            <div class="table-responsive table-wrap">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Policy</th>
                            <th>Leave type</th>
                            <th class="text-center">Days</th>
                            <th>Paid</th>
                            <th>Carry forward</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="leaveRows"><?= settings_leave_rows($leavePolicies) ?></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ------------------------- Company policies ------------------------ -->
    <div class="tab-pane fade" id="tab-policy" role="tabpanel">
        <div class="card-soft">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-file-earmark-text me-2 text-primary"></i>Company policies</span>
                <button type="button" class="btn btn-sm btn-brand" data-bs-toggle="modal" data-bs-target="#policyModal">
                    <i class="bi bi-plus-lg me-1"></i>Add policy
                </button>
            </div>
            <div class="table-responsive table-wrap">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Policy</th>
                            <th>Category</th>
                            <th>Effective date</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="policyRows"><?= settings_policy_rows($companyPolicies) ?></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ------------------- Departments & designations -------------------- -->
    <div class="tab-pane fade" id="tab-org" role="tabpanel">
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card-soft h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-diagram-3 me-2 text-primary"></i>Departments</span>
                        <button type="button" class="btn btn-sm btn-brand" data-bs-toggle="modal"
                                data-bs-target="#nameModal" data-endpoint="department.save" data-modal-label="Department">
                            <i class="bi bi-plus-lg me-1"></i>Add
                        </button>
                    </div>
                    <div class="card-body" id="departmentList">
                        <?= settings_name_rows($departments, 'department', 'No departments yet.') ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card-soft h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-person-badge me-2 text-primary"></i>Designations</span>
                        <button type="button" class="btn btn-sm btn-brand" data-bs-toggle="modal"
                                data-bs-target="#nameModal" data-endpoint="designation.save" data-modal-label="Designation">
                            <i class="bi bi-plus-lg me-1"></i>Add
                        </button>
                    </div>
                    <div class="card-body" id="designationList">
                        <?= settings_name_rows($designations, 'designation', 'No designations yet.') ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ------------------------- Working schedule ------------------------ -->
    <div class="tab-pane fade" id="tab-schedule" role="tabpanel">
        <div class="card-soft">
            <div class="card-header">
                <i class="bi bi-clock-history me-2 text-primary"></i>Working schedule
            </div>
            <div class="card-body">
                <form class="settings-form" data-endpoint="schedule.save">
                    <div class="settings-form-error alert alert-danger d-none"></div>

                    <label class="form-label d-block">Working days</label>
                    <div class="d-flex flex-wrap gap-3 mb-4">
                        <?php foreach ($weekdays as $num => $label): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="working_days[]"
                                       id="wd<?= $num ?>" value="<?= $num ?>" <?= in_array($num, $workingDays, true) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="wd<?= $num ?>"><?= e($label) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="office_open_time">Office opening time</label>
                            <input type="time" class="form-control" id="office_open_time" name="office_open_time"
                                   value="<?= e($openTime) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="office_close_time">Office closing time</label>
                            <input type="time" class="form-control" id="office_close_time" name="office_close_time"
                                   value="<?= e($closeTime) ?>" required>
                        </div>
                    </div>

                    <div class="mt-4 d-flex flex-wrap align-items-center gap-3">
                        <button type="submit" class="btn btn-brand"><i class="bi bi-check2 me-1"></i>Save schedule</button>
                        <span class="text-muted small" id="scheduleSaved">
                            <?= $schedule ? 'Last updated ' . e(format_date($schedule['updated_at'])) : 'Not configured yet.' ?>
                        </span>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ----------------------------- Holidays ---------------------------- -->
    <div class="tab-pane fade" id="tab-holiday" role="tabpanel">
        <div class="card-soft">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-calendar-heart me-2 text-primary"></i>Company holidays</span>
                <button type="button" class="btn btn-sm btn-brand" data-bs-toggle="modal" data-bs-target="#holidayModal">
                    <i class="bi bi-plus-lg me-1"></i>Add holiday
                </button>
            </div>
            <div class="table-responsive table-wrap">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Holiday</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="holidayRows"><?= settings_holiday_rows($holidays) ?></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ============================== Modals ============================== -->

<!-- Company profile -->
<div class="modal fade" id="companyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form class="settings-form" data-endpoint="company.save" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-building me-2"></i>Company profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="settings-form-error alert alert-danger d-none"></div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="company_name">Company name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="company_name" name="company_name" maxlength="150" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="company_logo">Company logo</label>
                            <input type="file" class="form-control" id="company_logo" name="logo"
                                   accept="image/png,image/jpeg,image/gif,image/webp">
                            <div class="form-text">JPG, PNG, GIF or WEBP. Max <?= (int) UPLOAD_MAX_LOGO_KB ?> KB.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="company_contact">Contact number</label>
                            <input type="text" class="form-control" id="company_contact" name="contact_number" maxlength="30">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="company_email">Email address</label>
                            <input type="email" class="form-control" id="company_email" name="email" maxlength="150">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="company_website">Website</label>
                            <input type="text" class="form-control" id="company_website" name="website" maxlength="150"
                                   placeholder="https://example.com">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="company_address">Address</label>
                            <textarea class="form-control" id="company_address" name="address" rows="2" maxlength="255"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand"><i class="bi bi-check2 me-1"></i>Save profile</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Leave policy -->
<div class="modal fade" id="leaveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form class="settings-form" data-endpoint="leave.save">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-calendar2-week me-2"></i>Leave policy</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="settings-form-error alert alert-danger d-none"></div>
                    <input type="hidden" name="id">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="leave_policy_name">Policy name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="leave_policy_name" name="policy_name" maxlength="120" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="leave_type">Leave type <span class="text-danger">*</span></label>
                            <select class="form-select" id="leave_type" name="leave_type" required>
                                <?php foreach ($leaveTypes as $type): ?>
                                    <option value="<?= e($type) ?>"><?= e($type) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="total_days">Total allowed days <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="total_days" name="total_days" min="0" max="365" value="0" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="leave_description">Description</label>
                            <textarea class="form-control" id="leave_description" name="description" rows="3" maxlength="1000"></textarea>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_paid" id="is_paid" value="1" checked>
                                <label class="form-check-label" for="is_paid">Paid leave</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="carry_forward" id="carry_forward" value="1">
                                <label class="form-check-label" for="carry_forward">Allow carry forward</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="leave_active" value="1" checked>
                                <label class="form-check-label" for="leave_active">Active</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand"><i class="bi bi-check2 me-1"></i>Save policy</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Company policy (add/edit) -->
<div class="modal fade" id="policyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form class="settings-form" data-endpoint="policy.save">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-file-earmark-text me-2"></i>Company policy</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="settings-form-error alert alert-danger d-none"></div>
                    <input type="hidden" name="id">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label" for="policy_title">Policy title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="policy_title" name="title" maxlength="150" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="policy_category">Category</label>
                            <input type="text" class="form-control" id="policy_category" name="category"
                                   list="policyCategories" maxlength="80">
                            <datalist id="policyCategories">
                                <?php foreach ($policyCategories as $category): ?>
                                    <option value="<?= e($category) ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="policy_content">Policy content</label>
                            <textarea class="form-control" id="policy_content" name="content" rows="5" maxlength="5000"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="effective_date">Effective date</label>
                            <input type="date" class="form-control" id="effective_date" name="effective_date">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="policy_active" value="1" checked>
                                <label class="form-check-label" for="policy_active">Active</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand"><i class="bi bi-check2 me-1"></i>Save policy</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Company policy (view) -->
<div class="modal fade" id="policyViewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-file-earmark-text me-2"></i><span id="policyViewTitle">Policy</span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge badge-soft bg-primary" id="policyViewCategory">General</span>
                    <span class="badge badge-soft bg-secondary" id="policyViewDate">--</span>
                    <span class="badge badge-soft bg-success" id="policyViewStatus">Active</span>
                </div>
                <p class="mb-0" id="policyViewContent" style="white-space: pre-wrap;"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Department / Designation (shared) -->
<div class="modal fade" id="nameModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form class="settings-form" data-endpoint="department.save">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-diagram-3 me-2"></i><span id="nameModalLabel">Department</span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="settings-form-error alert alert-danger d-none"></div>
                    <input type="hidden" name="id">
                    <label class="form-label" for="nameModalInput">Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="nameModalInput" name="name" maxlength="100" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand"><i class="bi bi-check2 me-1"></i>Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Holiday -->
<div class="modal fade" id="holidayModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form class="settings-form" data-endpoint="holiday.save">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-calendar-heart me-2"></i>Holiday</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="settings-form-error alert alert-danger d-none"></div>
                    <input type="hidden" name="id">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="holiday_date">Holiday date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="holiday_date" name="holiday_date" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="holiday_title">Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="holiday_title" name="title" maxlength="150" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="holiday_description">Description</label>
                            <textarea class="form-control" id="holiday_description" name="description" rows="2" maxlength="1000"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand"><i class="bi bi-check2 me-1"></i>Save holiday</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="settingsToast" class="settings-toast"></div>

<script>
    window.HRMS_SETTINGS = {
        api:  '<?= e(url('hr/settings_api.php')) ?>',
        csrf: '<?= e(csrf_token()) ?>'
    };
</script>
<script src="<?= e(asset_url('assets/js/settings.js')) ?>"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
