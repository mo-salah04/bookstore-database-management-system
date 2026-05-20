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

// --- Handle Cart Actions ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Update Quantity
    if (isset($_POST['action']) && $_POST['action'] === 'update_quantity') {
        $isbn = trim($_POST['isbn']);
        $quantity = (int)$_POST['quantity'];

        if ($quantity > 0) {
            $sql_update = "UPDATE Cart_Item SET Item_Book_Quantity = ? WHERE Customer_Email = ? AND ISBN = ?";
            $stmt = $conn->prepare($sql_update);
            $stmt->bind_param("iss", $quantity, $customer_email, $isbn);
            $stmt->execute();
            $stmt->close();
        }
    }

    // Remove Item
    if (isset($_POST['action']) && $_POST['action'] === 'remove_item') {
        $isbn = trim($_POST['isbn']);

        $sql_remove = "DELETE FROM Cart_Item WHERE Customer_Email = ? AND ISBN = ?";
        $stmt = $conn->prepare($sql_remove);
        $stmt->bind_param("ss", $customer_email, $isbn);
        $stmt->execute();
        $stmt->close();

        echo "<script>window.location.href='customer-cart.php';</script>";
        exit();
    }

    // Clear Cart
    if (isset($_POST['action']) && $_POST['action'] === 'clear_cart') {
        $sql_clear = "DELETE FROM Cart_Item WHERE Customer_Email = ?";
        $stmt = $conn->prepare($sql_clear);
        $stmt->bind_param("s", $customer_email);
        $stmt->execute();
        $stmt->close();

        echo "<script>window.location.href='customer-cart.php';</script>";
        exit();
    }
}

// --- Fetch Cart Items ---
$sql_cart = "
    SELECT 
        c.ISBN,
        c.Item_Book_Quantity,
        b.Book_Title,
        b.Category,
        b.Selling_price,
        b.Book_Quantity as Available_Stock,
        GROUP_CONCAT(DISTINCT a.Author ORDER BY a.Author SEPARATOR ', ') AS Authors
    FROM Cart_Item c
    JOIN Book b ON c.ISBN = b.ISBN
    LEFT JOIN Authors a ON b.ISBN = a.ISBN
    WHERE c.Customer_Email = ?
    GROUP BY c.ISBN, c.Item_Book_Quantity, b.Book_Title, b.Category, b.Selling_price, b.Book_Quantity
    ORDER BY b.Book_Title
";

$cart_items = [];
$stmt = $conn->prepare($sql_cart);
$stmt->bind_param("s", $customer_email);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $cart_items[] = $row;
}
$stmt->close();

// --- Calculate Totals ---
$subtotal = 0;
$total_items = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['Selling_price'] * $item['Item_Book_Quantity'];
    $total_items += $item['Item_Book_Quantity'];
}

$shipping = $subtotal > 0 ? 50 : 0;
$tax = $subtotal * 0.14;
$total = $subtotal + $shipping + $tax;

// Get cart count for badge
$cart_count = count($cart_items);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - Bookstore</title>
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

/* ================= ALERT ================= */
.alert {
    padding: 16px 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    font-weight: 600;
}

.alert-warning {
    background: #fef3c7;
    color: #92400e;
    border-left: 6px solid #f59e0b;
}

/* ================= CART GRID ================= */
.cart-content {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
}

/* ================= CART ITEMS ================= */
.cart-items {
    background: white;
    border-radius: 18px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.08);
    padding: 30px;
}

.cart-items h2 {
    font-size: 1.6rem;
    color: #1e40af;
    margin-bottom: 25px;
}

/* ================= CART ITEM ================= */
.cart-item {
    display: grid;
    grid-template-columns: auto 1fr auto auto auto;
    gap: 22px;
    align-items: center;
    padding: 22px;
    border-radius: 16px;
    border: 1px solid #e5e7eb;
    margin-bottom: 18px;
    transition: 0.3s;
}

.cart-item:hover {
    border-color: #2563eb;
    box-shadow: 0 10px 25px rgba(37,99,235,0.12);
}

/* ================= ITEM IMAGE ================= */
.item-image {
    width: 90px;
    height: 115px;
    border-radius: 12px;
    background: linear-gradient(135deg, #2563eb, #1e40af);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.2rem;
    color: white;
}

/* ================= ITEM INFO ================= */
.item-info h3 {
    font-size: 1.2rem;
    color: #1f2937;
    margin-bottom: 8px;
}

.item-info p {
    font-size: 0.9rem;
    color: #6b7280;
    margin: 4px 0;
}

/* ================= PRICE ================= */
.item-price {
    font-size: 1.3rem;
    font-weight: 800;
    color: #059669;
}

/* ================= QUANTITY ================= */
.quantity-control {
    display: flex;
    align-items: center;
    gap: 10px;
}

.quantity-control button {
    width: 34px;
    height: 34px;
    border: none;
    background: #2563eb;
    color: white;
    border-radius: 8px;
    font-weight: 700;
    cursor: pointer;
    transition: 0.25s;
}

.quantity-control button:hover {
    background: #1e40af;
}

.quantity-control input {
    width: 55px;
    text-align: center;
    padding: 8px;
    border-radius: 10px;
    border: 1px solid #d1d5db;
    font-weight: 700;
}

/* ================= REMOVE ================= */
.remove-btn {
    background: #ef4444;
    color: white;
    border: none;
    padding: 10px 18px;
    border-radius: 10px;
    font-weight: 700;
    cursor: pointer;
    transition: 0.25s;
}

.remove-btn:hover {
    background: #b91c1c;
}

/* ================= CART SUMMARY ================= */
.cart-summary {
    background: white;
    border-radius: 18px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.08);
    padding: 30px;
    position: sticky;
    top: 25px;
}

.cart-summary h2 {
    font-size: 1.6rem;
    color: #1e40af;
    margin-bottom: 20px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 14px 0;
    border-bottom: 1px solid #e5e7eb;
}

.summary-label {
    color: #6b7280;
    font-weight: 600;
}

.summary-value {
    font-weight: 700;
}

.total-row {
    border-top: 2px solid #2563eb;
    margin-top: 15px;
    padding-top: 15px;
}

.total-row .summary-value {
    color: #059669;
    font-size: 1.5rem;
}

/* ================= BUTTONS ================= */
.btn {
    width: 100%;
    padding: 14px;
    border-radius: 12px;
    border: none;
    font-weight: 700;
    cursor: pointer;
    font-size: 1rem;
    margin-top: 15px;
    transition: 0.25s;
    text-align: center;
    text-decoration: none;
}

.btn-primary {
    background: linear-gradient(135deg, #2563eb, #1e40af);
    color: white;
}

.btn-primary:hover {
    opacity: 0.9;
}

.btn-secondary {
    background: #9ca3af;
    color: white;
}

.btn-success {
    background: #10b981;
    color: white;
}

.btn-success:hover {
    background: #059669;
}

/* ================= EMPTY CART ================= */
.empty-cart {
    text-align: center;
    padding: 70px 20px;
    color: #6b7280;
}

.empty-cart-icon {
    font-size: 5rem;
    margin-bottom: 20px;
}

/* ================= STOCK WARNING ================= */
.stock-warning {
    color: #dc2626;
    font-weight: 700;
    font-size: 0.85rem;
}

/* ================= RESPONSIVE ================= */
@media (max-width: 968px) {
    .cart-content {
        grid-template-columns: 1fr;
    }

    .cart-item {
        grid-template-columns: 1fr;
        text-align: center;
    }

    .item-image {
        margin: 0 auto;
    }

    .navbar-menu {
        display: none;
    }
}
.btn-primary {
    margin-top: 15px;
}
/* ================= BUTTON FIXES ================= */

/* Force consistent button look */
.btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 48px;
    border-radius: 14px;
    font-weight: 700;
    white-space: nowrap;
}

/* Order Summary buttons layout */
.cart-summary .btn-success,
.cart-summary .btn-primary {
    width: 100%;
    margin-top: 12px;
}

/* Make Checkout clearly primary */
.cart-summary .btn-success {
    background: linear-gradient(135deg, #10b981, #059669);
    font-size: 1.05rem;
    box-shadow: 0 8px 20px rgba(16,185,129,0.35);
}

.cart-summary .btn-success:hover {
    transform: translateY(-2px);
}

/* Secondary action */
.cart-summary .btn-primary {
    background: linear-gradient(135deg, #2563eb, #1e40af);
}

/* Remove button styling */
.remove-btn {
    height: 42px;
    border-radius: 12px;
    padding: 0 18px;
}

/* Quantity buttons – cleaner */
.quantity-control button {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    font-size: 1.2rem;
}

/* Clear cart – less aggressive */
.cart-items .btn-secondary {
    background: #e5e7eb;
    color: #374151;
    font-weight: 700;
}

.cart-items .btn-secondary:hover {
    background: #d1d5db;
}

/* ================= RESPONSIVE FIX ================= */
@media (max-width: 768px) {
    .cart-summary {
        position: static;
    }

    .cart-summary .btn {
        font-size: 1rem;
    }
}

    </style>
</head>

<body>
    <nav class="navbar">
        <div class="navbar-brand">📚 Bookstore</div>
        <div class="navbar-menu">
            <a href="customer-search.php">Search Books</a>
            <a href="customer-cart.php" class="active">🛒 Cart
                <?php if ($cart_count > 0): ?>
                    <span class="cart-badge"><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="customer-orders.php">My Orders</a>
            <a href="customer-profile.php">Profile</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>🛒 Shopping Cart</h1>
            <p>Review your items and proceed to checkout</p>
            <p style="margin-top: 10px; color: #667eea;">Welcome, <?php echo htmlspecialchars($_SESSION["username"] ?? $_SESSION["email"]); ?>!</p>
        </div>

        <?php if (count($cart_items) > 0): ?>
            <div class="alert alert-warning">
                <strong>⚠️ Note:</strong> Items in your cart are not reserved. Complete your purchase to secure them.
            </div>

            <div class="cart-content">
                <div class="cart-items">
                    <h2>Cart Items (<?php echo count($cart_items); ?>)</h2>

                    <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item">
                            <div class="item-image">📚</div>
                            <div class="item-info">
                                <h3><?php echo htmlspecialchars($item['Book_Title']); ?></h3>
                                <p><strong>ISBN:</strong> <?php echo htmlspecialchars($item['ISBN']); ?></p>
                                <p><strong>Authors:</strong> <?php echo htmlspecialchars($item['Authors'] ?? 'Unknown'); ?></p>
                                <p><strong>Category:</strong> <?php echo htmlspecialchars($item['Category']); ?></p>
                                <?php if ($item['Item_Book_Quantity'] > $item['Available_Stock']): ?>
                                    <p class="stock-warning">⚠️ Only <?php echo $item['Available_Stock']; ?> available in stock!</p>
                                <?php endif; ?>
                            </div>
                            <div class="item-price"><?php echo number_format($item['Selling_price'], 2); ?> EGP</div>
                            <div class="quantity-control">
                                <form method="POST" action="customer-cart.php" style="display: inline;">
                                    <input type="hidden" name="action" value="update_quantity">
                                    <input type="hidden" name="isbn" value="<?php echo htmlspecialchars($item['ISBN']); ?>">
                                    <button type="submit" name="quantity" value="<?php echo max(1, $item['Item_Book_Quantity'] - 1); ?>">-</button>
                                </form>
                                <input type="number" value="<?php echo $item['Item_Book_Quantity']; ?>" readonly>
                                <form method="POST" action="customer-cart.php" style="display: inline;">
                                    <input type="hidden" name="action" value="update_quantity">
                                    <input type="hidden" name="isbn" value="<?php echo htmlspecialchars($item['ISBN']); ?>">
                                    <button type="submit" name="quantity" value="<?php echo min($item['Available_Stock'], $item['Item_Book_Quantity'] + 1); ?>">+</button>
                                </form>
                            </div>
                            <form method="POST" action="customer-cart.php" onsubmit="return confirm('Are you sure you want to remove this item?');">
                                <input type="hidden" name="action" value="remove_item">
                                <input type="hidden" name="isbn" value="<?php echo htmlspecialchars($item['ISBN']); ?>">
                                <button type="submit" class="remove-btn">🗑️ Remove</button>
                            </form>
                        </div>
                    <?php endforeach; ?>

                    <form method="POST" action="customer-cart.php" onsubmit="return confirm('Are you sure you want to clear your entire cart?');">
                        <input type="hidden" name="action" value="clear_cart">
                        <button type="submit" class="btn btn-secondary">🗑️ Clear All Cart</button>
                    </form>
                </div>

                <!-- Cart Summary -->
                <div class="cart-summary">
                    <h2>Order Summary</h2>

                    <div class="summary-row">
                        <span class="summary-label">Subtotal (<?php echo $total_items; ?> items):</span>
                        <span class="summary-value"><?php echo number_format($subtotal, 2); ?> EGP</span>
                    </div>

                    <div class="summary-row">
                        <span class="summary-label">Shipping:</span>
                        <span class="summary-value"><?php echo number_format($shipping, 2); ?> EGP</span>
                    </div>

                    <div class="summary-row">
                        <span class="summary-label">Tax (14%):</span>
                        <span class="summary-value"><?php echo number_format($tax, 2); ?> EGP</span>
                    </div>

                    <div class="summary-row total-row">
                        <span class="summary-label">Total:</span>
                        <span class="summary-value"><?php echo number_format($total, 2); ?> EGP</span>
                    </div>

                    <a href="customer-checkout.php" class="btn btn-success">✓ Proceed to Checkout</a>
                    <a href="customer-search.php" class="btn btn-primary">← Continue Shopping</a>

                </div>
            </div>
        <?php else: ?>
            <div class="cart-items" style="background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); padding: 25px;">
                <div class="empty-cart">
                    <div class="empty-cart-icon">🛒</div>
                    <h3>Your cart is empty</h3>
                    <p>Add some books to get started!</p>
                    <a href="customer-search.php" class="btn btn-primary" style="margin: 20px auto; width: auto; padding: 12px 40px; display: inline-block;">
                        Browse Books
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>