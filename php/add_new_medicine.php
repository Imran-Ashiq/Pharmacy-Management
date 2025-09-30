<?php
// Error reporting configuration
ini_set('display_errors', 0);
ini_set('log_errors', 1);
// ini_set('error_log', 'php_error.log');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

require "db_connection.php"; // Include DB connection

// Check if required parameters are set
if (isset($_GET['name'], $_GET['packing'], $_GET['generic_name'], $_GET['suppliers_name'])) {

    if ($con) {
        // Sanitize and normalize inputs
        $name = ucwords(trim($_GET['name']));
        $packing = strtoupper(trim($_GET['packing']));
        $generic_name = ucwords(trim($_GET['generic_name']));
        $suppliers_name = ucwords(trim($_GET['suppliers_name']));

        // Check if this combination already exists to prevent duplicates
        $check_query = "SELECT ID FROM medicines WHERE UPPER(NAME) = UPPER(:name) AND UPPER(PACKING) = UPPER(:packing)";
        $stmt = $con->prepare($check_query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':packing', $packing);
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            // Medicine already exists
            echo "Medicine definition already exists (ignored).";
        } else {
            // Medicine doesn't exist, insert it
            $insert_query = "INSERT INTO medicines (NAME, PACKING, GENERIC_NAME, SUPPLIER_NAME) VALUES (:name, :packing, :generic_name, :suppliers_name)";
            $insert_stmt = $con->prepare($insert_query);
            $insert_stmt->bindParam(':name', $name);
            $insert_stmt->bindParam(':packing', $packing);
            $insert_stmt->bindParam(':generic_name', $generic_name);
            $insert_stmt->bindParam(':suppliers_name', $suppliers_name);
            $result = $insert_stmt->execute();
            if ($result) {
                echo "New medicine definition added successfully.";
            } else {
                echo "Error: Failed to add new medicine definition.";
            }
        }
    } else {
        echo "Error: Database connection failed.";
    }

} else {
    echo "Error: Missing required parameters.";
}
?>