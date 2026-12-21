<?php
/**
 * HRMS - Database & Application configuration
 *
 * Edit the values below to match your MySQL server.
 * (For XAMPP/WAMP the defaults usually work: user "root" with an empty password.)
 */

/* ---------------- Database credentials ---------------- */
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'hrms_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/* ---------------- Application settings ---------------- */
define('APP_NAME', 'HRMS');
define('APP_TAGLINE', 'Human Resource Management System');
define('APP_TIMEZONE', 'Asia/Kathmandu');

/**
 * Secret registration code required to create an HR / Admin account.
 * Change this before deploying to a live server.
 */
define('HR_REGISTRATION_CODE', 'HRMS-HR-2026');

/**
 * Configurable full-day working hour threshold.
 * Attendance below this value (but above 0) is stored as "Half Day".
 */
define('FULL_DAY_HOURS', 8);

/* ---------------- PDO connection ---------------- */
$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

$pdo_options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $pdo_options);
} catch (PDOException $e) {
    http_response_code(500);
    die(
        '<div style="font-family:system-ui,Segoe UI,Arial;max-width:640px;margin:60px auto;padding:24px;'
        . 'border:1px solid #fecaca;background:#fef2f2;color:#7f1d1d;border-radius:12px">'
        . '<h2 style="margin-top:0">Database connection failed</h2>'
        . '<p>Please start MySQL, import <strong>database.sql</strong> and check the credentials in '
        . '<strong>config/database.php</strong>.</p>'
        . '<pre style="white-space:pre-wrap;font-size:13px">' . htmlspecialchars($e->getMessage()) . '</pre>'
        . '</div>'
    );
}
