<?php
  require "db_connection.php";
  if($con) {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
      if (empty($_GET['name']) || empty($_GET['email']) || empty($_GET['contact_number']) || empty($_GET['address'])) {
        echo "All fields are required!";
        exit;
      }
      if (!is_numeric($_GET['contact_number'])) {
        echo "Contact number must be numeric!";
        exit;
      }
    }

    $name = ucwords(trim($_GET["name"]));
    $email = trim($_GET["email"]);
    $contact_number = trim($_GET["contact_number"]);
    $address = ucwords(trim($_GET["address"]));

    // Check if supplier already exists
    $query = "SELECT * FROM suppliers WHERE UPPER(NAME) = :name";
    $stmt = $con->prepare($query);
    $upper_name = strtoupper($name);
    $stmt->bindParam(':name', $upper_name);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if($row)
      echo "Supplier with name " . htmlspecialchars($name) . " already exists!";
    else {
      $query = "INSERT INTO suppliers (NAME, EMAIL, CONTACT_NUMBER, ADDRESS) VALUES(:name, :email, :contact_number, :address)";
      $stmt = $con->prepare($query);
      $stmt->bindParam(':name', $name);
      $stmt->bindParam(':email', $email);
      $stmt->bindParam(':contact_number', $contact_number);
      $stmt->bindParam(':address', $address);
      $result = $stmt->execute();
      if($result)
        echo htmlspecialchars($name) . " added...";
      else
        echo "Failed to add " . htmlspecialchars($name) . "!";
    }
  }
?>
