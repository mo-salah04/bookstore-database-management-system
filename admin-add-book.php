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

// --- Handle Add Book Form Submission ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'add_book') {

    $isbn = trim($_POST['isbn']);
    $title = trim($_POST['title']);
    $publisher_id = (int)$_POST['publisher_id'];
    $publication_year = (int)$_POST['publication_year'];
    $selling_price = (float)$_POST['selling_price'];
    $category = trim($_POST['category']);
    $book_quantity = (int)$_POST['book_quantity'];
    $book_threshold = (int)$_POST['book_threshold'];
    $authors = isset($_POST['authors']) ? $_POST['authors'] : [];

    // Basic validation
    if (empty($isbn) || empty($title) || $publisher_id == 0 || empty($category)) {
        $error_message = "Please fill all required fields.";
    } else {
        // Validate ISBN doesn't already exist
        $check_isbn = "SELECT ISBN FROM Book WHERE ISBN = ?";
        $stmt_check = $conn->prepare($check_isbn);
        $stmt_check->bind_param("s", $isbn);
        $stmt_check->execute();
        $result = $stmt_check->get_result();

        if ($result->num_rows > 0) {
            $error_message = "ISBN already exists in the system.";
            $stmt_check->close();
        } else {
            $stmt_check->close();

            // Validate at least one author
            if (empty($authors) || (count($authors) == 1 && empty(trim($authors[0])))) {
                $error_message = "At least one author is required.";
            } else {
                // Start transaction
                $conn->begin_transaction();

                try {
                    // Insert book
                    $sql_book = "INSERT INTO Book (ISBN, Book_Title, Category, Publisher_ID, Publication_Year, Book_Quantity, Book_Threshold, Selling_price) 
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt_book = $conn->prepare($sql_book);
                    $stmt_book->bind_param("sssiiiid", $isbn, $title, $category, $publisher_id, $publication_year, $book_quantity, $book_threshold, $selling_price);

                    if (!$stmt_book->execute()) {
                        throw new Exception("Error inserting book: " . $stmt_book->error);
                    }
                    $stmt_book->close();

                    // Insert authors
                    $sql_author = "INSERT INTO Authors (ISBN, Author) VALUES (?, ?)";
                    $stmt_author = $conn->prepare($sql_author);

                    foreach ($authors as $author) {
                        $author = trim($author);
                        if (!empty($author)) {
                            $stmt_author->bind_param("ss", $isbn, $author);
                            if (!$stmt_author->execute()) {
                                throw new Exception("Error inserting author: " . $stmt_author->error);
                            }
                        }
                    }
                    $stmt_author->close();

                    // Commit transaction
                    $conn->commit();
                    $success_message = "Book added successfully! ISBN: " . htmlspecialchars($isbn);
                } catch (Exception $e) {
                    $conn->rollback();
                    $error_message = "Error adding book: " . $e->getMessage();
                }
            }
        }
    }
}

// --- Fetch Publishers for Dropdown ---
$publishers = [];
$sql_publishers = "SELECT Publisher_ID, Publisher_Name FROM Publishers ORDER BY Publisher_Name";
$result_publishers = $conn->query($sql_publishers);
while ($row = $result_publishers->fetch_assoc()) {
    $publishers[] = $row;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Book - Admin Panel</title>
    <style>
    <style>
/* ================= RESET ================= */
html, body {
    margin: 0;
    padding: 0;
    width: 100%;
}

body {
    overflow-x: hidden;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

/* ================= BODY ================= */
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
    color: #ffffff;
    display: flex;
    align-items: center;
    gap: 8px;
}

.navbar-menu {
    display: flex;
    gap: 8px;
}

.navbar-menu a {
    color: #e5e7eb;
    text-decoration: none;
    font-weight: 500;
    padding: 8px 14px;
    border-radius: 8px;
    transition: 0.25s;
}

.navbar-menu a:hover,
.navbar-menu a.active {
    background: rgba(255, 255, 255, 0.15);
    color: #ffffff;
}

/* ================= CONTAINER ================= */
.container {
    max-width: 1500px;
    margin: 40px auto;
    padding: 0 25px;
}

/* ================= PAGE HEADER ================= */
.page-header {
    background: #ffffff;
    padding: 26px 30px;
    border-radius: 16px;
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08);
    margin-bottom: 25px;
}

.page-header h1 {
    font-size: 2.3rem;
    color: #1e40af;
    margin-bottom: 6px;
}

.page-header p {
    color: #6b7280;
    font-size: 0.95rem;
}

/* ================= ALERTS ================= */
.alert {
    padding: 14px 18px;
    border-radius: 12px;
    margin-bottom: 22px;
    font-weight: 600;
    font-size: 0.95rem;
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

/* ================= CARDS ================= */
.card {
    background: #ffffff;
    border-radius: 18px;
    padding: 30px;
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08);
    margin-bottom: 30px;
}

.card-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #1e40af;
    margin-bottom: 22px;
    padding-bottom: 10px;
    border-bottom: 1px solid #e5e7eb;
}

/* ================= FORMS ================= */
.form-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group label {
    font-weight: 600;
    font-size: 0.9rem;
    margin-bottom: 4px;
    color: #374151;
}

.form-group input,
.form-group select,
.form-group textarea {
    padding: 12px 14px;
    border-radius: 10px;
    border: 1px solid #d1d5db;
    font-size: 0.95rem;
    transition: 0.2s;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
}

.help-text {
    font-size: 0.8rem;
    color: #6b7280;
    margin-top: 4px;
}

/* ================= AUTHORS ================= */
.author-input-group {
    display: flex;
    gap: 12px;
    align-items: center;
    margin-bottom: 12px;
}

.author-input-group input {
    flex: 1;
}

/* ================= BUTTONS ================= */
.btn {
    padding: 11px 20px;
    border-radius: 10px;
    border: none;
    font-weight: 700;
    font-size: 0.9rem;
    cursor: pointer;
    transition: 0.25s;
}

.btn-primary {
    background: #2563eb;
    color: #ffffff;
}

.btn-primary:hover {
    background: #1e40af;
}

.btn-success {
    background: #10b981;
    color: #ffffff;
}

.btn-success:hover {
    background: #059669;
}

.btn-danger {
    background: #ef4444;
    color: #ffffff;
}

.btn-danger:hover {
    background: #b91c1c;
}

.btn-secondary {
    background: #6b7280;
    color: #ffffff;
}

.btn-secondary:hover {
    background: #4b5563;
}

.btn-small {
    padding: 8px 14px;
    font-size: 0.85rem;
}

/* ================= TABLES ================= */
.books-table {
    background: white;
    border-radius: 18px;
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08);
    overflow: hidden;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background: #1e40af;
    color: white;
    padding: 16px;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

td {
    padding: 16px;
    border-bottom: 1px solid #e5e7eb;
    font-size: 0.9rem;
}

tr:hover {
    background: #f9fafb;
}

/* ================= BADGES ================= */
.badge {
    padding: 6px 14px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 0.8rem;
}

.badge-success { background: #dcfce7; color: #166534; }
.badge-warning { background: #fef3c7; color: #92400e; }
.badge-danger  { background: #fee2e2; color: #991b1b; }

/* ================= RESPONSIVE ================= */
@media (max-width: 1000px) {
    .form-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .navbar-menu {
        display: none;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }
}

</style>

    </style>
</head>

<body>
    <nav class="navbar">
        <div class="navbar-brand">📚 Bookstore Admin</div>
        <div class="navbar-menu">
            <a href="admin-dashboard.php">Dashboard</a>
            <a href="admin-add-book.php" class="active">Add Book</a>
            <a href="admin-manage-books.php">Manage Books</a>
            <a href="admin-orders.php">Orders</a>
            <a href="admin-reports.php">Reports</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>➕ Add New Book</h1>
            <p>Add a new book to the inventory with full details</p>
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

        <div class="alert alert-info">
            <strong>Important:</strong> All fields marked with <span class="required">*</span> are required. The system
            will validate ISBN format and prevent duplicates.
        </div>

        <div class="card">
            <div class="card-title">Book Information</div>

            <form method="POST" action="admin-add-book.php" onsubmit="return validateForm()">
                <input type="hidden" name="action" value="add_book">

                <div class="form-grid">
                    <div class="form-group">
                        <label>ISBN <span class="required">*</span></label>
                        <input type="text" name="isbn" id="isbn" placeholder="978-3-16-148410-0" required>
                        <div class="help-text">Standard 13-digit ISBN format (with dashes)</div>
                    </div>

                    <div class="form-group">
                        <label>Title <span class="required">*</span></label>
                        <input type="text" name="title" placeholder="Enter book title" required>
                    </div>

                    <div class="form-group">
                        <label>Publisher <span class="required">*</span></label>
                        <select name="publisher_id" required>
                            <option value="">Select Publisher</option>
                            <?php foreach ($publishers as $publisher): ?>
                            <option value="<?php echo $publisher['Publisher_ID']; ?>">
                                <?php echo htmlspecialchars($publisher['Publisher_Name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Publication Year <span class="required">*</span></label>
                        <input type="number" name="publication_year" min="1800" max="2025" placeholder="2024" required>
                    </div>

                    <div class="form-group">
                        <label>Selling Price (EGP) <span class="required">*</span></label>
                        <input type="number" name="selling_price" step="0.01" min="0.01" placeholder="299.99" required>
                        <div class="help-text">Price in Egyptian Pounds</div>
                    </div>

                    <div class="form-group">
                        <label>Category <span class="required">*</span></label>
                        <select name="category" required>
                            <option value="">Select Category</option>
                            <option value="Science">Science</option>
                            <option value="Art">Art</option>
                            <option value="Religion">Religion</option>
                            <option value="History">History</option>
                            <option value="Geography">Geography</option>
                        </select>
                        <div class="help-text">Choose one category only</div>
                    </div>

                    <div class="form-group">
                        <label>Initial Stock Quantity <span class="required">*</span></label>
                        <input type="number" name="book_quantity" min="0" placeholder="100" required>
                        <div class="help-text">Number of copies to add to inventory</div>
                    </div>

                    <div class="form-group">
                        <label>Stock Threshold <span class="required">*</span></label>
                        <input type="number" name="book_threshold" min="1" value="10" required>
                        <div class="help-text">Auto-order when stock drops below this</div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Authors <span class="required">*</span></label>
                    <div id="authors-container">
                        <div class="author-input-group">
                            <input type="text" name="authors[]" placeholder="Author name" required>
                            <button type="button" class="btn btn-success btn-small" onclick="addAuthor()">+ Add
                                Another</button>
                        </div>
                    </div>
                    <div class="help-text">Add one or more authors. Click "Add Another" for multiple authors.</div>
                </div>

                <div style="margin-top: 30px;">
                    <button type="submit" class="btn btn-success">✓ Add Book to Inventory</button>
                    <button type="reset" class="btn btn-secondary">↻ Reset Form</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function addAuthor() {
        const container = document.getElementById('authors-container');
        const newGroup = document.createElement('div');
        newGroup.className = 'author-input-group';
        newGroup.innerHTML = `
                <input type="text" name="authors[]" placeholder="Author name" required>
                <button type="button" class="btn btn-secondary btn-small" onclick="removeAuthor(this)">Remove</button>
            `;
        container.appendChild(newGroup);
    }

    function removeAuthor(button) {
        button.parentElement.remove();
    }

    function validateForm() {
        const isbn = document.getElementById('isbn').value;

        // Basic ISBN validation
        if (isbn.length < 10) {
            alert('❌ Please enter a valid ISBN');
            return false;
        }

        // Check at least one author
        const authors = document.querySelectorAll('input[name="authors[]"]');
        let hasAuthor = false;
        authors.forEach(input => {
            if (input.value.trim() !== '') {
                hasAuthor = true;
            }
        });

        if (!hasAuthor) {
            alert('❌ Please add at least one author');
            return false;
        }

        return true;
    }
    </script>
</body>

</html>