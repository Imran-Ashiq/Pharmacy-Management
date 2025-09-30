# Pharmacy Management System

A comprehensive web-based application for managing pharmacy operations, including inventory, sales, purchases, and customer management. Built with PHP, MySQL, and Bootstrap for a responsive user interface.

## Features

- **Medicine Inventory Management**: Add, update, and track medicines with batch details (expiry, MRP, quantity).
- **Purchase Management**: Record purchases from suppliers with batch tracking.
- **Sales and Invoicing**: Create invoices with batch selection, automatic stock updates, and customer details.
- **Customer Management**: Maintain customer records and contact information.
- **Supplier Management**: Manage supplier details and purchase history.
- **Reports**: Generate sales, purchase, and summary reports.
- **User Authentication**: Secure login system for administrators.
- **Responsive Design**: Mobile-friendly interface using Bootstrap.

## Technologies Used

- **Backend**: PHP 7+
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, JavaScript
- **Framework**: Bootstrap 4
- **Icons**: Font Awesome
- **Server**: Apache (via XAMPP)

## Prerequisites

- XAMPP (or similar Apache/MySQL/PHP stack)
- Web browser (Chrome, Firefox, etc.)

## Installation

1. **Clone or Download the Repository**:
   ```
   git clone https://github.com/your-username/pharmacy-management-system.git
   cd pharmacy-management-system
   ```

2. **Setup XAMPP**:
   - Install XAMPP from [apachefriends.org](https://www.apachefriends.org/).
   - Start Apache and MySQL modules.

3. **Database Setup**:
   - Open phpMyAdmin (http://localhost/phpmyadmin).
   - Create a new database named `pharmacy`.
   - Import the `pharmacy.sql` file located in the project root.

4. **Configure Database Connection**:
   - Update `php/db_connection.php` with your MySQL credentials if needed (default: host=localhost, user=root, password='', db=pharmacy).

5. **Deploy the Application**:
   - Copy the project folder to `C:\xampp\htdocs\` (or your XAMPP htdocs directory).
   - Access the application at `http://localhost/Pharmacy-Management/`.

## Usage

1. **Login**: Use the default admin credentials or create a new user.
2. **Dashboard**: Navigate through the menu to manage medicines, customers, suppliers, invoices, and reports.
3. **Adding Medicines**: Use batch IDs for inventory tracking.
4. **Creating Invoices**: Select medicines by name, then choose from available batches with auto-filled details.
5. **Reports**: View sales, purchases, and summaries for insights.

## Project Structure

```
Pharmacy-Management/
├── assets/                 # Static assets (CSS, JS, images)
├── bootstrap/              # Bootstrap framework files
├── css/                    # Custom stylesheets
├── images/                 # Image assets
├── js/                     # JavaScript files
├── php/                    # PHP backend scripts
├── sections/               # HTML sections
├── pharmacy.sql            # Database schema and sample data
├── index.html              # Main entry point
├── login.php               # Login page
└── README.md               # This file
```

## Contributing

Contributions are welcome! Please fork the repository and submit a pull request.

1. Fork the project.
2. Create a feature branch (`git checkout -b feature/AmazingFeature`).
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`).
4. Push to the branch (`git push origin feature/AmazingFeature`).
5. Open a Pull Request.

## License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## Contact

For questions or support, please open an issue on GitHub or contact the maintainers.

---

**Note**: This is a demo project for educational purposes. Ensure proper security measures (e.g., input validation, password hashing) before deploying in production.</content>
<filePath>c:\xampp\htdocs\Pharmacy-Management\README.md