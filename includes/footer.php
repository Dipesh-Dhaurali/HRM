<?php
/**
 * Shared page footer + closing markup.
 * Mirrors the layout that was opened in includes/header.php.
 */
$layout = $layout ?? 'public';
$user   = $user ?? current_user();
?>
<?php if ($layout === 'app'): ?>
            </div><!-- /.container-fluid -->
        </main>
        <footer class="app-footer">
            <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &middot; <?= e(APP_TAGLINE) ?></span>
            <?php if ($user): ?>
                <span class="d-none d-md-inline text-muted">
                    Signed in as <?= e($user['name']) ?> (<?= e($user['user_id']) ?>)
                </span>
            <?php endif; ?>
        </footer>
    </div><!-- /.app-main -->
</div><!-- /.app-shell -->
<?php else: ?>
    <footer class="public-footer">
        <div class="container">
            <div class="row gy-4">
                <div class="col-lg-5">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="brand-mark"><i class="bi bi-people-fill"></i></span>
                        <span class="brand-text text-white">HRMS<small><?= e(APP_TAGLINE) ?></small></span>
                    </div>
                    <p class="mb-0">
                        A lightweight Human Resource Management System for attendance tracking and
                        leave application management, built with native PHP, MySQL and Bootstrap 5.
                    </p>
                </div>
                <div class="col-6 col-lg-3">
                    <h6>Modules</h6>
                    <ul class="footer-links">
                        <li><a href="<?= e(url('index.php#features')) ?>">Attendance tracking</a></li>
                        <li><a href="<?= e(url('index.php#features')) ?>">Leave management</a></li>
                        <li><a href="<?= e(url('index.php#how')) ?>">Role based dashboards</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-4">
                    <h6>Get started</h6>
                    <ul class="footer-links">
                        <li><a href="<?= e(url('auth/register_hr.php')) ?>">HR registration</a></li>
                        <li><a href="<?= e(url('auth/register_employee.php')) ?>">Employee registration</a></li>
                        <li><a href="<?= e(url('auth/login_hr.php')) ?>">HR login</a></li>
                        <li><a href="<?= e(url('auth/login_employee.php')) ?>">Employee login</a></li>
                    </ul>
                </div>
            </div>
            <hr>
            <div class="footer-bottom">
                <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</span>
                <span>Built for academic purposes &middot; Native PHP &amp; MySQL</span>
            </div>
        </div>
    </footer>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= e(asset_url('assets/js/script.js')) ?>"></script>
</body>
</html>
