<?php

// Error reporting configuration
ini_set('display_errors', 0);
ini_set('log_errors', 1);
// ini_set('error_log', 'php_error.log');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

  if(isset($_GET['action']) && $_GET['action'] == "add_row")
    createMedicineInfoRow();

  if(isset($_GET['action']) && $_GET['action'] == "is_customer")
    isCustomer(strtoupper($_GET['name']), $_GET['contact_number']);

  if(isset($_GET['action']) && $_GET['action'] == "is_invoice")
    isInvoiceExist($_GET['invoice_number']);

  if(isset($_GET['action']) && $_GET['action'] == "is_medicine")
    isMedicine(strtoupper($_GET['name']));

  if(isset($_GET['action']) && $_GET['action'] == "current_invoice_number")
    getInvoiceNumber();

  if(isset($_GET['action']) && $_GET['action'] == "medicine_list")
    showMedicineList(strtoupper($_GET['text']));

  if(isset($_GET['action']) && $_GET['action'] == "fill")
    fill(strtoupper($_GET['name']), $_GET['column']);

  if(isset($_GET['action']) && $_GET['action'] == "check_quantity")
    checkAvailableQuantity(strtoupper($_GET['medicine_name']));

  if(isset($_GET['action']) && $_GET['action'] == "update_stock")
    updateStock(strtoupper($_GET['name']), $_GET['batch_id'], intval($_GET['quantity']));

  if(isset($_GET['action']) && $_GET['action'] == "add_sale")
    addSale();

  if(isset($_GET['action']) && $_GET['action'] == "add_new_invoice")
    addNewInvoice();

  if(isset($_GET['action']) && $_GET['action'] == "get_batches")
    getBatches(strtoupper($_GET['medicine_name']));

  if(isset($_GET['action']) && $_GET['action'] == "get_batch_details")
    getBatchDetails(strtoupper($_GET['medicine_name']), $_GET['batch_id']);

  function isCustomer($name, $contact_number) {
    require "db_connection.php";
    if($con) {
      $query = "SELECT * FROM customers WHERE UPPER(NAME) = :name AND CONTACT_NUMBER = :contact_number";
      $stmt = $con->prepare($query);
      $stmt->bindParam(':name', $name);
      $stmt->bindParam(':contact_number', $contact_number);
      $stmt->execute();
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
      echo ($row) ? "true" : "false";
    }
  }

  function isInvoiceExist($invoice_number) {
    require "db_connection.php";
    if($con) {
      $query = "SELECT * FROM invoices WHERE INVOICE_ID = :invoice_number";
      $stmt = $con->prepare($query);
      $stmt->bindParam(':invoice_number', $invoice_number);
      $stmt->execute();
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
      echo ($row) ? "true" : "false";
    }
  }

  function isMedicine($name) {
    require "db_connection.php";
    if($con) {
      $query = "SELECT * FROM medicines_stock WHERE UPPER(NAME) = :name";
      $stmt = $con->prepare($query);
      $stmt->bindParam(':name', $name);
      $stmt->execute();
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
      echo ($row) ? "true" : "false";
    }
  }

  function createMedicineInfoRow() {
    $row_id = $_GET['row_id'];
    $row_number = $_GET['row_number'];
    ?>
    <div class="row col col-md-12">
      <div class="col-md-2">
        <input id="medicine_name_<?php echo $row_number; ?>" name="medicine_name" class="form-control" list="medicine_list_<?php echo $row_number; ?>" placeholder="Select Medicine" onkeydown="medicineOptions(this.value, 'medicine_list_<?php echo $row_number; ?>');" onfocus="medicineOptions(this.value, 'medicine_list_<?php echo $row_number; ?>');" onchange="onMedicineSelected(this.value, '<?php echo $row_number; ?>');">
        <code class="text-danger small font-weight-bold float-right" id="medicine_name_error_<?php echo $row_number; ?>" style="display: none;"></code>
        <datalist id="medicine_list_<?php echo $row_number; ?>" style="display: none; max-height: 200px; overflow: auto;">
          <?php showMedicineList("") ?>
        </datalist>
      </div>
      <div class="col col-md-2">
        <select class="form-control" id="batch_id_<?php echo $row_number; ?>" onchange="onBatchSelected('<?php echo $row_number; ?>');">
          <option value="">Select Batch</option>
        </select>
      </div>
      <div class="col col-md-1"><input type="number" class="form-control" id="available_quantity_<?php echo $row_number; ?>" disabled></div>
      <div class="col col-md-1"><input type="text" class="form-control" id="expiry_date_<?php echo $row_number; ?>" disabled></div>
      <div class="col col-md-1">
        <input type="number" class="form-control" id="quantity_<?php echo $row_number; ?>" value="0" onkeyup="getTotal('<?php echo $row_number; ?>');" onblur="checkAvailableQuantity(this.value, '<?php echo $row_number; ?>');">
        <code class="text-danger small font-weight-bold float-right" id="quantity_error_<?php echo $row_number; ?>" style="display: none;"></code>
      </div>
      <div class="col col-md-1"><input type="number" class="form-control" id="mrp_<?php echo $row_number; ?>" onchange="getTotal('<?php echo $row_number; ?>');" disabled></div>
      <div class="col col-md-1">
        <input type="number" class="form-control" id="discount_<?php echo $row_number; ?>" value="0" onkeyup="getTotal('<?php echo $row_number; ?>');">
        <code class="text-danger small font-weight-bold float-right" id="discount_error_<?php echo $row_number; ?>" style="display: none;"></code>
      </div>
      <div class="col col-md-1"><input type="number" class="form-control" id="total_<?php echo $row_number; ?>" disabled></div>
      <div class="col col-md-2">
        <button class="btn btn-primary" onclick="addRow();">
          <i class="fa fa-plus"></i>
        </button>
        <button class="btn btn-danger"  onclick="removeRow('<?php echo $row_id ?>');">
          <i class="fa fa-trash"></i>
        </button>
      </div>
    </div>
    <div class="col col-md-12">
      <hr class="col-md-12" style="padding: 0px;">
    </div>
    <?php
  }

  function getInvoiceNumber() {
    require 'db_connection.php';
    if($con) {
      $query = "SELECT AUTO_INCREMENT FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = :db AND TABLE_NAME = 'invoices';";
      $stmt = $con->prepare($query);
      $db = 'pharmacy';
      $stmt->bindParam(':db', $db);
      $stmt->execute();
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
      echo $row['AUTO_INCREMENT'];
    }
  }

  function showMedicineList($text) {
    require 'db_connection.php';
    if ($con) {
        $text_param = "%" . $text . "%";
        $query = "SELECT DISTINCT MS.NAME FROM medicines_stock MS INNER JOIN medicines M ON MS.NAME = M.NAME";
        if ($text != "") {
            $query .= " WHERE UPPER(MS.NAME) LIKE :text";
        }
        $query .= " ORDER BY MS.NAME ASC";
        $stmt = $con->prepare($query);
        if ($text != "") {
            $stmt->bindParam(':text', $text_param);
        }
        $stmt->execute();
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo '<option value="' . htmlspecialchars($row['NAME']) . '">' . htmlspecialchars($row['NAME']) . '</option>';
        }
    }
}

  function fill($name, $column) {
    require 'db_connection.php';
    if($con) {
      $query = "SELECT * FROM medicines_stock WHERE UPPER(NAME) = :name";
      $stmt = $con->prepare($query);
      $stmt->bindParam(':name', $name);
      $stmt->execute();
      if($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row[$column];
      }
    }
  }

  function checkAvailableQuantity($name) {
    require "db_connection.php";
    if($con) {
      $query = "SELECT QUANTITY FROM medicines_stock WHERE UPPER(NAME) = :name";
      $stmt = $con->prepare($query);
      $stmt->bindParam(':name', $name);
      $stmt->execute();
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
      echo ($row) ? $row['QUANTITY'] : "false";
    }
  }

  function updateStock($name, $batch_id, $quantity) {
    require "db_connection.php";
    if($con) {
      $query = "UPDATE medicines_stock SET QUANTITY = QUANTITY - :quantity WHERE UPPER(NAME) = :name AND BATCH_ID = :batch_id";
      $stmt = $con->prepare($query);
      $stmt->bindParam(':quantity', $quantity);
      $stmt->bindParam(':name', $name);
      $stmt->bindParam(':batch_id', $batch_id);
      $result = $stmt->execute();
      echo ($result) ? "stock updated" : "failed to update stock";
    }
  }

  function getCustomerId($name, $contact_number) {
    require "db_connection.php";
    if($con) {
      if(empty($name) || empty($contact_number)) {
        return 0;
      }
      $query = "SELECT ID FROM customers WHERE UPPER(NAME) = :name AND CONTACT_NUMBER = :contact_number";
      $stmt = $con->prepare($query);
      $stmt->bindParam(':name', $name);
      $stmt->bindParam(':contact_number', $contact_number);
      $stmt->execute();
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
      return ($row) ? $row['ID'] : 0;
    }
    return 0;
  }

  function addSale() {
    $customer_id = getCustomerId(strtoupper($_GET['customers_name']), $_GET['customers_contact_number']);
    $invoice_number = $_GET['invoice_number'];
    $medicine_name = $_GET['medicine_name'];
    $batch_id = $_GET['batch_id'];
    $expiry_date = $_GET['expiry_date'];
    $quantity = $_GET['quantity'];
    $mrp = $_GET['mrp'];
    $discount = $_GET['discount'];
    $total = $_GET['total'];

    require "db_connection.php";
    if($con) {
      $query = "INSERT INTO sales (CUSTOMER_ID, INVOICE_NUMBER, MEDICINE_NAME, BATCH_ID, EXPIRY_DATE, QUANTITY, MRP, DISCOUNT, TOTAL) VALUES(:customer_id, :invoice_number, :medicine_name, :batch_id, :expiry_date, :quantity, :mrp, :discount, :total)";
      $stmt = $con->prepare($query);
      $stmt->bindParam(':customer_id', $customer_id);
      $stmt->bindParam(':invoice_number', $invoice_number);
      $stmt->bindParam(':medicine_name', $medicine_name);
      $stmt->bindParam(':batch_id', $batch_id);
      $stmt->bindParam(':expiry_date', $expiry_date);
      $stmt->bindParam(':quantity', $quantity);
      $stmt->bindParam(':mrp', $mrp);
      $stmt->bindParam(':discount', $discount);
      $stmt->bindParam(':total', $total);
      $result = $stmt->execute();
      echo ($result) ? "inserted sale" : "falied to add sale...";
    }
  }

  function addNewInvoice() {
    $customer_id = getCustomerId(strtoupper($_GET['customers_name']), $_GET['customers_contact_number']);
    $invoice_date = $_GET['invoice_date'];
    $total_amount = $_GET['total_amount'];
    $total_discount = $_GET['total_discount'];
    $net_total = $_GET['net_total'];

    require "db_connection.php";
    if($con) {
      $query = "INSERT INTO invoices (CUSTOMER_ID, INVOICE_DATE, TOTAL_AMOUNT, TOTAL_DISCOUNT, NET_TOTAL) VALUES(:customer_id, :invoice_date, :total_amount, :total_discount, :net_total)";
      $stmt = $con->prepare($query);
      $stmt->bindParam(':customer_id', $customer_id);
      $stmt->bindParam(':invoice_date', $invoice_date);
      $stmt->bindParam(':total_amount', $total_amount);
      $stmt->bindParam(':total_discount', $total_discount);
      $stmt->bindParam(':net_total', $net_total);
      $result = $stmt->execute();
      echo ($result) ? "Invoice saved..." : "falied to add invoice...";
    }
  }

  function getBatches($medicine_name) {
  require 'db_connection.php';
  if ($con) {
    $query = "SELECT BATCH_ID, EXPIRY_DATE, QUANTITY, MRP FROM medicines_stock WHERE UPPER(NAME) = :name ORDER BY EXPIRY_DATE ASC";
    $stmt = $con->prepare($query);
    $stmt->bindParam(':name', $medicine_name);
    $stmt->execute();
    $batches = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
      $batches[] = $row;
    }
    header('Content-Type: application/json');
    echo json_encode($batches);
  }
}

function getBatchDetails($medicine_name, $batch_id) {
  require 'db_connection.php';
  if ($con) {
    $query = "SELECT * FROM medicines_stock WHERE UPPER(NAME) = :name AND BATCH_ID = :batch_id";
    $stmt = $con->prepare($query);
    $stmt->bindParam(':name', $medicine_name);
    $stmt->bindParam(':batch_id', $batch_id);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    header('Content-Type: application/json');
    echo json_encode($row);
  }
}
?>
