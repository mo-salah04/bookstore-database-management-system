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
$success_message = "";
$error_message = "";

// --- Handle Profile Update ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    $sql_update = "UPDATE Customer SET Customer_FN = ?, Customer_LN = ?, Customer_Phone = ?, Customer_Address = ? WHERE Customer_Email = ?";
    $stmt = $conn->prepare($sql_update);
    $stmt->bind_param("sssss", $first_name, $last_name, $phone, $address, $customer_email);

    if ($stmt->execute()) {
        $success_message = "Profile updated successfully!";
    } else {
        $error_message = "Error updating profile. Please try again.";
    }
    $stmt->close();
}

// --- Handle Password Change ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Verify current password
    $sql_verify = "SELECT Customer_Password FROM Customer WHERE Customer_Email = ?";
    $stmt = $conn->prepare($sql_verify);
    $stmt->bind_param("s", $customer_email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if ($user && hash('sha256', $current_password) === $user['Customer_Password']) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) >= 8) {
                $hashed_password = hash('sha256', $new_password);
                $sql_update_pass = "UPDATE Customer SET Customer_Password = ? WHERE Customer_Email = ?";
                $stmt = $conn->prepare($sql_update_pass);
                $stmt->bind_param("ss", $hashed_password, $customer_email);

                if ($stmt->execute()) {
                    $success_message = "Password changed successfully!";
                } else {
                    $error_message = "Error changing password. Please try again.";
                }
                $stmt->close();
            } else {
                $error_message = "Password must be at least 8 characters long.";
            }
        } else {
            $error_message = "New passwords do not match.";
        }
    } else {
        $error_message = "Current password is incorrect.";
    }
}

// --- Fetch Customer Information ---
$sql_customer = "SELECT Customer_Username, Customer_FN, Customer_LN, Customer_Email, Customer_Phone, Customer_Address FROM Customer WHERE Customer_Email = ?";
$stmt = $conn->prepare($sql_customer);
$stmt->bind_param("s", $customer_email);
$stmt->execute();
$result = $stmt->get_result();
$customer = $result->fetch_assoc();
$stmt->close();

// --- Get Order Statistics ---
$sql_stats = "
    SELECT 
        COUNT(*) as total_orders,
        COALESCE(SUM(Customer_Order_Total_Price), 0) as total_spent
    FROM Customers_Orders
    WHERE Customer_Email = ?
";
$stmt = $conn->prepare($sql_stats);
$stmt->bind_param("s", $customer_email);
$stmt->execute();
$result = $stmt->get_result();
$stats = $result->fetch_assoc();
$stmt->close();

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
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Bookstore</title>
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
    max-width: 1100px;
    margin: 40px auto;
    padding: 0 25px;
}

/* ================= HEADER ================= */
.page-header {
    background: white;
    padding: 40px 30px;
    border-radius: 20px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.08);
    margin-bottom: 35px;
    text-align: center;
}

.page-header h1 {
    font-size: 2.3rem;
    color: #1e40af;
}

.page-header p {
    margin-top: 6px;
    color: #6b7280;
    font-size: 1.05rem;
}

/* ================= AVATAR ================= */
.profile-avatar {
    width: 110px;
    height: 110px;
    border-radius: 50%;
    background: linear-gradient(135deg, #2563eb, #1e40af);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 3rem;
    color: white;
    margin: 0 auto 20px;
    box-shadow: 0 10px 25px rgba(37,99,235,0.35);
}

/* ================= CARDS ================= */
.card {
    background: white;
    border-radius: 20px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.08);
    padding: 32px;
    margin-bottom: 30px;
}

.card-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #1e40af;
    margin-bottom: 22px;
    padding-bottom: 12px;
    border-bottom: 1px solid #e5e7eb;
}

/* ================= INFO ITEMS ================= */
.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f9fafb;
    padding: 16px 18px;
    border-radius: 14px;
    margin-bottom: 12px;
}

.info-label {
    font-weight: 700;
    color: #6b7280;
}

.info-value {
    font-weight: 600;
    color: #1f2937;
}

/* ================= FORM ================= */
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

.form-group input:disabled {
    background: #f3f4f6;
    cursor: not-allowed;
}

/* ================= BUTTONS ================= */
.btn {
    padding: 14px 30px;
    border-radius: 14px;
    border: none;
    font-weight: 700;
    cursor: pointer;
    font-size: 1rem;
    transition: 0.25s;
    margin-right: 10px;
}

.btn-primary {
    background: linear-gradient(135deg, #2563eb, #1e40af);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-2px);
    opacity: 0.95;
}

.btn-success {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
}

.btn-success:hover {
    transform: translateY(-2px);
}

.btn-danger {
    background: #ef4444;
    color: white;
}

/* ================= ALERTS ================= */
.alert {
    padding: 16px 20px;
    border-radius: 14px;
    margin-bottom: 22px;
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

.alert-info {
    background: #e0f2fe;
    color: #075985;
    border-left: 6px solid #0284c7;
}

/* ================= RESPONSIVE ================= */
@media (max-width: 768px) {
    .navbar-menu {
        display: none;
    }

    .form-row {
        grid-template-columns: 1fr;
    }

    .info-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 6px;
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
            <a href="customer-orders.php">My Orders</a>
            <a href="customer-profile.php" class="active">Profile</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <div class="profile-avatar">👤</div>
            <h1>My Profile</h1>
            <p>Manage your account information and preferences</p>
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

        <!-- Account Overview -->
        <div class="card">
            <div class="card-title">📋 Account Overview</div>
            <div class="info-item">
                <span class="info-label">Username:</span>
                <span class="info-value"><?php echo htmlspecialchars($customer['Customer_Username']); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Email:</span>
                <span class="info-value"><?php echo htmlspecialchars($customer['Customer_Email']); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Total Orders:</span>
                <span class="info-value"><?php echo $stats['total_orders']; ?> orders</span>
            </div>
            <div class="info-item">
                <span class="info-label">Total Spent:</span>
                <span class="info-value"><?php echo number_format($stats['total_spent'], 2); ?> EGP</span>
            </div>
        </div>

        <!-- Edit Personal Information -->
        <div class="card">
            <div class="card-title">✏️ Edit Personal Information</div>
            <form method="POST" action="customer-profile.php">
                <input type="hidden" name="action" value="update_profile">

                <div class="form-row">
                    <div class="form-group">
                        <label>First Name <span class="required">*</span></label>
                        <input type="text" name="first_name" value="<?php echo htmlspecialchars($customer['Customer_FN']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name <span class="required">*</span></label>
                        <input type="text" name="last_name" value="<?php echo htmlspecialchars($customer['Customer_LN']); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Email Address <span class="required">*</span></label>
                    <input type="email" value="<?php echo htmlspecialchars($customer['Customer_Email']); ?>" disabled>
                    <small style="color: #666; display: block; margin-top: 5px;">Email cannot be changed</small>
                </div>

                <div class="form-group">
                    <label>Phone Number <span class="required">*</span></label>
                    <input type="tel" name="phone" value="<?php echo htmlspecialchars($customer['Customer_Phone']); ?>" required>
                </div>

                <div class="form-group">
                    <label>Shipping Address <span class="required">*</span></label>
                    <textarea name="address" rows="3" required><?php echo htmlspecialchars($customer['Customer_Address']); ?></textarea>
                </div>

                <button type="submit" class="btn btn-success">💾 Save Changes</button>
                <button type="reset" class="btn btn-primary">↻ Reset</button>
            </form>
        </div>

        <!-- Change Password -->
        <div class="card">
            <div class="card-title">🔒 Change Password</div>
            <div class="alert alert-info">
                <strong>Security Tip:</strong> Use a strong password with at least 8 characters, including uppercase, lowercase, numbers, and special characters.
            </div>
            <form method="POST" action="customer-profile.php" onsubmit="return validatePassword()">
                <input type="hidden" name="action" value="change_password">

                <div class="form-group">
                    <label>Current Password <span class="required">*</span></label>
                    <input type="password" name="current_password" id="current_password" placeholder="Enter current password" required>
                </div>

                <div class="form-group">
                    <label>New Password <span class="required">*</span></label>
                    <input type="password" name="new_password" id="new_password" placeholder="Enter new password" required minlength="8">
                </div>

                <div class="form-group">
                    <label>Confirm New Password <span class="required">*</span></label>
                    <input type="password" name="confirm_password" id="confirm_password" placeholder="Re-enter new password" required minlength="8">
                </div>

                <button type="submit" class="btn btn-success">🔐 Update Password</button>
            </form>
        </div>
    </div>

    <script>
        function validatePassword() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (newPassword !== confirmPassword) {
                alert('New passwords do not match!');
                return false;
            }

            if (newPassword.length < 8) {
                alert('Password must be at least 8 characters long!');
                return false;
            }

            return true;
        }
    </script>
</body>

</html>