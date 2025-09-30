<?php

  if(isset($_GET['action']) && $_GET['action'] == 'is_setup_done')
    isSetupDone();

  function isSetupDone() {
    require "db_connection.php";
    if($con) {
      $query = "SELECT * FROM admin_credentials";
      $result = mysqli_query($con, $query);
      $row = mysqli_fetch_array($result);
      echo ($row) ? "true" : "false";
    }
  }

  if(isset($_GET['action']) && $_GET['action'] == 'is_admin')
    isAdmin();

  function isAdmin() {
    require "db_connection.php";
    if($con) {
      $username = mysqli_real_escape_string($con, $_GET["uname"]);
      $password = mysqli_real_escape_string($con, $_GET["pswd"]);

      $query = "SELECT * FROM admin_credentials WHERE USERNAME = '$username' AND PASSWORD = '$password'";
      $result = mysqli_query($con, $query);
      $row = mysqli_fetch_array($result);
      if($row)  {
        $query = "UPDATE admin_credentials SET IS_LOGGED_IN = 'true'";
        $result = mysqli_query($con, $query);
        echo "true";
      }
      else
        echo "false";
    }
  }

  if(isset($_GET['action']) && $_GET['action'] == 'store_admin_info')
    storeAdminData();

  function storeAdminData() {
    require "db_connection.php";
    if($con) {
      $pharmacy_name = mysqli_real_escape_string($con, $_GET["pharmacy_name"]);
      $address = mysqli_real_escape_string($con, $_GET["address"]);
      $email = mysqli_real_escape_string($con, $_GET["email"]);
      $contact_number = mysqli_real_escape_string($con, $_GET["contact_number"]);
      $username = mysqli_real_escape_string($con, $_GET["username"]);
      $password = mysqli_real_escape_string($con, $_GET["password"]);

      $query = "INSERT INTO admin_credentials (PHARMACY_NAME, ADDRESS, EMAIL, CONTACT_NUMBER, USERNAME, PASSWORD, IS_LOGGED_IN) VALUES('$pharmacy_name', '$address', '$email', '$contact_number', '$username', '$password', 'false')";
      $result = mysqli_query($con, $query);
      echo ($result) ? "true" : "false";
    }
  }

  if(isset($_GET['action']) && $_GET['action'] == 'verify_email_number')
    verifyEmailNumber();


    function verifyEmailNumber() {
      require "db_connection.php";
      if ($con) {
          $email = mysqli_real_escape_string($con, $_GET["email"]);
          $contact_number = mysqli_real_escape_string($con, $_GET["contact_number"]);
  
          $query = "SELECT * FROM pharmacy_details WHERE email = '$email' AND contact_number = '$contact_number' LIMIT 1";
          $result = mysqli_query($con, $query);
  
          if (!$result) {
              error_log("Error verifying email/number: " . mysqli_error($con));
              echo "false";
              return;
          }
  
          $row = mysqli_fetch_array($result);
          echo ($row) ? "true" : "false";
  
      } else {
          error_log("DB connection failed in verifyEmailNumber");
          echo "false";
      }
  }


  if(isset($_GET['action']) && $_GET['action'] == 'update_username_password')
    updateUsernamePassword();

  function updateUsernamePassword() {
    require "db_connection.php";
    if ($con) {
        $username = mysqli_real_escape_string($con, $_GET["username"]);
        $password = mysqli_real_escape_string($con, $_GET["password"]);

        $query = "UPDATE admin_credentials SET USERNAME = '$username', PASSWORD = '$password' LIMIT 1";
        $result = mysqli_query($con, $query);

        if ($result) {
            if (mysqli_affected_rows($con) > 0) {
                echo "true";
            } else {
                error_log("Username/Password reset query executed but no rows affected.");
                echo "false";
            }
        } else {
            error_log("Error updating username/password: " . mysqli_error($con));
            echo "false";
        }

    } else {
        error_log("DB connection failed in updateUsernamePassword");
        echo "false";
    }
}

  if(isset($_GET['action']) && $_GET['action'] == 'validate_password')
    validatePassword();

  function validatePassword() {
    require "db_connection.php";
    if($con) {
      $password = mysqli_real_escape_string($con, $_GET["password"]);

      $query = "SELECT * FROM admin_credentials WHERE PASSWORD = '$password'";
      $result = mysqli_query($con, $query);
      $row = mysqli_fetch_array($result);
      echo ($row) ? "true" : "false";
    }
  }

  if(isset($_GET['action']) && $_GET['action'] == 'update_admin_info')
    updateAdminInfo();

    function updateAdminInfo() {
      require "db_connection.php";
      if ($con) {
          $pharmacy_name = mysqli_real_escape_string($con, $_GET["pharmacy_name"]);
          $address = mysqli_real_escape_string($con, $_GET["address"]);
          $email = mysqli_real_escape_string($con, $_GET["email"]);
          $contact_number = mysqli_real_escape_string($con, $_GET["contact_number"]);
          $username = mysqli_real_escape_string($con, $_GET["username"]);
  
          $success = true;
  
          $query_pharmacy = "UPDATE pharmacy_details SET
                                name = '$pharmacy_name',
                                address = '$address',
                                email = '$email',
                                contact_number = '$contact_number'
                             LIMIT 1";
          $result_pharmacy = mysqli_query($con, $query_pharmacy);
          if (!$result_pharmacy) {
              error_log("Error updating pharmacy_details: " . mysqli_error($con));
              $success = false;
          }
  
          $query_admin = "UPDATE admin_credentials SET
                             USERNAME = '$username'
                          LIMIT 1";
          $result_admin = mysqli_query($con, $query_admin);
          if (!$result_admin) {
              error_log("Error updating admin_credentials: " . mysqli_error($con));
              $success = false;
          }
  
          if ($success) {
              echo "Details updated successfully.";
          } else {
              echo "Oops! Something went wrong while updating details. Please check system logs or contact support.";
          }
  
      } else {
          error_log("Database connection failed in updateAdminInfo");
          echo "Database connection error.";
      }
  }

  if(isset($_GET['action']) && $_GET['action'] == 'change_password')
    changePassword();

  function changePassword() {
    require "db_connection.php";
    if($con) {
      $password = mysqli_real_escape_string($con, $_GET["password"]);

      $query = "UPDATE admin_credentials SET PASSWORD = '$password'";
      $result = mysqli_query($con, $query);
      echo ($result) ? "Password changed..." : "Oops! Somthing wrong happend...";
    }
  }

 ?>
