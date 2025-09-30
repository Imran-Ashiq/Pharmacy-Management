<?php
// php/auth_check.php

// Set session cookie parameters for consistent session handling
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_samesite', 'Lax'); // Use 'Lax' for local development
    session_start();
}

// Define your project's base URL path from the web server's document root
// If your app is at http://localhost/Pharmacy-Management/, then this is correct.
// If it's directly at http://localhost/, then $project_base_url = "";
$project_base_url = "/Pharmacy-Management";

// Redirect to login if user ID is not set in the session
if (!isset($_SESSION['user_id'])) {
    session_unset();
    session_destroy();
    header("Location: " . $project_base_url . "/login.php");
    exit();
}

// Session Timeout Check
$timeout_duration = 1800; // 30 minutes
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout_duration)) {
    session_unset();
    session_destroy();
    header("Location: " . $project_base_url . "/login.php?timeout=1");
    exit();
}
$_SESSION['last_activity'] = time();
?>