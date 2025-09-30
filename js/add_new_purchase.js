var rows = 0; // Counter for total rows present

// Simple debounce function
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// --- Function to Add a New Medicine Row ---
function addRow() {
    // Use a more robust way to get the next row number, maybe based on existing rows
    let existingRows = document.querySelectorAll('[id^="medicine_row_"]').length;
    let nextRowNumber = existingRows + 1; // Simple increment, ensure it's unique enough

    var node = document.createElement("div");
    var id = "medicine_row_" + nextRowNumber; // Generate ID
    node.setAttribute("id", id);

    var xhttp = new XMLHttpRequest();
    xhttp.onreadystatechange = function() {
        if (xhttp.readyState == 4 && xhttp.status == 200) {
            node.innerHTML = xhttp.responseText;
            document.getElementById("purchase_medicine_list_div").appendChild(node);
            rows++; // Increment active row count
             // Initialize suggestions for the new row immediately
            getMedicineSuggestions('', nextRowNumber);
        }
    };
    // Pass unique row number
    xhttp.open("GET", `php/add_new_purchase.php?action=add_row&row_id=${id}&row_number=${nextRowNumber}`, true);
    xhttp.send();
}

// --- Function to Remove a Medicine Row ---
function removeRow(row_id) {
    if (rows <= 1) { // Check against active rows count
        alert("Cannot delete the only row.");
        return;
    }
    var rowElement = document.getElementById(row_id);
    if (rowElement) {
        rowElement.remove();
        rows--; // Decrement active row count
        calculateGrandTotal(); // Recalculate total after removal
    }
}

// --- Function to Fetch Medicine Suggestions ---
const debouncedGetMedicineSuggestions = debounce(function(text, row_number) {
  var xhttp = new XMLHttpRequest();
  xhttp.onreadystatechange = function() {
      if (xhttp.readyState == 4 && xhttp.status == 200) {
          var datalistElement = document.getElementById("medicine_suggestions_" + row_number);
          if (datalistElement) { // Check if element exists first!
              datalistElement.innerHTML = xhttp.responseText;
          }
      }
  };
  xhttp.open("GET", `php/add_new_purchase.php?action=get_medicine_suggestions&text=${encodeURIComponent(text)}`, true);
  xhttp.send();
}, 300);

// Wrapper function called by oninput
function getMedicineSuggestions(text, row_number) {
    debouncedGetMedicineSuggestions(text, row_number);
     // When user types again, assume it might be a new medicine until confirmed otherwise
    enablePackingAndGeneric(row_number);
}


// --- Function to Fetch Details for a Selected Medicine ---
function getMedicineDetails(name, row_number) {
  var batchDatalist = document.getElementById(`batch_id_suggestions_${row_number}`); // Get datalist element

  // Clear previous batch suggestions immediately when function is called
  if (batchDatalist) batchDatalist.innerHTML = '';

  if (!name) { // If input is cleared, reset fields and ensure datalist is clear
      enablePackingAndGeneric(row_number);
      document.getElementById(`packing_${row_number}`).value = '';
      document.getElementById(`generic_name_${row_number}`).value = '';
      return;
  }

  var xhttp = new XMLHttpRequest();
  xhttp.onreadystatechange = function() {
      if (xhttp.readyState == 4 && xhttp.status == 200) {
          try {
              var response = JSON.parse(xhttp.responseText);
              var packingInput = document.getElementById(`packing_${row_number}`);
              var genericWrapper = document.getElementById(`generic_name_wrapper_${row_number}`);
              var genericInput = document.getElementById(`generic_name_${row_number}`);
              var genericError = document.getElementById(`generic_name_error_${row_number}`);
              var currentBatchDatalist = document.getElementById(`batch_id_suggestions_${row_number}`);
              if (currentBatchDatalist) currentBatchDatalist.innerHTML = ''; // Clear again just in case

              if (response.found) {
                  // Medicine found - Populate, disable Packing, hide Generic
                  packingInput.value = response.packing;
                  packingInput.disabled = true;
                  genericInput.value = response.generic_name;
                  genericWrapper.style.display = 'none';
                  genericError.style.display = 'none';

                  // --- Populate Batch ID suggestions ---
                  if (currentBatchDatalist && response.existing_batches && response.existing_batches.length > 0) {
                      response.existing_batches.forEach(function(batchId) {
                          var option = document.createElement('option');
                          option.value = htmlspecialchars_decode(batchId); // Decode HTML entities if PHP encodes them
                          currentBatchDatalist.appendChild(option);
                      });
                  }
                  // --- End Batch ID population ---

              } else {
                  // Medicine not found in DB (user typed a new name) - Enable fields
                  enablePackingAndGeneric(row_number);
                  // Batch datalist is already cleared
              }
          } catch (e) {
              enablePackingAndGeneric(row_number); // Enable fields on error
              if (batchDatalist) batchDatalist.innerHTML = ''; // Clear batches on error too
          }
      } else if (xhttp.readyState == 4) {
          enablePackingAndGeneric(row_number); // Enable fields on error
          if (batchDatalist) batchDatalist.innerHTML = ''; // Clear batches on error too
      }
  };
  xhttp.open("GET", `php/add_new_purchase.php?action=get_medicine_details&name=${encodeURIComponent(name)}`, true);
  xhttp.send();
}

// Helper function (if not already available) to decode HTML entities in JS
// PHP's htmlspecialchars might be used on batch IDs if they contain special chars
function htmlspecialchars_decode(str) {
const element = document.createElement('div');
if (str && typeof str === 'string') {
  // Escape characters for safety before setting innerHTML
  str = str.replace(/</g, "<").replace(/>/g, ">");
  element.innerHTML = str;
  str = element.textContent;
  element.textContent = ''; // Clean up
}
return str;
}

// --- Helper to Enable Packing/Generic Name Fields ---
function enablePackingAndGeneric(row_number) {
     var packingInput = document.getElementById(`packing_${row_number}`);
     var genericWrapper = document.getElementById(`generic_name_wrapper_${row_number}`);
     if (packingInput) packingInput.disabled = false;
     if (genericWrapper) genericWrapper.style.display = 'flex'; // Or 'block' or '' depending on original style
}


// --- Function to Check Supplier Existence ---
function checkSupplier(name, error_id) {
    var errorElement = document.getElementById(error_id);
    if (!notNull(name, error_id)) return false; // Basic non-null check first

    var xhttp = new XMLHttpRequest();
    xhttp.open("GET", `php/add_new_purchase.php?action=is_supplier&name=${encodeURIComponent(name)}`, false); // Sync for simplicity here, consider async
    xhttp.send();

    if (xhttp.readyState == 4 && xhttp.status == 200) {
        if (xhttp.responseText === "true") {
            errorElement.style.display = 'none';
            return true;
        } else {
            errorElement.innerHTML = "Supplier doesn't exist!";
            errorElement.style.display = 'block';
            return false;
        }
    } else {
        // Handle AJAX error
        errorElement.innerHTML = "Error verifying supplier!";
        errorElement.style.display = 'block';
        return false;
    }
}

// --- Function to Check Invoice Existence ---
function checkInvoice(invoice_number, error_id) {
     var errorElement = document.getElementById(error_id);
     if (!notNull(invoice_number, error_id)) return false;

     var xhttp = new XMLHttpRequest();
     xhttp.open("GET", `php/add_new_purchase.php?action=is_invoice&invoice_number=${encodeURIComponent(invoice_number)}`, false);
     xhttp.send();

     if (xhttp.readyState == 4 && xhttp.status == 200) {
         if (xhttp.responseText === "true") {
             errorElement.innerHTML = "Invoice number already exists!";
             errorElement.style.display = 'block';
             return true; // Indicates invoice *does* exist (which is an error here)
         } else {
             errorElement.style.display = 'none';
             return false; // Indicates invoice does *not* exist (which is good)
         }
     } else {
         errorElement.innerHTML = "Error checking invoice!";
         errorElement.style.display = 'block';
         return true; // Treat error as potential problem
     }
}

// --- Calculate Amount for a Single Row ---
function getAmount(row_number) {
    var qtyInput = document.getElementById(`quantity_${row_number}`);
    var rateInput = document.getElementById(`rate_${row_number}`);
    var amountInput = document.getElementById(`amount_${row_number}`);

    var qty = parseFloat(qtyInput.value) || 0; // Default to 0 if invalid
    var rate = parseFloat(rateInput.value) || 0;

    if (qty < 0) qty = 0; // Ensure quantity is not negative
    if (rate < 0) rate = 0; // Ensure rate is not negative

    amountInput.value = (qty * rate).toFixed(2); // Calculate and format to 2 decimal places
    calculateGrandTotal(); // Update grand total whenever an amount changes
}

// --- Calculate Grand Total ---
function calculateGrandTotal() {
    var total = 0;
    var amountInputs = document.querySelectorAll('.amount'); // Get all amount inputs
    amountInputs.forEach(function(input) {
        total += parseFloat(input.value) || 0;
    });
    document.getElementById("grand_total").value = total.toFixed(2);
}

// --- Main Function to Add Purchase (Handles Submission) ---
function addPurchase() {
    // Get main purchase details elements
    var suppliers_name_input = document.getElementById('suppliers_name');
    var invoice_number_input = document.getElementById('invoice_number');
    var payment_type_select = document.getElementById('payment_type');
    var invoice_date_input = document.getElementById('invoice_date');
    var grand_total_input = document.getElementById("grand_total"); // Get grand total input

    // Validate main purchase details
    if (!checkSupplier(suppliers_name_input.value, "supplier_name_error")) {
        suppliers_name_input.focus(); return;
    }
    if (checkInvoice(invoice_number_input.value, 'invoice_number_error')) { // Returns true if invoice exists (error)
        invoice_number_input.focus(); return;
    }
    if (!checkDate(invoice_date_input.value, 'date_error')) { // Assuming checkDate is in validateForm.js
        invoice_date_input.focus(); return;
    }

    // Get medicine rows
    var parent = document.getElementById('purchase_medicine_list_div');
    var medicineRows = parent.querySelectorAll('[id^="medicine_row_"]'); // Get actual row divs
    var row_count = medicineRows.length;

    if (row_count === 0) {
        alert("Please add at least one medicine to the purchase.");
        return;
    }

    var medicinesToAdd = []; // Array to hold validated medicine data for submission
    var isValid = true; // Flag to track overall form validity

    // Loop through each medicine row for validation
    medicineRows.forEach(function(rowDiv, index) {
        var row_number = rowDiv.id.split('_').pop(); // Extract row number from div ID

        // Get elements for the current row
        var medicine_name_input = document.getElementById(`medicine_name_${row_number}`);
        var packing_input = document.getElementById(`packing_${row_number}`);
        var batch_id_input = document.getElementById(`batch_id_${row_number}`);
        var expiry_date_input = document.getElementById(`expiry_date_${row_number}`);
        var quantity_input = document.getElementById(`quantity_${row_number}`);
        var mrp_input = document.getElementById(`mrp_${row_number}`);
        var rate_input = document.getElementById(`rate_${row_number}`);
        var generic_name_input = document.getElementById(`generic_name_${row_number}`); // Generic name input
        var amount_input = document.getElementById(`amount_${row_number}`);

        // Get error elements
        var medicine_name_error = document.getElementById(`medicine_name_error_${row_number}`);
        var pack_error = document.getElementById(`pack_error_${row_number}`);
        var batch_id_error = document.getElementById(`batch_id_error_${row_number}`);
        var expiry_date_error = document.getElementById(`expiry_date_error_${row_number}`);
        var quantity_error = document.getElementById(`quantity_error_${row_number}`);
        var mrp_error = document.getElementById(`mrp_error_${row_number}`);
        var rate_error = document.getElementById(`rate_error_${row_number}`);
        var generic_name_error = document.getElementById(`generic_name_error_${row_number}`);

        // Determine if it's a new medicine based on packing input state
        var is_new_medicine = !packing_input.disabled;

        // --- Start Validation for the row ---
        if (!notNull(medicine_name_input.value, medicine_name_error.id)) { isValid = false; medicine_name_input.focus(); }
        else if (!notNull(packing_input.value, pack_error.id)) { isValid = false; packing_input.focus(); }
        else if (!notNull(batch_id_input.value, batch_id_error.id)) { isValid = false; batch_id_input.focus(); }
        else if (!checkExpiry(expiry_date_input.value, expiry_date_error.id)) { isValid = false; expiry_date_input.focus(); } // Assuming checkExpiry is in validateForm.js
        else if (!checkQuantity(quantity_input.value, quantity_error.id) || parseFloat(quantity_input.value) <= 0) { // Check quantity validity and > 0
             quantity_error.innerHTML = parseFloat(quantity_input.value) <= 0 ? "Quantity must be positive." : "Invalid quantity.";
             quantity_error.style.display = 'block';
             isValid = false; quantity_input.focus();
        } else { quantity_error.style.display = 'none'; } // Hide error if valid
        if (!checkValue(mrp_input.value, mrp_error.id) || parseFloat(mrp_input.value) <= 0) { // Check MRP validity and > 0
             mrp_error.innerHTML = parseFloat(mrp_input.value) <= 0 ? "MRP must be positive." : "Invalid MRP.";
             mrp_error.style.display = 'block';
             isValid = false; mrp_input.focus();
        } else { mrp_error.style.display = 'none'; } // Hide error if valid
         if (!checkValue(rate_input.value, rate_error.id) || parseFloat(rate_input.value) <= 0) { // Check Rate validity and > 0
             rate_error.innerHTML = parseFloat(rate_input.value) <= 0 ? "Rate must be positive." : "Invalid Rate.";
             rate_error.style.display = 'block';
             isValid = false; rate_input.focus();
         } else if (parseFloat(rate_input.value) > parseFloat(mrp_input.value)) { // Rate <= MRP check
             rate_error.innerHTML = "Rate cannot exceed MRP.";
             rate_error.style.display = 'block';
             isValid = false; rate_input.focus();
         } else { rate_error.style.display = 'none'; } // Hide error if valid

        // Check Generic Name only if it's identified as a new medicine
        if (is_new_medicine && !notNull(generic_name_input.value, generic_name_error.id)) {
            isValid = false; generic_name_input.focus();
        } else if (!is_new_medicine) {
             generic_name_error.style.display = 'none'; // Hide if not a new medicine
        }

        if (!isValid) {
            return false; // Stop processing rows if one fails validation immediately
        }
        // --- End Validation for the row ---

        // If validation passed for this row, store its data
        medicinesToAdd.push({
            is_new: is_new_medicine,
            name: medicine_name_input.value,
            packing: packing_input.value,
            generic_name: generic_name_input.value, // Include even if existing (for consistency)
            supplier_name: suppliers_name_input.value, // Needed for addNewMedicine if new
            batch_id: batch_id_input.value,
            expiry_date: expiry_date_input.value,
            quantity: quantity_input.value,
            mrp: mrp_input.value,
            rate: rate_input.value
        });

    }); // End looping through rows

    // If overall validation failed, stop here
    if (!isValid) {
        alert("Please correct the errors in the form before submitting.");
        return;
    }

    // If all rows are valid, proceed to submit data

    // Use asynchronous operations (Promises) for cleaner handling
    let ajaxPromises = [];

    medicinesToAdd.forEach(med => {
        let promise;
        if (med.is_new) {
            // If new, first add medicine definition, then add stock
            promise = addNewMedicinePromise(med.name, med.packing, med.generic_name, med.supplier_name)
                .then(success => {
                    if (success) {
                        // Only add stock if medicine definition was successful
                        return addMedicineStockPromise(med.name, med.batch_id, med.expiry_date, med.quantity, med.mrp, med.rate);
                    } else {
                        // Propagate failure if adding medicine def failed
                        return Promise.reject(`Failed to add new medicine definition: ${med.name}`);
                    }
                });
        } else {
            // If existing, just add stock
            promise = addMedicineStockPromise(med.name, med.batch_id, med.expiry_date, med.quantity, med.mrp, med.rate, invoice_number_input.value);
        }
        ajaxPromises.push(promise);
    });

    // Wait for all medicine/stock operations to complete
    Promise.all(ajaxPromises)
        .then(() => {
            // All medicine/stock operations successful, now add the main purchase record
            return addNewPurchasePromise(suppliers_name_input.value, invoice_number_input.value, payment_type_select.value, invoice_date_input.value, grand_total_input.value);
        })
        .then(purchaseSuccessMessage => {
            // Final success
            document.getElementById('purchase_acknowledgement').className = "alert alert-success mt-3"; // Use Bootstrap alert classes
            document.getElementById('purchase_acknowledgement').innerHTML = purchaseSuccessMessage;
            // Optionally disable form or redirect
        })
        .catch(error => {
            // Handle errors from any step (adding medicine def, adding stock, adding purchase)
            document.getElementById('purchase_acknowledgement').className = "alert alert-danger mt-3";
            document.getElementById('purchase_acknowledgement').innerHTML = `Error saving purchase: ${error}`;
        });
}


// --- Promise-based AJAX function to add NEW medicine definition ---
function addNewMedicinePromise(name, packing, generic_name, supplier_name) {
    return new Promise((resolve, reject) => {
        var xhttp = new XMLHttpRequest();
        xhttp.onreadystatechange = function() {
            if (xhttp.readyState == 4) {
                if (xhttp.status == 200 && xhttp.responseText.includes("successfully")) { // Check for success message from PHP
                    resolve(true); // Indicate success
                } else {
                    reject(xhttp.responseText || `Failed to add medicine ${name}`); // Indicate failure with message
                }
            }
        };
        // Make sure this PHP script exists and handles the request correctly
        xhttp.open("GET", `php/add_new_medicine.php?name=${encodeURIComponent(name)}&packing=${encodeURIComponent(packing)}&generic_name=${encodeURIComponent(generic_name)}&suppliers_name=${encodeURIComponent(supplier_name)}`, true);
        xhttp.send();
    });
}

// --- Promise-based AJAX function to add medicine stock ---
function addMedicineStockPromise(name, batch_id, expiry_date, quantity, mrp, rate, invoice_number) {
     return new Promise((resolve, reject) => {
        var xhttp = new XMLHttpRequest();
        xhttp.onreadystatechange = function() {
            if (xhttp.readyState == 4) {
                 // Check for specific error messages from PHP if possible
                 if (xhttp.status == 200 && !xhttp.responseText.toLowerCase().includes("error")) {
                    resolve(true);
                 } else {
                    reject(xhttp.responseText || `Failed to add stock for ${name}`);
                 }
            }
        };
        // Using existing PHP endpoint
        xhttp.open("GET", `php/add_new_purchase.php?action=add_stock&name=${encodeURIComponent(name)}&batch_id=${encodeURIComponent(batch_id)}&expiry_date=${encodeURIComponent(expiry_date)}&quantity=${encodeURIComponent(quantity)}&mrp=${encodeURIComponent(mrp)}&rate=${encodeURIComponent(rate)}&invoice_number=${encodeURIComponent(invoice_number)}`, true); // Added invoice_number
        xhttp.send();
     });
}

// --- Promise-based AJAX function to add main purchase record ---
function addNewPurchasePromise(suppliers_name, invoice_number, payment_type, invoice_date, grand_total) {
     return new Promise((resolve, reject) => {
        var xhttp = new XMLHttpRequest();
        xhttp.onreadystatechange = function() {
             if (xhttp.readyState == 4) {
                 if (xhttp.status == 200 && xhttp.responseText.includes("successfully")) {
                     resolve(xhttp.responseText); // Resolve with the success message
                 } else {
                     reject(xhttp.responseText || 'Failed to save main purchase record.');
                 }
             }
        };
        // Using existing PHP endpoint
        xhttp.open("GET", `php/add_new_purchase.php?action=add_new_purchase&suppliers_name=${encodeURIComponent(suppliers_name)}&invoice_number=${encodeURIComponent(invoice_number)}&payment_type=${encodeURIComponent(payment_type)}&invoice_date=${encodeURIComponent(invoice_date)}&grand_total=${encodeURIComponent(grand_total)}`, true);
        xhttp.send();
     });
}

// Remove the old isNewMedicine function - it's no longer needed
// function isNewMedicine(name, packing) { ... }