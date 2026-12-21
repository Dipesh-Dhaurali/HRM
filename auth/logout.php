<?php
/**
 * Secure logout: destroys the session and returns to the landing page.
 */
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
}

// Clear the authenticated session data, then keep a fresh (anonymous) session
// alive so the logout flash message survives the redirect to the landing page.
$_SESSION = [];
session_regenerate_id(true);

set_flash('success', 'You have been logged out successfully.');

redirect('index.php');
