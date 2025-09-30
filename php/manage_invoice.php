<?php

// Error reporting configuration
ini_set('display_errors', 0);
ini_set('log_errors', 1);
// ini_set('error_log', 'php_error.log');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

  
 // --- Corrected Code for Invoice Deletion ---
if (isset($_GET["action"]) && $_GET["action"] == "delete") {
  require "db_connection.php"; // Include DB connection
  $invoice_id_to_delete = filter_var($_GET["invoice_number"], FILTER_SANITIZE_NUMBER_INT); // Sanitize input (This IS the INVOICE_ID)

  if ($invoice_id_to_delete && $con) {
      $success = true; // Flag to track overall success

      // --- 1. Delete associated items from the 'sales' table FIRST ---
      $delete_sales_query = "DELETE FROM sales WHERE INVOICE_NUMBER = :invoice_id";
      $stmt_sales = $con->prepare($delete_sales_query);
      $stmt_sales->bindParam(':invoice_id', $invoice_id_to_delete, PDO::PARAM_INT);
      if (!$stmt_sales->execute()) {
          error_log("Error deleting sales items for invoice ID $invoice_id_to_delete: " . implode(" ", $stmt_sales->errorInfo()));
          $success = false;
      } else {
          $deleted_sales_count = $stmt_sales->rowCount();
          error_log("Deleted $deleted_sales_count sales items for invoice ID $invoice_id_to_delete.");
      }

      // --- 2. Delete the main invoice record from the 'invoices' table ---
      $delete_invoice_query = "DELETE FROM invoices WHERE INVOICE_ID = :invoice_id";
      $stmt_invoice = $con->prepare($delete_invoice_query);
      $stmt_invoice->bindParam(':invoice_id', $invoice_id_to_delete, PDO::PARAM_INT);
      if (!$stmt_invoice->execute()) {
          error_log("Error deleting invoice ID $invoice_id_to_delete: " . implode(" ", $stmt_invoice->errorInfo()));
          $success = false;
      } else if ($stmt_invoice->rowCount() == 0) {
          error_log("Invoice ID $invoice_id_to_delete not found for deletion (already deleted?).");
      }

  } else {
       error_log("Invalid ID or DB connection for invoice deletion.");
  }

  // Refresh the invoice list regardless of outcome for simplicity
  showInvoices();
  exit(); // Stop script execution after handling action
}

  // Action handler for refreshing the invoice list
  if(isset($_GET["action"]) && $_GET["action"] == "refresh") {
    showInvoices();
    exit(); // Stop script execution after handling action
  }

  // Action handler for searching invoices
  if(isset($_GET["action"]) && $_GET["action"] == "search") {
    searchInvoice(strtoupper($_GET["text"]), $_GET["tag"]);
    exit(); // Stop script execution after handling action
  }

  // Action handler for printing an invoice
  if(isset($_GET["action"]) && $_GET["action"] == "print_invoice") {
    $invoice_id_to_print = filter_var($_GET["invoice_number"], FILTER_SANITIZE_NUMBER_INT); // Sanitize input
    if ($invoice_id_to_print) {
        printInvoice($invoice_id_to_print);
    } else {
        echo "Invalid Invoice Number specified for printing.";
    }
    exit(); // Stop script execution after handling action
  }

  // Function to display the list of invoices (called by AJAX)
  function showInvoices() {
    require "db_connection.php";
    if($con) {
      $seq_no = 0;
      $query = "SELECT I.*, COALESCE(C.NAME, 'Anonymous') AS NAME FROM invoices I LEFT JOIN customers C ON I.CUSTOMER_ID = C.ID ORDER BY I.INVOICE_ID DESC";
      $stmt = $con->query($query);
      if ($stmt) {
          while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $seq_no++;
            showInvoiceRow($seq_no, $row);
          }
          if ($seq_no == 0) {
             echo "<tr><td colspan='8' class='text-center'>No invoices found.</td></tr>";
          }
      } else {
          error_log("Error fetching invoices: " . implode(" ", $con->errorInfo()));
          echo "<tr><td colspan='8' class='text-center text-danger'>Error fetching invoices.</td></tr>";
      }
    } else {
       echo "<tr><td colspan='8' class='text-center text-danger'>Database connection error.</td></tr>";
    }
  }

  // Function to render a single row in the invoice list table
  function showInvoiceRow($seq_no, $row) {
    // Use htmlspecialchars to prevent XSS when echoing data from DB
    ?>
    <tr>
      <td><?php echo $seq_no; ?></td>
      <td><?php echo htmlspecialchars($row['INVOICE_ID']); ?></td>
      <td><?php echo htmlspecialchars($row['NAME']); ?></td>
      <td><?php echo htmlspecialchars($row['INVOICE_DATE']); ?></td>
      <td><?php echo number_format($row['TOTAL_AMOUNT'], 2); ?></td>
      <td><?php echo number_format($row['TOTAL_DISCOUNT'], 2); ?></td>
      <td><?php echo number_format($row['NET_TOTAL'], 2); ?></td>
      <td>
        <!-- Ensure invoice ID is passed correctly -->
        <button type="button" class="btn btn-warning btn-sm" onclick="printInvoice(<?php echo htmlspecialchars($row['INVOICE_ID']); ?>);" title="Print Invoice">
          <i class="fa fa-print"></i> <!-- Changed icon to print -->
        </button>
        <button type="button" class="btn btn-danger btn-sm" onclick="deleteInvoice(<?php echo htmlspecialchars($row['INVOICE_ID']); ?>);" title="Delete Invoice">
          <i class="fa fa-trash"></i>
        </button>
      </td>
    </tr>
    <?php
  }

  // Function to search invoices based on criteria (called by AJAX)
  function searchInvoice($text, $column) {
    require "db_connection.php";
    if($con) {
      $seq_no = 0;
      $params = [];

      $allowed_columns_invoice = ['INVOICE_ID', 'INVOICE_DATE'];
      $allowed_columns_customer = ['NAME', 'CONTACT_NUMBER', 'ADDRESS'];

      $query_sql = "SELECT I.*, COALESCE(C.NAME, 'Anonymous') AS NAME FROM invoices I LEFT JOIN customers C ON I.CUSTOMER_ID = C.ID";

      if ($column == 'INVOICE_ID' && in_array($column, $allowed_columns_invoice)) {
         $query_sql .= " WHERE CAST(I.INVOICE_ID AS CHAR) LIKE :text ORDER BY I.INVOICE_ID DESC";
         $params[':text'] = "%{$text}%";
      } else if ($column == 'INVOICE_DATE' && in_array($column, $allowed_columns_invoice)) {
         $query_sql .= " WHERE I.INVOICE_DATE = :text ORDER BY I.INVOICE_ID DESC";
         $params[':text'] = $text;
      } else if (in_array(strtoupper($column), $allowed_columns_customer)) {
         $safe_column = strtoupper($column); // Column name is from a predefined list, so it's safe
         $query_sql .= " WHERE UPPER(C.$safe_column) LIKE :text ORDER BY I.INVOICE_ID DESC";
         $params[':text'] = "%{$text}%";
      } else {
         echo "<tr><td colspan='8' class='text-center text-warning'>Invalid search criteria.</td></tr>";
         return;
      }

      $stmt = $con->prepare($query_sql);
      $stmt->execute($params);

      if ($stmt) {
          while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $seq_no++;
            showInvoiceRow($seq_no, $row);
          }
          if ($seq_no == 0) {
             echo "<tr><td colspan='8' class='text-center'>No matching invoices found for '" . htmlspecialchars($text) . "'.</td></tr>";
          }
      } else {
          error_log("Error searching invoices: " . implode(" ", $con->errorInfo()));
          echo "<tr><td colspan='8' class='text-center text-danger'>Error searching invoices.</td></tr>";
      }

    } else {
        echo "<tr><td colspan='8' class='text-center text-danger'>Database connection error.</td></tr>";
    }
  }


    // ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
  // Function to generate HTML for printing a receipt including medicine items
  // ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
  function printInvoice($invoice_number) {
    require "db_connection.php";
    $shop_row = null;
    $invoice_row = null;
    $sales_items = [];

    if ($con) {
        $invoice_number_safe = filter_var($invoice_number, FILTER_SANITIZE_NUMBER_INT);

        // --- Fetch Invoice Totals ---
        $query_invoice_sql = "SELECT * FROM invoices WHERE INVOICE_ID = :invoice_id";
        $stmt_invoice = $con->prepare($query_invoice_sql);
        $stmt_invoice->bindParam(':invoice_id', $invoice_number_safe, PDO::PARAM_INT);
        $stmt_invoice->execute();

         if ($stmt_invoice && $invoice_row = $stmt_invoice->fetch(PDO::FETCH_ASSOC)) {
             // Data fetched successfully
         } else {
             error_log("Error fetching invoice details for invoice $invoice_number_safe: " . implode(" ", $stmt_invoice ? $stmt_invoice->errorInfo() : $con->errorInfo()));
         }

        $invoice_date = ($invoice_row) ? $invoice_row['INVOICE_DATE'] : 'N/A';
        $total_amount = ($invoice_row) ? $invoice_row['TOTAL_AMOUNT'] : '0.00';
        $total_discount = ($invoice_row) ? $invoice_row['TOTAL_DISCOUNT'] : '0.00';
        $net_total = ($invoice_row) ? $invoice_row['NET_TOTAL'] : '0.00';

        // --- Fetch Shop Details (Only Name needed for printout) ---
        $query_shop_sql = "SELECT name FROM pharmacy_details LIMIT 1";
        $stmt_shop = $con->query($query_shop_sql);
        if ($stmt_shop) {
             $shop_row = $stmt_shop->fetch(PDO::FETCH_ASSOC);
        } else {
            error_log("Error fetching shop details: " . implode(" ", $con->errorInfo()));
        }
        $p_name = ($shop_row) ? $shop_row['name'] : 'Pharmacy Name Not Set';

        // --- Fetch Sales Items for this Invoice ---
        $query_sales_sql = "SELECT MEDICINE_NAME, QUANTITY, MRP, TOTAL FROM sales WHERE INVOICE_NUMBER = :invoice_id";
        $stmt_sales_items = $con->prepare($query_sales_sql);
        $stmt_sales_items->bindParam(':invoice_id', $invoice_number_safe, PDO::PARAM_INT);
        if ($stmt_sales_items && $stmt_sales_items->execute()) {
            while ($item = $stmt_sales_items->fetch(PDO::FETCH_ASSOC)) {
                $sales_items[] = $item;
            }
        } else {
            $err = $stmt_sales_items ? implode(" ", $stmt_sales_items->errorInfo()) : implode(" ", $con->errorInfo());
            error_log("Error fetching sales items for invoice $invoice_number_safe: " . $err);
        }

    } else {
        echo "Database connection failed.";
        return; // Exit if no DB connection
    }

    // --- Start HTML Output ---
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8">
      <title>Invoice <?php echo $invoice_number_safe; ?></title>
      <style>
        /* Basic Receipt Print Styles */
        body {
          font-family: 'Courier New', Courier, monospace;
          font-size: 10pt;
          color: #000;
          background-color: #fff;
          margin: 0;
          padding: 5mm;
          width: 72mm; /* Adjust if needed (e.g., 80mm) */
          box-sizing: border-box;
        }
        .receipt-container {
           width: 100%;
        }
        .receipt-header,
        .receipt-footer,
        .receipt-info,
        .receipt-totals {
           text-align: center;
           margin-bottom: 8px;
        }
        .receipt-header {
           font-weight: bold;
           font-size: 1.1em;
           margin-bottom: 10px;
        }
         .receipt-info span {
            display: block;
            line-height: 1.3;
        }
        hr.separator {
           border: none;
           border-top: 1px dashed black;
           margin: 8px 0;
        }

        /* --- Styles for Items Table --- */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
            font-size: 0.9em; /* Slightly smaller font for items */
        }
        .items-table th {
            border-bottom: 1px solid black; /* Line below headers */
            text-align: left;
            padding: 3px 1px; /* Minimal padding */
            font-weight: bold;
        }
        .items-table td {
            padding: 3px 1px; /* Minimal padding */
            vertical-align: top;
        }
        /* Column Alignment & Widths (adjust as needed) */
        .items-table .item-col { width: 50%; } /* Adjust width for item name */
        .items-table .qty-col { width: 10%; text-align: right; padding-right: 3px;}
        .items-table .rate-col { width: 20%; text-align: right; padding-right: 3px;}
        .items-table .amount-col { width: 20%; text-align: right;}
        /* --- End Items Table Styles --- */

        .totals-table {
           width: 90%;
           margin: 10px auto;
           border-collapse: collapse;
           font-size: 0.95em;
        }
        .totals-table td {
           padding: 2px 4px;
           border: none;
        }
        .totals-table td:first-child {
           text-align: left;
           padding-right: 10px;
        }
        .totals-table td:last-child {
           text-align: right;
        }
        .net-total td {
           font-weight: bold;
           font-size: 1.1em;
           padding-top: 5px;
           border-top: 1px solid #000;
        }

        @media print {
            @page {
                margin: 0;
                size: 72mm auto; /* Adjust width if needed */
            }
            body {
               padding: 3mm;
               width: 100%;
            }
            .no-print { display: none !important; }
        }
      </style>
    </head>
    <body>
      <div class="receipt-container">

        <!-- Header: Only Pharmacy Name -->
        <div class="receipt-header">
          <?php echo htmlspecialchars($p_name); ?>
        </div>

        <hr class="separator">

        <!-- Invoice Info -->
        <div class="receipt-info">
           <span>Invoice No: <?php echo $invoice_number_safe; ?></span>
           <span>Date: <?php echo $invoice_date; ?></span>
        </div>

        <hr class="separator">

        <!-- ====== Item List Section ====== -->
        <?php if (!empty($sales_items)): ?>
            <table class="items-table">
                <thead>
                    <tr>
                        <th class="item-col">Item</th>
                        <th class="qty-col">Qty</th>
                        <th class="rate-col">Rate</th>
                        <th class="amount-col">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sales_items as $item): ?>
                    <tr>
                        <td class="item-col"><?php echo htmlspecialchars($item['MEDICINE_NAME']); ?></td>
                        <td class="qty-col"><?php echo htmlspecialchars($item['QUANTITY']); ?></td>
                        <td class="rate-col"><?php echo number_format($item['MRP'], 2); ?></td> <!-- Using MRP as Rate -->
                        <td class="amount-col"><?php echo number_format($item['TOTAL'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div style="text-align:center; margin: 10px 0;">No items found for this invoice.</div>
        <?php endif; ?>
        <!-- ====== End Item List Section ====== -->

        <hr class="separator">

        <!-- Totals Section -->
        <div class="receipt-totals">
           <table class="totals-table">
             <tbody>
               <tr>
                 <td>Total Amount:</td>
                 <td><?php echo number_format($total_amount, 2); ?></td>
               </tr>
               <tr>
                 <td>Discount:</td>
                 <td><?php echo number_format($total_discount, 2); ?></td>
               </tr>
               <tr class="net-total">
                 <td>Net Amount:</td>
                 <td><?php echo number_format($net_total, 2); ?></td>
               </tr>
             </tbody>
           </table>
        </div>

         <hr class="separator">

         <!-- Footer -->
         <!-- <div class="receipt-footer">
           Thank You!
         </div> -->

         <div class="receipt-footer notice">
      
           <span style="font-family: 'Noto Nastaliq Urdu', 'Jameel Noori Nastaleeq', 'Arial', serif; font-size:1.05em; display:block; margin-top:4px;">
           چیزیں صرف خریداری کے 7 دن کے اندر تبدیل کی جا سکتی ہیں۔ بل دکھانا ضروری ہے۔ فریج میں رکھنے والی چیزیں نہ واپس لی جائیں گی اور نہ ہی تبدیل ہوں گی۔ آپ کے تعاون کا شکریہ!
           </span>
         </div>

      </div> <!-- End Receipt Container -->

      <script type="text/javascript">
        window.onload = function() {
           window.print();
           // setTimeout(function(){ window.close(); }, 500);
        }
      </script>
    </body>
    </html>
    <?php
  } // End of printInvoice function