<?php
// Include database connection
include 'db_connection.php';

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve data from the form
    $make = $_POST['make'];
    $model = $_POST['model'];
    $year = $_POST['year'];
    $price = $_POST['price'];
    $photo = $_POST['photo'];
    $mileage = $_POST['mileage'];
    $cond = $_POST['condition'];
    $description = $_POST['description'];

    // Prepare and bind
    $stmt = $conn->prepare("INSERT INTO cars (id, make, model, year, mileage, price, cond, description, photo) VALUES (0, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssidsiss", $make, $model, $year, $mileage, $price, $cond, $description, $photo);

    // Execute the statement
    if ($stmt->execute()) {
        // Redirect to listings.php on successful submission
        header("Location: listings.php");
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