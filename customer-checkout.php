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

// --- Handle Checkout Form Submission ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'place_order') {
    $card_number = trim($_POST['card_number']);
    $card_expiry = trim($_POST['card_expiry']);
    $card_cvv = trim($_POST['card_cvv']);
    $cardholder_name = trim($_POST['cardholder_name']);

    // Validate card number (basic validation)
    if (strlen(str_replace(' ', '', $card_number)) != 16) {
        $error_message = "Invalid card number. Must be 16 digits.";
    }
    // Validate expiry date format MM/YY
    elseif (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $card_expiry)) {
        $error_message = "Invalid expiry date. Use MM/YY format.";
    }
    // Validate CVV
    elseif (strlen($card_cvv) != 3) {
        $error_message = "Invalid CVV. Must be 3 digits.";
    } else {
        // Convert expiry date MM/YY to MySQL date format
        list($month, $year) = explode('/', $card_expiry);
        $expiry_date = '20' . $year . '-' . $month . '-01';

        // Call the stored procedure to process checkout
        try {
            $stmt = $conn->prepare("CALL sp_Customer_Checkout(?, ?, ?)");
            $stmt->bind_param("sss", $customer_email, $card_number, $expiry_date);

            if ($stmt->execute()) {
                $stmt->close();
                $conn->close();
                // Redirect to success page
                header("Location: order-success.php");
                exit();
            } else {
                $error_message = "Error processing order. Please try again.";
            }
        } catch (Exception $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// --- Fetch Customer Information ---
$sql_customer = "SELECT Customer_FN, Customer_LN, Customer_Email, Customer_Phone, Customer_Address FROM Customer WHERE Customer_Email = ?";
$stmt = $conn->prepare($sql_customer);
$stmt->bind_param("s", $customer_email);
$stmt->execute();
$result = $stmt->get_result();
$customer = $result->fetch_assoc();
$stmt->close();

// --- Fetch Cart Items ---
$sql_cart = "
    SELECT 
        c.ISBN,
        c.Item_Book_Quantity,
        b.Book_Title,
        b.Selling_price,
        (c.Item_Book_Quantity * b.Selling_price) AS Line_Total
    FROM Cart_Item c
    JOIN Book b ON c.ISBN = b.ISBN
    WHERE c.Customer_Email = ?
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

// Redirect to cart if empty
if (count($cart_items) == 0) {
    header("Location: customer-cart.php");
    exit();
}

// --- Calculate Totals (matching database stored procedure) ---
$subtotal = 0;
$total_items = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['Line_Total'];
    $total_items += $item['Item_Book_Quantity'];
}

// The stored procedure only uses subtotal (no shipping/tax)
$total = $subtotal;

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Bookstore</title>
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
    align-items: center;
}

.navbar-brand {
    font-size: 1.6rem;
    font-weight: 700;
    color: #fff;
}

/* ================= CONTAINER ================= */
.container {
    max-width: 1400px;
    margin: 40px auto;
    padding: 0 25px;
}

/* ================= HEADER ================= */
.checkout-header {
    background: white;
    padding: 40px 30px;
    border-radius: 20px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.08);
    margin-bottom: 35px;
    text-align: center;
}

.checkout-header h1 {
    font-size: 2.4rem;
    color: #1e40af;
}

/* ================= PROGRESS ================= */
.progress-bar {
    display: flex;
    justify-content: center;
    gap: 26px;
    margin-top: 25px;
}

.progress-step {
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: 600;
    color: #6b7280;
}

.step-circle {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: #e5e7eb;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
}

.step-circle.active {
    background: #2563eb;
    color: white;
}

.step-circle.completed {
    background: #10b981;
    color: white;
}

/* ================= LAYOUT ================= */
.checkout-content {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
}

/* ================= FORM ================= */
.checkout-form {
    background: white;
    border-radius: 20px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.08);
    padding: 35px;
}

.section-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #1e40af;
    margin-bottom: 22px;
    padding-bottom: 12px;
    border-bottom: 1px solid #e5e7eb;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
}

.form-group {
    margin-bottom: 22px;
}

.form-group label {
    display: block;
    font-weight: 700;
    margin-bottom: 8px;
    color: #374151;
}

.required {
    color: #dc2626;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 14px;
    border-radius: 12px;
    border: 1px solid #d1d5db;
    font-size: 1rem;
    transition: 0.25s;
}

.form-group input:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37,99,235,0.15);
}

.form-group input:disabled,
.form-group textarea:disabled {
    background: #f3f4f6;
}

/* ================= ORDER SUMMARY ================= */
.order-summary {
    background: white;
    border-radius: 20px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.08);
    padding: 30px;
    position: sticky;
    top: 25px;
}

.summary-item {
    display: flex;
    justify-content: space-between;
    padding: 14px 0;
    border-bottom: 1px solid #e5e7eb;
}

.item-name {
    font-weight: 700;
    color: #1f2937;
}

.item-qty {
    font-size: 0.9rem;
    color: #6b7280;
}

.item-price {
    font-weight: 700;
    color: #059669;
}

.summary-total {
    display: flex;
    justify-content: space-between;
    padding-top: 18px;
    margin-top: 18px;
    border-top: 2px solid #2563eb;
}

.summary-total .label {
    font-size: 1.25rem;
    font-weight: 800;
}

.summary-total .value {
    font-size: 1.6rem;
    font-weight: 800;
    color: #059669;
}

/* ================= BUTTONS ================= */
.btn {
    width: 100%;
    padding: 15px;
    border-radius: 14px;
    border: none;
    font-weight: 800;
    font-size: 1.05rem;
    cursor: pointer;
    transition: 0.25s;
    margin-top: 15px;
}

.btn-success {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    box-shadow: 0 10px 25px rgba(16,185,129,0.35);
}

.btn-success:hover {
    transform: translateY(-2px);
}

.btn-secondary {
    background: #e5e7eb;
    color: #374151;
}

.btn-secondary:hover {
    background: #d1d5db;
}

/* ================= ALERT ================= */
.alert {
    padding: 16px 20px;
    border-radius: 14px;
    margin-bottom: 25px;
    font-weight: 600;
}

.alert-error {
    background: #fef2f2;
    color: #7f1d1d;
    border-left: 6px solid #ef4444;
}

/* ================= RESPONSIVE ================= */
@media (max-width: 968px) {
    .checkout-content {
        grid-template-columns: 1fr;
    }

    .form-row {
        grid-template-columns: 1fr;
    }

    .progress-bar {
        flex-direction: column;
        align-items: center;
    }
}

    </style>

<script>
/* ================= CARD NUMBER FORMAT + TYPE ================= */
function formatCardNumber(input) {
    let value = input.value.replace(/\D/g, '');

    if (value.length > 16) {
        value = value.slice(0, 16);
    }

    // ADD SPACE EVERY 4 DIGITS
    input.value = value.replace(/(.{4})/g, '$1 ').trim();

    detectCardType(value);
}

/* ================= CARD TYPE DETECTION ================= */
function detectCardType(number) {
    const cardTypeDiv = document.getElementById('card_type');
    if (!cardTypeDiv) return;

    if (/^4/.test(number)) {
        cardTypeDiv.textContent = '💳 Visa Card';
        cardTypeDiv.style.color = '#1a1f71';
    }
    else if (/^5[1-5]/.test(number)) {
        cardTypeDiv.textContent = '💳 MasterCard';
        cardTypeDiv.style.color = '#eb001b';
    }
    else if (number.length === 0) {
        cardTypeDiv.textContent = '';
    }
    else {
        cardTypeDiv.textContent = '💳 Unsupported Card';
        cardTypeDiv.style.color = '#6b7280';
    }
}

/* ================= EXPIRY FORMAT ================= */
function formatExpiry(input) {
    let value = input.value.replace(/\D/g, '');

    if (value.length > 4) value = value.slice(0, 4);

    if (value.length >= 3) {
        input.value = value.slice(0, 2) + '/' + value.slice(2);
    } else {
        input.value = value;
    }
}

/* ================= CHECKOUT VALIDATION ================= */
function validateCheckout() {
    const cardNumberRaw = document.getElementById('card_number').value.replace(/\s/g, '');
    const expiry = document.getElementById('card_expiry').value;
    const cvv = document.getElementById('card_cvv').value;

    if (!/^\d{16}$/.test(cardNumberRaw)) {
        alert('❌ Card number must be 16 digits');
        return false;
    }

    if (!(/^4/.test(cardNumberRaw) || /^5[1-5]/.test(cardNumberRaw))) {
        alert('❌ Only Visa or MasterCard supported');
        return false;
    }

    if (!/^\d{2}\/\d{2}$/.test(expiry)) {
        alert('❌ Invalid expiry format');
        return false;
    }

    const [mm, yy] = expiry.split('/').map(Number);
    const now = new Date();
    const cy = now.getFullYear() % 100;
    const cm = now.getMonth() + 1;

    if (mm < 1 || mm > 12 || yy < cy || (yy === cy && mm < cm)) {
        alert('❌ Card expired');
        return false;
    }

    if (!/^\d{3}$/.test(cvv)) {
        alert('❌ CVV must be 3 digits');
        return false;
    }

    return confirm('Place order for <?php echo number_format($total, 2); ?> EGP?');
}
</script>

</head>

<body>
    <nav class="navbar">
        <div class="navbar-brand">📚 Bookstore - Secure Checkout</div>
    </nav>

    <div class="container">
        <div class="checkout-header">
            <h1>🔒 Secure Checkout</h1>
            <div class="progress-bar">
                <div class="progress-step">
                    <div class="step-circle completed">✓</div>
                    <span>Cart</span>
                </div>
                <div class="progress-step">
                    <div class="step-circle active">2</div>
                    <span>Checkout</span>
                </div>
                <div class="progress-step">
                    <div class="step-circle">3</div>
                    <span>Confirmation</span>
                </div>
            </div>
        </div>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-error">
                <strong>✗ Error!</strong> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <div class="checkout-content">
            <div class="checkout-form">
                <form method="POST" action="customer-checkout.php" onsubmit="return validateCheckout()">
                    <input type="hidden" name="action" value="place_order">

                    <!-- Shipping Information -->
                    <div class="section-title">📦 Shipping Information</div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>First Name <span class="required">*</span></label>
                            <input type="text" value="<?php echo htmlspecialchars($customer['Customer_FN']); ?>" disabled>
                        </div>
                        <div class="form-group">
                            <label>Last Name <span class="required">*</span></label>
                            <input type="text" value="<?php echo htmlspecialchars($customer['Customer_LN']); ?>" disabled>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Email Address <span class="required">*</span></label>
                        <input type="email" value="<?php echo htmlspecialchars($customer['Customer_Email']); ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label>Phone Number <span class="required">*</span></label>
                        <input type="tel" value="<?php echo htmlspecialchars($customer['Customer_Phone']); ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label>Shipping Address <span class="required">*</span></label>
                        <textarea rows="3" disabled><?php echo htmlspecialchars($customer['Customer_Address']); ?></textarea>
                    </div>

                    <div style="font-size: 0.9em; color: #666; margin-top: -10px; margin-bottom: 20px;">
                        <a href="customer-profile.php" style="color: #667eea;">Edit shipping information</a>
                    </div>

                    <!-- Payment Information -->
                    <div class="section-title" style="margin-top: 30px;">💳 Payment Information</div>

                                <div class="form-group">
                <label>Credit Card Number <span class="required">*</span></label>
                <input type="text"
                    id="card_number"
                    name="card_number"
                    placeholder="1234 5678 9012 3456"
                    maxlength="19"
                    oninput="formatCardNumber(this)"
                    required>

                <!-- CARD TYPE WILL APPEAR HERE -->
                <div id="card_type" style="margin-top:8px;font-weight:700;font-size:0.95rem;"></div>
            </div>


                    <div class="form-row">
                        <div class="form-group">
                            <label>Expiry Date <span class="required">*</span></label>
                            <input type="text" id="card_expiry" name="card_expiry" placeholder="MM/YY" maxlength="5" oninput="formatExpiry(this)" required>
                        </div>
                        <div class="form-group">
                            <label>CVV <span class="required">*</span></label>
                            <input type="text" id="card_cvv" name="card_cvv" placeholder="123" maxlength="3" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Cardholder Name <span class="required">*</span></label>
                        <input type="text" name="cardholder_name" placeholder="Name on card" required>
                    </div>

                    <button type="submit" class="btn btn-success">
                        ✓ Place Order (<?php echo number_format($total, 2); ?> EGP)
                    </button>

                    <a href="customer-cart.php">
                        <button type="button" class="btn btn-secondary">
                            ← Back to Cart
                        </button>
                    </a>

                </form>
            </div>

            <!-- Order Summary -->
            <div class="order-summary">
                <div class="section-title">📋 Order Summary</div>

                <?php foreach ($cart_items as $item): ?>
                    <div class="summary-item">
                        <div class="item-details">
                            <div class="item-name"><?php echo htmlspecialchars($item['Book_Title']); ?></div>
                            <div class="item-qty">Quantity: <?php echo $item['Item_Book_Quantity']; ?></div>
                        </div>
                        <div class="item-price"><?php echo number_format($item['Line_Total'], 2); ?> EGP</div>
                    </div>
                <?php endforeach; ?>

                <div style="padding: 15px 0; border-top: 1px solid #e9ecef; margin-top: 10px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span style="color: #666;">Subtotal:</span>
                        <span style="font-weight: 600;"><?php echo number_format($subtotal, 2); ?> EGP</span>
                    </div>
                </div>

                <div class="summary-total">
                    <span class="label">Total:</span>
                    <span class="value"><?php echo number_format($total, 2); ?> EGP</span>
                </div>

                <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 20px;">
                    <div style="font-size: 0.9em; color: #666;">
                        <strong>Estimated Delivery:</strong><br>
                        3-5 business days<br><br>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>