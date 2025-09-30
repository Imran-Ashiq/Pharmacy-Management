<?php
// php/login_handler.php
// Handles login POST, sets session, redirects accordingly

// Set session cookie parameters for consistent session handling
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Lax');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_connection.php';

$project_base_url = "/Pharmacy-Management";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    if ($con) {
        // Use prepared statements with PDO
        $stmt = $con->prepare("SELECT * FROM admin_credentials WHERE USERNAME = :username LIMIT 1");
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row && $password === $row['PASSWORD']) { // Reverted to plain text password check
            // Set user_id in session (use username as ID for single-admin system)
            $_SESSION['user_id'] = $row['USERNAME'];
            $_SESSION['last_activity'] = time();
            // Optionally update IS_LOGGED_IN
            $update_stmt = $con->prepare("UPDATE admin_credentials SET IS_LOGGED_IN = 'true' WHERE USERNAME = :username");
            $update_stmt->bindParam(':username', $username);
            $update_stmt->execute();
            header("Location: $project_base_url/home.php");
            exit();
        } else {
            // Invalid login
            header("Location: $project_base_url/login.php?error=1");
            exit();
        }
    } else {
        // DB error
        header("Location: $project_base_url/login.php?error=db");
        exit();
    }
} else {
    // Not a POST request
    header("Location: $project_base_url/login.php");
    exit();
}
?>
