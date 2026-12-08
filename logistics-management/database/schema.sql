CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(100),
  role VARCHAR(20) DEFAULT 'admin',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_code VARCHAR(20) UNIQUE,
  name VARCHAR(150) NOT NULL,
  company VARCHAR(150),
  phone VARCHAR(20),
  email VARCHAR(100),
  gstin VARCHAR(20),
  address TEXT,
  city VARCHAR(80),
  state VARCHAR(80),
  pincode VARCHAR(10),
  status VARCHAR(20) DEFAULT 'Active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS drivers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  driver_code VARCHAR(20) UNIQUE,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(20),
  license_no VARCHAR(50),
  license_expiry DATE,
  address TEXT,
  status VARCHAR(20) DEFAULT 'Active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS vehicles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  vehicle_no VARCHAR(30) UNIQUE NOT NULL,
  type VARCHAR(50),
  model VARCHAR(80),
  capacity VARCHAR(50),
  owner_type VARCHAR(20) DEFAULT 'Own',
  driver_id INT NULL,
  insurance_expiry DATE,
  fitness_expiry DATE,
  status VARCHAR(20) DEFAULT 'Available',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_no VARCHAR(30) UNIQUE NOT NULL,
  customer_id INT NOT NULL,
  vehicle_id INT NULL,
  driver_id INT NULL,
  origin VARCHAR(120) NOT NULL,
  destination VARCHAR(120) NOT NULL,
  booking_date DATE NOT NULL,
  pickup_date DATETIME NULL,
  delivery_date DATETIME NULL,
  cargo_type VARCHAR(100),
  weight DECIMAL(10,2) DEFAULT 0,
  distance DECIMAL(10,2) DEFAULT 0,
  freight_amount DECIMAL(12,2) DEFAULT 0,
  gst_percent DECIMAL(5,2) DEFAULT 18,
  gst_amount DECIMAL(12,2) DEFAULT 0,
  total_amount DECIMAL(12,2) DEFAULT 0,
  gst_type VARCHAR(20) DEFAULT 'IGST',
  status VARCHAR(20) DEFAULT 'Booked',
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id) REFERENCES customers(id),
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL,
  FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS invoices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_no VARCHAR(30) UNIQUE NOT NULL,
  booking_id INT NULL,
  customer_id INT NOT NULL,
  invoice_date DATE NOT NULL,
  due_date DATE NULL,
  subtotal DECIMAL(12,2) DEFAULT 0,
  gst_percent DECIMAL(5,2) DEFAULT 18,
  gst_type VARCHAR(20) DEFAULT 'IGST',
  cgst DECIMAL(12,2) DEFAULT 0,
  sgst DECIMAL(12,2) DEFAULT 0,
  igst DECIMAL(12,2) DEFAULT 0,
  total DECIMAL(12,2) DEFAULT 0,
  paid_amount DECIMAL(12,2) DEFAULT 0,
  status VARCHAR(20) DEFAULT 'Unpaid',
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
  FOREIGN KEY (customer_id) REFERENCES customers(id)
);

CREATE TABLE IF NOT EXISTS invoice_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT NOT NULL,
  description VARCHAR(255) NOT NULL,
  hsn VARCHAR(20),
  qty DECIMAL(10,2) DEFAULT 1,
  rate DECIMAL(12,2) DEFAULT 0,
  amount DECIMAL(12,2) DEFAULT 0,
  FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS driver_salaries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  driver_id INT NOT NULL,
  salary_month DATE NOT NULL,
  basic DECIMAL(12,2) DEFAULT 0,
  trip_allowance DECIMAL(12,2) DEFAULT 0,
  overtime DECIMAL(12,2) DEFAULT 0,
  bonus DECIMAL(12,2) DEFAULT 0,
  deductions DECIMAL(12,2) DEFAULT 0,
  net_salary DECIMAL(12,2) DEFAULT 0,
  paid_date DATE NULL,
  payment_mode VARCHAR(40),
  status VARCHAR(20) DEFAULT 'Pending',
  notes VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (driver_id) REFERENCES drivers(id)
);

CREATE TABLE IF NOT EXISTS expenses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category VARCHAR(80) NOT NULL,
  vehicle_id INT NULL,
  driver_id INT NULL,
  amount DECIMAL(12,2) NOT NULL,
  expense_date DATE NOT NULL,
  payment_mode VARCHAR(40),
  receipt_no VARCHAR(50),
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL,
  FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(80) PRIMARY KEY,
  setting_value TEXT
);

INSERT IGNORE INTO users (username, password, full_name, email, role)
VALUES ('admin', 'pending', 'Operations Admin', 'admin@routeforge.local', 'admin');

INSERT IGNORE INTO customers (customer_code, name, company, phone, email, gstin, address, city, state, pincode, status) VALUES
('CUS0001', 'Anita Shah', 'Western Cargo Pvt Ltd', '9820011122', 'anita@westerncargo.in', '27AABCW1234F1Z5', '12 Andheri Kurla Road', 'Mumbai', 'Maharashtra', '400059', 'Active'),
('CUS0002', 'Ravi Menon', 'Deccan Retail Hub', '9845012345', 'ravi@deccanhub.in', '29AABCD5678H1Z2', '88 Whitefield Main', 'Bengaluru', 'Karnataka', '560066', 'Active'),
('CUS0003', 'Priya Nair', 'Malabar Spices Co', '9895123456', 'priya@malabarspices.in', '32AABCM9012K1Z8', 'Willingdon Island', 'Kochi', 'Kerala', '682003', 'Active'),
('CUS0004', 'Imran Qureshi', 'Northline Traders', '9810098765', 'imran@northline.in', '07AABCN3456P1Z1', 'Okhla Industrial Area', 'New Delhi', 'Delhi', '110020', 'Active');

INSERT IGNORE INTO drivers (driver_code, name, phone, license_no, license_expiry, address, status) VALUES
('DRV0001', 'Suresh Patil', '9876543210', 'MH12 20180012345', '2028-04-12', 'Pune', 'Active'),
('DRV0002', 'Karthik Reddy', '9900112233', 'KA03 20190054321', '2027-11-02', 'Bengaluru', 'Active'),
('DRV0003', 'Amit Yadav', '9811122233', 'DL04 20170099887', '2029-01-18', 'Delhi', 'On Trip');

INSERT IGNORE INTO vehicles (vehicle_no, type, model, capacity, owner_type, driver_id, insurance_expiry, fitness_expiry, status) VALUES
('MH12 AB 4421', 'Truck', 'Tata 1613', '16 Ton', 'Own', 1, '2027-03-01', '2027-06-15', 'Available'),
('KA03 CD 1188', 'Container', 'BharatBenz 1217', '20 ft', 'Own', 2, '2026-12-20', '2027-02-10', 'On Trip'),
('DL04 EF 7765', 'Trailer', 'Ashok Leyland 4923', '32 Ton', 'Hired', 3, '2027-08-08', '2027-09-01', 'Available'),
('TN09 GH 2201', 'Mini Truck', 'Eicher Pro 2049', '5 Ton', 'Own', NULL, '2026-11-11', '2027-01-21', 'Maintenance');

INSERT IGNORE INTO bookings (booking_no, customer_id, vehicle_id, driver_id, origin, destination, booking_date, pickup_date, delivery_date, cargo_type, weight, distance, freight_amount, gst_percent, gst_amount, total_amount, gst_type, status, notes) VALUES
('BK0001', 1, 1, 1, 'Mumbai', 'Pune', CURDATE(), NOW(), DATE_ADD(NOW(), INTERVAL 1 DAY), 'FMCG cartons', 8.50, 150, 18500, 18, 3330, 21830, 'CGST_SGST', 'Delivered', 'Same-day unload'),
('BK0002', 2, 2, 2, 'Bengaluru', 'Chennai', CURDATE(), NOW(), DATE_ADD(NOW(), INTERVAL 2 DAY), 'Electronics', 6.20, 350, 42000, 18, 7560, 49560, 'IGST', 'In Transit', ''),
('BK0003', 4, 3, 3, 'Delhi', 'Jaipur', DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY), 'Textiles', 12.00, 280, 26500, 18, 4770, 31270, 'IGST', 'Booked', ''),
('BK0004', 3, 1, 1, 'Kochi', 'Coimbatore', DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY), 'Spices', 4.80, 190, 15200, 5, 760, 15960, 'IGST', 'Delivered', 'Temperature check');

INSERT IGNORE INTO invoices (invoice_no, booking_id, customer_id, invoice_date, due_date, subtotal, gst_percent, gst_type, cgst, sgst, igst, total, paid_amount, status, notes) VALUES
('INV0001', 1, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 15 DAY), 18500, 18, 'CGST_SGST', 1665, 1665, 0, 21830, 21830, 'Paid', ''),
('INV0002', 2, 2, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 15 DAY), 42000, 18, 'IGST', 0, 0, 7560, 49560, 20000, 'Partial', 'Advance received'),
('INV0003', 4, 3, DATE_SUB(CURDATE(), INTERVAL 4 DAY), DATE_ADD(CURDATE(), INTERVAL 10 DAY), 15200, 5, 'IGST', 0, 0, 760, 15960, 0, 'Unpaid', '');

INSERT IGNORE INTO invoice_items (invoice_id, description, hsn, qty, rate, amount) VALUES
(1, 'Mumbai to Pune freight - FMCG', '996511', 1, 18500, 18500),
(2, 'Bengaluru to Chennai container freight', '996511', 1, 42000, 42000),
(3, 'Kochi to Coimbatore spices freight', '996511', 1, 15200, 15200);

INSERT IGNORE INTO driver_salaries (driver_id, salary_month, basic, trip_allowance, overtime, bonus, deductions, net_salary, paid_date, payment_mode, status, notes) VALUES
(1, DATE_FORMAT(CURDATE(), '%Y-%m-01'), 22000, 4500, 1200, 0, 500, 27200, CURDATE(), 'Bank Transfer', 'Paid', 'October cycle'),
(2, DATE_FORMAT(CURDATE(), '%Y-%m-01'), 24000, 5200, 800, 1000, 0, 31000, NULL, 'Bank Transfer', 'Pending', ''),
(3, DATE_FORMAT(CURDATE(), '%Y-%m-01'), 26000, 6100, 0, 0, 800, 31300, NULL, 'UPI', 'Pending', 'Advance later');

INSERT IGNORE INTO expenses (category, vehicle_id, driver_id, amount, expense_date, payment_mode, receipt_no, description) VALUES
('Fuel', 1, 1, 6800, CURDATE(), 'Card', 'F-8821', 'HP petrol pump Pune highway'),
('Toll', 2, 2, 1450, CURDATE(), 'Fastag', 'T-2291', 'Electronic City to Chennai'),
('Maintenance', 4, NULL, 9200, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Cash', 'W-1102', 'Clutch overhaul'),
('Parking', 3, 3, 350, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'UPI', 'P-441', 'Jaipur yard');

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
('company_name', 'RouteForge Logistics Pvt Ltd'),
('company_address', 'Plot 18, Transport Nagar, Bhiwandi, Maharashtra 421302'),
('company_phone', '+91 22 4012 8890'),
('company_email', 'accounts@routeforge.in'),
('gstin', '27AABCR9988Q1Z3'),
('gst_percent', '18'),
('gst_type', 'IGST'),
('bank_name', 'HDFC Bank'),
('bank_branch', 'Bhiwandi MIDC'),
('account_name', 'RouteForge Logistics Pvt Ltd'),
('account_no', '50100123456789'),
('ifsc', 'HDFC0001822'),
('upi', 'routeforge@hdfcbank'),
('invoice_prefix', 'INV'),
('booking_prefix', 'BK');
