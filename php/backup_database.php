<?php
// Error reporting configuration
ini_set('display_errors', 0);
ini_set('log_errors', 1);
// ini_set('error_log', 'php_error.log');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

// Basic security check - ensure user is logged in if needed
// require "auth_check.php";

if (isset($_POST['backup_now'])) {

    // --- Database Credentials ---
    require_once "db_connection.php";
    if (!isset($SERVER, $USERNAME, $PASSWORD, $DB)) {
        die("Error: Database configuration variables are not set.");
    }

    // --- !!! USE THE KNOWN CORRECT PATH DIRECTLY !!! ---
    $mysqldump_executable = 'C:/xampp/mysql/bin/mysqldump.exe'; // Use forward slashes

    // --- !!! ADD DIRECT EXECUTABILITY TEST !!! ---
    // Check if the file itself exists and is reported as executable by PHP
    if (!file_exists($mysqldump_executable)) {
        die("PHP Error: file_exists() check failed for path: " . htmlspecialchars($mysqldump_executable));
    }
    if (!is_executable($mysqldump_executable)) {
        // This might fail on Windows even if permissions seem okay due to how PHP checks.
        // We will proceed anyway, but log this warning.
        error_log("PHP Warning: is_executable() returned false for: " . $mysqldump_executable . ". Check Apache user permissions.");
        // uncomment die() below only for extreme debugging if needed
        // die("PHP Error: is_executable() check failed for path: " . htmlspecialchars($mysqldump_executable) . ". Check Apache user permissions.");
    }

    // Try executing the version command using shell_exec to capture output
    $version_command = escapeshellcmd($mysqldump_executable) . ' --version';
    $version_output = @shell_exec($version_command . ' 2>&1'); // Capture stderr too

    if ($version_output === null || stripos($version_output, 'error') !== false || stripos($version_output, 'denied') !== false || !preg_match('/Distrib|Ver/i', $version_output)) {
         // Execution likely failed or returned an error
         $error_details = $version_output ? htmlspecialchars($version_output) : 'No output/Null returned';
         error_log("mysqldump execution test failed. Command: [$version_command], Output/Error: [$error_details]");
         die("Execution Error: Failed to execute mysqldump utility at '" . htmlspecialchars($mysqldump_executable) . "'. Output/Error: [$error_details]. Check PHP error log and Apache user permissions.");
    } else {
         // Execution test passed, log success for debugging
         error_log("mysqldump execution test successful. Path: $mysqldump_executable");
         // If you reach here, execution seems possible. Comment out the die() below to proceed to backup.
         // die("Debug: mysqldump execution test SUCCESSFUL with path: " . htmlspecialchars($mysqldump_executable) . ". Version output: " . htmlspecialchars($version_output));
    }
    // --- !!! END DIRECT EXECUTABILITY TEST !!! ---


    // --- Backup File Configuration ---
    $backup_filename = $DB . '_backup_' . date("Y-m-d_H-i-s") . '.sql';

    // --- Set Headers for File Download ---
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($backup_filename) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');

    // --- Construct mysqldump Command ---
    $command = escapeshellcmd($mysqldump_executable) .
               ' --host=' . escapeshellarg($SERVER) .
               ' --user=' . escapeshellarg($USERNAME);
    if (!empty($PASSWORD)) {
        $command .= ' --password=' . escapeshellarg($PASSWORD);
    }
    $command .= ' --databases ' . escapeshellarg($DB) .
                ' --add-drop-database' .
                ' --routines' .
                ' --events' .
                ' --single-transaction';

    // --- Execute Command and Output Directly ---
    @ob_end_clean();
    passthru($command, $return_var);

    if ($return_var !== 0) {
        error_log("mysqldump backup command failed. Return code: $return_var. Command: $command (password hidden)");
        // Note: Cannot reliably output error to user here as headers are sent.
    }

    exit();

} else {
    header("Location: ../my_profile.php");
    exit();
}
?>