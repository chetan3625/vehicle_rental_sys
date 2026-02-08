<?php
// Database credentials
$host = 'localhost'; // Change to your database host (e.g., localhost or IP)
$username = 'root'; // Your database username
$password = ''; // Your database password
$dbname = 'drivehub'; // Your database name

// Create connection
$conn = new mysqli($host, $username, $password, $dbname);

// Check the connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
