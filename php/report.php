<?php

// Keep the action routing at the top
if(isset($_GET['action']) && $_GET['action'] == "purchase")
  showDetailedPurchases($_GET['start_date'], $_GET['end_date']); // Call the new detailed function

if(isset($_GET['action']) && $_GET['action'] == "sales")
  showSales($_GET['start_date'], $_GET['end_date']);


// =============================================================
// NEW DETAILED PURCHASE REPORT FUNCTION
// =============================================================
function showDetailedPurchases($start_date, $end_date) {
  ?>
  <thead>
    <tr>
      <th>SL</th>
      <th>Purchase Date</th>
      <th>Invoice No</th>
      <th>Supplier Name</th>
      <th>Medicine Name</th>
      <th>Batch ID</th>
      <th>Expiry</th>
      <th>Qty</th>
      <th>Rate</th>
      <th>MRP</th>
      <th>Amount</th>
    </tr>
  </thead>
  <tbody>
  <?php
  require "db_connection.php"; // Ensure connection is included
  if($con) {
    $seq_no = 0;
    $grand_total_purchase = 0; // To calculate total based on items shown

    $query = "SELECT
                MS.ID as stock_id, MS.NAME AS medicine_name, MS.BATCH_ID, MS.EXPIRY_DATE,
                MS.QUANTITY, MS.RATE, MS.MRP,
                P.PURCHASE_DATE, P.INVOICE_NUMBER, P.SUPPLIER_NAME
              FROM
                medicines_stock MS
              LEFT JOIN
                purchases P ON MS.purchase_invoice_number = P.INVOICE_NUMBER
              WHERE
                1=1"; // Start WHERE clause

    $params = [];
    // Add date filtering based on PURCHASE_DATE if provided
    if(!empty($start_date) && !empty($end_date)) {
        $query .= " AND P.PURCHASE_DATE BETWEEN :start_date AND :end_date";
        $params[':start_date'] = $start_date;
        $params[':end_date'] = $end_date;
    } else if (!empty($start_date)) {
        $query .= " AND P.PURCHASE_DATE >= :start_date";
        $params[':start_date'] = $start_date;
    } else if (!empty($end_date)) {
        $query .= " AND P.PURCHASE_DATE <= :end_date";
        $params[':end_date'] = $end_date;
    }
     // If no dates, it selects all stock joined with purchases

    $query .= " ORDER BY P.PURCHASE_DATE DESC, P.INVOICE_NUMBER ASC, MS.NAME ASC"; // Order results

    $stmt = $con->prepare($query);
    $stmt->execute($params);

    if ($stmt) {
        while($row = $stmt->fetch(PDO::FETCH_ASSOC)) { // Use assoc for clarity
            $seq_no++;
            showDetailedPurchaseItemRow($seq_no, $row); // Call the new row display function
            // Calculate line total and add to grand total
            $line_total = $row['QUANTITY'] * $row['RATE'];
            $grand_total_purchase += $line_total;
        }
        if ($seq_no == 0) {
             echo "<tr><td colspan='11' class='text-center'>No purchase items found for the selected criteria.</td></tr>";
        }
    } else {
         error_log("Error fetching detailed purchase report: " . implode(" ", $con->errorInfo()));
         echo "<tr><td colspan='11' class='text-center text-danger'>Error fetching report data.</td></tr>";
    }

    ?>
    </tbody>
    <tfoot class="font-weight-bold">
      <tr style="text-align: right; font-size: 1.1em;"> <!-- Adjusted font size -->
        <td colspan="10" style="text-align:right; padding-right:10px;">Total Purchase Value (Items Shown) =</td>
        <td style="text-align: right; color: red;"><?php echo number_format($grand_total_purchase, 2); ?></td>
      </tr>
    </tfoot>
    <?php
  } else {
       echo "</tbody><tfoot><tr><td colspan='11' class='text-center text-danger'>Database Connection Error</td></tr></tfoot>";
  }
}

// =============================================================
// NEW ROW DISPLAY FUNCTION FOR DETAILED PURCHASE ITEMS
// =============================================================
function showDetailedPurchaseItemRow($seq_no, $row) {
  $line_total = $row['QUANTITY'] * $row['RATE']; // Calculate line total
  ?>
  <tr>
    <td><?php echo htmlspecialchars($seq_no); ?></td>
    <td><?php echo htmlspecialchars($row['PURCHASE_DATE'] ?? 'N/A'); ?></td>
    <td><?php echo htmlspecialchars($row['INVOICE_NUMBER'] ?? 'N/A'); ?></td>
    <td><?php echo htmlspecialchars($row['SUPPLIER_NAME'] ?? 'N/A'); ?></td>
    <td><?php echo htmlspecialchars($row['medicine_name']); ?></td>
    <td><?php echo htmlspecialchars($row['BATCH_ID']); ?></td>
    <td><?php echo htmlspecialchars($row['EXPIRY_DATE']); ?></td>
    <td><?php echo htmlspecialchars($row['QUANTITY']); ?></td>
    <td style="text-align: right;"><?php echo htmlspecialchars(number_format($row['RATE'], 2)); ?></td>
    <td style="text-align: right;"><?php echo htmlspecialchars(number_format($row['MRP'], 2)); ?></td>
    <td style="text-align: right;"><?php echo htmlspecialchars(number_format($line_total, 2)); ?></td>
  </tr>
  <?php
}


// --- Keep the existing showSales and showSalesRow functions below ---

function showSales($start_date, $end_date) {
  ?>
  <thead>
    <tr>
      <th>SL</th>
      <th>Sales Date</th>
      <th>Invoice Number</th>
      <th>Customer Name</th>
      <th>Net Amount</th> <!-- Changed label -->
    </tr>
  </thead>
  <tbody>
  <?php
  require "db_connection.php"; 
  if($con) {
    $seq_no = 0;
    $total = 0;
    $query = "SELECT I.*, COALESCE(C.NAME, 'Anonymous') AS NAME FROM invoices I LEFT JOIN customers C ON I.CUSTOMER_ID = C.ID"; 

    $params = [];
    // Add date filtering
    if(!empty($start_date) && !empty($end_date)) {
        $query .= " WHERE I.INVOICE_DATE BETWEEN :start_date AND :end_date";
        $params[':start_date'] = $start_date;
        $params[':end_date'] = $end_date;
    } else if (!empty($start_date)) {
        $query .= " WHERE I.INVOICE_DATE >= :start_date";
        $params[':start_date'] = $start_date;
    } else if (!empty($end_date)) {
        $query .= " WHERE I.INVOICE_DATE <= :end_date";
        $params[':end_date'] = $end_date;
    }

     $query .= " ORDER BY I.INVOICE_DATE DESC, I.INVOICE_ID DESC"; 

    $stmt = $con->prepare($query);
    $stmt->execute($params);

    if ($stmt) {
        while($row = $stmt->fetch(PDO::FETCH_ASSOC)) { 
          $seq_no++;
          showSalesRow($seq_no, $row);
          $total = $total + $row['NET_TOTAL'];
        }
         if ($seq_no == 0) {
             echo "<tr><td colspan='5' class='text-center'>No sales found for the selected criteria.</td></tr>";
        }
    } else {
         error_log("Error fetching sales report: " . implode(" ", $con->errorInfo()));
         echo "<tr><td colspan='5' class='text-center text-danger'>Error fetching report data.</td></tr>";
    }
    ?>
    </tbody>
    <tfoot class="font-weight-bold">
      <tr style="text-align: right; font-size: 1.1em;"> <!-- Adjusted font size -->
        <td colspan="4" style="text-align:right; padding-right:10px;">Total Sales =</td>
        <td style="text-align: right;" class="text-primary"><?php echo htmlspecialchars(number_format($total, 2)); ?></td>
      </tr>
    </tfoot>
    <?php
  } else {
        echo "</tbody><tfoot><tr><td colspan='5' class='text-center text-danger'>Database Connection Error</td></tr></tfoot>";
  }
}

function showSalesRow($seq_no, $row) {
  ?>
  <tr>
    <td><?php echo htmlspecialchars($seq_no); ?></td>
    <td><?php echo htmlspecialchars($row['INVOICE_DATE']); ?></td>
    <td><?php echo htmlspecialchars($row['INVOICE_ID']); ?></td>
    <td><?php echo htmlspecialchars($row['NAME']); ?></td>
    <td style="text-align: right;"><?php echo htmlspecialchars(number_format($row['NET_TOTAL'], 2)); ?></td> <!-- Formatted -->
  </tr>
  <?php
}

// Add a new function to show a summary report (profit, purchases, sales, stock)
function showSummaryReport($start_date, $end_date) {
  require "db_connection.php";
  if(!$con) {
    echo "<div class='alert alert-danger'>Database connection error.</div>";
    return;
  }

  // Total Purchases
  $purchase_total = 0;
  $purchase_count = 0;
  $purchase_params = [];
  $purchase_query_sql = "SELECT COUNT(*) as count, SUM(TOTAL_AMOUNT) as total FROM purchases WHERE 1=1";
  if (!empty($start_date)) {
    $purchase_query_sql .= " AND PURCHASE_DATE >= :start_date";
    $purchase_params[':start_date'] = $start_date;
  }
  if (!empty($end_date)) {
    $purchase_query_sql .= " AND PURCHASE_DATE <= :end_date";
    $purchase_params[':end_date'] = $end_date;
  }
  $stmt_purchase = $con->prepare($purchase_query_sql);
  $stmt_purchase->execute($purchase_params);
  if($row = $stmt_purchase->fetch(PDO::FETCH_ASSOC)) {
    $purchase_total = $row['total'] ?? 0;
    $purchase_count = $row['count'] ?? 0;
  }

  // Total Sales
  $sales_total = 0;
  $sales_count = 0;
  $sales_params = [];
  $sales_query_sql = "SELECT COUNT(*) as count, SUM(NET_TOTAL) as total FROM invoices WHERE 1=1";
  if (!empty($start_date)) {
    $sales_query_sql .= " AND INVOICE_DATE >= :start_date";
    $sales_params[':start_date'] = $start_date;
  }
  if (!empty($end_date)) {
    $sales_query_sql .= " AND INVOICE_DATE <= :end_date";
    $sales_params[':end_date'] = $end_date;
  }
  $stmt_sales = $con->prepare($sales_query_sql);
  $stmt_sales->execute($sales_params);
  if($row = $stmt_sales->fetch(PDO::FETCH_ASSOC)) {
    $sales_total = $row['total'] ?? 0;
    $sales_count = $row['count'] ?? 0;
  }

  // Profit
  $profit = $sales_total - $purchase_total;
  $profit_percent = ($purchase_total > 0) ? ($profit / $purchase_total * 100) : 0;

  // Current Stock Value (approximate, using quantity * rate for all stock)
  $stock_value = 0;
  $stock_count = 0;
  $stock_query_sql = "SELECT COUNT(*) as count, SUM(QUANTITY * RATE) as total FROM medicines_stock";
  $stmt_stock = $con->query($stock_query_sql); // No parameters, direct query
  if($row = $stmt_stock->fetch(PDO::FETCH_ASSOC)) {
    $stock_value = $row['total'] ?? 0;
    $stock_count = $row['count'] ?? 0;
  }

  // Most Sold Medicine (by quantity)
  $most_sold = '-';
  $most_sold_qty = 0;
  $most_sold_params = [];
  $most_sold_query_sql = "SELECT s.MEDICINE_NAME AS NAME, SUM(s.QUANTITY) as qty 
                      FROM sales s
                      LEFT JOIN invoices i ON s.INVOICE_NUMBER = i.INVOICE_ID 
                      WHERE 1=1";
  if (!empty($start_date)) {
    $most_sold_query_sql .= " AND i.INVOICE_DATE >= :start_date";
    $most_sold_params[':start_date'] = $start_date;
  }
  if (!empty($end_date)) {
    $most_sold_query_sql .= " AND i.INVOICE_DATE <= :end_date";
    $most_sold_params[':end_date'] = $end_date;
  }
  $most_sold_query_sql .= " GROUP BY s.MEDICINE_NAME ORDER BY qty DESC LIMIT 1";
  $stmt_most_sold = $con->prepare($most_sold_query_sql);
  $stmt_most_sold->execute($most_sold_params);
  if($row = $stmt_most_sold->fetch(PDO::FETCH_ASSOC)) {
    $most_sold = $row['NAME'];
    $most_sold_qty = $row['qty'];
  }

  // Most Purchased Medicine (by quantity)
  $most_purchased = '-';
  $most_purchased_qty = 0;
  $most_purchased_params = [];
  $most_purchased_query_sql = "SELECT ms.NAME, SUM(ms.QUANTITY) as qty 
                           FROM medicines_stock ms
                           LEFT JOIN purchases p ON ms.purchase_invoice_number = p.INVOICE_NUMBER
                           WHERE 1=1";
  if (!empty($start_date)) {
    $most_purchased_query_sql .= " AND p.PURCHASE_DATE >= :start_date";
    $most_purchased_params[':start_date'] = $start_date;
  }
  if (!empty($end_date)) {
    $most_purchased_query_sql .= " AND p.PURCHASE_DATE <= :end_date";
    $most_purchased_params[':end_date'] = $end_date;
  }
  $most_purchased_query_sql .= " GROUP BY ms.NAME ORDER BY qty DESC LIMIT 1";
  $stmt_most_purchased = $con->prepare($most_purchased_query_sql);
  $stmt_most_purchased->execute($most_purchased_params);
  if($row = $stmt_most_purchased->fetch(PDO::FETCH_ASSOC)) {
    $most_purchased = $row['NAME'];
    $most_purchased_qty = $row['qty'];
  }

  echo "<div class='row'><div class='col-md-12'><table class='table table-bordered table-striped'>";
  echo "<thead><tr><th>Summary</th><th>Value</th><th>Details</th></tr></thead><tbody>";
  echo "<tr><td>Total Purchases</td><td style='text-align:right;'>" . number_format($purchase_total,2) . "</td><td>" . $purchase_count . " purchases</td></tr>";
  echo "<tr><td>Total Sales</td><td style='text-align:right;'>" . number_format($sales_total,2) . "</td><td>" . $sales_count . " sales</td></tr>";
  echo "<tr><td>Profit (Sales - Purchases)</td><td style='text-align:right;' class='text-success'>" . number_format($profit,2) . "</td><td>" . number_format($profit_percent,2) . "%</td></tr>";
  echo "<tr><td>Current Stock Value</td><td style='text-align:right;' class='text-info'>" . number_format($stock_value,2) . "</td><td>" . $stock_count . " stock entries</td></tr>";
  echo "<tr><td>Most Sold Medicine</td><td colspan='2'>" . htmlspecialchars($most_sold) . " (" . htmlspecialchars($most_sold_qty) . ")</td></tr>";
  echo "<tr><td>Most Purchased Medicine</td><td colspan='2'>" . htmlspecialchars($most_purchased) . " (" . htmlspecialchars($most_purchased_qty) . ")</td></tr>";
  echo "</tbody></table></div></div>";
}

?>