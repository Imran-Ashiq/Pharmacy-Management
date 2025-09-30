<?php
require "db_connection.php"; // Require DB connection once at the top

// Action: Generate HTML for a new medicine row
if (isset($_GET['action']) && $_GET['action'] == "add_row") {
    createMedicineInfoRow();
    exit(); // Stop script after handling action
}

// Action: Check if supplier exists
if (isset($_GET['action']) && $_GET['action'] == "is_supplier") {
    isSupplier(strtoupper($_GET['name']));
    exit();
}

// Action: Check if purchase invoice exists
if (isset($_GET['action']) && $_GET['action'] == "is_invoice") {
    isInvoiceExist($_GET['invoice_number']); // No need for strtoupper on number
    exit();
}

// Action: Add medicine stock (called from JS addPurchase loop)
if (isset($_GET['action']) && $_GET['action'] == "add_stock") {
    addStock();
    exit();
}

// Action: Add main purchase record (called from JS addPurchase at the end)
if (isset($_GET['action']) && $_GET['action'] == "add_new_purchase") {
    addNewPurchase();
    exit();
}

// Action: Get Medicine Name Suggestions for Autocomplete
if (isset($_GET['action']) && $_GET['action'] == "get_medicine_suggestions") {
    getMedicineSuggestions(strtoupper($_GET['text']));
    exit();
}

// Action: Get Packing and Generic Name for a selected Medicine
if (isset($_GET['action']) && $_GET['action'] == "get_medicine_details") {
    getMedicineDetails(strtoupper($_GET['name']));
    exit();
}


// === Helper Functions ===

function isSupplier($name) {
    global $con;
    if ($con) {
        $query = "SELECT ID FROM suppliers WHERE UPPER(NAME) = :name";
        $stmt = $con->prepare($query);
        $upper_name = strtoupper($name);
        $stmt->bindParam(':name', $upper_name);
        $stmt->execute();
        echo ($stmt->rowCount() > 0) ? "true" : "false";
    } else { echo "false"; }
}

function isInvoiceExist($invoice_number) {
    global $con;
    if ($con) {
        $invoice_number_safe = filter_var($invoice_number, FILTER_SANITIZE_NUMBER_INT);
        $query = "SELECT VOUCHER_NUMBER FROM purchases WHERE INVOICE_NUMBER = :invoice_number";
        $stmt = $con->prepare($query);
        $stmt->bindParam(':invoice_number', $invoice_number_safe);
        $stmt->execute();
        echo ($stmt->rowCount() > 0) ? "true" : "false";
    } else { echo "false"; }
}

function addStock() {
  global $con;
  // Sanitize all inputs (PDO version)
  $name = ucwords(trim($_GET['name']));
  $batch_id = strtoupper(trim($_GET['batch_id']));
  $expiry_date = trim($_GET['expiry_date']); // Further validation needed (format MM/YY)
  $quantity = filter_var($_GET['quantity'], FILTER_SANITIZE_NUMBER_INT);
  $mrp = filter_var($_GET['mrp'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
  $rate = filter_var($_GET['rate'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
  $invoice_number = filter_var($_GET['invoice_number'], FILTER_SANITIZE_NUMBER_INT); // Retrieve and sanitize invoice number

  // Basic validation (include check for invoice_number if it's mandatory for stock)
  if (empty($name) || empty($batch_id) || empty($expiry_date) || $quantity === false || $mrp === false || $rate === false || $quantity <= 0 || $invoice_number === false) {
       error_log("Invalid data received for addStock. Check all fields including invoice number.");
       echo "Error: Invalid stock data provided.";
       return;
  }

  if ($con) {
      // Check if stock for this medicine, batch, and purchase invoice already exists
      $query_check = "SELECT ID, QUANTITY FROM medicines_stock WHERE UPPER(NAME) = :name AND UPPER(BATCH_ID) = :batch_id AND purchase_invoice_number = :invoice_number";
      $stmt_check = $con->prepare($query_check);
      $upper_name = strtoupper($name);
      $stmt_check->bindParam(':name', $upper_name);
      $stmt_check->bindParam(':batch_id', $batch_id);
      $stmt_check->bindParam(':invoice_number', $invoice_number);
      $stmt_check->execute();

      if ($row = $stmt_check->fetch(PDO::FETCH_ASSOC)) {
          // Stock for this purchase already exists: update details, but DO NOT add quantity again
          $existing_id = $row['ID'];
          $query_update = "UPDATE medicines_stock SET EXPIRY_DATE = :expiry_date, MRP = :mrp, RATE = :rate WHERE ID = :id";
          $stmt_update = $con->prepare($query_update);
          $stmt_update->bindParam(':expiry_date', $expiry_date);
          $stmt_update->bindParam(':mrp', $mrp);
          $stmt_update->bindParam(':rate', $rate);
          $stmt_update->bindParam(':id', $existing_id);
          $stmt_update->execute();
      } else {
          // Check if batch exists for this medicine (but with a different purchase invoice)
          $query_batch = "SELECT ID, QUANTITY FROM medicines_stock WHERE UPPER(NAME) = :name AND UPPER(BATCH_ID) = :batch_id";
          $stmt_batch = $con->prepare($query_batch);
          $stmt_batch->bindParam(':name', $upper_name);
          $stmt_batch->bindParam(':batch_id', $batch_id);
          $stmt_batch->execute();
          if ($row_batch = $stmt_batch->fetch(PDO::FETCH_ASSOC)) {
              // Batch exists, but not for this purchase: add quantity to existing batch, update purchase_invoice_number
              $existing_id = $row_batch['ID'];
              $new_quantity = $row_batch['QUANTITY'] + $quantity;
              $query_update = "UPDATE medicines_stock SET QUANTITY = :quantity, EXPIRY_DATE = :expiry_date, MRP = :mrp, RATE = :rate, purchase_invoice_number = :invoice_number WHERE ID = :id";
              $stmt_update = $con->prepare($query_update);
              $stmt_update->bindParam(':quantity', $new_quantity);
              $stmt_update->bindParam(':expiry_date', $expiry_date);
              $stmt_update->bindParam(':mrp', $mrp);
              $stmt_update->bindParam(':rate', $rate);
              $stmt_update->bindParam(':invoice_number', $invoice_number);
              $stmt_update->bindParam(':id', $existing_id);
              $stmt_update->execute();
          } else {
              // Batch doesn't exist, INSERT new stock record
              $query_insert = "INSERT INTO medicines_stock (NAME, BATCH_ID, EXPIRY_DATE, QUANTITY, MRP, RATE, purchase_invoice_number) VALUES (:name, :batch_id, :expiry_date, :quantity, :mrp, :rate, :invoice_number)";
              $stmt_insert = $con->prepare($query_insert);
              $stmt_insert->bindParam(':name', $name);
              $stmt_insert->bindParam(':batch_id', $batch_id);
              $stmt_insert->bindParam(':expiry_date', $expiry_date);
              $stmt_insert->bindParam(':quantity', $quantity);
              $stmt_insert->bindParam(':mrp', $mrp);
              $stmt_insert->bindParam(':rate', $rate);
              $stmt_insert->bindParam(':invoice_number', $invoice_number);
              $stmt_insert->execute();
          }
      }
  } else {
      error_log("DB connection failed in addStock");
      echo "Database connection error.";
  }
}

function addNewPurchase() {
    global $con;
    // Sanitize inputs (PDO version)
    $suppliers_name = ucwords(trim($_GET['suppliers_name']));
    $invoice_number = filter_var($_GET['invoice_number'], FILTER_SANITIZE_NUMBER_INT);
    $payment_type = trim($_GET['payment_type']); // Validate against allowed types?
    $invoice_date = trim($_GET['invoice_date']); // Validate date format?
    $grand_total = filter_var($_GET['grand_total'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $payment_status = ($payment_type == "Payment Due") ? "DUE" : "PAID";

    if (empty($suppliers_name) || $invoice_number === false || empty($payment_type) || empty($invoice_date) || $grand_total === false) {
        error_log("Invalid data received for addNewPurchase.");
        echo "Error: Invalid purchase data provided.";
        return;
    }

    if ($con) {
        $query = "INSERT INTO purchases (SUPPLIER_NAME, INVOICE_NUMBER, PURCHASE_DATE, TOTAL_AMOUNT, PAYMENT_STATUS) VALUES(:suppliers_name, :invoice_number, :invoice_date, :grand_total, :payment_status)";
        $stmt = $con->prepare($query);
        $stmt->bindParam(':suppliers_name', $suppliers_name);
        $stmt->bindParam(':invoice_number', $invoice_number);
        $stmt->bindParam(':invoice_date', $invoice_date);
        $stmt->bindParam(':grand_total', $grand_total);
        $stmt->bindParam(':payment_status', $payment_status);
        $result = $stmt->execute();
        if ($result) {
            echo "Purchase saved successfully.";
        } else {
            error_log("Failed to save purchase: " . implode(" ", $stmt->errorInfo()));
            echo "Failed to save purchase!";
        }
    } else {
         error_log("DB connection failed in addNewPurchase");
         echo "Database connection error.";
    }
}

// --- New Function for Medicine Name Suggestions ---
function getMedicineSuggestions($text) {
    global $con;
    if ($con) {
        $text_param = "%" . strtoupper($text) . "%";
        $query = "SELECT NAME FROM medicines WHERE UPPER(NAME) LIKE :text ORDER BY NAME ASC LIMIT 15";
        $stmt = $con->prepare($query);
        $stmt->bindParam(':text', $text_param);
        $stmt->execute();
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo '<option value="' . htmlspecialchars($row['NAME']) . '">';
        }
    }
}

// --- New Function for Medicine Details ---
// --- New Function for Medicine Details (including Batches) ---
function getMedicineDetails($name) {
  global $con;
  // Default response structure
  $details = ['found' => false, 'packing' => '', 'generic_name' => '', 'existing_batches' => []];

  if ($con) {
      $query_med = "SELECT PACKING, GENERIC_NAME FROM medicines WHERE UPPER(NAME) = :name LIMIT 1";
      $stmt = $con->prepare($query_med);
      $upper_name = strtoupper($name);
      $stmt->bindParam(':name', $upper_name);
      $stmt->execute();
      if ($row_med = $stmt->fetch(PDO::FETCH_ASSOC)) {
          // Medicine definition found
          $details['found'] = true;
          $details['packing'] = $row_med['PACKING'];
          $details['generic_name'] = $row_med['GENERIC_NAME'];

          // Now, query for existing Batch IDs for this medicine name in stock
          $query_batch = "SELECT DISTINCT BATCH_ID FROM medicines_stock WHERE UPPER(NAME) = :name ORDER BY BATCH_ID ASC";
          $stmt_batch = $con->prepare($query_batch);
          $stmt_batch->bindParam(':name', $upper_name);
          $stmt_batch->execute();
          while ($row_batch = $stmt_batch->fetch(PDO::FETCH_ASSOC)) {
              $details['existing_batches'][] = $row_batch['BATCH_ID'];
          }
      }
  }

  header('Content-Type: application/json');
  echo json_encode($details);
}

// --- Modified Function to Create Medicine Row HTML ---
// --- Modified Function to Create Medicine Row HTML ---
function createMedicineInfoRow() {
  $row_id = $_GET['row_id'];
  $row_number = filter_var($_GET['row_number'], FILTER_SANITIZE_NUMBER_INT);
  ?>
  <!-- Use just 'row' for the main container of columns -->
  <div class="row mb-2 align-items-center"> <!-- Added align-items-center for vertical alignment -->
    <!-- Medicine Name with Datalist -->
    <div class="col-md-2">
      <label for="medicine_name_<?php echo $row_number; ?>" class="sr-only">Medicine Name</label> <!-- Added label for accessibility -->
      <input type="text" class="form-control medicine-name" placeholder="Medicine Name" id="medicine_name_<?php echo $row_number; ?>" name="medicine_name_<?php echo $row_number; ?>" list="medicine_suggestions_<?php echo $row_number; ?>" oninput="getMedicineSuggestions(this.value, <?php echo $row_number; ?>)" onchange="getMedicineDetails(this.value, <?php echo $row_number; ?>)">
      <datalist id="medicine_suggestions_<?php echo $row_number; ?>">
        <!-- Options will be loaded by JS -->
      </datalist>
      <code class="text-danger small font-weight-bold float-right" id="medicine_name_error_<?php echo $row_number; ?>" style="display: none;"></code>
    </div>
    <!-- Packing (will be auto-filled/disabled for existing) -->
    <div class="col-md-1">
       <label for="packing_<?php echo $row_number; ?>" class="sr-only">Packing</label>
      <input type="text" class="form-control packing" placeholder="Packing" id="packing_<?php echo $row_number; ?>" name="packing_<?php echo $row_number; ?>">
      <code class="text-danger small font-weight-bold float-right" id="pack_error_<?php echo $row_number; ?>" style="display: none;"></code>
    </div>
    <!-- Batch ID -->
    <div class="col-md-2">
      <label for="batch_id_<?php echo $row_number; ?>" class="sr-only">Batch ID</label>
      <input type="text" class="form-control batch-id" placeholder="Batch ID" id="batch_id_<?php echo $row_number; ?>" name="batch_id_<?php echo $row_number; ?>" list="batch_id_suggestions_<?php echo $row_number; ?>">
      <datalist id="batch_id_suggestions_<?php echo $row_number; ?>">
          <!-- Batch ID options will be populated by JS -->
      </datalist>
      <code class="text-danger small font-weight-bold float-right" id="batch_id_error_<?php echo $row_number; ?>" style="display: none;"></code>
    </div>
    <!-- Expiry Date -->
    <div class="col-md-1">
       <label for="expiry_date_<?php echo $row_number; ?>" class="sr-only">Expiry Date</label>
      <input type="text" class="form-control expiry-date" placeholder="MM/YY" id="expiry_date_<?php echo $row_number; ?>" name="expiry_date_<?php echo $row_number; ?>">
      <code class="text-danger small font-weight-bold float-right" id="expiry_date_error_<?php echo $row_number; ?>" style="display: none;"></code>
    </div>
     <!-- Quantity -->
    <div class="col-md-1">
       <label for="quantity_<?php echo $row_number; ?>" class="sr-only">Quantity</label>
      <input type="number" class="form-control quantity" placeholder="0" id="quantity_<?php echo $row_number; ?>" name="quantity_<?php echo $row_number; ?>" onkeyup="getAmount(<?php echo $row_number; ?>);" onchange="getAmount(<?php echo $row_number; ?>);">
      <code class="text-danger small font-weight-bold float-right" id="quantity_error_<?php echo $row_number; ?>" style="display: none;"></code>
    </div>
    <!-- MRP -->
    <div class="col-md-1">
       <label for="mrp_<?php echo $row_number; ?>" class="sr-only">MRP</label>
      <input type="number" class="form-control mrp" placeholder="0.00" step="0.01" id="mrp_<?php echo $row_number; ?>" name="mrp_<?php echo $row_number; ?>">
      <code class="text-danger small font-weight-bold float-right" id="mrp_error_<?php echo $row_number; ?>" style="display: none;"></code>
    </div>
    <!-- Rate -->
    <div class="col-md-1">
       <label for="rate_<?php echo $row_number; ?>" class="sr-only">Rate</label>
      <input type="number" class="form-control rate" placeholder="0.00" step="0.01" id="rate_<?php echo $row_number; ?>" name="rate_<?php echo $row_number; ?>" onkeyup="getAmount(<?php echo $row_number; ?>);" onchange="getAmount(<?php echo $row_number; ?>);">
      <code class="text-danger small font-weight-bold float-right" id="rate_error_<?php echo $row_number; ?>" style="display: none;"></code>
    </div>
    <!-- Amount & Action Buttons -->
    <div class="col-md-3 d-flex align-items-center"> <!-- d-flex align-items-center helps align buttons -->
         <label for="amount_<?php echo $row_number; ?>" class="sr-only">Amount</label>
         <input type="text" class="form-control amount mr-2" id="amount_<?php echo $row_number; ?>" name="amount_<?php echo $row_number; ?>" disabled>
         <button type="button" class="btn btn-primary btn-sm mr-1 flex-shrink-0" onclick="addRow();" title="Add Row"><i class="fa fa-plus"></i></button> <!-- flex-shrink-0 prevents button shrinking -->
         <button type="button" class="btn btn-danger btn-sm flex-shrink-0" onclick="removeRow('<?php echo $row_id ?>');" title="Remove Row"><i class="fa fa-trash"></i></button>
    </div>
  </div> <!-- End of main input row -->

  <!-- Generic Name Row (conditionally required) - Keep outside main row or restructure -->
  <!-- Let's add 'row' class here too for consistency -->
   <div class="row mb-3" id="generic_name_wrapper_<?php echo $row_number; ?>">
    <div class="col-md-3 offset-md-2"> <!-- Offset might need adjustment based on visual result -->
        <label for="generic_name_<?php echo $row_number; ?>" class="font-weight-bold small"> Generic Name (if new):</label>
    </div>
    <div class="col-md-6">
      <input type="text" class="form-control generic-name" placeholder="Generic Name" id="generic_name_<?php echo $row_number; ?>" name="generic_name_<?php echo $row_number; ?>">
      <code class="text-danger small font-weight-bold float-right" id="generic_name_error_<?php echo $row_number; ?>" style="display: none;">Required for new medicine!</code>
    </div>
  </div>
  <div class="col-md-12">
    <hr style="padding: 0px; margin-top: 0; margin-bottom: 1rem;"> <!-- Add margin-bottom to HR -->
  </div>
  <?php
}
?>