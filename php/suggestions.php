<?php
  require "db_connection.php";

  if($con) {
    if(isset($_GET['action']) && $_GET['action'] == "supplier")
      showSuggestions($con, "suppliers", "supplier");

    if(isset($_GET['action']) && $_GET['action'] == "customer")
      showSuggestions($con, "customers", "customer");

    if(isset($_GET['action']) && $_GET['action'] == "medicine")
      showSuggestions($con, "medicines", "medicine");

    if(isset($_GET['action']) && $_GET['action'] == "customers_address")
      getValue($con, $_GET['action'], "ADDRESS");

    if(isset($_GET['action']) && $_GET['action'] == "customers_contact_number")
      getValue($con, $_GET['action'], "CONTACT_NUMBER");
  }

  function showSuggestions($con, $table, $action) {
    $text = strtoupper($_GET["text"]);
    $query = "SELECT * FROM $table WHERE UPPER(NAME) LIKE :text";
    $stmt = $con->prepare($query);
    $like_text = "%$text%";
    $stmt->bindParam(':text', $like_text);
    $stmt->execute();
    if($stmt->rowCount() == 0)
      echo '<div class="list-group-item list-group-item-action font-italic" style="padding: 5px;" disabled>No suggestions...</div>';
    while($row = $stmt->fetch(PDO::FETCH_ASSOC))
      echo '<input type="button" class="list-group-item list-group-item-action" value="'.$row['NAME'].'" style="padding: 5px; outline: none;" onclick="suggestionClick(this.value, \''.$action.'\');">';
  }

  function getValue($con, $action, $column) {
    $name = $_GET['name'];
    $query = "SELECT * FROM customers WHERE NAME = :name";
    $stmt = $con->prepare($query);
    $stmt->bindParam(':name', $name);
    $stmt->execute();
    while($row = $stmt->fetch(PDO::FETCH_ASSOC))
      echo $row[$column];
  }
?>
