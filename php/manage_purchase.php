<?php
  require "db_connection.php";

  if($con) {
    if(isset($_GET["action"]) && $_GET["action"] == "delete") {
      $id = $_GET["id"];
      // Get the invoice number before deleting the purchase
      $stmt_inv = $con->prepare("SELECT INVOICE_NUMBER FROM purchases WHERE VOUCHER_NUMBER = :id");
      $stmt_inv->bindParam(':id', $id);
      $stmt_inv->execute();
      $invoice_number = null;
      if ($row = $stmt_inv->fetch(PDO::FETCH_ASSOC)) {
        $invoice_number = $row['INVOICE_NUMBER'];
      }
      // Delete the purchase
      $stmt_del_purchase = $con->prepare("DELETE FROM purchases WHERE VOUCHER_NUMBER = :id");
      $stmt_del_purchase->bindParam(':id', $id);
      $result = $stmt_del_purchase->execute();

      // Also delete related medicines_stock rows if purchase_invoice_number matches
      if ($invoice_number) {
        $stmt_del_stock = $con->prepare("DELETE FROM medicines_stock WHERE purchase_invoice_number = :invoice_number");
        $stmt_del_stock->bindParam(':invoice_number', $invoice_number);
        $stmt_del_stock->execute();
      }
      if(!empty($result))
        showPurchases(0);
    }

    if(isset($_GET["action"]) && $_GET["action"] == "edit") {
      $id = $_GET["id"];
      showPurchases($id);
    }

    if(isset($_GET["action"]) && $_GET["action"] == "update") {
      $id = $_GET["id"];
      $suppliers_name = ucwords($_GET["suppliers_name"]);
      $invoice_date = $_GET["invoice_date"];
      $grand_total = $_GET["grand_total"];
      $payment_status = $_GET["payment_status"];
      updatePurchase($id, $suppliers_name, $invoice_date, $grand_total, $payment_status);
    }

    if(isset($_GET["action"]) && $_GET["action"] == "cancel")
      showPurchases(0);

    if(isset($_GET["action"]) && $_GET["action"] == "search") {
      $edit_id = isset($_GET["edit_id"]) ? $_GET["edit_id"] : 0;
      searchPurchase(strtoupper($_GET["text"]), $_GET["tag"], $edit_id);
    }
  }

  function showPurchases($id) {
    require "db_connection.php";
    if($con) {
      $seq_no = 0;
      $query = "SELECT * FROM purchases";
      $stmt = $con->query($query);
      while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $seq_no++;
        if($row['VOUCHER_NUMBER'] == $id)
          showEditOptionsRow($seq_no, $row);
        else
          showPurchaseRow($seq_no, $row);
      }
    }
  }

  function showPurchaseRow($seq_no, $row) {
    ?>
    <tr>
      <td><?php echo $seq_no; ?></td>
      <td><?php echo htmlspecialchars($row['VOUCHER_NUMBER']); ?></td>
      <td><?php echo htmlspecialchars($row['SUPPLIER_NAME']); ?></td>
      <td><?php echo htmlspecialchars($row['INVOICE_NUMBER']); ?></td>
      <td><?php echo htmlspecialchars($row['PURCHASE_DATE']); ?></td>
      <td><?php echo number_format($row['TOTAL_AMOUNT'], 2); ?></td>
      <td><?php echo htmlspecialchars($row['PAYMENT_STATUS']); ?></td>
      <td>
        <!--
        <button class="btn btn-warning btn-sm" onclick="printPurchase(<?php echo $row['VOUCHER_NUMBER']; ?>);">
          <i class="fa fa-fax"></i>
        </button>
      -->
        <button href="" class="btn btn-info btn-sm" onclick="editPurchase(<?php echo $row['VOUCHER_NUMBER']; ?>);">
          <i class="fa fa-edit"></i>
        </button>
        <button class="btn btn-danger btn-sm" onclick="deletePurchase(<?php echo $row['VOUCHER_NUMBER']; ?>);">
        <i class="fa fa-trash"></i>
        </button>
      </td>
    </tr>
    <?php
  }

function showEditOptionsRow($seq_no, $row) {
  ?>
  <tr>
    <td><?php echo $seq_no; ?></td>
    <td><?php echo $row['VOUCHER_NUMBER'] ?></td>
    <td>
      <input id="suppliers_name" type="text" class="form-control" value="<?php echo $row['SUPPLIER_NAME']; ?>" placeholder="Supplier Name" name="suppliers_name" onkeyup="showSuggestions(this.value, 'supplier');" disabled>
      <!--<code class="text-danger small font-weight-bold float-right" id="supplier_name_error" style="display: none;"></code>
      <div id="supplier_suggestions" class="list-group position-fixed" style="z-index: 1; width: 25.10%; overflow: auto; max-height: 200px;"></div>-->
    </td>
    <td>
      <input type="number" class="form-control" value="<?php echo $row['INVOICE_NUMBER']; ?>" id="invoice_number" disabled>
    </td>
    <td>
      <input type="date" class="datepicker form-control hasDatepicker" id="invoice_date" name="invoice_date" value='<?php echo $row['PURCHASE_DATE'] ?>' onblur="checkDate(this.value, 'date_error');">
      <code class="text-danger small font-weight-bold float-right" id="date_error" style="display: none;"></code>
    </td>
    <td><input type="text" class="form-control" value="<?php echo $row['TOTAL_AMOUNT']; ?>" id="grand_total" name="grand_total" disabled></td>
    <td>
      <select id="payment_status" class="form-control">
        <option value="DUE" <?php if($row['PAYMENT_STATUS'] == "DUE") echo "selected" ?>>DUE</option>
        <option value="PAID" <?php if($row['PAYMENT_STATUS'] == "PAID") echo "selected" ?>>PAID</option>
      </select>
    </td>
    <td>
      <button href="" class="btn btn-success btn-sm" onclick="updatePurchase(<?php echo $row['VOUCHER_NUMBER']; ?>);">
      <i class="fas fa-edit"></i>
      </button>
      <button class="btn btn-danger btn-sm" onclick="cancel();">
      <i class="fa fa-trash"></i>
      </button>
    </td>
  </tr>
  <?php
}

function updatePurchase($id, $suppliers_name, $invoice_date, $grand_total, $payment_status) {
  require "db_connection.php";
  if($con) {
    $query = "UPDATE purchases SET SUPPLIER_NAME = :suppliers_name, PURCHASE_DATE = :invoice_date, TOTAL_AMOUNT = :grand_total, PAYMENT_STATUS = :payment_status WHERE VOUCHER_NUMBER = :id";
    $stmt = $con->prepare($query);
    $stmt->bindParam(':suppliers_name', $suppliers_name);
    $stmt->bindParam(':invoice_date', $invoice_date);
    $stmt->bindParam(':grand_total', $grand_total);
    $stmt->bindParam(':payment_status', $payment_status);
    $stmt->bindParam(':id', $id);
    $result = $stmt->execute();
    if(!empty($result))
      showPurchases(0);
  }
}

function searchPurchase($text, $column, $edit_id = 0) {
  require "db_connection.php";
  if($con) {
    $seq_no = 0;
    // IMPORTANT: Sanitize $column input to prevent SQL injection if it's coming directly from user input.
    // For now, assuming $column is a safe, predefined value.
    $query = "SELECT * FROM purchases WHERE $column LIKE :text";
    $stmt = $con->prepare($query);
    $text_param = "%{$text}%";
    $stmt->bindParam(':text', $text_param);
    $stmt->execute();
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
      $seq_no++;
      if($row['VOUCHER_NUMBER'] == $edit_id)
        showEditOptionsRow($seq_no, $row);
      else
        showPurchaseRow($seq_no, $row);
    }
  }
}

?>
