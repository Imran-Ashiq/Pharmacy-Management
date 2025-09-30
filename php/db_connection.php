<?php
$SERVER = '127.0.0.1';
$USERNAME = 'root';
$PASSWORD = '';
$DB = 'pharmacy';
$PORT = 3306; // PDO typically uses this in the DSN string, not as a separate mysqli_connect param
$CHARSET = 'utf8mb4';

$dsn = "mysql:host=$SERVER;port=$PORT;dbname=$DB;charset=$CHARSET";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $con = new PDO($dsn, $USERNAME, $PASSWORD, $options);
} catch (\PDOException $e) {
    // It's generally better to log errors than to output them directly in production
    // For development, this die statement is okay.
    die("<div class='text-danger text-center h5'>Oops, Unable to connect with database! " . $e->getMessage() . "</div>");
}

if (isset($_GET['action']) && $_GET['action'] == 'is_logged_in') {
    // This part also needs to be updated to use PDO if it's still in use.
    // For now, focusing on the main connection issue.
    // If this 'is_logged_in' check is critical, it will need PDO conversion as well.
    try {
        $stmt = $con->query("SELECT IS_LOGGED_IN FROM admin_credentials");
        $row = $stmt->fetch();
        if ($row) {
            echo $row['IS_LOGGED_IN'];
        } else {
            echo "setup"; // Or handle as appropriate
        }
    } catch (\PDOException $e) {
        // Log error or echo a generic error message
        echo "Error checking login status: " . $e->getMessage(); // Dev only
    }
}
?>
