<?php
    // Database connection
    include 'db_connection.php';

    // Retrieve data from admin table
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $admin_username = $_POST['username'];
        $admin_password = $_POST['password'];

        // Prepare and bind
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->bind_param("s", $admin_username);
        $stmt->execute();
        $result = $stmt->get_result();
        // Check if the user exists
        echo "result rows: " . $result->num_rows; // Debugging line
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            // Verify password
            if ($admin_password == $row['password']) {
                // Successful login
                session_start();
                $_SESSION['loggedin'] = true;
                $_SESSION['uid'] = $row['id'];
                $_SESSION['username'] = $admin_username;
                $_SESSION['name'] = $row['name'];
                $_SESSION['email'] = $row['email'];
                header("Location: dashboard.php");
                exit();
            } else {
                echo "Invalid password.";
            }
        } else {
            echo "No user found.";
        }
    }

    $conn->close();
?>