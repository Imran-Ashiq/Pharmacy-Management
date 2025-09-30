<?php
  require "db_connection.php";

  if($con) {
    if(isset($_GET["action"]) && $_GET["action"] == "delete") {
      $id = filter_var($_GET["id"], FILTER_SANITIZE_NUMBER_INT); // Sanitize ID
  
      if ($id && $con) {
          // --- First, get the NAME of the medicine being deleted ---
          $get_name_query = "SELECT NAME FROM medicines WHERE ID = :id";
          $stmt_name = $con->prepare($get_name_query);
          $stmt_name->bindParam(':id', $id);
          $stmt_name->execute();
          $medicine_name = null;
          if ($name_row = $stmt_name->fetch(PDO::FETCH_ASSOC)) {
              $medicine_name = $name_row['NAME'];
          } else {
               error_log("Attempted to delete medicine ID $id, but couldn't find its name.");
          }
  
          // --- Second, delete from the medicines table ---
          $delete_med_query = "DELETE FROM medicines WHERE ID = :id";
          $stmt_med = $con->prepare($delete_med_query);
          $stmt_med->bindParam(':id', $id);
          $result_med = $stmt_med->execute();
  
          if ($result_med && $stmt_med->rowCount() > 0) { // Check if medicine was actually deleted
              // --- Third, IF medicine was deleted AND we got its name, delete from stock ---
              if ($medicine_name) {
                  $delete_stock_query = "DELETE FROM medicines_stock WHERE NAME = :medicine_name";
                  $stmt_stock = $con->prepare($delete_stock_query);
                  $stmt_stock->bindParam(':medicine_name', $medicine_name);
                  $result_stock = $stmt_stock->execute();
  
                  if (!$result_stock) {
                      error_log("Error deleting stock for medicine '$medicine_name': " . implode(" ", $stmt_stock->errorInfo()));
                  }
              } else {
                   error_log("Medicine ID $id deleted, but couldn't delete stock (name not found).");
              }
          } else if ($result_med) {
               error_log("Delete query for medicine ID $id executed, but no rows affected.");
          } else {
               error_log("Error deleting medicine ID $id: " . implode(" ", $stmt_med->errorInfo()));
          }
      } else {
           error_log("Invalid ID or DB connection for medicine deletion.");
      }
      showMedicines(0);
      exit(); // Stop script after handling action
  } 

    if(isset($_GET["action"]) && $_GET["action"] == "edit") {
      $id = $_GET["id"];
      showMedicines($id);
    }

    if(isset($_GET["action"]) && $_GET["action"] == "update") {
      $id = $_GET["id"];
      $name = ucwords($_GET["name"]);
      $packing = strtoupper($_GET["packing"]);
      $generic_name = ucwords($_GET["generic_name"]);
      $suppliers_name = ucwords($_GET["suppliers_name"]);
      updateMedicine($id, $name, $packing, $generic_name, $suppliers_name);
    }

    if(isset($_GET["action"]) && $_GET["action"] == "cancel")
      showMedicines(0);

    if(isset($_GET["action"]) && $_GET["action"] == "search")
      searchMedicine(strtoupper($_GET["text"]), $_GET["tag"]);
  }

  function showMedicines($id) {
    require "db_connection.php";
    if($con) {
      $seq_no = 0;
      $query = "SELECT * FROM medicines";
      $stmt = $con->query($query);
      while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $seq_no++;
        if($row['ID'] == $id)
          showEditOptionsRow($seq_no, $row);
        else
          showMedicineRow($seq_no, $row);
      }
    }
  }

  function showMedicineRow($seq_no, $row) {
    ?>
    <tr>
      <td><?php echo htmlspecialchars($seq_no); ?></td>
      <td><?php echo htmlspecialchars($row['NAME']); ?></td>
      <td><?php echo htmlspecialchars($row['PACKING']); ?></td>
      <td><?php echo htmlspecialchars($row['GENERIC_NAME']); ?></td>
      <td><?php echo htmlspecialchars($row['SUPPLIER_NAME']); ?></td>
      <td>
        <button href="" class="btn btn-info btn-sm" onclick="editMedicine(<?php echo htmlspecialchars($row['ID']); ?>);">
        <i class="fas fa-edit"></i>
        </button>
        <button class="btn btn-danger btn-sm" onclick="deleteMedicine(<?php echo htmlspecialchars($row['ID']); ?>);">
          <i class="fa fa-trash"></i>
        </button>
      </td>
    </tr>
    <?php
  }

function showEditOptionsRow($seq_no, $row) {
  ?>
  <tr>
    <td><?php echo htmlspecialchars($seq_no); ?></td>
    <td>
      <input type="text" class="form-control" value="<?php echo htmlspecialchars($row['NAME']); ?>" placeholder="Medicine Name" id="medicine_name" onblur="notNull(this.value, 'medicine_name_error');">
      <code class="text-danger small font-weight-bold float-right" id="medicine_name_error" style="display: none;"></code>
    </td>
    <td>
      <input type="text" class="form-control" value="<?php echo htmlspecialchars($row['PACKING']); ?>" placeholder="Packing" id="packing" onblur="notNull(this.value, 'pack_error');">
      <code class="text-danger small font-weight-bold float-right" id="pack_error" style="display: none;"></code>
    </td>
    <td>
      <input type="text" class="form-control" value="<?php echo htmlspecialchars($row['GENERIC_NAME']); ?>" placeholder="Generic Name" id="generic_name" onblur="notNull(this.value, 'generic_name_error');">
      <code class="text-danger small font-weight-bold float-right" id="generic_name_error" style="display: none;"></code>
    </td>
    <td>
      <input type="text" class="form-control" value="<?php echo htmlspecialchars($row['SUPPLIER_NAME']); ?>" placeholder="Supplier Name" id="suppliers_name" onblur="notNull(this.value, 'supplier_name_error');">
      <code class="text-danger small font-weight-bold float-right" id="supplier_name_error" style="display: none;"></code>
    </td>
    <td>
      <button href="" class="btn btn-success btn-sm" onclick="updateMedicine(<?php echo htmlspecialchars($row['ID']); ?>);">
        <i class="fa fa-edit"></i>
      </button>
      <button class="btn btn-danger btn-sm" onclick="cancel();">
        <i class="fa fa-close"></i>
      </button>
    </td>
  </tr>
  <?php
}

function updateMedicine($id, $name, $packing, $generic_name, $suppliers_name) {
  require "db_connection.php";
  if($con) {
    $query = "UPDATE medicines SET NAME = :name, PACKING = :packing, GENERIC_NAME = :generic_name, SUPPLIER_NAME = :suppliers_name WHERE ID = :id";
    $stmt = $con->prepare($query);
    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':packing', $packing);
    $stmt->bindParam(':generic_name', $generic_name);
    $stmt->bindParam(':suppliers_name', $suppliers_name);
    $stmt->bindParam(':id', $id);
    $result = $stmt->execute();
    if(!empty($result))
      showMedicines(0);
  }
}

function searchMedicine($text, $tag) {
  require "db_connection.php";
  if($con) {
    $seq_no = 0;
    $query = "SELECT * FROM medicines WHERE ";
    if($tag == "name")
      $query .= "UPPER(NAME) LIKE :text";
    else if($tag == "generic_name")
      $query .= "UPPER(GENERIC_NAME) LIKE :text";
    else if($tag == "suppliers_name")
      $query .= "UPPER(SUPPLIER_NAME) LIKE :text";

    $stmt = $con->prepare($query);
    $text_param = "%{$text}%";
    $stmt->bindParam(':text', $text_param);
    $stmt->execute();

    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
      $seq_no++;
      showMedicineRow($seq_no, $row);
    }
  }
}
?>
