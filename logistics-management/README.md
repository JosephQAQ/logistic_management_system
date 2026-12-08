# RouteForge — Logistics Management System

PHP + MySQL app for VS Code. Includes admin dashboard, single/bulk journey booking, GST invoices (Excel + print PDF), driver salary, expenses, customer/vehicle masters, and date-wise reports.

## Run in VS Code

1. Install **PHP** and **MySQL** (XAMPP is fine: start Apache + MySQL, or only MySQL).
2. Open the `logistics-management` folder in VS Code.
3. Terminal:

```bash
php -S localhost:8080
```

4. Browser: [http://localhost:8080/install.php](http://localhost:8080/install.php)
5. Keep default MySQL user `root` and empty password (XAMPP), click install.
6. Login: **admin** / **admin123**

If PHP is not on PATH, run `start.bat`; it automatically checks common PHP locations, including a WinGet installation. You can also use `C:\xampp\php\php.exe -S localhost:8080` from this folder, or copy the folder into `C:\xampp\htdocs\logistics-management` and open `http://localhost/logistics-management/install.php`.

## Features

- Admin dashboard with live KPI refresh and charts
- Single and bulk journey booking
- Invoice generation, GST (IGST or CGST/SGST), bank details on print
- Print / Save as PDF invoice and receipt
- Excel downloads for bookings, invoices, salary, expenses, masters, date-wise reports
- Separate **driver_salaries** and **expenses** tables
- Customer, vehicle, and driver masters
- Search, status and date filters
