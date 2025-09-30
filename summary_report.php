<!DOCTYPE html>
<html lang="en" dir="ltr">
  <head>
    <meta charset="utf-8">
    <title>Summary Report</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <script src="bootstrap/js/jquery.min.js"></script>
    <script src="bootstrap/js/bootstrap.min.js"></script>
    <link rel="stylesheet" href="assets/fontawesome/css/all.min.css">
    <link rel="shortcut icon" href="images/icon.svg" type="image/x-icon">
    <link rel="stylesheet" href="css/sidenav.css">
    <link rel="stylesheet" href="css/home.css">
    <script src="js/restrict.js"></script>
  </head>
  <body>
    <!-- including side navigations -->
    <?php include("sections/sidenav.html"); ?>
    <div class="container-fluid">
      <div class="container">
        <!-- header section -->
        <?php
          require "php/header.php";
          createHeader('chart-bar', 'Summary Report', 'Profit, Purchases, Sales, Stock');
        ?>
        <!-- header section end -->
        <!-- form content -->
        <div class="row">
          <div class="col-md-12 form-group form-inline">
            <label class="font-weight-bold" for="">Start Date :&emsp;</label>
            <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo date('Y-m-01'); ?>">
            &emsp;
            <label class="font-weight-bold" for="">End Date :&emsp;</label>
            <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo date('Y-m-d'); ?>">
            &emsp;
            <button class="btn btn-primary" onclick="showSummary();"><i class="fas fa-chart-bar"></i> Show Summary</button>
            &emsp;<button class="btn btn-success" onclick="location.reload();"><i class="fas fa-sync"></i></button>
          </div>
          <div class="col col-md-12">
            <hr class="col-md-12" style="padding: 0px; border-top: 2px solid  #02b6ff;">
          </div>
          <div class="col col-md-12 table-responsive" id="summary_report_div">
            <?php
              require 'php/report.php';
              $start = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
              $end = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
              showSummaryReport($start, $end);
            ?>
          </div>
        </div>
        <!-- form content end -->
        <hr style="border-top: 2px solid #ff5252;">
      </div>
    </div>
    <script>
      function showSummary() {
        var start = document.getElementById('start_date').value;
        var end = document.getElementById('end_date').value;
        window.location.href = 'summary_report.php?start_date=' + start + '&end_date=' + end;
      }
    </script>
  </body>
</html>
