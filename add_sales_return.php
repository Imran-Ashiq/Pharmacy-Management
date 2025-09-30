<?php
// --- INITIALIZATION (Session, DB, Auth) ---
ini_set('session.cookie_httponly', 1);
// ini_set('session.cookie_secure', 1); // HTTPS only
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "php/db_connection.php";
require_once "php/auth_check.php";

// CSRF token for the form
if (empty($_SESSION['csrf_token_sales_return'])) {
    $_SESSION['csrf_token_sales_return'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <title>Process Sales Return</title>
    <!-- Include CSS/JS from your other pages -->
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="css/sidenav.css">
    <link rel="stylesheet" href="css/home.css">
    <link rel="stylesheet" href="css/header.css">
</head>
<body>
    <?php include("sections/sidenav.html"); ?>
    <div class="container-fluid">
        <div class="container">
            <?php
              require_once "php/header.php";
              createHeader('undo', 'Sales Return', 'Process Customer Returns');
            ?>

            <div class="row mt-3">
                <div class="col-md-4">
                    <label for="invoice_number_search">Enter Invoice Number:</label>
                    <div class="input-group">
                        <input type="number" class="form-control" id="invoice_number_search" placeholder="Invoice No.">
                        <button class="btn btn-primary" type="button" onclick="searchInvoiceForReturn();">Search</button>
                    </div>
                </div>
            </div>

            <div id="invoice_return_details" class="mt-4" style="display:none;">
                <h5>Invoice Details</h5>
                <p><strong>Invoice No:</strong> <span id="disp_invoice_id"></span></p>
                <p><strong>Date:</strong> <span id="disp_invoice_date"></span></p>
                <p><strong>Customer:</strong> <span id="disp_customer_name"></span></p>
                <hr>
                <h5>Returnable Items:</h5>
                <form id="salesReturnForm">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token_sales_return']); ?>">
                    <input type="hidden" name="action" value="process_return">
                    <input type="hidden" id="form_original_invoice_id" name="original_invoice_id">

                    <div id="returnable_items_list" class="table-responsive">
                        <!-- Items will be populated by JS -->
                    </div>

                    <div class="form-group mt-3">
                        <label for="return_reason">Reason for Return (Optional):</label>
                        <textarea class="form-control" id="return_reason" name="return_reason" rows="2"></textarea>
                    </div>
                     <div class="form-group mt-3">
                        <label for="amount_refunded_total_display">Total Amount to Refund (Calculated):</label>
                        <input type="text" class="form-control" id="amount_refunded_total_display" readonly>
                    </div>

                    <button type="button" class="btn btn-success mt-3" onclick="processReturnSubmission();">Process Return</button>
                </form>
            </div>
            <div id="return_status_message" class="mt-3"></div>

        </div>
    </div>

    <script src="bootstrap/js/jquery.min.js"></script>
    <script src="bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="js/header.js"></script>
    <script src="js/restrict.js"></script>
    <script>
        let selectedItemsForReturn = {}; // To store details of items selected for return

        function searchInvoiceForReturn() {
            var invoiceNo = document.getElementById('invoice_number_search').value;
            if (!invoiceNo) {
                alert("Please enter an invoice number.");
                return;
            }
            document.getElementById('return_status_message').innerHTML = ''; // Clear previous messages
            selectedItemsForReturn = {}; // Reset selected items

            var xhttp = new XMLHttpRequest();
            xhttp.onreadystatechange = function() {
                if (this.readyState == 4 && this.status == 200) {
                    try {
                        var response = JSON.parse(this.responseText);
                        var detailsDiv = document.getElementById('invoice_return_details');
                        var itemsListDiv = document.getElementById('returnable_items_list');
                        itemsListDiv.innerHTML = ''; // Clear previous items

                        if (response.invoice_details) {
                            document.getElementById('disp_invoice_id').textContent = response.invoice_details.invoice_id;
                            document.getElementById('disp_invoice_date').textContent = response.invoice_details.invoice_date;
                            document.getElementById('disp_customer_name').textContent = response.invoice_details.customer_name;
                            document.getElementById('form_original_invoice_id').value = response.invoice_details.invoice_id;

                            if (response.items && response.items.length > 0) {
                                var table = '<table class="table table-sm"><thead><tr><th>Select</th><th>Medicine</th><th>Batch</th><th>Sold Qty</th><th>MRP</th><th>Disc(%)</th><th>Net Price/Item</th><th>Return Qty</th><th>Add to Stock?</th><th>Refund Amt</th></tr></thead><tbody>';
                                response.items.forEach(function(item, index) {
                                    let netPricePerItem = (item.MRP * (1 - (item.DISCOUNT / 100))).toFixed(2);
                                    table += `<tr>
                                        <td><input type="checkbox" id="select_item_${item.SALES_ID}" name="selected_sales_ids[]" value="${item.SALES_ID}" onchange="toggleReturnFields(${item.SALES_ID}, ${netPricePerItem})"></td>
                                        <td>${item.MEDICINE_NAME}</td>
                                        <td>${item.BATCH_ID}</td>
                                        <td>${item.quantity_sold} (Ret: ${item.returned_quantity})</td>
                                        <td>${item.MRP}</td>
                                        <td>${item.DISCOUNT}</td>
                                        <td>${netPricePerItem}</td>
                                        <td><input type="number" class="form-control form-control-sm" id="return_qty_${item.SALES_ID}" name="return_quantity_${item.SALES_ID}" min="0" max="${item.max_returnable}" style="width: 70px;" disabled oninput="calculateRefundAmount(${item.SALES_ID}, ${netPricePerItem})"></td>
                                        <td><input type="checkbox" id="add_to_stock_${item.SALES_ID}" name="add_to_stock_${item.SALES_ID}" value="1" checked disabled></td>
                                        <td><input type="text" class="form-control form-control-sm" id="refund_amount_${item.SALES_ID}" style="width: 80px;" readonly></td>
                                    </tr>`;
                                    selectedItemsForReturn[item.SALES_ID] = item; // Store item details
                                });
                                table += '</tbody></table>';
                                itemsListDiv.innerHTML = table;
                                detailsDiv.style.display = 'block';
                            } else {
                                itemsListDiv.innerHTML = '<p class="text-warning">No returnable items found for this invoice or all items already returned.</p>';
                                detailsDiv.style.display = 'block';
                            }
                        } else {
                            detailsDiv.style.display = 'none';
                            itemsListDiv.innerHTML = '<p class="text-danger">Invoice not found.</p>';
                        }
                        calculateTotalRefund();
                    } catch (e) {
                        console.error("Error parsing search response: ", e, this.responseText);
                        itemsListDiv.innerHTML = '<p class="text-danger">Error processing server response.</p>';
                        detailsDiv.style.display = 'block'; // Show to display error
                    }
                } else if (this.readyState == 4) {
                     itemsListDiv.innerHTML = '<p class="text-danger">Error searching invoice. Status: '+this.status+'</p>';
                     detailsDiv.style.display = 'block';
                }
            };
            xhttp.open("GET", "php/sales_return_handler.php?action=search_invoice_for_return&invoice_number_search=" + invoiceNo, true);
            xhttp.send();
        }

        function toggleReturnFields(sales_id, netPricePerItem) {
            var checkbox = document.getElementById(`select_item_${sales_id}`);
            var qtyInput = document.getElementById(`return_qty_${sales_id}`);
            var stockCheckbox = document.getElementById(`add_to_stock_${sales_id}`);

            if (checkbox.checked) {
                qtyInput.disabled = false;
                qtyInput.value = selectedItemsForReturn[sales_id].max_returnable; // Default to max returnable
                stockCheckbox.disabled = false;
            } else {
                qtyInput.disabled = true;
                qtyInput.value = '';
                stockCheckbox.disabled = true;
                stockCheckbox.checked = true; // Reset
            }
            calculateRefundAmount(sales_id, netPricePerItem);
        }

        function calculateRefundAmount(sales_id, netPricePerItem) {
            var qtyInput = document.getElementById(`return_qty_${sales_id}`);
            var refundInput = document.getElementById(`refund_amount_${sales_id}`);
            var qtyToReturn = parseInt(qtyInput.value) || 0;
            var maxReturnable = selectedItemsForReturn[sales_id].max_returnable;

            if (qtyToReturn > maxReturnable) {
                alert(`Cannot return more than ${maxReturnable} for this item.`);
                qtyInput.value = maxReturnable;
                qtyToReturn = maxReturnable;
            }
            if (qtyToReturn < 0) {
                qtyInput.value = 0;
                qtyToReturn = 0;
            }

            refundInput.value = (qtyToReturn * netPricePerItem).toFixed(2);
            calculateTotalRefund();
        }

        function calculateTotalRefund() {
            let totalRefund = 0;
            document.querySelectorAll('input[id^="refund_amount_"]:not([readonly=""])').forEach(function(input) {
                if (!input.parentElement.parentElement.querySelector('input[id^="select_item_"]').checked) return; // Only checked items
                totalRefund += parseFloat(input.value) || 0;
            });
            document.getElementById('amount_refunded_total_display').value = totalRefund.toFixed(2);
        }


        function processReturnSubmission() {
            var form = document.getElementById('salesReturnForm');
            var statusDiv = document.getElementById('return_status_message');
            statusDiv.innerHTML = '<span class="text-info">Processing...</span>';

            var originalInvoiceId = document.getElementById('form_original_invoice_id').value;
            var returnReason = document.getElementById('return_reason').value;
            var csrfToken = form.querySelector('input[name="csrf_token"]').value;

            let itemsToProcess = [];
            let overallValid = true;

            document.querySelectorAll('input[id^="select_item_"]:checked').forEach(function(checkbox) {
                let sales_id = checkbox.value;
                let qtyToReturn = parseInt(document.getElementById(`return_qty_${sales_id}`).value) || 0;
                let addToStock = document.getElementById(`add_to_stock_${sales_id}`).checked ? '1' : '0';
                let refundAmountForItem = parseFloat(document.getElementById(`refund_amount_${sales_id}`).value) || 0;

                if (qtyToReturn <= 0) {
                    alert(`Quantity to return for item (Sales ID: ${sales_id}) must be greater than 0.`);
                    overallValid = false;
                    return; // Stop this iteration
                }
                if (qtyToReturn > selectedItemsForReturn[sales_id].max_returnable) {
                     alert(`Quantity to return for item (Sales ID: ${sales_id}) exceeds maximum allowed.`);
                    overallValid = false;
                    return;
                }

                itemsToProcess.push({
                    original_sales_id: sales_id,
                    quantity_to_return: qtyToReturn,
                    add_to_stock: addToStock,
                    amount_refunded: refundAmountForItem // Amount refunded for this specific item
                });
            });

            if (!overallValid) {
                statusDiv.innerHTML = '<span class="text-danger">Please correct quantities.</span>';
                return;
            }
            if (itemsToProcess.length === 0) {
                alert("Please select at least one item to return and enter a valid quantity.");
                statusDiv.innerHTML = '';
                return;
            }

            // Here, you need to make ONE AJAX call for each item to be returned
            // OR, better, modify PHP to accept an array of items.
            // For simplicity now, let's assume one item at a time for processing.
            // A more robust solution would send all selected items in one go.
            // This example will just process the FIRST selected item for demonstration.
            // YOU WILL NEED TO LOOP THIS OR SEND AN ARRAY TO PHP

            if (itemsToProcess.length > 1) {
                alert("Demo: This UI currently only processes one item return at a time for submission. Please implement loop or array submission.");
                // For a real app, you'd loop or send itemsToProcess as a JSON array to PHP
            }
             // Let's process all items:
            let allPromises = itemsToProcess.map(item => {
                return new Promise((resolve, reject) => {
                    var formData = new FormData();
                    formData.append('action', 'process_return');
                    formData.append('csrf_token', csrfToken);
                    formData.append('original_invoice_id', originalInvoiceId);
                    formData.append('original_sales_id', item.original_sales_id);
                    formData.append('quantity_to_return', item.quantity_to_return);
                    formData.append('add_to_stock', item.add_to_stock);
                    formData.append('return_reason', returnReason); // Same reason for all items in this submission
                    formData.append('amount_refunded', item.amount_refunded); // Send per-item refund amount

                    var xhttp = new XMLHttpRequest();
                    xhttp.onreadystatechange = function() {
                        if (this.readyState == 4) {
                            if (this.status == 200) {
                                try {
                                    var response = JSON.parse(this.responseText);
                                    if (response.success) {
                                        resolve(response.message || `Item (Sales ID: ${item.original_sales_id}) returned.`);
                                    } else {
                                        reject(response.message || `Failed to return item (Sales ID: ${item.original_sales_id}).`);
                                    }
                                } catch (e) {
                                    reject(`Invalid response for item (Sales ID: ${item.original_sales_id}).`);
                                }
                            } else {
                                 reject(`Server error for item (Sales ID: ${item.original_sales_id}). Status: ${this.status}`);
                            }
                        }
                    };
                    xhttp.open("POST", "php/sales_return_handler.php", true);
                    xhttp.send(formData);
                });
            });

            Promise.all(allPromises)
                .then(results => {
                    statusDiv.innerHTML = `<div class="alert alert-success">Return processed for selected items:<ul>${results.map(r => `<li>${r}</li>`).join('')}</ul></div>`;
                    // Refresh invoice details to reflect returned quantities
                    searchInvoiceForReturn();
                })
                .catch(error => {
                    statusDiv.innerHTML = `<div class="alert alert-danger">An error occurred: ${error}</div>`;
                });

        } // End processReturnSubmission
    </script>
</body>
</html>