<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "bookstore_db";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "Connected successfully\n";

// Check if Admin table exists
$checkTable = $conn->query("SHOW TABLES LIKE 'Admin'");
if ($checkTable->num_rows > 0) {
    echo "Table 'Admin' exists.\n";
    
    // Show columns
    $columns = $conn->query("SHOW COLUMNS FROM Admin");
    echo "Columns in Admin table:\n";
    while($row = $columns->fetch_assoc()) {
        echo $row['Field'] . " - " . $row['Type'] . "\n";
    }

    // Check for admin user
    $result = $conn->query("SELECT * FROM Admin");
    if ($result->num_rows > 0) {
        echo "Admin users found: " . $result->num_rows . "\n";
        while($row = $result->fetch_assoc()) {
            print_r($row);
        }
    } else {
        echo "No admin users found.\n";
    }

} else {
    echo "Table 'Admin' does NOT exist.\n";
    
    // Check if 'admin' lowercase exists
    $checkTableLower = $conn->query("SHOW TABLES LIKE 'admin'");
    if ($checkTableLower->num_rows > 0) {
        echo "Table 'admin' (lowercase) exists.\n";
         // Show columns
        $columns = $conn->query("SHOW COLUMNS FROM admin");
        echo "Columns in admin table:\n";
        while($row = $columns->fetch_assoc()) {
            echo $row['Field'] . " - " . $row['Type'] . "\n";
        }
    }
}

$conn->close();
?>
