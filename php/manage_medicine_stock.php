<?php
  require "db_connection.php";

  if($con) {
    if(isset($_GET["action"]) && $_GET["action"] == "delete") {
      $id = filter_var($_GET["id"], FILTER_SANITIZE_NUMBER_INT);
  
      if ($id && $con) {
          $query = "DELETE FROM medicines_stock WHERE ID = :id";
          $stmt = $con->prepare($query);
          $stmt->bindParam(':id', $id);
          $result = $stmt->execute();
  
          if ($result && $stmt->rowCount() > 0) {
              // Successfully deleted
          } else if ($result) {
               error_log("Delete query for stock ID $id executed, but no rows affected.");
          } else {
               error_log("Error deleting stock ID $id: " . implode(" ", $stmt->errorInfo()));
          }
      } else {
           error_log("Invalid ID or DB connection for stock deletion.");
      }
      showMedicinesStock("0");
      exit(); 
  }

    if(isset($_GET["action"]) && $_GET["action"] == "edit") {
      $id = $_GET["id"];
      showMedicinesStock($id);
    }

    if(isset($_GET["action"]) && $_GET["action"] == "update") {
      $id = $_GET["id"];
      $batch_id = $_GET["batch_id"];
      $expiry_date = ucwords($_GET["expiry_date"]);
      $quantity = ucwords($_GET["quantity"]);
      $mrp = ucwords($_GET["mrp"]);
      $rate = ucwords($_GET["rate"]);
      updateMedicineStock($id, $batch_id, $expiry_date, $quantity, $mrp, $rate);
    }

    if(isset($_GET["action"]) && $_GET["action"] == "cancel")
      showMedicinesStock("0");

    if(isset($_GET["action"]) && $_GET["action"] == "search") {
      $edit_id = isset($_GET["edit_id"]) ? $_GET["edit_id"] : 0;
      searchMedicineStock(strtoupper($_GET["text"]), $_GET["tag"], $edit_id);
    }

    if(isset($_GET["action"]) && $_GET["action"] == "out_of_stock") {
      // Show only medicines with QUANTITY <= 0
      showOutOfStockMedicines();
      exit();
    }
  }

  function showMedicinesStock($id) {
    require "db_connection.php";
    if($con) {
      $seq_no = 0;
      $query = "SELECT ms.*, m.PACKING, m.GENERIC_NAME, m.SUPPLIER_NAME FROM medicines_stock ms JOIN medicines m ON ms.NAME = m.NAME"; // medicines_stock.ID is unique, so no need to join with medicines.ID
      $stmt = $con->query($query);
      while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $seq_no++;
        if($row['ID'] == $id) 
          showEditOptionsRow($seq_no, $row);
        else
          showMedicineStockRow($seq_no, $row);
      }
    }
  }

  function showMedicineStockRow($seq_no, $row) {
    ?>
    <tr>
      <td><?php echo htmlspecialchars($seq_no); ?></td>
      <td><?php echo htmlspecialchars($row['NAME']); ?></td>
      <td><?php echo htmlspecialchars($row['PACKING']); ?></td>
      <td><?php echo htmlspecialchars($row['GENERIC_NAME']); ?></td>
      <td><?php echo htmlspecialchars($row['BATCH_ID']); ?></td>
      <td><?php echo htmlspecialchars($row['EXPIRY_DATE']); ?></td>
      <td><?php echo htmlspecialchars($row['SUPPLIER_NAME']); ?></td>
      <td><?php echo htmlspecialchars($row['QUANTITY']); ?></td>
      <td><?php echo htmlspecialchars($row['MRP']); ?></td>
      <td><?php echo htmlspecialchars($row['RATE']); ?></td>
      <td>
        <button href="" class="btn btn-info btn-sm" onclick="editMedicineStock(<?php echo htmlspecialchars($row['ID']); ?>);">
        <i class="fas fa-edit"></i>
        </button>
        
<button type="button" class="btn btn-danger btn-sm" onclick="deleteMedicineStock(<?php echo htmlspecialchars($row['ID']); ?>);" title="Delete this Stock Entry">
  <i class="fa fa-trash"></i>
</button>

      </td>
    </tr>
    <?php
  }

function showEditOptionsRow($seq_no, $row) {
  ?>
  <!--<tr><td colspan="11"><?php //echo $row[5]; ?></tr>-->
  <tr>
    <td><?php echo htmlspecialchars($seq_no); ?></td>
    <td><?php echo htmlspecialchars($row['NAME']); ?></td>
    <td><?php echo htmlspecialchars($row['PACKING']); ?></td>
    <td><?php echo htmlspecialchars($row['GENERIC_NAME']); ?></td>
    <td>
      <input type="text" class="form-control" value="<?php echo htmlspecialchars($row['BATCH_ID']); ?>" placeholder="Batch ID" id="batch_id" onblur="notNull(this.value, 'batch_id_error');">
      <code class="text-danger small font-weight-bold float-right" id="batch_id_error" style="display: none;"></code>
    </td>
    <td>
      <input type="text" class="form-control" value="<?php echo htmlspecialchars($row['EXPIRY_DATE']); ?>" placeholder="Expiry" id="expiry_date" onblur="checkExpiry(this.value, 'expiry_date_error');">
      <code class="text-danger small font-weight-bold float-right" id="expiry_date_error" style="display: none;"></code>
    </td>
    <td><?php echo htmlspecialchars($row['SUPPLIER_NAME']); ?></td>
    <td>
      <input type="number" class="form-control" value="<?php echo htmlspecialchars($row['QUANTITY']); ?>" placeholder="Quantity" id="quantity" onkeyup="checkQuantity(this.value, 'quantity_error');">
      <code class="text-danger small font-weight-bold float-right" id="quantity_error" style="display: none;"></code>
    </td>
    <td>
      <input type="number" class="form-control" value="<?php echo htmlspecialchars($row['MRP']); ?>" placeholder="MRP" id="mrp" onkeyup="checkValue(this.value, 'mrp_error');">
      <code class="text-danger small font-weight-bold float-right" id="mrp_error" style="display: none;"></code>
    </td>
    <td>
      <input type="number" class="form-control" value="<?php echo htmlspecialchars($row['RATE']); ?>" placeholder="Rate" id="rate" onkeyup="checkValue(this.value, 'rate_error');">
      <code class="text-danger small font-weight-bold float-right" id="rate_error" style="display: none;"></code>
    </td>
    <td>
      <button href="" class="btn btn-success btn-sm" onclick="updateMedicineStock(<?php echo htmlspecialchars($row[5]); ?>);">
        <i class="fa fa-edit"></i>
      </button>
      <button class="btn btn-danger btn-sm" onclick="cancel();">
        <i class="fa fa-close"></i>
      </button>
    </td>
  </tr>
  <?php
}

function updateMedicineStock($id, $batch_id, $expiry_date, $quantity, $mrp, $rate) {
  require "db_connection.php";
  if($con) {
    $query = "UPDATE medicines_stock SET BATCH_ID = :batch_id, EXPIRY_DATE = :expiry_date, QUANTITY = :quantity, MRP = :mrp, RATE = :rate WHERE ID = :id";
    $stmt = $con->prepare($query);
    $stmt->bindParam(':batch_id', $batch_id);
    $stmt->bindParam(':expiry_date', $expiry_date);
    $stmt->bindParam(':quantity', $quantity);
    $stmt->bindParam(':mrp', $mrp);
    $stmt->bindParam(':rate', $rate);
    $stmt->bindParam(':id', $id);
    $result = $stmt->execute();
    if(!empty($result))
      showMedicinesStock("0");
  }
}

function searchMedicineStock($text, $tag, $edit_id) {
  require "db_connection.php";
  if($con) {
    $seq_no = 0;
    $query = "SELECT ms.*, m.PACKING, m.GENERIC_NAME, m.SUPPLIER_NAME FROM medicines_stock ms JOIN medicines m ON ms.NAME = m.NAME WHERE ";

    // Modify the search query based on the tag
    if($tag == "batch_id")
      $query .= "UPPER(ms.BATCH_ID) LIKE :text";
    else if($tag == "medicine_name")
      $query .= "UPPER(ms.NAME) LIKE :text";
    else if($tag == "supplier_name")
      $query .= "UPPER(m.SUPPLIER_NAME) LIKE :text";
    else if($tag == "generic_name")
      $query .= "UPPER(m.GENERIC_NAME) LIKE :text";
    else if($tag == "QUANTITY")
      $query .= "ms.QUANTITY = 0";
    else if($tag == "EXPIRY_DATE") {
      // Expired: MM/YY format, expired if year < current year or (year == current year and month < current month)
      $current_year_short = date('y');
      $current_month = date('m');
      $query .= "(SUBSTRING_INDEX(ms.EXPIRY_DATE, '/', -1) < '$current_year_short' OR (SUBSTRING_INDEX(ms.EXPIRY_DATE, '/', -1) = '$current_year_short' AND SUBSTRING_INDEX(ms.EXPIRY_DATE, '/', 1) < '$current_month'))";
    } else {
      // Default search if tag is not recognized or handle error
      $query .= "UPPER(ms.NAME) LIKE :text1 OR UPPER(ms.BATCH_ID) LIKE :text2"; // Use two different params
    }

    $stmt = $con->prepare($query);
    $text_param = "%{$text}%";
    if($tag == "batch_id" || $tag == "medicine_name" || $tag == "supplier_name" || $tag == "generic_name") {
      $stmt->bindParam(':text', $text_param);
    } else if($tag == "QUANTITY" || $tag == "EXPIRY_DATE") {
      // No parameter binding needed for QUANTITY = 0 or EXPIRY_DATE expired
    } else {
      $stmt->bindParam(':text1', $text_param);
      $stmt->bindParam(':text2', $text_param);
    }
    $stmt->execute();

    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
      $seq_no++;
      if($edit_id != 0 && $row['ID'] == $edit_id)
        showEditOptionsRow($seq_no, $row);
      else
        showMedicineStockRow($seq_no, $row);
    }
  }
}

function showOutOfStockMedicines() {
  require "db_connection.php";
  if($con) {
    $seq_no = 0;
    $query = "SELECT ms.*, m.PACKING, m.GENERIC_NAME, m.SUPPLIER_NAME FROM medicines_stock ms JOIN medicines m ON ms.NAME = m.NAME WHERE ms.QUANTITY = 0";
    $stmt = $con->query($query);
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
      $seq_no++;
      showMedicineStockRow($seq_no, $row);
    }
    if ($seq_no == 0) {
      echo '<tr><td colspan="11" class="text-center text-danger">No out of stock medicines found.</td></tr>';
    }
  }
}
?>
