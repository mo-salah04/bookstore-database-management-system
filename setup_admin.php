<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "bookstore_db";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 1. Create Admin Table
$sql = "CREATE TABLE IF NOT EXISTS Admin (
    Admin_Username VARCHAR(255) PRIMARY KEY,
    Admin_Email VARCHAR(255) NOT NULL,
    Admin_Password VARCHAR(255) NOT NULL
)";

if ($conn->query($sql) === TRUE) {
    echo "Table Admin created successfully (or already exists).\n";
} else {
    echo "Error creating table: " . $conn->error . "\n";
}

// 2. Insert Default Admin User
// Hash the password 'admin123' using SHA-256 to match login.php
$admin_user = "admin";
$admin_pass = hash("sha256", "admin123");
$admin_email = "admin@bookstore.com";

// Check if admin exists first
$check = $conn->query("SELECT * FROM Admin WHERE Admin_Username = '$admin_user'");
if ($check->num_rows == 0) {
    $sql_insert = "INSERT INTO Admin (Admin_Username, Admin_Email, Admin_Password) 
                   VALUES ('$admin_user', '$admin_email', '$admin_pass')";
    
    if ($conn->query($sql_insert) === TRUE) {
        echo "Default admin user created.\nUsername: admin\nPassword: admin123\n";
    } else {
        echo "Error creating admin user: " . $conn->error . "\n";
    }
} else {
    echo "Admin user 'admin' already exists.\n";
}

$conn->close();
?>
