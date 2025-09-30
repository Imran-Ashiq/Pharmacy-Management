<?php
  require "db_connection.php";
  if($con) {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
      // Validate required fields
      if (empty($_GET['name']) || empty($_GET['contact_number']) || empty($_GET['address']) || empty($_GET['doctor_name']) || empty($_GET['doctor_address'])) {
        echo "All fields are required!";
        exit;
      }
      if (!is_numeric($_GET['contact_number'])) {
        echo "Contact number must be numeric!";
        exit;
      }
    }

    $name = mysqli_real_escape_string($con, ucwords($_GET["name"]));
    $contact_number = mysqli_real_escape_string($con, $_GET["contact_number"]);
    $address = mysqli_real_escape_string($con, ucwords($_GET["address"]));
    $doctor_name = mysqli_real_escape_string($con, ucwords($_GET["doctor_name"]));
    $doctor_address = mysqli_real_escape_string($con, ucwords($_GET["doctor_address"]));

    $query = "SELECT * FROM customers WHERE CONTACT_NUMBER = '$contact_number'";
    $result = mysqli_query($con, $query);
    $row = mysqli_fetch_array($result);
    if($row)
      echo "Customer " . htmlspecialchars($row['NAME']) . " with contact number " . htmlspecialchars($contact_number) . " already exists!";
    else {
      $query = "INSERT INTO customers (NAME, CONTACT_NUMBER, ADDRESS, DOCTOR_NAME, DOCTOR_ADDRESS) VALUES('$name', '$contact_number', '$address', '$doctor_name', '$doctor_address')";
      $result = mysqli_query($con, $query);
      if(!empty($result))
  			echo htmlspecialchars($name) . " added...";
  		else
  			echo "Failed to add " . htmlspecialchars($name) . "!";
    }
  }
?>
