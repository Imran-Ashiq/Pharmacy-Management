<!DOCTYPE html>
<html lang="en" dir="ltr">
  <head>
    <meta charset="utf-8">
    <title>Dashboard - Home</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
		<script src="bootstrap/js/jquery.min.js"></script>
		<script src="bootstrap/js/bootstrap.min.js"></script>
    <link rel="stylesheet" href="assets/fontawesome/css/all.min.css">
    <link rel="shortcut icon" href="images/icon.svg" type="image/x-icon">
    <link rel="stylesheet" href="css/sidenav.css">
    <link rel="stylesheet" href="css/home.css">
    <script src="js/restrict.js"></script>
  </head>
  <body>
    <?php include "sections/sidenav.html"; ?>
    <div class="container-fluid">
      <div class="container">
        <!-- header section -->
        <?php
          require "php/header.php";
          createHeader('home', 'Dashboard', 'Home');
        ?>
        <!-- header section end -->

        <!-- form content -->
        <div class="row">
        <div class="row col col-xs-8 col-sm-8 col-md-8 col-lg-8">

<?php
  require 'php/db_connection.php'; // Include DB connection once

  // --- Initialize Counts ---
  $count_customers = 0;
  $count_suppliers = 0;
  $count_medicines = 0;
  $count_out_of_stock = 0;
  $count_expired = 0;
  $count_invoices = 0;

  if ($con) {
      // --- Calculate Primary Counts ---
      $stmt_cust = $con->query("SELECT COUNT(*) AS total FROM customers");
      if ($stmt_cust) $count_customers = $stmt_cust->fetchColumn();

      $stmt_supp = $con->query("SELECT COUNT(*) AS total FROM suppliers");
      if ($stmt_supp) $count_suppliers = $stmt_supp->fetchColumn();

      $stmt_med = $con->query("SELECT COUNT(*) AS total FROM medicines");
      if ($stmt_med) $count_medicines = $stmt_med->fetchColumn();

      // --- Calculate Invoice Count (include anonymous invoices) ---
      $query_inv = "SELECT COUNT(I.INVOICE_ID) AS total FROM invoices I";
      $stmt_inv = $con->query($query_inv);
      if ($stmt_inv) $count_invoices = $stmt_inv->fetchColumn();


      // --- Calculate Dependent Counts (Out of Stock, Expired) ---
      // Only proceed if there are defined medicines
      if ($count_medicines > 0) {

          // Calculate Out of Stock (JOINED with medicines table)
          $query_oos = "SELECT COUNT(MS.ID) AS total
                        FROM medicines_stock MS
                        INNER JOIN medicines M ON MS.NAME = M.NAME
                        WHERE MS.QUANTITY = 0";
          $stmt_oos = $con->query($query_oos);
          if ($stmt_oos) $count_out_of_stock = $stmt_oos->fetchColumn();

          // Calculate Expired (JOINED with medicines table)
           $query_exp_check = "SELECT MS.EXPIRY_DATE
                              FROM medicines_stock MS
                              INNER JOIN medicines M ON MS.NAME = M.NAME";
          $stmt_exp_check = $con->query($query_exp_check);
          if ($stmt_exp_check) {
              $current_year_short = date('y');
              $current_month = date('m');
              $expired_temp_count = 0;
              while($row = $stmt_exp_check->fetch(PDO::FETCH_ASSOC)) {
                  $expiry_date = $row['EXPIRY_DATE']; // Format expected: MM/YY
                  if (preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $expiry_date, $matches)) {
                      $expiry_month = $matches[1];
                      $expiry_year_short = $matches[2];
                      if ($expiry_year_short < $current_year_short || ($expiry_year_short == $current_year_short && $expiry_month < $current_month)) {
                          $expired_temp_count++;
                      }
                  }
              }
              $count_expired = $expired_temp_count;
          }
      }
       // If $count_medicines is 0, $count_out_of_stock and $count_expired remain 0 (their initial value)

  } else {
      // Optional: Display an error if DB connection fails
      echo "<p class='text-danger'>Error connecting to database.</p>";
  }


  // --- Function to Display Stat Box (Presentation Only) ---
// --- Function to Display Stat Box (Uses Card Structure) ---
function displayStatBox($location, $title, $count, $icon = 'info-circle') {
  $display_count = is_numeric($count) ? $count : 0;
  $link = htmlspecialchars($location);
  $title_display = htmlspecialchars($title);
  $icon_class = 'fas fa-' . htmlspecialchars($icon);

  $card_class = 'dashboard-stat-card';
  // Note: mb-3 replaces mb-4 for less vertical space
  echo <<<HTML
  <div class="col-xl-4 col-md-6 mb-3"> <!-- Changed mb-4 to mb-3 -->
    <div class="card shadow-sm h-100 {$card_class}" style="cursor: pointer;" onclick="location.href='{$link}'">
      <div class="card-body d-flex align-items-center">
          <div class="flex-grow-1">
              <div class="h1 fw-bold text-primary mb-1">{$display_count}</div>
              <div class="text-muted small fw-semibold">{$title_display}</div>
          </div>
          <div class="ms-3">
               <i class="{$icon_class} fa-2x text-gray-300"></i>
          </div>
      </div>
    </div>
  </div>
HTML;
}

  // --- Display the Stat Boxes using calculated counts ---
// --- Display the Stat Boxes using calculated counts ---
// Examples - Choose icons you like from Font Awesome 5
displayStatBox('manage_customer.php', 'Total Customer', $count_customers, 'users');
displayStatBox('manage_supplier.php', 'Total Supplier', $count_suppliers, 'truck-loading'); // or 'people-carry'
displayStatBox('manage_medicine.php', 'Total Medicine', $count_medicines, 'pills'); // or 'capsules'
displayStatBox('manage_medicine_stock.php?out_of_stock', 'Out of Stock', $count_out_of_stock, 'box-open'); // or 'ban'
displayStatBox('manage_medicine_stock.php?expired', 'Expired', $count_expired, 'calendar-times'); // or 'exclamation-triangle'
displayStatBox('manage_invoice.php', 'Total Invoice', $count_invoices, 'file-invoice-dollar');

?>

</div>

          <div class="col col-xs-4 col-sm-4 col-md-4 col-lg-4" style="padding: 7px 0; margin-left: 15px;">
            <div class="todays-report">
              <div class="h5">Todays Report</div>
              <table class="table table-bordered table-striped table-hover">
                <tbody>
                  <?php
                    // Ensure $con exists from the previous PHP block or require db_connection again if needed
                    // require 'php/db_connection.php'; // Uncomment if $con might not be available here

                    if($con) {
                      $date = date('Y-m-d'); // Today's date
                      $todays_sales_total = 0; // Initialize sales total
                      $todays_purchase_total = 0; // Initialize purchase total

                      // --- Calculate Today's Sales Total (include anonymous invoices) ---
                      $query_sales = "SELECT SUM(NET_TOTAL) AS total_sales FROM invoices WHERE INVOICE_DATE = :invoice_date";
                      $stmt_sales = $con->prepare($query_sales);
                      $stmt_sales->bindParam(':invoice_date', $date);
                      $stmt_sales->execute();

                      if ($stmt_sales) {
                          $row_sales = $stmt_sales->fetch(PDO::FETCH_ASSOC);
                          // Use null coalescing operator (??) for safety in case SUM returns NULL (no sales)
                          $todays_sales_total = $row_sales['total_sales'] ?? 0;
                      } else {
                          error_log("Error fetching today's sales: " . implode(" ", $con->errorInfo()));
                      }

                      // --- Calculate Today's Purchase Total ---
                      $query_purchase = "SELECT SUM(TOTAL_AMOUNT) AS total_purchase
                                         FROM purchases
                                         WHERE PURCHASE_DATE = :purchase_date";
                      $stmt_purchase = $con->prepare($query_purchase);
                      $stmt_purchase->bindParam(':purchase_date', $date);
                      $stmt_purchase->execute();

                      if ($stmt_purchase) {
                          $row_purchase = $stmt_purchase->fetch(PDO::FETCH_ASSOC);
                          $todays_purchase_total = $row_purchase['total_purchase'] ?? 0;
                      } else {
                           error_log("Error fetching today's purchases: " . implode(" ", $con->errorInfo()));
                      }

                    } else {
                        // Handle case where DB connection failed earlier
                        $todays_sales_total = 'Error';
                        $todays_purchase_total = 'Error';
                    }
                  ?>
                  <tr>
                    <th>Total Sales</th>
                    <th class="text-success">Rs. <?php echo number_format($todays_sales_total, 2); ?></th>
                  </tr>
                  <tr>
                    <th>Total Purchase</th>
                    <th class="text-danger">Rs. <?php echo number_format($todays_purchase_total, 2); ?></th>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

        </div>

        <hr style="border-top: 2px solid #ff5252;">

        <div class="row">

          <?php

// --- Function to Display Action Link Box (Uses Card Structure) ---
// --- Function to Display Action Link Box (Uses Card Structure) ---
function createSection2($icon, $location, $title) {
  $link = htmlspecialchars($location);
  $title_display = htmlspecialchars($title);
  $icon_class = 'fas fa-' . htmlspecialchars($icon);

  // Changed grid classes to fit more horizontally, changed mb-4 to mb-3
  echo <<<HTML
  <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
      <div class="card shadow-sm h-100 dashboard-action-card" style="cursor: pointer;" onclick="location.href='{$link}'">
          <div class="card-body text-center d-flex flex-column justify-content-center align-items-center">
               <!-- Use smaller icon fa-2x -->
               <i class="{$icon_class} fa-2x text-primary mb-2"></i>
               <!-- Use slightly smaller text h6 -->
               <h6 class="card-title mb-0 fw-semibold small">{$title_display}</h6>
          </div>
      </div>
  </div>
HTML;
}

// Update the CALLS to use the correct Font Awesome 5 icon names (without prefix)
createSection2('file-invoice', 'new_invoice.php', 'Create New Invoice'); // Example: Assuming 'address-card' might be 'file-invoice' in v5
createSection2('user-plus', 'add_customer.php', 'Add New Customer');   // Example: Assuming 'handshake' might be 'user-plus'
createSection2('pills', 'add_medicine.php', 'Add New Medicine');     // Example: Assuming 'shopping-bag' might be 'pills' or 'capsules'
createSection2('users', 'add_supplier.php', 'Add New Supplier');       // Changed 'group' to 'users'
createSection2('chart-bar', 'add_purchase.php', 'Add New Purchase');   // Changed 'bar-chart' to 'chart-bar'
createSection2('book', 'sales_report.php', 'Sales Report');           // 'book' is often fas fa-book
createSection2('book', 'purchase_report.php', 'Purchase Report');     // 'book' is often fas fa-book
?>

        </div>
        <!-- form content end -->

        <hr style="border-top: 2px solid #ff5252;">

      </div>
    </div>
  </body>
</html>
