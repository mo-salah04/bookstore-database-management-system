<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION["email"])) {
    header("Location: login.html");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Successful - Bookstore</title>
    <style>
        * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: "Inter", "Segoe UI", sans-serif;
    background: linear-gradient(135deg, #1f3a8a, #2563eb);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    color: #1f2937;
}

/* ================= CONTAINER ================= */
.container {
    max-width: 620px;
    width: 100%;
    background: white;
    border-radius: 24px;
    box-shadow: 0 30px 80px rgba(0,0,0,0.35);
    padding: 55px 45px;
    text-align: center;
    animation: fadeUp 0.5s ease;
}

@keyframes fadeUp {
    from {
        opacity: 0;
        transform: translateY(25px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* ================= SUCCESS ICON ================= */
.success-icon {
    width: 110px;
    height: 110px;
    background: linear-gradient(135deg, #10b981, #059669);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 28px;
    font-size: 3.2rem;
    color: white;
    box-shadow: 0 18px 45px rgba(16,185,129,0.45);
    animation: pop 0.45s ease-out;
}

@keyframes pop {
    0% { transform: scale(0.4); }
    80% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

/* ================= HEADINGS ================= */
h1 {
    font-size: 2.6rem;
    font-weight: 800;
    color: #059669;
    margin-bottom: 10px;
}

.subtitle {
    font-size: 1.15rem;
    color: #6b7280;
    margin-bottom: 32px;
}

/* ================= MESSAGE ================= */
.message {
    background: #e0f2fe;
    border-left: 6px solid #0284c7;
    color: #075985;
    padding: 18px 20px;
    border-radius: 14px;
    margin-bottom: 28px;
    text-align: left;
    font-weight: 600;
}

/* ================= INFO BOX ================= */
.info-box {
    background: #f9fafb;
    border-radius: 16px;
    padding: 25px;
    margin-bottom: 28px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid #e5e7eb;
}

.info-row:last-child {
    border-bottom: none;
}

.info-label {
    font-weight: 700;
    color: #6b7280;
}

.info-value {
    font-weight: 700;
    color: #1f2937;
}

/* ================= BUTTONS ================= */
.btn {
    display: inline-block;
    padding: 15px 42px;
    margin: 8px;
    border-radius: 14px;
    font-size: 1.05rem;
    font-weight: 800;
    cursor: pointer;
    text-decoration: none;
    transition: 0.25s;
}

.btn-primary {
    background: linear-gradient(135deg, #2563eb, #1e40af);
    color: white;
    box-shadow: 0 12px 30px rgba(37,99,235,0.45);
}

.btn-primary:hover {
    transform: translateY(-2px);
    opacity: 0.95;
}

.btn-secondary {
    background: #e5e7eb;
    color: #374151;
}

.btn-secondary:hover {
    background: #d1d5db;
}

/* ================= TEXT ================= */
p {
    color: #6b7280;
    font-size: 0.95rem;
    line-height: 1.6;
}

/* ================= RESPONSIVE ================= */
@media (max-width: 600px) {
    .container {
        padding: 45px 30px;
    }

    h1 {
        font-size: 2.2rem;
    }

    .btn {
        width: 100%;
        margin: 8px 0;
    }
}

    </style>
</head>

<body>
    <div class="container">
        <div class="success-icon">✓</div>
        <h1>Order Successful!</h1>
        <p class="subtitle">Thank you for your purchase</p>

        <div class="message">
            <strong>📧 Confirmation Email Sent</strong><br>
            We've sent an order confirmation to <strong><?php echo htmlspecialchars($_SESSION["email"]); ?></strong>
        </div>

        <div class="info-box">
            <div class="info-row">
                <span class="info-label">Order Status:</span>
                <span class="info-value" style="color: #28a745;">Processing</span>
            </div>
            <div class="info-row">
                <span class="info-label">Estimated Delivery:</span>
                <span class="info-value">3-5 Business Days</span>
            </div>
        </div>

        <p style="color: #666; margin: 20px 0;">
            Your order is being processed and will be shipped soon. You can track your order status from your orders page.
        </p>

        <div style="margin-top: 40px;">
            <a href="customer-orders.php" class="btn btn-primary">View My Orders</a>
            <a href="customer-search.php" class="btn btn-secondary">Continue Shopping</a>
        </div>

    </div>
</body>

</html>