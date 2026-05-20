<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Database configuration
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

$login_err = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Get and sanitize input
    $input_username = trim($_POST["username"] ?? '');
    $input_password = trim($_POST["password"] ?? '');
    $login_type = trim($_POST['login_type'] ?? '');

    // Validate inputs
    if (empty($input_username)) {
        $login_err = "Username is required.";
    } elseif (empty($input_password)) {
        $login_err = "Password is required.";
    } elseif (empty($login_type)) {
        $login_err = "Please select login type.";
    }

    // Validate login type and set table/column names
    if (empty($login_err)) {
        if ($login_type === 'customer') {
            $table = 'Customer';
            $email_col = 'Customer_Email';
            $username_col = 'Customer_Username';
            $password_col = 'Customer_Password';
            $redirect = 'customer-search.php';  // Changed from .html to .php
        } elseif ($login_type === 'admin') {
            $table = 'Admin';
            $email_col = 'Admin_Email';
            $username_col = 'Admin_Username';
            $password_col = 'Admin_Password';
            $redirect = 'admin-dashboard.php';  // Changed from .html to .php
        } else {
            $login_err = "Invalid login type.";
        }
    }

    // Proceed if no errors
    if (empty($login_err)) {
        // Prepare SQL statement
        $sql = "SELECT $email_col, $username_col, $password_col FROM $table WHERE $username_col = ?";

        if ($stmt = $conn->prepare($sql)) {
            // Bind parameters
            $stmt->bind_param("s", $input_username);

            // Execute statement
            if ($stmt->execute()) {
                $stmt->store_result();

                // Check if username exists
                if ($stmt->num_rows == 1) {
                    // Bind result variables
                    $stmt->bind_result($email, $db_username, $stored_password);
                    $stmt->fetch();

                    // Verify password (SHA256 hash)
                    $hashed_input = hash('sha256', $input_password);

                    if ($hashed_input === $stored_password) {
                        // Password is correct, start a new session
                        session_regenerate_id(true);

                        // Store data in session variables
                        $_SESSION["loggedin"] = true;
                        $_SESSION["email"] = $email;
                        $_SESSION["username"] = $db_username;
                        $_SESSION["user_type"] = $login_type;

                        // Store admin-specific session for admin pages
                        if ($login_type === 'admin') {
                            $_SESSION["admin_email"] = $email;
                        }

                        // Redirect to appropriate page
                        header("location: $redirect");
                        exit;
                    } else {
                        $login_err = "Invalid username or password.";
                    }
                } else {
                    $login_err = "Invalid username or password.";
                }
            } else {
                $login_err = "Database query error: " . $stmt->error;
            }

            // Close statement
            $stmt->close();
        } else {
            $login_err = "Database preparation error: " . $conn->error;
        }
    }

    // Show error and redirect back to login
    if (!empty($login_err)) {
        echo "<!DOCTYPE html>
        <html>
        <head>
            <title>Login Error</title>
        </head>
        <body>
            <script>
                alert('" . addslashes($login_err) . "');
                window.location.href='login.html';
            </script>
        </body>
        </html>";
        exit;
    }
} else {
    // If accessed directly without POST
    header("location: login.html");
    exit;
}

// Close connection
$conn->close();
