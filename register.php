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

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Retrieve and sanitize inputs
    $email = trim($_POST['email']);
    $user_username = trim($_POST['username']);
    $user_password = trim($_POST['password']);
    $fn = trim($_POST['first_name']);
    $ln = trim($_POST['last_name']);
    $address = trim($_POST['address']);
    $phone = trim($_POST['phone']);

    // Validate required fields
    if (empty($email) || empty($user_username) || empty($user_password) || empty($fn) || empty($ln)) {
        echo "<script>alert('❌ All required fields must be filled.'); window.location.href='register.html';</script>";
        exit();
    }

    // Check if username already exists
    $check_username = "SELECT Customer_Username FROM Customer WHERE Customer_Username = ?";
    $stmt_check = $conn->prepare($check_username);
    $stmt_check->bind_param("s", $user_username);
    $stmt_check->execute();
    $result = $stmt_check->get_result();

    if ($result->num_rows > 0) {
        $stmt_check->close();
        echo "<script>alert('❌ Username already exists. Please choose a different username.'); window.location.href='register.html';</script>";
        exit();
    }
    $stmt_check->close();

    // Check if email already exists
    $check_email = "SELECT Customer_Email FROM Customer WHERE Customer_Email = ?";
    $stmt_check = $conn->prepare($check_email);
    $stmt_check->bind_param("s", $email);
    $stmt_check->execute();
    $result = $stmt_check->get_result();

    if ($result->num_rows > 0) {
        $stmt_check->close();
        echo "<script>alert('❌ Email already exists. Please use a different email.'); window.location.href='register.html';</script>";
        exit();
    }
    $stmt_check->close();

    // Hash the password using SHA2 (to match your database schema)
    $hashed_password = hash('sha256', $user_password);

    // Insert new customer
    $sql = "INSERT INTO Customer (Customer_Email, Customer_Username, Customer_Password, Customer_FN, Customer_LN, Customer_Address, Customer_Phone) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("sssssss", $email, $user_username, $hashed_password, $fn, $ln, $address, $phone);

        if ($stmt->execute()) {
            $stmt->close();
            $conn->close();
            echo "<script>alert('✓ Registration successful! You can now login.'); window.location.href='login.html';</script>";
            exit();
        } else {
            $stmt->close();
            echo "<script>alert('❌ Registration failed: " . addslashes($stmt->error) . "'); window.location.href='register.html';</script>";
            exit();
        }
    } else {
        echo "<script>alert('❌ Database error: " . addslashes($conn->error) . "'); window.location.href='register.html';</script>";
        exit();
    }
}

$conn->close();
