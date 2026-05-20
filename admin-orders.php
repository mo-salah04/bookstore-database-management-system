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

$success_message = "";
$error_message = "";

// --- Handle Order Confirmation ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $order_id = (int)$_POST['order_id'];

    if ($_POST['action'] === 'confirm') {
        try {
            // Call stored procedure to confirm order
            $stmt = $conn->prepare("CALL sp_Admin_Confirm_Order(?)");
            $stmt->bind_param("i", $order_id);

            if ($stmt->execute()) {
                $success_message = "Order #$order_id confirmed successfully! Stock has been updated.";
            } else {
                $error_message = "Error confirming order.";
            }
            $stmt->close();
        } catch (Exception $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'cancel') {
        $sql = "UPDATE Library_Books_order SET Order_status = 'Canceled' WHERE Books_Order_ID = ? AND Order_status = 'Pending'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $order_id);

        if ($stmt->execute()) {
            $success_message = "Order #$order_id canceled successfully.";
        } else {
            $error_message = "Error canceling order.";
        }
        $stmt->close();
    }
}

// --- Get Statistics ---
$sql_pending = "SELECT COUNT(*) as total FROM Library_Books_order WHERE Order_status = 'Pending'";
$result = $conn->query($sql_pending);
$pending_count = $result->fetch_assoc()['total'];

$sql_confirmed = "SELECT COUNT(*) as total FROM Library_Books_order WHERE Order_status = 'Confirmed'";
$result = $conn->query($sql_confirmed);
$confirmed_count = $result->fetch_assoc()['total'];

$sql_canceled = "SELECT COUNT(*) as total FROM Library_Books_order WHERE Order_status = 'Canceled'";
$result = $conn->query($sql_canceled);
$canceled_count = $result->fetch_assoc()['total'];

// --- Fetch Pending Orders ---
$sql_orders = "
    SELECT 
        lo.Books_Order_ID,
        lo.ISBN,
        lo.Quantity,
        lo.Order_Date,
        lo.Order_status,
        b.Book_Title,
        b.Book_Quantity as Current_Stock,
        p.Publisher_Name
    FROM Library_Books_order lo
    JOIN Book b ON lo.ISBN = b.ISBN
    JOIN Publishers p ON lo.Publisher_ID = p.Publisher_ID
    WHERE lo.Order_status = 'Pending'
    ORDER BY lo.Order_Date DESC
";
$pending_orders = [];
$result = $conn->query($sql_orders);
while ($row = $result->fetch_assoc()) {
    $pending_orders[] = $row;
}

// --- Fetch Recent Confirmed Orders ---
$sql_confirmed_orders = "
    SELECT 
        lo.Books_Order_ID,
        lo.ISBN,
        lo.Quantity,
        lo.Order_Date,
        b.Book_Title,
        p.Publisher_Name
    FROM Library_Books_order lo
    JOIN Book b ON lo.ISBN = b.ISBN
    JOIN Publishers p ON lo.Publisher_ID = p.Publisher_ID
    WHERE lo.Order_status = 'Confirmed'
    ORDER BY lo.Order_Date DESC
    LIMIT 5
";
$confirmed_orders = [];
$result = $conn->query($sql_confirmed_orders);
while ($row = $result->fetch_assoc()) {
    $confirmed_orders[] = $row;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publisher Orders - Admin Panel</title>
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

.navbar-menu {
    display: flex;
    gap: 10px;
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

/* ================= STATS ================= */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 35px;
}

.stat-card {
    background: white;
    padding: 28px;
    border-radius: 16px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.08);
    text-align: center;
}

.stat-number {
    font-size: 2.6rem;
    font-weight: 800;
    color: #2563eb;
}

.stat-label {
    margin-top: 6px;
    color: #6b7280;
    font-weight: 600;
}

/* ================= SECTION TITLE ================= */
.section-title {
    font-size: 1.7rem;
    color: #1e40af;
    margin: 40px 0 20px;
}

/* ================= ORDER CARD ================= */
.order-card {
    background: white;
    border-radius: 18px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.08);
    padding: 28px;
    margin-bottom: 20px;
}

.order-header {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr;
    gap: 20px;
    border-bottom: 1px solid #e5e7eb;
    padding-bottom: 20px;
}

.order-detail {
    font-size: 0.95rem;
    color: #6b7280;
    margin-top: 4px;
}

/* ================= BUTTONS ================= */
.btn {
    padding: 10px 16px;
    border-radius: 10px;
    border: none;
    font-weight: 700;
    font-size: 0.9rem;
    cursor: pointer;
}

.btn-success {
    background: #10b981;
    color: white;
}

.btn-success:hover {
    background: #059669;
}

.btn-danger {
    background: #ef4444;
    color: white;
}

.btn-danger:hover {
    background: #b91c1c;
}

/* ================= EMPTY STATE ================= */
.empty-orders {
    background: white;
    border-radius: 18px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.08);
    padding: 60px;
    text-align: center;
}

.empty-orders-icon {
    font-size: 4rem;
    margin-bottom: 15px;
}

/* ================= RESPONSIVE ================= */
@media (max-width: 900px) {
    .navbar-menu {
        display: none;
    }

    .order-header {
        grid-template-columns: 1fr;
    }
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
            <a href="admin-orders.php" class="active">Orders</a>
            <a href="admin-reports.php">Reports</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>📦 Publisher Orders Management</h1>
            <p>Confirm or cancel replenishment orders from publishers</p>
        </div>

        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <strong>✓ Success!</strong> <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="alert alert-error">
                <strong>✗ Error!</strong> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $pending_count; ?></div>
                <div class="stat-label">Pending Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $confirmed_count; ?></div>
                <div class="stat-label">Confirmed Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $canceled_count; ?></div>
                <div class="stat-label">Canceled Orders</div>
            </div>
        </div>

        <h2 class="section-title">⏳ Pending Orders - Awaiting Confirmation</h2>

        <?php if (count($pending_orders) > 0): ?>
            <?php foreach ($pending_orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <h3>Order #<?php echo $order['Books_Order_ID']; ?></h3>
                            <div class="order-detail"><strong>Book:</strong> <?php echo htmlspecialchars($order['Book_Title']); ?></div>
                            <div class="order-detail"><strong>ISBN:</strong> <?php echo htmlspecialchars($order['ISBN']); ?></div>
                            <div class="order-detail"><strong>Publisher:</strong> <?php echo htmlspecialchars($order['Publisher_Name']); ?></div>
                        </div>
                        <div>
                            <div class="order-detail"><strong>Order Quantity:</strong></div>
                            <div style="font-size: 1.5em; color: #2a5298; font-weight: bold;"><?php echo $order['Quantity']; ?> units</div>
                        </div>
                        <div>
                            <div class="order-detail"><strong>Current Stock:</strong></div>
                            <div style="font-size: 1.5em; color: #dc3545; font-weight: bold;"><?php echo $order['Current_Stock']; ?> units</div>
                            <div class="order-detail">Date: <?php echo date('M j, Y', strtotime($order['Order_Date'])); ?></div>
                        </div>
                        <div class="order-actions">
                            <form method="POST" action="admin-orders.php" style="margin: 0;" onsubmit="return confirm('Confirm this order? Stock will be updated.');">
                                <input type="hidden" name="action" value="confirm">
                                <input type="hidden" name="order_id" value="<?php echo $order['Books_Order_ID']; ?>">
                                <button type="submit" class="btn btn-success">✓ Confirm</button>
                            </form>
                            <form method="POST" action="admin-orders.php" style="margin: 0;" onsubmit="return confirm('Cancel this order?');">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="order_id" value="<?php echo $order['Books_Order_ID']; ?>">
                                <button type="submit" class="btn btn-danger">✗ Cancel</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-orders">
                <div class="empty-orders-icon">✅</div>
                <h3>No Pending Orders</h3>
                <p style="color: #666; margin-top: 10px;">All orders have been processed!</p>
            </div>
        <?php endif; ?>

        <h2 class="section-title">✅ Recently Confirmed Orders</h2>

        <?php if (count($confirmed_orders) > 0): ?>
            <?php foreach ($confirmed_orders as $order): ?>
                <div class="order-card">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <h3 style="color: #28a745;">Order #<?php echo $order['Books_Order_ID']; ?> - Confirmed</h3>
                            <div class="order-detail"><strong>Book:</strong> <?php echo htmlspecialchars($order['Book_Title']); ?></div>
                            <div class="order-detail"><strong>Publisher:</strong> <?php echo htmlspecialchars($order['Publisher_Name']); ?></div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 1.3em; color: #28a745; font-weight: bold;"><?php echo $order['Quantity']; ?> units received</div>
                            <div class="order-detail">Date: <?php echo date('M j, Y', strtotime($order['Order_Date'])); ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-orders">
                <div class="empty-orders-icon">📦</div>
                <h3>No Confirmed Orders Yet</h3>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>