<?php
session_start();

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "bookstore_db";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

/* ===============================
   INVENTORY HEALTH
================================ */

// Critical stock (0)
$q1 = $conn->query("SELECT COUNT(*) AS c FROM Book WHERE Book_Quantity = 0");
$critical_stock = $q1->fetch_assoc()['c'];

// Warning stock (below threshold)
$q2 = $conn->query("SELECT COUNT(*) AS c FROM Book WHERE Book_Quantity > 0 AND Book_Quantity < Book_Threshold");
$warning_stock = $q2->fetch_assoc()['c'];

// Safe stock
$q3 = $conn->query("SELECT COUNT(*) AS c FROM Book WHERE Book_Quantity >= Book_Threshold");
$safe_stock = $q3->fetch_assoc()['c'];

/* ===============================
   ORDER FLOW STATUS
================================ */

$pending_orders = $conn->query(
    "SELECT COUNT(*) AS c FROM Library_Books_order WHERE Order_status = 'Pending'"
)->fetch_assoc()['c'];

$confirmed_today = $conn->query(
    "SELECT COUNT(*) AS c 
     FROM Customers_Orders 
     WHERE DATE(Customer_Order_Date) = CURDATE()"
)->fetch_assoc()['c'];

/* ===============================
   BUSINESS SIGNALS
================================ */

$revenue_today = $conn->query(
    "SELECT COALESCE(SUM(Customer_Order_Total_Price),0) AS r
     FROM Customers_Orders
     WHERE DATE(Customer_Order_Date) = CURDATE()"
)->fetch_assoc()['r'];

$revenue_week = $conn->query(
    "SELECT COALESCE(SUM(Customer_Order_Total_Price),0) AS r
     FROM Customers_Orders
     WHERE Customer_Order_Date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)"
)->fetch_assoc()['r'];

/* ===============================
   SYSTEM ACTIVITY FEED
================================ */

$activity = [];

// Recent customer orders
$res = $conn->query(
    "SELECT Customers_Order_ID, Customer_Order_Date
     FROM Customers_Orders
     ORDER BY Customer_Order_Date DESC
     LIMIT 5"
);

while ($row = $res->fetch_assoc()) {
    $activity[] = "Customer order #{$row['Customers_Order_ID']} placed";
}

// Recent publisher orders
$res = $conn->query(
    "SELECT Books_Order_ID, Order_status
     FROM Library_Books_order
     ORDER BY Order_Date DESC
     LIMIT 3"
);

while ($row = $res->fetch_assoc()) {
    $activity[] = "Publisher order #{$row['Books_Order_ID']} ({$row['Order_status']})";
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Control Panel</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #f0f2f5;
    min-height: 100vh;
}

/* NAVBAR (same as manage books) */
.navbar {
    background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
    color: white;
    padding: 15px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.navbar-brand {
    font-size: 1.5em;
    font-weight: 700;
}

.navbar-menu {
    display: flex;
    gap: 20px;
}

.navbar-menu a {
    color: white;
    text-decoration: none;
    padding: 8px 15px;
    border-radius: 5px;
    transition: background 0.3s;
}

.navbar-menu a:hover {
    background: rgba(255,255,255,0.2);
}

.navbar-menu a.active {
    background: rgba(255,255,255,0.3);
}

/* PAGE CONTAINER */
.container {
    max-width: 1300px;
    margin: 30px auto;
    padding: 0 20px;
}

/* SECTION CARD (same as manage books cards) */
.section {
    background: white;
    padding: 30px;
    margin-bottom: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
}

/* SECTION TITLES */
.section h2 {
    font-size: 1.6em;
    color: #2a5298;
    margin-bottom: 25px;
    padding-bottom: 10px;
    border-bottom: 2px solid #e9ecef;
}

/* GRID */
.grid-3 {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

/* DASHBOARD METRIC BOXES */
.box {
    padding: 25px;
    border-radius: 10px;
    color: white;
    font-size: 1.1em;
    font-weight: 600;
    box-shadow: 0 4px 10px rgba(0,0,0,0.12);
}

.box strong {
    display: block;
    font-size: 2em;
    margin-top: 10px;
}

/* COLORS (same visual weight as manage books badges) */
.red    { background: #dc3545; }
.orange { background: #fd7e14; }
.green  { background: #28a745; }
.blue   { background: #0d6efd; }
.purple { background: #6f42c1; }

/* ACTIVITY LIST */
ul {
    padding-left: 20px;
}

li {
    margin-bottom: 12px;
    color: #444;
    font-size: 1em;
}

/* ACTION CENTER */
.actions a {
    display: block;
    margin: 12px 0;
    padding: 14px 18px;
    background: #2a5298;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.3s;
}

.actions a:hover {
    background: #1e3c72;
    transform: translateY(-2px);
}

/* MOBILE */
@media (max-width: 900px) {
    .navbar-menu {
        display: none;
    }
}
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: "Inter", "Segoe UI", sans-serif;
    background: #f4f6fb;
    color: #1f2937;
}

/* ================= NAVBAR ================= */
.navbar {
    background: linear-gradient(135deg, #1f3a8a, #2563eb);
    padding: 16px 40px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.navbar-brand {
    font-size: 1.6rem;
    font-weight: 700;
    color: #fff;
}

.navbar-menu a {
    color: #e5e7eb;
    text-decoration: none;
    font-weight: 500;
    padding: 8px 14px;
    border-radius: 8px;
    transition: 0.3s;
}

.navbar-menu a:hover,
.navbar-menu a.active {
    background: rgba(255,255,255,0.15);
}

/* ================= CONTAINER ================= */
.container {
    max-width: 1500px;
    margin: 40px auto;
    padding: 0 25px;
}

/* ================= HEADER ================= */
.page-header {
    background: white;
    padding: 35px;
    border-radius: 16px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.08);
    margin-bottom: 30px;
}

.page-header h1 {
    font-size: 2.4rem;
    color: #1e40af;
}

.page-header p {
    margin-top: 8px;
    color: #6b7280;
    font-size: 1.05rem;
}

/* ================= ALERTS ================= */
.alert {
    padding: 16px 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    font-weight: 600;
}

.alert-success {
    background: #ecfdf5;
    color: #065f46;
    border-left: 6px solid #10b981;
}

.alert-error {
    background: #fef2f2;
    color: #7f1d1d;
    border-left: 6px solid #ef4444;
}

/* ================= SEARCH PANEL ================= */
.search-box {
    background: white;
    padding: 30px;
    border-radius: 18px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.08);
    margin-bottom: 35px;
}

.search-box form {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 18px;
}

.search-box input,
.search-box select {
    padding: 14px;
    border-radius: 10px;
    border: 1px solid #d1d5db;
    font-size: 1rem;
    transition: 0.2s;
}

.search-box input:focus,
.search-box select:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37,99,235,0.15);
}

.search-box button {
    grid-column: span 2;
    padding: 14px;
    background: linear-gradient(135deg, #2563eb, #1e40af);
    color: white;
    border: none;
    border-radius: 12px;
    font-size: 1rem;
    font-weight: 700;
    cursor: pointer;
}

.search-box button:hover {
    opacity: 0.9;
}

/* ================= TABLE ================= */
.books-table {
    background: white;
    border-radius: 18px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.08);
    overflow: hidden;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background: #1e40af;
    color: white;
    padding: 18px;
    font-size: 0.95rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

td {
    padding: 18px;
    border-bottom: 1px solid #e5e7eb;
    font-size: 0.95rem;
}

tr:hover {
    background: #f9fafb;
}

/* ================= BADGES ================= */
.badge {
    padding: 6px 14px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 0.85rem;
}

.badge-success { background: #dcfce7; color: #166534; }
.badge-warning { background: #fef3c7; color: #92400e; }
.badge-danger  { background: #fee2e2; color: #991b1b; }

/* ================= BUTTONS ================= */
.btn {
    padding: 8px 14px;
    border-radius: 10px;
    border: none;
    font-weight: 700;
    cursor: pointer;
    font-size: 0.85rem;
}

.btn-primary {
    background: #2563eb;
    color: white;
}

.btn-primary:hover {
    background: #1e40af;
}

.btn-danger {
    background: #ef4444;
    color: white;
}

.btn-danger:hover {
    background: #b91c1c;
}

/* ================= MODAL ================= */
.modal {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.6);
    display: none;
    align-items: center;
    justify-content: center;
}

.modal.active {
    display: flex;
}

.modal-content {
    background: white;
    padding: 35px;
    border-radius: 18px;
    width: 100%;
    max-width: 650px;
    box-shadow: 0 20px 50px rgba(0,0,0,0.3);
}

/* ================= FORM ================= */
.form-group label {
    font-weight: 700;
    margin-bottom: 6px;
    display: block;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px;
    border-radius: 10px;
    border: 1px solid #d1d5db;
}

/* ================= RESPONSIVE ================= */
@media (max-width: 768px) {
    .navbar-menu {
        display: none;
    }
}


</style>
</head>

<body>

<nav class="navbar">
    <div class="navbar-brand">📚 Bookstore Admin</div>
    <div class="navbar-menu">
        <a href="admin-dashboard.php"class="active">Dashboard</a>
        <a href="admin-add-book.php">Add Book</a>
        <a href="admin-manage-books.php" >Manage Books</a>
        <a href="admin-orders.php">Orders</a>
        <a href="admin-reports.php">Reports</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>


<div class="container">

<!-- INVENTORY HEALTH -->
<div class="section">
    <h2>📦 Inventory Health Monitor</h2>
    <div class="grid-3">
        <div class="box red">Critical Stock<br><strong><?php echo $critical_stock; ?></strong></div>
        <div class="box orange">Warning Stock<br><strong><?php echo $warning_stock; ?></strong></div>
        <div class="box green">Safe Stock<br><strong><?php echo $safe_stock; ?></strong></div>
    </div>
</div>

<!-- ORDER FLOW -->
<div class="section">
    <h2>🚚 Order Flow Status</h2>
    <div class="grid-3">
        <div class="box blue">Pending Publisher Orders<br><strong><?php echo $pending_orders; ?></strong></div>
        <div class="box purple">Customer Orders Today<br><strong><?php echo $confirmed_today; ?></strong></div>
    </div>
</div>

<!-- BUSINESS SIGNALS -->
<div class="section">
    <h2>💰 Business Signals</h2>
    <div class="grid-3">
        <div class="box green">Revenue Today<br><strong><?php echo number_format($revenue_today,2); ?> EGP</strong></div>
        <div class="box blue">Revenue (Last 7 Days)<br><strong><?php echo number_format($revenue_week,2); ?> EGP</strong></div>
    </div>
</div>

<!-- ACTIVITY FEED -->
<div class="section">
    <h2>🧾 System Activity Feed</h2>
    <ul>
        <?php foreach ($activity as $a): ?>
            <li><?php echo htmlspecialchars($a); ?></li>
        <?php endforeach; ?>
    </ul>
</div>

<!-- ACTION CENTER -->
<div class="section actions">
    <h2>⚡ Admin Action Center</h2>
    <a href="admin-manage-books.php">📝 Review Inventory</a>
    <a href="admin-orders.php">📦 Confirm Publisher Orders</a>
    <a href="admin-reports.php">📊 View Sales Reports</a>
</div>

</div>

</body>
</html>
