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

$report_data = null;
$report_type = "";

// --- Handle Report Generation ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['report_type'])) {
    $report_type = $_POST['report_type'];

    switch ($report_type) {
        case 'previous-month':
            // A) Total Sales - Previous Month
            $sql = "SELECT 
                        COUNT(*) as total_orders,
                        COALESCE(SUM(Customer_Order_Total_Price), 0) as total_revenue,
                        COALESCE(SUM(oi.Quantity_of_item_for_an_order), 0) as books_sold
                    FROM Customers_Orders co
                    LEFT JOIN Order_items oi ON co.Customers_Order_ID = oi.Customers_Order_ID
                    WHERE co.Customer_Order_Date >= DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-01'), INTERVAL 1 MONTH)
                      AND co.Customer_Order_Date < DATE_FORMAT(NOW(), '%Y-%m-01')";
            $result = $conn->query($sql);
            $report_data = $result->fetch_assoc();
            $report_data['average_order'] = $report_data['total_orders'] > 0 ? $report_data['total_revenue'] / $report_data['total_orders'] : 0;
            break;

        case 'specific-date':
            // B) Total Sales - Specific Date
            $date = $_POST['specific_date'];
            $sql = "SELECT 
                        COUNT(*) as total_orders,
                        COALESCE(SUM(Customer_Order_Total_Price), 0) as total_revenue,
                        COALESCE(SUM(oi.Quantity_of_item_for_an_order), 0) as books_sold
                    FROM Customers_Orders co
                    LEFT JOIN Order_items oi ON co.Customers_Order_ID = oi.Customers_Order_ID
                    WHERE DATE(co.Customer_Order_Date) = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $date);
            $stmt->execute();
            $result = $stmt->get_result();
            $report_data = $result->fetch_assoc();
            $report_data['date'] = $date;
            $stmt->close();
            break;

        case 'top-customers':
            // C) Top 5 Customers (Last 3 Months)
            $sql = "SELECT 
                        c.Customer_Username,
                        c.Customer_Email,
                        c.Customer_FN,
                        c.Customer_LN,
                        COUNT(co.Customers_Order_ID) as total_orders,
                        SUM(co.Customer_Order_Total_Price) as total_spent
                    FROM Customers_Orders co
                    JOIN Customer c ON co.Customer_Email = c.Customer_Email
                    WHERE co.Customer_Order_Date >= DATE_SUB(NOW(), INTERVAL 3 MONTH)
                    GROUP BY c.Customer_Email
                    ORDER BY total_spent DESC
                    LIMIT 5";
            $result = $conn->query($sql);
            $report_data = [];
            while ($row = $result->fetch_assoc()) {
                $report_data[] = $row;
            }
            break;

        case 'top-books':
            // D) Top 10 Selling Books (Last 3 Months)
            $sql = "SELECT 
                        b.ISBN,
                        b.Book_Title,
                        b.Category,
                        SUM(oi.Quantity_of_item_for_an_order) as total_copies_sold,
                        SUM(oi.Quantity_of_item_for_an_order * oi.Unit_price) as revenue
                    FROM Order_items oi
                    JOIN Customers_Orders co ON oi.Customers_Order_ID = co.Customers_Order_ID
                    JOIN Book b ON oi.ISBN = b.ISBN
                    WHERE co.Customer_Order_Date >= DATE_SUB(NOW(), INTERVAL 3 MONTH)
                    GROUP BY b.ISBN
                    ORDER BY total_copies_sold DESC
                    LIMIT 10";
            $result = $conn->query($sql);
            $report_data = [];
            while ($row = $result->fetch_assoc()) {
                $report_data[] = $row;
            }
            break;

        case 'book-orders':
            // E) Total Number of Times a Specific Book Has Been Ordered (Replenishment)
            $isbn = $_POST['book_isbn'];
            $sql = "SELECT 
                        b.Book_Title,
                        b.ISBN,
                        COUNT(*) as times_restocked,
                        SUM(lo.Quantity) as total_quantity_ordered
                    FROM Library_Books_order lo
                    JOIN Book b ON lo.ISBN = b.ISBN
                    WHERE lo.ISBN = ?
                    GROUP BY b.ISBN";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $isbn);
            $stmt->execute();
            $result = $stmt->get_result();
            $report_data = $result->fetch_assoc();
            $stmt->close();
            break;
    }
}

// --- Get Books for Dropdown ---
$books = [];
$sql_books = "SELECT ISBN, Book_Title FROM Book ORDER BY Book_Title";
$result = $conn->query($sql_books);
while ($row = $result->fetch_assoc()) {
    $books[] = $row;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Admin Panel</title>
    <style>
        /* ================= RESET ================= */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html, body {
    width: 100%;
    margin: 0;
    padding: 0;
}

/* ================= BODY ================= */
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
    color: #ffffff;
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

/* ================= PAGE HEADER ================= */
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

/* ================= CARDS ================= */
.card {
    background: white;
    padding: 35px;
    border-radius: 16px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.08);
    margin-bottom: 30px;
}

.card-title {
    font-size: 1.8rem;
    color: #1e40af;
    margin-bottom: 20px;
    padding-bottom: 12px;
    border-bottom: 2px solid #e5e7eb;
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

/* ================= FORMS ================= */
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

/* ================= BUTTONS ================= */
.btn {
    padding: 12px 18px;
    border-radius: 10px;
    border: none;
    font-weight: 700;
    cursor: pointer;
}

.btn-primary {
    background: #2563eb;
    color: white;
}

.btn-primary:hover {
    background: #1e40af;
}

/* ================= TABLE ================= */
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
}

td {
    padding: 18px;
    border-bottom: 1px solid #e5e7eb;
}

tr:hover {
    background: #f9fafb;
}

/* ================= BADGES ================= */
.rank-badge {
    padding: 6px 14px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 0.85rem;
}

.gold { background: #ffd700; color: #333; }
.silver { background: #c0c0c0; color: #333; }
.bronze { background: #cd7f32; color: white; }

/* ================= RESPONSIVE ================= */
@media (max-width: 768px) {
    .navbar-menu {
        display: none;
    }
}
/* ===== REPORT RESULT IMPROVEMENTS ===== */

.report-book-info {
    margin-bottom: 25px;
}

.report-book-info h3 {
    font-size: 1.6rem;
    color: #1e40af;
    margin-bottom: 8px;
}

.report-book-info p {
    color: #6b7280;
    font-weight: 600;
}

.report-metrics {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
}

.metric-card {
    background: #f9fafb;
    border-radius: 14px;
    padding: 22px;
    text-align: center;
    box-shadow: inset 0 0 0 1px #e5e7eb;
}

.metric-value {
    font-size: 2.4rem;
    font-weight: 800;
    color: #1e40af;
    margin-bottom: 6px;
}

.metric-label {
    font-size: 0.95rem;
    font-weight: 600;
    color: #6b7280;
}

/* =======================
   REPORT FIX – CLEAN UI
   ======================= */

/* Fix body spacing completely */
html, body {
    margin: 0;
    padding: 0;
}

/* Report container */
.report-result {
    background: #f8fafc;
    border-radius: 12px;
    padding: 25px;
    border-left: 6px solid #2a5298;
}

/* Summary grid (numbers) */
.report-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

/* Individual metric box */
.summary-box {
    background: white;
    border-radius: 12px;
    padding: 25px 20px;
    text-align: center;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    transition: transform 0.2s;
}

.summary-box:hover {
    transform: translateY(-4px);
}

/* Big number */
.summary-box h3 {
    font-size: 2.4rem;
    font-weight: 800;
    color: #2a5298;
    margin-bottom: 6px;
}

/* Label */
.summary-box p {
    font-size: 1rem;
    color: #555;
    font-weight: 600;
}

/* Report title inside card */
.card-title {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 1.6rem;
    font-weight: 800;
    color: #2a5298;
    margin-bottom: 20px;
}

/* Report meta text */
.report-result p {
    margin-top: 15px;
    color: #666;
    font-size: 0.95rem;
}

/* Tables inside reports */
.table-container {
    margin-top: 25px;
}

table {
    width: 100%;
    border-collapse: collapse;
    border-radius: 10px;
    overflow: hidden;
}

thead th {
    background: #2a5298;
    color: white;
    padding: 14px;
    font-weight: 700;
}

tbody td {
    padding: 14px;
    border-bottom: 1px solid #e5e7eb;
}

tbody tr:hover {
    background: #f1f5f9;
}

/* Rank badges */
.rank-badge {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    font-weight: 800;
    color: white;
}

.gold { background: #facc15; color: #111; }
.silver { background: #9ca3af; }
.bronze { background: #d97706; }

/* Book title in replenishment report */
.report-result h3 {
    font-size: 1.4rem;
    font-weight: 700;
    color: #2a5298;
}
.btn-primary {
    margin-top: 15px;
}



    </style>
</head>

<body>
    <nav class="navbar">
        <div class="navbar-brand">📚 Bookstore Admin</div>
        <div class="navbar-menu">
            <a href="admin-dashboard.php">Dashboard</a>
            <a href="admin-add-book.php">Add Book</a>
            <a href="admin-manage-books.php">Manage Books</a>
            <a href="admin-orders.php">Orders</a>
            <a href="admin-reports.php" class="active">Reports</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>📊 Sales Reports & Analytics</h1>
            <p>Generate comprehensive reports on sales, customers, and books</p>
        </div>

        <div class="card">
            <div class="card-title">Generate Report</div>
            <form method="POST" action="admin-reports.php">
                <div class="form-group">
                    <label>Select Report Type</label>
                    <select name="report_type" id="reportType" onchange="toggleInputs()" required>
                        <option value="">-- Select Report --</option>
                        <option value="previous-month">Total Sales - Previous Month</option>
                        <option value="specific-date">Total Sales - Specific Date</option>
                        <option value="top-customers">Top 5 Customers (Last 3 Months)</option>
                        <option value="top-books">Top 10 Selling Books (Last 3 Months)</option>
                        <option value="book-orders">Order Count for Specific Book (Replenishment)</option>
                    </select>
                </div>

                <div class="form-group" id="dateInput" style="display: none;">
                    <label>Select Date</label>
                    <input type="date" name="specific_date">
                </div>

                <div class="form-group" id="bookInput" style="display: none;">
                    <label>Select Book</label>
                    <select name="book_isbn">
                        <option value="">-- Select Book --</option>
                        <?php foreach ($books as $book): ?>
                            <option value="<?php echo htmlspecialchars($book['ISBN']); ?>">
                                <?php echo htmlspecialchars($book['ISBN'] . ' - ' . $book['Book_Title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">📈 Generate Report</button>
            </form>
        </div>

        <?php if ($report_data !== null): ?>

            <?php if ($report_type === 'previous-month'): ?>
                <div class="card">
                    <div class="card-title">💰 Report: Total Sales - Previous Month</div>
                    <div class="report-result">
                        <div class="report-summary">
                            <div class="summary-box">
                                <h3><?php echo $report_data['total_orders']; ?></h3>
                                <p>Total Orders</p>
                            </div>
                            <div class="summary-box">
                                <h3><?php echo $report_data['books_sold']; ?></h3>
                                <p>Books Sold</p>
                            </div>
                            <div class="summary-box">
                                <h3><?php echo number_format($report_data['total_revenue'], 2); ?> EGP</h3>
                                <p>Total Revenue</p>
                            </div>
                            <div class="summary-box">
                                <h3><?php echo number_format($report_data['average_order'], 2); ?> EGP</h3>
                                <p>Average Order Value</p>
                            </div>
                        </div>
                        <p style="color: #666;">
                            <strong>Generated:</strong> <?php echo date('F j, Y \a\t g:i A'); ?>
                        </p>
                    </div>
                </div>

            <?php elseif ($report_type === 'specific-date'): ?>
                <div class="card">
                    <div class="card-title">💰 Report: Total Sales - <?php echo date('F j, Y', strtotime($report_data['date'])); ?></div>
                    <div class="report-result">
                        <div class="report-summary">
                            <div class="summary-box">
                                <h3><?php echo $report_data['total_orders']; ?></h3>
                                <p>Total Orders</p>
                            </div>
                            <div class="summary-box">
                                <h3><?php echo $report_data['books_sold']; ?></h3>
                                <p>Books Sold</p>
                            </div>
                            <div class="summary-box">
                                <h3><?php echo number_format($report_data['total_revenue'], 2); ?> EGP</h3>
                                <p>Total Revenue</p>
                            </div>
                        </div>
                    </div>
                </div>

            <?php elseif ($report_type === 'top-customers'): ?>
                <div class="card">
                    <div class="card-title">📊 Report: Top 5 Customers (Last 3 Months)</div>
                    <?php if (count($report_data) > 0): ?>
                        <?php
                        $total_revenue = array_sum(array_column($report_data, 'total_spent'));
                        $avg_per_customer = $total_revenue / count($report_data);
                        ?>
                        <div class="report-summary">
                            <div class="summary-box">
                                <h3><?php echo count($report_data); ?></h3>
                                <p>Total Customers</p>
                            </div>
                            <div class="summary-box">
                                <h3><?php echo number_format($total_revenue, 2); ?> EGP</h3>
                                <p>Total Revenue</p>
                            </div>
                            <div class="summary-box">
                                <h3><?php echo number_format($avg_per_customer, 2); ?> EGP</h3>
                                <p>Average per Customer</p>
                            </div>
                        </div>
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th>Customer Name</th>
                                        <th>Email</th>
                                        <th>Total Orders</th>
                                        <th>Total Amount (EGP)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $rank = 1;
                                    $badge_classes = ['gold', 'silver', 'bronze'];
                                    foreach ($report_data as $customer):
                                    ?>
                                        <tr>
                                            <td>
                                                <span class="rank-badge <?php echo $rank <= 3 ? $badge_classes[$rank - 1] : ''; ?>">
                                                    <?php echo $rank; ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($customer['Customer_FN'] . ' ' . $customer['Customer_LN']); ?></td>
                                            <td><?php echo htmlspecialchars($customer['Customer_Email']); ?></td>
                                            <td><?php echo $customer['total_orders']; ?></td>
                                            <td><?php echo number_format($customer['total_spent'], 2); ?></td>
                                        </tr>
                                    <?php
                                        $rank++;
                                    endforeach;
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p>No customer data available for the last 3 months.</p>
                    <?php endif; ?>
                </div>

            <?php elseif ($report_type === 'top-books'): ?>
                <div class="card">
                    <div class="card-title">📚 Report: Top 10 Selling Books (Last 3 Months)</div>
                    <?php if (count($report_data) > 0): ?>
                        <?php
                        $total_copies = array_sum(array_column($report_data, 'total_copies_sold'));
                        $total_revenue = array_sum(array_column($report_data, 'revenue'));
                        $avg_copies = $total_copies / count($report_data);
                        ?>
                        <div class="report-summary">
                            <div class="summary-box">
                                <h3><?php echo $total_copies; ?></h3>
                                <p>Total Copies Sold</p>
                            </div>
                            <div class="summary-box">
                                <h3><?php echo number_format($total_revenue, 2); ?> EGP</h3>
                                <p>Total Revenue</p>
                            </div>
                            <div class="summary-box">
                                <h3><?php echo number_format($avg_copies, 1); ?></h3>
                                <p>Avg Copies per Book</p>
                            </div>
                        </div>
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th>ISBN</th>
                                        <th>Book Title</th>
                                        <th>Category</th>
                                        <th>Copies Sold</th>
                                        <th>Revenue (EGP)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $rank = 1;
                                    $badge_classes = ['gold', 'silver', 'bronze'];
                                    foreach ($report_data as $book):
                                    ?>
                                        <tr>
                                            <td>
                                                <span class="rank-badge <?php echo $rank <= 3 ? $badge_classes[$rank - 1] : ''; ?>">
                                                    <?php echo $rank; ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($book['ISBN']); ?></td>
                                            <td><?php echo htmlspecialchars($book['Book_Title']); ?></td>
                                            <td><?php echo htmlspecialchars($book['Category']); ?></td>
                                            <td><?php echo $book['total_copies_sold']; ?></td>
                                            <td><?php echo number_format($book['revenue'], 2); ?></td>
                                        </tr>
                                    <?php
                                        $rank++;
                                    endforeach;
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p>No sales data available for the last 3 months.</p>
                    <?php endif; ?>
                </div>

            <?php elseif ($report_type === 'book-orders' && $report_data): ?>
                <div class="card">
                    <div class="card-title">📦 Report: Replenishment Orders for Book</div>
                    <div class="report-result">

<div class="report-book-info">
    <h3><?php echo htmlspecialchars($report_data['Book_Title']); ?></h3>
    <p>ISBN: <?php echo htmlspecialchars($report_data['ISBN']); ?></p>
</div>

<div class="report-metrics">
    <div class="metric-card">
        <div class="metric-value">
            <?php echo $report_data['times_restocked']; ?>
        </div>
        <div class="metric-label">
            Times Restocked
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-value">
            <?php echo $report_data['total_quantity_ordered']; ?>
        </div>
        <div class="metric-label">
            Total Units Ordered
        </div>
    </div>
</div>

</div>

                </div>
            <?php elseif ($report_type === 'book-orders'): ?>
                <div class="card">
                    <div class="card-title">📦 Report: Replenishment Orders for Book</div>
                    <p>No replenishment orders found for this book.</p>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>

    <script>
        function toggleInputs() {
            const reportType = document.getElementById('reportType').value;
            const dateInput = document.getElementById('dateInput');
            const bookInput = document.getElementById('bookInput');

            dateInput.style.display = reportType === 'specific-date' ? 'block' : 'none';
            bookInput.style.display = reportType === 'book-orders' ? 'block' : 'none';
        }
    </script>
</body>

</html>