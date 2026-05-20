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
$edit_book = null;

// --- Handle Update Book ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'update_book') {
    $isbn = trim($_POST['isbn']);
    $title = trim($_POST['title']);
    $publisher_id = (int)$_POST['publisher_id'];
    $publication_year = (int)$_POST['publication_year'];
    $selling_price = (float)$_POST['selling_price'];
    $category = trim($_POST['category']);
    $book_quantity = (int)$_POST['book_quantity'];
    $book_threshold = (int)$_POST['book_threshold'];

    // Check if quantity update would cause negative stock
    $check_sql = "SELECT Book_Quantity FROM Book WHERE ISBN = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("s", $isbn);
    $stmt->execute();
    $result = $stmt->get_result();
    $current_book = $result->fetch_assoc();
    $stmt->close();

    if ($current_book && $book_quantity < 0) {
        $error_message = "Cannot set negative quantity. Current quantity: " . $current_book['Book_Quantity'];
    } else {
        // Update book
        $sql_update = "UPDATE Book SET Book_Title = ?, Category = ?, Publisher_ID = ?, Publication_Year = ?, Book_Quantity = ?, Book_Threshold = ?, Selling_price = ? WHERE ISBN = ?";
        $stmt = $conn->prepare($sql_update);
        $stmt->bind_param("ssiiiids", $title, $category, $publisher_id, $publication_year, $book_quantity, $book_threshold, $selling_price, $isbn);

        if ($stmt->execute()) {
            $success_message = "Book updated successfully!";
        } else {
            $error_message = "Error updating book: " . $stmt->error;
        }
        $stmt->close();
    }
}

// --- Handle Delete Book ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'delete_book') {
    $isbn = trim($_POST['isbn']);

    // Check if book has orders (foreign key constraint)
    $check_orders = "SELECT COUNT(*) as count FROM Order_items WHERE ISBN = ?";
    $stmt = $conn->prepare($check_orders);
    $stmt->bind_param("s", $isbn);
    $stmt->execute();
    $result = $stmt->get_result();
    $has_orders = $result->fetch_assoc()['count'] > 0;
    $stmt->close();

    if ($has_orders) {
        $error_message = "Cannot delete book with existing orders. Book has order history.";
    } else {
        // Delete authors first (cascade should handle this, but explicit is safer)
        $sql_delete_authors = "DELETE FROM Authors WHERE ISBN = ?";
        $stmt = $conn->prepare($sql_delete_authors);
        $stmt->bind_param("s", $isbn);
        $stmt->execute();
        $stmt->close();

        // Delete book
        $sql_delete = "DELETE FROM Book WHERE ISBN = ?";
        $stmt = $conn->prepare($sql_delete);
        $stmt->bind_param("s", $isbn);

        if ($stmt->execute()) {
            $success_message = "Book deleted successfully!";
        } else {
            $error_message = "Error deleting book: " . $stmt->error;
        }
        $stmt->close();
    }
}

// --- Handle Edit Request ---
if (isset($_GET['edit'])) {
    $isbn = trim($_GET['edit']);

    $sql_book = "SELECT b.*, p.Publisher_Name FROM Book b JOIN Publishers p ON b.Publisher_ID = p.Publisher_ID WHERE b.ISBN = ?";
    $stmt = $conn->prepare($sql_book);
    $stmt->bind_param("s", $isbn);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_book = $result->fetch_assoc();
    $stmt->close();

    // Get authors
    if ($edit_book) {
        $sql_authors = "SELECT Author FROM Authors WHERE ISBN = ?";
        $stmt = $conn->prepare($sql_authors);
        $stmt->bind_param("s", $isbn);
        $stmt->execute();
        $result = $stmt->get_result();
        $authors = [];
        while ($row = $result->fetch_assoc()) {
            $authors[] = $row['Author'];
        }
        $edit_book['authors'] = $authors;
        $stmt->close();
    }
}

// --- Fetch All Books ---
$isbn_search   = isset($_GET['isbn']) ? "%" . trim($_GET['isbn']) . "%" : "%";
$title_search  = isset($_GET['title']) ? "%" . trim($_GET['title']) . "%" : "%";
$author_search = isset($_GET['author']) ? "%" . trim($_GET['author']) . "%" : "%";
$category      = isset($_GET['category']) && $_GET['category'] !== '' ? $_GET['category'] : "%";
$publisher     = isset($_GET['publisher']) && $_GET['publisher'] !== '' ? $_GET['publisher'] : "%";
$sql_books = "
    SELECT 
        b.ISBN, 
        b.Book_Title, 
        b.Category, 
        b.Book_Quantity, 
        b.Book_Threshold,
        b.Selling_price,
        p.Publisher_Name,
        GROUP_CONCAT(a.Author SEPARATOR ', ') AS Authors
    FROM Book b
    JOIN Publishers p ON b.Publisher_ID = p.Publisher_ID
    LEFT JOIN Authors a ON b.ISBN = a.ISBN
    WHERE 
        b.ISBN LIKE ?
        AND b.Book_Title LIKE ?
        AND b.Category LIKE ?
        AND p.Publisher_Name LIKE ?
    GROUP BY b.ISBN
    HAVING (? = '%' OR Authors LIKE ?)
    ORDER BY b.Book_Title
";


$books = [];
$stmt = $conn->prepare($sql_books);
$stmt->bind_param(
    "ssssss",
    $isbn_search,
    $title_search,
    $category,
    $publisher,
    $author_search,
    $author_search
);
$stmt->execute();

$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $books[] = $row;
}
$stmt->close();

// Fetch publishers for dropdown
$publishers = [];
$sql_publishers = "SELECT Publisher_ID, Publisher_Name FROM Publishers ORDER BY Publisher_Name";
$result = $conn->query($sql_publishers);
while ($row = $result->fetch_assoc()) {
    $publishers[] = $row;
}
// Fetch categories for dropdown (ADMIN advanced search)
$categories = [];
$sql_categories = "SELECT DISTINCT Category FROM Book ORDER BY Category";
$result = $conn->query($sql_categories);
while ($row = $result->fetch_assoc()) {
    $categories[] = $row['Category'];
}


$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Books - Admin Panel</title>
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
            <a href="admin-dashboard.php">Dashboard</a>
            <a href="admin-add-book.php">Add Book</a>
            <a href="admin-manage-books.php" class="active">Manage Books</a>
            <a href="admin-orders.php">Orders</a>
            <a href="admin-reports.php">Reports</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>📝 Manage Books</h1>
            <p>Edit, update, or remove books from inventory</p>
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

        <div class="search-box">
    <form method="GET" action="admin-manage-books.php">

        <div class="form-group">
            <input type="text" name="isbn" placeholder="Search by ISBN"
                   value="<?php echo htmlspecialchars($_GET['isbn'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <input type="text" name="title" placeholder="Search by Title"
                   value="<?php echo htmlspecialchars($_GET['title'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <input type="text" name="author" placeholder="Search by Author"
                   value="<?php echo htmlspecialchars($_GET['author'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <select name="category">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat; ?>"
                        <?php echo (($_GET['category'] ?? '') === $cat) ? 'selected' : ''; ?>>
                        <?php echo $cat; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <select name="publisher">
                <option value="">All Publishers</option>
                <?php foreach ($publishers as $pub): ?>
                    <option value="<?php echo $pub['Publisher_Name']; ?>"
                        <?php echo (($_GET['publisher'] ?? '') === $pub['Publisher_Name']) ? 'selected' : ''; ?>>
                        <?php echo $pub['Publisher_Name']; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">🔍 Search</button>

    </form>
</div>

        <div class="books-table">
            <table>
                <thead>
                    <tr>
                        <th>ISBN</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Stock</th>
                        <th>Threshold</th>
                        <th>Price</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($books as $book): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($book['ISBN']); ?></td>
                            <td><?php echo htmlspecialchars($book['Book_Title']); ?></td>
                            <td><?php echo htmlspecialchars($book['Category']); ?></td>
                            <td>
                                <?php if ($book['Book_Quantity'] == 0): ?>
                                    <span class="badge badge-danger"><?php echo $book['Book_Quantity']; ?></span>
                                <?php elseif ($book['Book_Quantity'] < $book['Book_Threshold']): ?>
                                    <span class="badge badge-warning"><?php echo $book['Book_Quantity']; ?></span>
                                <?php else: ?>
                                    <span class="badge badge-success"><?php echo $book['Book_Quantity']; ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $book['Book_Threshold']; ?></td>
                            <td><?php echo number_format($book['Selling_price'], 2); ?> EGP</td>
                            <td>
                                <a href="admin-manage-books.php?edit=<?php echo urlencode($book['ISBN']); ?>" class="btn btn-primary">✏️ Edit</a>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this book? This cannot be undone!');">
                                    <input type="hidden" name="action" value="delete_book">
                                    <input type="hidden" name="isbn" value="<?php echo htmlspecialchars($book['ISBN']); ?>">
                                    <button type="submit" class="btn btn-danger">🗑️ Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal <?php echo $edit_book ? 'active' : ''; ?>" id="editModal">
        <div class="modal-content">
            <h2 style="color: #2a5298; margin-bottom: 20px;">Edit Book</h2>
            <?php if ($edit_book): ?>
                <form method="POST" action="admin-manage-books.php">
                    <input type="hidden" name="action" value="update_book">
                    <input type="hidden" name="isbn" value="<?php echo htmlspecialchars($edit_book['ISBN']); ?>">

                    <div class="form-group">
                        <label>ISBN (Cannot be changed)</label>
                        <input type="text" value="<?php echo htmlspecialchars($edit_book['ISBN']); ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="title" value="<?php echo htmlspecialchars($edit_book['Book_Title']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Publisher</label>
                        <select name="publisher_id" required>
                            <?php foreach ($publishers as $pub): ?>
                                <option value="<?php echo $pub['Publisher_ID']; ?>" <?php echo ($pub['Publisher_ID'] == $edit_book['Publisher_ID']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($pub['Publisher_Name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" required>
                            <?php $categories = ['Science', 'Art', 'Religion', 'History', 'Geography']; ?>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat; ?>" <?php echo ($cat == $edit_book['Category']) ? 'selected' : ''; ?>>
                                    <?php echo $cat; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Publication Year</label>
                        <input type="number" name="publication_year" value="<?php echo $edit_book['Publication_Year']; ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Stock Quantity</label>
                        <input type="number" name="book_quantity" value="<?php echo $edit_book['Book_Quantity']; ?>" min="0" required>
                    </div>

                    <div class="form-group">
                        <label>Threshold</label>
                        <input type="number" name="book_threshold" value="<?php echo $edit_book['Book_Threshold']; ?>" min="1" required>
                    </div>

                    <div class="form-group">
                        <label>Selling Price (EGP)</label>
                        <input type="number" step="0.01" name="selling_price" value="<?php echo $edit_book['Selling_price']; ?>" required>
                    </div>

                    <button type="submit" class="btn btn-primary">💾 Update Book</button>
                    <a href="admin-manage-books.php" class="btn btn-danger">✗ Cancel</a>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>
