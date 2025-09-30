<?php
// php/sales_return_handler.php (or add as an action in an existing handler)

// --- INITIALIZATION (Session, DB, Auth) ---
ini_set('session.cookie_httponly', 1);
// ini_set('session.cookie_secure', 1); // HTTPS only
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "db_connection.php"; // PDO connection as $con
require_once "auth_check.php";

// --- CSRF Check (if form submitted via POST) ---
// ... (Implement CSRF check if applicable) ...

// --- Define Walk-in Customer ID ---
define('WALK_IN_CUSTOMER_ID', 28); // Or your actual ID

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'process_return') {
    global $con;

    // --- Get Data from POST ---
    $original_invoice_id = filter_var($_POST['original_invoice_id'] ?? null, FILTER_SANITIZE_NUMBER_INT);
    $original_sales_id = filter_var($_POST['original_sales_id'] ?? null, FILTER_SANITIZE_NUMBER_INT); // ID of the specific line item from 'sales' table
    $quantity_to_return = filter_var($_POST['quantity_to_return'] ?? 0, FILTER_SANITIZE_NUMBER_INT);
    $return_reason = htmlspecialchars(trim($_POST['return_reason'] ?? ''));
    $amount_refunded = filter_var($_POST['amount_refunded'] ?? 0, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $add_to_stock_flag = isset($_POST['add_to_stock']) && $_POST['add_to_stock'] == '1'; // Checkbox value
    $return_date = date('Y-m-d'); // Current date for return

    // --- Basic Validations ---
    if (empty($original_invoice_id) || empty($original_sales_id) || $quantity_to_return <= 0 || $amount_refunded < 0) {
        echo json_encode(["success" => false, "message" => "Missing or invalid return details."]);
        exit();
    }

    try {
        $con->beginTransaction();

        // 1. Fetch details of the original sales item
        $stmt_orig_sale = $con->prepare("SELECT * FROM sales WHERE SALES_ID = :sales_id AND INVOICE_NUMBER = :invoice_id");
        $stmt_orig_sale->bindParam(':sales_id', $original_sales_id, PDO::PARAM_INT);
        $stmt_orig_sale->bindParam(':invoice_id', $original_invoice_id, PDO::PARAM_INT);
        $stmt_orig_sale->execute();
        $original_sale_item = $stmt_orig_sale->fetch();

        if (!$original_sale_item) {
            throw new PDOException("Original sales item not found for this invoice.");
        }

        // Check if quantity to return exceeds quantity sold or already returned
        $max_returnable_qty = $original_sale_item['QUANTITY'] - $original_sale_item['returned_quantity'];
        if ($quantity_to_return > $max_returnable_qty) {
            throw new PDOException("Cannot return more than " . $max_returnable_qty . " for this item. " . $original_sale_item['returned_quantity'] . " already returned.");
        }

        // 2. Insert into `sales_returns` table
        $stmt_return = $con->prepare("INSERT INTO sales_returns
            (original_sales_id, original_invoice_id, customer_id, medicine_name, batch_id, quantity_returned, return_reason, return_date, amount_refunded, returned_to_stock)
            VALUES (:orig_sales_id, :orig_invoice_id, :cust_id, :med_name, :batch_id, :qty_returned, :reason, :ret_date, :amt_refunded, :to_stock)");

        $stmt_return->bindParam(':orig_sales_id', $original_sales_id, PDO::PARAM_INT);
        $stmt_return->bindParam(':orig_invoice_id', $original_invoice_id, PDO::PARAM_INT);
        $stmt_return->bindParam(':cust_id', $original_sale_item['CUSTOMER_ID'], PDO::PARAM_INT); // Get customer from original sale
        $stmt_return->bindParam(':med_name', $original_sale_item['MEDICINE_NAME']);
        $stmt_return->bindParam(':batch_id', $original_sale_item['BATCH_ID']);
        $stmt_return->bindParam(':qty_returned', $quantity_to_return, PDO::PARAM_INT);
        $stmt_return->bindParam(':reason', $return_reason);
        $stmt_return->bindParam(':ret_date', $return_date);
        $stmt_return->bindParam(':amt_refunded', $amount_refunded);
        $stmt_return->bindParam(':to_stock', $add_to_stock_flag, PDO::PARAM_BOOL);
        $stmt_return->execute();

        // 3. Update `medicines_stock` if item is returned to stock
        if ($add_to_stock_flag) {
            // Check if batch exists, otherwise create (or handle as error)
            // This logic assumes the batch ID for return matches an existing stock entry.
            // More robust: check if medicine_name and batch_id exist in medicines_stock.
            // If not, it might be an error or require a new stock entry if batch was disposed of.
            $stmt_update_stock = $con->prepare("UPDATE medicines_stock SET QUANTITY = QUANTITY + :qty
                                                WHERE NAME = :med_name AND BATCH_ID = :batch_id");
            $stmt_update_stock->bindParam(':qty', $quantity_to_return, PDO::PARAM_INT);
            $stmt_update_stock->bindParam(':med_name', $original_sale_item['MEDICINE_NAME']);
            $stmt_update_stock->bindParam(':batch_id', $original_sale_item['BATCH_ID']);
            $stmt_update_stock->execute();

            if ($stmt_update_stock->rowCount() == 0) {
                // This means the stock item (name + batch) was not found to update.
                // This could happen if stock was deleted or batch ID changed.
                // Decide how to handle: create new stock row? Or error out?
                // For now, we'll throw an error indicating a potential data inconsistency.
                throw new PDOException("Failed to update stock: Medicine/Batch combination not found in current stock for '" . htmlspecialchars($original_sale_item['MEDICINE_NAME']) . "'. Return not fully processed for stock.");
            }
        }

        // 4. Update original `sales` table (returned_quantity, is_fully_returned)
        $new_returned_quantity = $original_sale_item['returned_quantity'] + $quantity_to_return;
        $is_now_fully_returned = ($new_returned_quantity >= $original_sale_item['QUANTITY']);

        $stmt_update_sale = $con->prepare("UPDATE sales SET returned_quantity = :new_ret_qty, is_fully_returned = :is_full
                                           WHERE SALES_ID = :sales_id");
        $stmt_update_sale->bindParam(':new_ret_qty', $new_returned_quantity, PDO::PARAM_INT);
        $stmt_update_sale->bindParam(':is_full', $is_now_fully_returned, PDO::PARAM_BOOL);
        $stmt_update_sale->bindParam(':sales_id', $original_sales_id, PDO::PARAM_INT);
        $stmt_update_sale->execute();


        // 5. Optional: Update `invoices` table NET_TOTAL, TOTAL_AMOUNT, TOTAL_DISCOUNT
        // This is complex as discounts might have been applied.
        // Simplest: Adjust NET_TOTAL by amount_refunded.
        // More accurate: Recalculate invoice based on remaining items, or store return amount against invoice.
        // For now, let's adjust NET_TOTAL.
        $stmt_update_invoice = $con->prepare("UPDATE invoices SET NET_TOTAL = NET_TOTAL - :refund_amt
                                               WHERE INVOICE_ID = :invoice_id");
        $stmt_update_invoice->bindParam(':refund_amt', $amount_refunded);
        $stmt_update_invoice->bindParam(':invoice_id', $original_invoice_id, PDO::PARAM_INT);
        $stmt_update_invoice->execute();


        $con->commit();
        echo json_encode(["success" => true, "message" => "Medicine returned successfully."]);

    } catch (PDOException $e) {
        if ($con->inTransaction()) {
            $con->rollBack();
        }
        error_log("Sales Return Error: " . $e->getMessage());
        echo json_encode(["success" => false, "message" => "Error processing return: " . $e->getMessage()]);
    }
    exit();
}
// --- End process_return action ---


// --- Add other actions needed by the UI ---
// Example: Action to search for invoices/sales items to return
if (isset($_GET['action']) && $_GET['action'] == 'search_invoice_for_return') {
    global $con;
    $invoice_number = filter_var($_GET['invoice_number_search'] ?? '', FILTER_SANITIZE_NUMBER_INT);
    $results = ["invoice_details" => null, "items" => []];

    if (empty($invoice_number)) {
        echo json_encode($results); exit();
    }

    try {
        // Get Invoice and Customer Details
        $stmt_inv = $con->prepare("SELECT I.*, C.NAME AS customer_name
                                   FROM invoices I
                                   LEFT JOIN customers C ON I.CUSTOMER_ID = C.ID
                                   WHERE I.INVOICE_ID = :inv_id");
        $stmt_inv->bindParam(':inv_id', $invoice_number, PDO::PARAM_INT);
        $stmt_inv->execute();
        $invoice_data = $stmt_inv->fetch();

        if ($invoice_data) {
            $results['invoice_details'] = [
                'invoice_id' => $invoice_data['INVOICE_ID'],
                'invoice_date' => $invoice_data['INVOICE_DATE'],
                'customer_name' => $invoice_data['customer_name'] ?? 'Walk-in Customer',
                'net_total' => $invoice_data['NET_TOTAL']
            ];

            // Get Saleable Items from that Invoice (not fully returned)
            $stmt_items = $con->prepare("SELECT SALES_ID, MEDICINE_NAME, BATCH_ID, QUANTITY, MRP, DISCOUNT, TOTAL, returned_quantity
                                        FROM sales
                                        WHERE INVOICE_NUMBER = :inv_id AND is_fully_returned = FALSE");
            $stmt_items->bindParam(':inv_id', $invoice_number, PDO::PARAM_INT);
            $stmt_items->execute();
            while ($item = $stmt_items->fetch()) {
                $item['quantity_sold'] = $item['QUANTITY']; // Original quantity sold
                $item['max_returnable'] = $item['QUANTITY'] - $item['returned_quantity'];
                if ($item['max_returnable'] > 0) { // Only show if some can still be returned
                    $results['items'][] = $item;
                }
            }
        }
    } catch (PDOException $e) {
        error_log("Error searching invoice for return: " . $e->getMessage());
        // Return empty or error indicator in JSON
    }
    echo json_encode($results);
    exit();
}
?>