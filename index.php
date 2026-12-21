<?php
/**
 * HRMS - Landing page (default page of the application)
 */
require_once __DIR__ . '/includes/functions.php';

// Already signed in? Send the user straight to their dashboard.
$current_user = current_user();
if ($current_user) {
    redirect(dashboard_page($current_user['role']));
}

$page_title = 'Welcome';
$layout     = 'public';
require_once __DIR__ . '/includes/header.php';

$hero_image = asset_url('media/FrontPage.png');
?>

<!-- ================= HERO ================= -->
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="hero-badge"><i class="bi bi-stars"></i> Lightweight HR platform for small teams</span>

                <h1 class="hero-title">Manage Your Workforce <span class="text-gradient">Smarter</span></h1>

                <p class="hero-lead">
                    HRMS is a complete Human Resource Management System that keeps attendance tracking,
                    leave applications and employee records in one clean dashboard - for both HR teams
                    and employees.
                </p>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="<?= e(url('auth/register_hr.php')) ?>" class="btn btn-brand btn-lg">
                        <i class="bi bi-shield-check me-2"></i>Register as HR
                    </a>
                    <a href="<?= e(url('auth/register_employee.php')) ?>" class="btn btn-outline-brand btn-lg">
                        <i class="bi bi-person-badge me-2"></i>Register as Employee
                    </a>
                </div>

                <div class="d-flex flex-wrap gap-3 mt-3 small">
                    <a href="<?= e(url('auth/login_hr.php')) ?>" class="text-decoration-none fw-semibold">
                        <i class="bi bi-box-arrow-in-right me-1"></i>HR Login
                    </a>
                    <a href="<?= e(url('auth/login_employee.php')) ?>" class="text-decoration-none fw-semibold">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Employee Login
                    </a>
                </div>

                <div class="hero-stats">
                    <div><strong>2</strong><span>User roles</span></div>
                    <div><strong>1-click</strong><span>Check in / out</span></div>
                    <div><strong><?= (int) FULL_DAY_HOURS ?> hrs</strong><span>Full day threshold</span></div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="hero-visual">
                    <div class="visual-card">
                        <img src="<?= e($hero_image) ?>" alt="HR dashboards and employee attendance illustration">
                    </div>
                    <div class="float-card top">
                        <i class="bi bi-fingerprint text-primary"></i>
                        <span>Attendance recorded<span class="d-block text-success" style="font-size:.75rem">Checked in at 09:04 AM</span></span>
                    </div>
                    <div class="float-card bottom">
                        <i class="bi bi-envelope-paper text-warning"></i>
                        <span>Leave request<span class="d-block text-muted" style="font-size:.75rem">Pending HR review</span></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ================= FEATURES ================= -->
<section class="section section-alt" id="features">
    <div class="container">
        <div class="section-head">
            <span class="role-pill hr"><i class="bi bi-grid-1x2"></i> Core modules</span>
            <h2 class="mt-3">Everything a small HR team needs</h2>
            <p>Focused on the two modules that matter most: attendance tracking and leave management.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <span class="feature-icon"><i class="bi bi-calendar2-check"></i></span>
                    <h5>Attendance tracking</h5>
                    <p>Employees check in and check out with one click. Working hours are calculated automatically and stored as one record per day.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <span class="feature-icon alt-2"><i class="bi bi-journal-text"></i></span>
                    <h5>Leave management</h5>
                    <p>Apply for sick, casual or annual leave in seconds and follow the status of every request from a single list.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <span class="feature-icon alt-3"><i class="bi bi-shield-lock"></i></span>
                    <h5>Role based access</h5>
                    <p>Separate dashboards for HR and employees, secured with hashed passwords, sessions, CSRF tokens and access guards.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <span class="feature-icon alt-4"><i class="bi bi-speedometer2"></i></span>
                    <h5>Live dashboards</h5>
                    <p>Totals for employees, attendance records and leave applications, plus the latest activity at a glance.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <span class="feature-icon alt-5"><i class="bi bi-search"></i></span>
                    <h5>Search &amp; filter</h5>
                    <p>Filter attendance and leave tables instantly by employee, department, date or status - no page reloads.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <span class="feature-icon alt-6"><i class="bi bi-phone"></i></span>
                    <h5>Responsive design</h5>
                    <p>Bootstrap 5 layouts that feel native on desktop, tablet and mobile - including the dashboard sidebar.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ================= ROLES ================= -->
<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Two experiences, one system</h2>
            <p>Choose the account type that matches your role. Each one gets its own dashboard.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="role-card hr">
                    <span class="role-pill hr"><i class="bi bi-shield-check"></i> HR / Admin</span>
                    <h4 class="mt-3">Oversee the whole workforce</h4>
                    <ul class="mt-3">
                        <li>See total employees, HR users, attendance and leave counts</li>
                        <li>Review attendance of every employee with check in / out and hours</li>
                        <li>Read all submitted leave applications and their status</li>
                        <li>Read-only access - no accidental edits or deletions</li>
                    </ul>
                    <div class="d-flex gap-2 mt-4">
                        <a href="<?= e(url('auth/register_hr.php')) ?>" class="btn btn-brand">Create HR account</a>
                        <a href="<?= e(url('auth/login_hr.php')) ?>" class="btn btn-outline-brand">HR login</a>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="role-card emp">
                    <span class="role-pill employee"><i class="bi bi-person-badge"></i> Employee</span>
                    <h4 class="mt-3">Track your own day</h4>
                    <ul class="mt-3">
                        <li>Check in and check out with a single button</li>
                        <li>Automatic working-hour calculation and daily status</li>
                        <li>Apply for leave and follow the status of each request</li>
                        <li>Private access - you only ever see your own records</li>
                    </ul>
                    <div class="d-flex gap-2 mt-4">
                        <a href="<?= e(url('auth/register_employee.php')) ?>" class="btn btn-brand">Create employee account</a>
                        <a href="<?= e(url('auth/login_employee.php')) ?>" class="btn btn-outline-brand">Employee login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ================= HOW IT WORKS ================= -->
<section class="section section-alt" id="how">
    <div class="container">
        <div class="section-head">
            <h2>How it works</h2>
            <p>From registration to the first attendance record in four simple steps.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="step-card">
                    <span class="step-num">1</span>
                    <h5>Register</h5>
                    <p class="text-muted mb-0 small">Create an HR account with the registration code, or an employee account with your department.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="step-card">
                    <span class="step-num">2</span>
                    <h5>Login</h5>
                    <p class="text-muted mb-0 small">Sign in securely. You are automatically redirected to the dashboard that fits your role.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="step-card">
                    <span class="step-num">3</span>
                    <h5>Record the day</h5>
                    <p class="text-muted mb-0 small">Employees check in on arrival, check out when leaving and apply for leave whenever needed.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="step-card">
                    <span class="step-num">4</span>
                    <h5>Monitor</h5>
                    <p class="text-muted mb-0 small">HR filters attendance and leave records across the whole company in real time.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ================= CTA ================= -->
<section class="section pt-0">
    <div class="container">
        <div class="cta-band">
            <div class="row align-items-center g-4">
                <div class="col-lg-5">
                    <span class="cta-eyebrow"><i class="bi bi-rocket-takeoff"></i> Get started in seconds</span>
                    <h2 class="mb-2">Ready to organise your workforce?</h2>
                    <p class="cta-lead mb-0">
                        Create your account and start recording attendance and leave requests today -
                        no setup, no spreadsheets, no hassle.
                    </p>
                </div>
                <div class="col-lg-7">
                    <div class="cta-actions">
                        <a href="<?= e(url('auth/register_employee.php')) ?>" class="btn btn-light btn-lg">
                            <i class="bi bi-person-plus me-1"></i>Employee sign up
                        </a>
                        <a href="<?= e(url('auth/register_hr.php')) ?>" class="btn btn-outline-light btn-lg">
                            <i class="bi bi-shield-check me-1"></i>HR sign up
                        </a>
                    </div>
                    <p class="cta-note mb-0">Free to use &middot; Two role based dashboards &middot; Mobile friendly</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
