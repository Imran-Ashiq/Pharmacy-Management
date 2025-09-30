<?php
function createHeader($icon, $heading, $sub_heading) {
  // Ensure Font Awesome 5+ class syntax (e.g., 'fas fa-...')
  $icon_name = !empty($icon) ? htmlspecialchars($icon) : 'tachometer-alt'; // Default icon
  $header_icon_class = 'fas fa-' . $icon_name;

  // Sanitize output
  $heading_safe = htmlspecialchars($heading);
  $sub_heading_safe = htmlspecialchars($sub_heading);

  // Generate unique IDs for this header instance if needed multiple times (though unlikely)
  $options_id = "optionsMenu_" . rand(); // Simple unique ID
  $options_button_id = "optionsButton_" . rand();

  echo <<<HTML

  <!-- Use Flexbox for better alignment -->
  <section class="d-flex justify-content-between align-items-center content-header py-2 px-3 border-bottom bg-light mb-3">

    <!-- Left Side: Title and Subtitle -->
    <div class="header-title">
      <h4 class="mb-0 fw-bold">
        <i class="{$header_icon_class} me-2 text-primary"></i>{$heading_safe}
      </h4>
      <!-- Indent subtitle slightly -->
      <p class="text-muted small mb-0 ms-4 ps-1">{$sub_heading_safe}</p>
    </div>

    <!-- Right Side: User Options Dropdown -->
    <div class="user-options position-relative"> <!-- position-relative needed for absolute dropdown -->
      <button
        id="{$options_button_id}"
        class="btn btn-outline-secondary rounded-circle p-0 d-flex align-items-center justify-content-center"
        onclick="toggleHeaderOptions('{$options_id}', event);"
        title="User Options"
        aria-label="User Options"
        aria-haspopup="true"
        aria-expanded="false"
        style="width: 40px; height: 40px;"
      >
        <i class="fas fa-cog fs-5"></i> <!-- Slightly larger icon -->
      </button>

      <!-- Dropdown Menu -->
      <ul id="{$options_id}" class="list-unstyled bg-white border rounded shadow-sm position-absolute mt-1"
          style="display: none; right: 0; top: 100%; z-index: 1050; padding: 0.5rem 0; min-width: 180px; transition: opacity 0.15s ease-out, transform 0.15s ease-out; opacity: 0; transform: translateY(-5px);">
        <li>
          <a href="my_profile.php" class="d-flex align-items-center gap-2 px-3 py-2 text-dark text-decoration-none header-dropdown-item">
            <i class="fas fa-user fa-fw text-muted"></i><span>My Profile</span>
          </a>
        </li>
        <li>
          <a href="change_password.php" class="d-flex align-items-center gap-2 px-3 py-2 text-dark text-decoration-none header-dropdown-item">
            <i class="fas fa-key fa-fw text-muted"></i><span>Change Password</span>
          </a>
        </li>
        <li><hr class="dropdown-divider my-1"></li> <!-- Divider -->
        <li>
          <a href="logout.php" class="d-flex align-items-center gap-2 px-3 py-2 text-danger text-decoration-none header-dropdown-item">
            <i class="fas fa-sign-out-alt fa-fw"></i><span>Logout</span>
          </a>
        </li>
      </ul>
    </div>
  </section>

  <!-- Embedded CSS for Dropdown Items -->
  <style>
    .header-dropdown-item:hover {
       background-color: #f8f9fa; /* Subtle hover */
    }
    .header-dropdown-item i {
        width: 1.1em; /* Icon alignment */
    }
    #{$options_id}.show { /* Style for when dropdown is shown */
        opacity: 1;
        transform: translateY(0);
    }
  </style>

  <!-- Embedded JS for Dropdown Toggle & Close -->
  <script>
    // Ensure this function doesn't conflict with others if header is used multiple times
    function toggleHeaderOptions(menuId, event) {
      event.stopPropagation(); // Prevent click from closing menu immediately
      const menu = document.getElementById(menuId);
      const button = event.currentTarget; // The button that was clicked

      const isShown = menu.style.display === 'block';

      if (isShown) {
        // Hide menu
        menu.style.opacity = '0';
        menu.style.transform = 'translateY(-5px)';
        // Wait for transition before setting display none
        setTimeout(() => { menu.style.display = 'none'; }, 150); // Match transition duration
        button.setAttribute('aria-expanded', 'false');
      } else {
        // Show menu
        menu.style.display = 'block';
        // Use a tiny timeout to allow display:block to apply before starting transition
        setTimeout(() => {
             menu.style.opacity = '1';
             menu.style.transform = 'translateY(0)';
        }, 10);
        button.setAttribute('aria-expanded', 'true');
      }
    }

    // Add listener only once (check if it exists)
    if (!document.hasHeaderClickListener) {
        document.addEventListener('click', function(event) {
            // Find all potential dropdown menus managed by this script
            document.querySelectorAll('[id^="optionsMenu_"]').forEach(menu => {
                if (menu.style.display === 'block') {
                    const buttonId = menu.id.replace('optionsMenu_', 'optionsButton_');
                    const button = document.getElementById(buttonId);
                    // If the click is outside the menu and outside its corresponding button
                    if (button && !menu.contains(event.target) && !button.contains(event.target)) {
                       menu.style.opacity = '0';
                       menu.style.transform = 'translateY(-5px)';
                       setTimeout(() => { menu.style.display = 'none'; }, 150);
                       button.setAttribute('aria-expanded', 'false');
                    }
                }
            });
        });
        document.hasHeaderClickListener = true; // Mark listener as added
    }
  </script>

HTML;
// Removed the <hr> after the section, assuming it's better handled in the main page layout
}
?>