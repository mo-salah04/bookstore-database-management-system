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

// --- Handle Add to Cart POST Request ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
    if (!isset($_SESSION["email"])) {
        echo "<script>alert('Please log in to add items to your cart.'); window.location.href='login.html';</script>";
        exit;
    }

    $customer_email = $_SESSION["email"];
    $isbn = trim($_POST['isbn']);
    $quantity = (int)$_POST['quantity'];

    // Check if enough stock is available
    $check_stock = "SELECT Book_Quantity FROM Book WHERE ISBN = ?";
    $stmt_check = $conn->prepare($check_stock);
    $stmt_check->bind_param("s", $isbn);
    $stmt_check->execute();
    $result = $stmt_check->get_result();
    $book = $result->fetch_assoc();

    if ($book && $book['Book_Quantity'] >= $quantity) {
        // UPSERT: Insert or update quantity if the item is already in the cart
        $sql_cart = "
            INSERT INTO Cart_Item (Customer_Email, ISBN, Item_Book_Quantity)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE Item_Book_Quantity = Item_Book_Quantity + VALUES(Item_Book_Quantity)
        ";

        if ($stmt_cart = $conn->prepare($sql_cart)) {
            $stmt_cart->bind_param("ssi", $customer_email, $isbn, $quantity);
            if ($stmt_cart->execute()) {
                echo "<script>alert('Book added to cart!'); window.location.href='customer-search.php';</script>";
            } else {
                echo "<script>alert('Error adding to cart.'); window.location.href='customer-search.php';</script>";
            }
            $stmt_cart->close();
        }
    } else {
        echo "<script>alert('Insufficient stock available.'); window.location.href='customer-search.php';</script>";
    }
    $stmt_check->close();
    $conn->close();
    exit();
}

// --- Get Cart Count for Badge ---
$cart_count = 0;
if (isset($_SESSION["email"])) {
    $cart_sql = "SELECT SUM(Item_Book_Quantity) as total FROM Cart_Item WHERE Customer_Email = ?";
    $stmt_cart = $conn->prepare($cart_sql);
    $stmt_cart->bind_param("s", $_SESSION["email"]);
    $stmt_cart->execute();
    $cart_result = $stmt_cart->get_result();
    $cart_data = $cart_result->fetch_assoc();
    $cart_count = $cart_data['total'] ?? 0;
    $stmt_cart->close();
}

// --- Build Search Query ---
$search_query = isset($_GET['search']) ? "%" . trim($_GET['search']) . "%" : "%";
$isbn_search = isset($_GET['isbn']) ? "%" . trim($_GET['isbn']) . "%" : "%";
$title_search = isset($_GET['title']) ? "%" . trim($_GET['title']) . "%" : "%";
$author_search = isset($_GET['author']) ? "%" . trim($_GET['author']) . "%" : "%";
$category = isset($_GET['category']) && $_GET['category'] !== '' ? $_GET['category'] : '%';
$publisher = isset($_GET['publisher']) && $_GET['publisher'] !== '' ? $_GET['publisher'] : '%';
$availability = isset($_GET['availability']) ? $_GET['availability'] : 'all';

// --- Fetch Books ---
$sql = "
    SELECT 
        b.ISBN, b.Book_Title, b.Category, b.Publication_Year, b.Book_Quantity, b.Selling_price,
        p.Publisher_Name,
        GROUP_CONCAT(DISTINCT a.Author ORDER BY a.Author SEPARATOR ', ') AS Authors
    FROM Book b
    JOIN Publishers p ON b.Publisher_ID = p.Publisher_ID
    LEFT JOIN Authors a ON b.ISBN = a.ISBN
    WHERE
        b.ISBN LIKE ?
        AND b.Book_Title LIKE ?
        AND b.Category LIKE ?
        AND p.Publisher_Name LIKE ?
    GROUP BY b.ISBN, b.Book_Title, b.Category, b.Publication_Year, b.Book_Quantity, b.Selling_price, p.Publisher_Name
    HAVING (? = '%' OR Authors LIKE ?)
";

if ($availability === 'in_stock') {
    $sql .= " AND b.Book_Quantity > 0";
}

$sql .= " ORDER BY b.Book_Title";

$books = [];
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("ssssss", $isbn_search, $title_search, $category, $publisher, $author_search, $author_search);

    if ($stmt->execute()) {
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $books[] = $row;
        }
    }
    $stmt->close();
}

// --- Get Unique Categories and Publishers for Dropdowns ---
$categories = [];
$cat_sql = "SELECT DISTINCT Category FROM Book ORDER BY Category";
$cat_result = $conn->query($cat_sql);
while ($row = $cat_result->fetch_assoc()) {
    $categories[] = $row['Category'];
}

$publishers = [];
$pub_sql = "SELECT DISTINCT Publisher_Name FROM Publishers ORDER BY Publisher_Name";
$pub_result = $conn->query($pub_sql);
while ($row = $pub_result->fetch_assoc()) {
    $publishers[] = $row['Publisher_Name'];
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Books - Bookstore</title>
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
    gap: 15px;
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
    max-width: 1500px;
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

/* ================= SEARCH PANEL ================= */
.search-section {
    background: white;
    padding: 30px;
    border-radius: 18px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.08);
    margin-bottom: 35px;
}

.search-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 18px;
}

.form-group label {
    font-weight: 700;
    margin-bottom: 6px;
    display: block;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 14px;
    border-radius: 10px;
    border: 1px solid #d1d5db;
    font-size: 1rem;
    transition: 0.2s;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37,99,235,0.15);
}

/* ================= BUTTONS ================= */
.btn {
    padding: 14px;
    border-radius: 12px;
    border: none;
    font-weight: 700;
    cursor: pointer;
    font-size: 1rem;
    transition: 0.25s;
}

.btn-primary {
    background: linear-gradient(135deg, #2563eb, #1e40af);
    color: white;
}

.btn-primary:hover {
    opacity: 0.9;
}

.btn-success {
    background: #10b981;
    color: white;
}

.btn-success:hover {
    background: #059669;
}

.btn-secondary {
    background: #9ca3af;
    color: white;
}

/* ================= BOOK GRID ================= */
.books-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 28px;
}

/* ================= BOOK CARD ================= */
.book-card {
    background: white;
    border-radius: 18px;
    padding: 28px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.08);
    transition: 0.3s;
}

.book-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 18px 40px rgba(0,0,0,0.12);
}

.book-card h3 {
    font-size: 1.35rem;
    color: #1e40af;
    margin-bottom: 8px;
}

/* ================= BOOK INFO ================= */
.book-info p {
    margin: 8px 0;
    font-size: 0.95rem;
    color: #4b5563;
}

.book-info strong {
    color: #1f2937;
}

/* ================= PRICE ================= */
.price {
    font-size: 1.9rem;
    font-weight: 800;
    color: #059669;
    margin: 18px 0;
}

/* ================= BADGES ================= */
.badge {
    display: inline-block;
    padding: 6px 14px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 0.85rem;
    margin-top: 6px;
}

.badge-success {
    background: #dcfce7;
    color: #166534;
}

.badge-warning {
    background: #fef3c7;
    color: #92400e;
}

.badge-danger {
    background: #fee2e2;
    color: #991b1b;
}

.badge-category {
    background: #2563eb;
    color: white;
}

/* ================= QUANTITY ================= */
.quantity-control {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 16px 0;
}

.quantity-control input {
    width: 90px;
    text-align: center;
    padding: 10px;
    border-radius: 10px;
    border: 1px solid #d1d5db;
}

/* ================= NO RESULTS ================= */
.no-results {
    background: white;
    padding: 40px;
    border-radius: 18px;
    text-align: center;
    color: #6b7280;
    font-size: 1.15rem;
    box-shadow: 0 10px 25px rgba(0,0,0,0.08);
}

/* ================= RESPONSIVE ================= */
@media (max-width: 768px) {
    .navbar-menu {
        display: none;
    }

    .books-grid {
        grid-template-columns: 1fr;
    }
}
.btn-primary {
    margin-top: 15px;
}

    </style>
</head>

<body>
    <nav class="navbar">
        <div class="navbar-brand">📚 Bookstore</div>
        <div class="navbar-menu">
            <a href="customer-search.php" class="active">Search Books</a>
            <a href="customer-cart.php">🛒 Cart
                <?php if ($cart_count > 0): ?>
                    <span class="cart-badge"><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="customer-orders.php">My Orders</a>
            <a href="customer-profile.php">Profile</a>
            <?php if (isset($_SESSION["email"])): ?>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.html">Login</a>
            <?php endif; ?>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>🔍 Search Books</h1>
            <p>Find your next great read from our collection</p>
            <?php if (isset($_SESSION["email"])): ?>
                <p style="margin-top: 10px; color: #667eea;">Welcome, <?php echo htmlspecialchars($_SESSION["username"] ?? $_SESSION["email"]); ?>!</p>
            <?php endif; ?>
        </div>

        <div class="search-section">
            <h3 style="color: #667eea; margin-bottom: 20px;">Search Filters</h3>
            <form method="GET" action="customer-search.php">
                <div class="search-grid">
                    <div class="form-group">
                        <label>Search by ISBN</label>
                        <input type="text" name="isbn" placeholder="978-0-13-468599-1" value="<?php echo htmlspecialchars($_GET['isbn'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Search by Title</label>
                        <input type="text" name="title" placeholder="Database System" value="<?php echo htmlspecialchars($_GET['title'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Search by Author</label>
                        <input type="text" name="author" placeholder="Silberschatz" value="<?php echo htmlspecialchars($_GET['author'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>"
                                    <?php echo (isset($_GET['category']) && $_GET['category'] === $cat) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Publisher</label>
                        <select name="publisher">
                            <option value="">All Publishers</option>
                            <?php foreach ($publishers as $pub): ?>
                                <option value="<?php echo htmlspecialchars($pub); ?>"
                                    <?php echo (isset($_GET['publisher']) && $_GET['publisher'] === $pub) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($pub); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Availability</label>
                        <select name="availability">
                            <option value="all" <?php echo (!isset($_GET['availability']) || $_GET['availability'] === 'all') ? 'selected' : ''; ?>>All Books</option>
                            <option value="in_stock" <?php echo (isset($_GET['availability']) && $_GET['availability'] === 'in_stock') ? 'selected' : ''; ?>>In Stock Only</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">🔍 Search Books</button>
            </form>
        </div>

        <h2 style="color: #667eea; margin-bottom: 20px;">
            <?php echo count($books); ?> Book(s) Found
        </h2>

        <?php if (count($books) > 0): ?>
            <div class="books-grid">
                <?php foreach ($books as $book): ?>
                    <div class="book-card">
                        <h3><?php echo htmlspecialchars($book['Book_Title']); ?></h3>
                        <span class="badge badge-category"><?php echo htmlspecialchars($book['Category']); ?></span>
                        <div class="book-info">
                            <p><strong>ISBN:</strong> <?php echo htmlspecialchars($book['ISBN']); ?></p>
                            <p><strong>Authors:</strong> <?php echo htmlspecialchars($book['Authors'] ?? 'Unknown'); ?></p>
                            <p><strong>Publisher:</strong> <?php echo htmlspecialchars($book['Publisher_Name']); ?></p>
                            <p><strong>Year:</strong> <?php echo htmlspecialchars($book['Publication_Year']); ?></p>
                            <p><strong>Stock:</strong>
                                <?php if ($book['Book_Quantity'] > 20): ?>
                                    <span class="badge badge-success">In Stock (<?php echo $book['Book_Quantity']; ?>)</span>
                                <?php elseif ($book['Book_Quantity'] > 0): ?>
                                    <span class="badge badge-warning">Low Stock (<?php echo $book['Book_Quantity']; ?>)</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Out of Stock</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="price"><?php echo number_format($book['Selling_price'], 2); ?> EGP</div>

                        <?php if ($book['Book_Quantity'] > 0 && isset($_SESSION['email'])): ?>
                            <form action="customer-search.php" method="POST">
                                <input type="hidden" name="action" value="add_to_cart">
                                <input type="hidden" name="isbn" value="<?php echo htmlspecialchars($book['ISBN']); ?>">
                                <div class="quantity-control">
                                    <label>Quantity:</label>
                                    <input type="number" name="quantity" value="1" min="1" max="<?php echo $book['Book_Quantity']; ?>" required>
                                </div>
                                <button type="submit" class="btn btn-success" style="width: 100%;">🛒 Add to Cart</button>
                            </form>
                        <?php elseif ($book['Book_Quantity'] > 0): ?>
                            <button class="btn btn-secondary" onclick="window.location.href='login.html'" style="width: 100%;">Login to Buy</button>
                        <?php else: ?>
                            <button class="btn btn-secondary" disabled style="width: 100%;">Out of Stock</button>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-results">
                <p>No books found matching your search criteria.</p>
                <p style="margin-top: 10px;">Try adjusting your filters or <a href="customer-search.php" style="color: #667eea;">browse all books</a>.</p>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>