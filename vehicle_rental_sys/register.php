<?php
session_start();
// Include database connection
include 'db_connection.php';

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve data from the form
    $name = $_POST['newName']; // Assuming you have a name field in the form
    $username = $_POST['newUsername'];
    $email = $_POST['newEmail']; // Assuming you have an email field in the form
    $password = $_POST['newPassword']; // Assuming you have a password field in the form

    // Prepare and bind
    $stmt = $conn->prepare("INSERT INTO admin (name, username, email, password) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $username, $email, $password);

    // Execute the statement
    if ($stmt->execute()) {
        // Store user info in session
        $_SESSION['loggedin'] = true;
        $_SESSION['uid'] = $conn->insert_id; // Get the last inserted ID
        $_SESSION['name'] = $name;
        $_SESSION['email'] = $email;
        $_SESSION['username'] = $username;
        // Redirect to dashboard.php on successful registration
        header("Location: dashboard.php");
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }

    // Close the statement
    $stmt->close();
}

// Close the database connection
$conn->close();
?>