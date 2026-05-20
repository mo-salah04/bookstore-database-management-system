<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION["email"])) {
    header("Location: login.html");
    exit();
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "bookstore_db";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$customer_email = $_SESSION["email"];

// --- Fetch Order Statistics ---
$sql_stats = "
    SELECT 
        COUNT(*) as total_orders,
        COALESCE(SUM(Customer_Order_Total_Price), 0) as total_spent,
        COALESCE(SUM(oi.Quantity_of_item_for_an_order), 0) as total_books
    FROM Customers_Orders co
    LEFT JOIN Order_items oi ON co.Customers_Order_ID = oi.Customers_Order_ID
    WHERE co.Customer_Email = ?
";
$stmt = $conn->prepare($sql_stats);
$stmt->bind_param("s", $customer_email);
$stmt->execute();
$result = $stmt->get_result();
$stats = $result->fetch_assoc();
$stmt->close();

// --- Fetch All Orders with Items ---
$sql_orders = "
    SELECT 
        co.Customers_Order_ID,
        co.Customer_Order_Date,
        co.Customer_Order_Total_Price
    FROM Customers_Orders co
    WHERE co.Customer_Email = ?
    ORDER BY co.Customer_Order_Date DESC
";

$orders = [];
$stmt = $conn->prepare($sql_orders);
$stmt->bind_param("s", $customer_email);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}
$stmt->close();

// --- Fetch Order Items for Each Order ---
foreach ($orders as &$order) {
    $sql_items = "
        SELECT 
            oi.ISBN,
            oi.Quantity_of_item_for_an_order,
            oi.Unit_price,
            b.Book_Title
        FROM Order_items oi
        JOIN Book b ON oi.ISBN = b.ISBN
        WHERE oi.Customers_Order_ID = ?
        ORDER BY b.Book_Title
    ";

    $stmt = $conn->prepare($sql_items);
    $stmt->bind_param("i", $order['Customers_Order_ID']);
    $stmt->execute();
    $result = $stmt->get_result();

    $order['items'] = [];
    while ($item = $result->fetch_assoc()) {
        $order['items'][] = $item;
    }
    $stmt->close();
}

// Get cart count for badge
$cart_count = 0;
$cart_sql = "SELECT SUM(Item_Book_Quantity) as total FROM Cart_Item WHERE Customer_Email = ?";
$stmt_cart = $conn->prepare($cart_sql);
$stmt_cart->bind_param("s", $customer_email);
$stmt_cart->execute();
$cart_result = $stmt_cart->get_result();
$cart_data = $cart_result->fetch_assoc();
$cart_count = $cart_data['total'] ?? 0;
$stmt_cart->close();

$conn->close();

// Helper function to determine order status based on date
function getOrderStatus($order_date)
{
    $date = new DateTime($order_date);
    $now = new DateTime();
    $diff = $now->diff($date);
    $days = $diff->days;

    if ($days < 2) {
        return ['status' => 'Processing', 'class' => 'status-processing', 'icon' => '🔄'];
    } elseif ($days < 7) {
        return ['status' => 'Shipped', 'class' => 'status-shipped', 'icon' => '🚚'];
    } else {
        return ['status' => 'Delivered', 'class' => 'status-completed', 'icon' => '✅'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Bookstore</title>
    <style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: "Inter", "Segoe UI", sans-serif;
    background: #f4f6fb;
    color: #1f2937;
    min-height: 100vh;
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

.navbar-menu {
    display: flex;
    gap: 16px;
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

.cart-badge {
    background: #ef4444;
    color: white;
    padding: 3px 9px;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 700;
    margin-left: 6px;
}

/* ================= CONTAINER ================= */
.container {
    max-width: 1400px;
    margin: 40px auto;
    padding: 0 25px;
}

/* ================= HEADER ================= */
.page-header {
    background: white;
    padding: 35px;
    border-radius: 18px;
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

/* ================= STATS ================= */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 22px;
    margin-bottom: 35px;
}

.stat-card {
    background: white;
    padding: 28px;
    border-radius: 18px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.08);
    text-align: center;
}

.stat-number {
    font-size: 2.4rem;
    font-weight: 800;
    color: #2563eb;
}

.stat-label {
    margin-top: 6px;
    color: #6b7280;
    font-weight: 600;
}

/* ================= ORDER CARD ================= */
.order-card {
    background: white;
    border-radius: 18px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.08);
    padding: 30px;
    margin-bottom: 25px;
    transition: 0.3s;
}

.order-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 18px 40px rgba(0,0,0,0.12);
}

/* ================= ORDER HEADER ================= */
.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-bottom: 18px;
    border-bottom: 1px solid #e5e7eb;
    margin-bottom: 22px;
}

.order-info h3 {
    font-size: 1.3rem;
    color: #1e40af;
}

.order-date {
    margin-top: 4px;
    color: #6b7280;
    font-size: 0.9rem;
}

/* ================= STATUS ================= */
.order-status {
    padding: 8px 18px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 0.85rem;
}

.status-processing {
    background: #fef3c7;
    color: #92400e;
}

.status-shipped {
    background: #e0f2fe;
    color: #075985;
}

.status-completed {
    background: #dcfce7;
    color: #166534;
}

/* ================= ORDER ITEMS ================= */
.order-items {
    margin: 22px 0;
}

.order-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f9fafb;
    border-radius: 14px;
    padding: 14px 18px;
    margin-bottom: 12px;
}

.item-details {
    flex: 1;
}

.item-name {
    font-weight: 700;
    color: #1f2937;
}

.item-isbn {
    font-size: 0.85rem;
    color: #6b7280;
}

.item-qty {
    font-weight: 600;
    color: #4b5563;
    margin: 0 18px;
}

.item-price {
    font-weight: 800;
    color: #059669;
}

/* ================= FOOTER ================= */
.order-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 18px;
    border-top: 1px solid #e5e7eb;
    margin-top: 20px;
}

.order-total {
    font-size: 1.35rem;
    font-weight: 800;
    color: #059669;
}

.order-actions {
    display: flex;
    gap: 12px;
}

/* ================= BUTTONS ================= */
.btn {
    padding: 12px 22px;
    border-radius: 12px;
    border: none;
    font-weight: 700;
    cursor: pointer;
    font-size: 0.95rem;
    transition: 0.25s;
}

.btn-primary {
    background: linear-gradient(135deg, #2563eb, #1e40af);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-2px);
    opacity: 0.95;
}

/* ================= EMPTY ================= */
.empty-orders {
    background: white;
    border-radius: 18px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.08);
    text-align: center;
    padding: 70px 25px;
}

.empty-orders-icon {
    font-size: 5rem;
    margin-bottom: 20px;
}

/* ================= RESPONSIVE ================= */
@media (max-width: 768px) {
    .navbar-menu {
        display: none;
    }

    .order-header,
    .order-footer {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }

    .order-item {
        flex-direction: column;
        text-align: center;
        gap: 8px;
    }
}

    </style>
</head>

<body>
    <nav class="navbar">
        <div class="navbar-brand">📚 Bookstore</div>
        <div class="navbar-menu">
            <a href="customer-search.php">Search Books</a>
            <a href="customer-cart.php">🛒 Cart
                <?php if ($cart_count > 0): ?>
                    <span class="cart-badge"><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="customer-orders.php" class="active">My Orders</a>
            <a href="customer-profile.php">Profile</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>📦 My Orders</h1>
            <p>View and track your order history</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_orders']; ?></div>
                <div class="stat-label">Total Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($stats['total_spent'], 2); ?> EGP</div>
                <div class="stat-label">Total Spent</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_books']; ?></div>
                <div class="stat-label">Books Purchased</div>
            </div>
        </div>

        <?php if (count($orders) > 0): ?>
            <?php foreach ($orders as $order): ?>
                <?php $status = getOrderStatus($order['Customer_Order_Date']); ?>
                <div class="order-card">
                    <div class="order-header">
                        <div class="order-info">
                            <h3>Order #<?php echo $order['Customers_Order_ID']; ?></h3>
                            <div class="order-date">
                                📅 Placed on: <?php echo date('F j, Y \a\t g:i A', strtotime($order['Customer_Order_Date'])); ?>
                            </div>
                        </div>
                        <div class="order-status <?php echo $status['class']; ?>">
                            <?php echo $status['icon'] . ' ' . $status['status']; ?>
                        </div>
                    </div>

                    <div class="order-items">
                        <?php foreach ($order['items'] as $item): ?>
                            <div class="order-item">
                                <div class="item-details">
                                    <div class="item-name"><?php echo htmlspecialchars($item['Book_Title']); ?></div>
                                    <div class="item-isbn">ISBN: <?php echo htmlspecialchars($item['ISBN']); ?></div>
                                </div>
                                <div class="item-qty">Qty: <?php echo $item['Quantity_of_item_for_an_order']; ?></div>
                                <div class="item-price">
                                    <?php echo number_format($item['Unit_price'] * $item['Quantity_of_item_for_an_order'], 2); ?> EGP
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="order-footer">
                        <div class="order-total">
                            Total: <?php echo number_format($order['Customer_Order_Total_Price'], 2); ?> EGP
                        </div>
                        <div class="order-actions">
                            <?php if ($status['status'] === 'Delivered'): ?>
                                <button class="btn btn-primary" onclick="reorder(<?php echo $order['Customers_Order_ID']; ?>)">🔄 Reorder</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-orders">
                <div class="empty-orders-icon">📦</div>
                <h3>No Orders Yet</h3>
                <p style="color: #666; margin-bottom: 20px;">Start shopping to see your orders here!</p>
                <a href="customer-search.php">
                    <button class="btn btn-primary" style="padding: 12px 40px;">
                        🛍️ Start Shopping
                    </button>
                </a>
            </div>
        <?php endif; ?>

        <?php if (count($orders) > 0): ?>
            <div style="text-align: center; margin-top: 30px;">
                <a href="customer-search.php">
                    <button class="btn btn-primary" style="padding: 12px 40px;">
                        🛍️ Continue Shopping
                    </button>
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function reorder(orderId) {
            if (confirm('Add all items from this order to your cart?')) {
                window.location.href = 'reorder.php?order_id=' + orderId;
            }
        }
    </script>
</body>

</html>