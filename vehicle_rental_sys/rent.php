<?php
session_start();
if (!isset($_SESSION['uid'])) {
    header('Location: login.html');
    exit();
}
?>
<?php
session_start();
// rent.php - Handles car rental listing submissions
include 'db_connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Use name and email from session
    $owner_name = $_SESSION['name'] ?? '';
    $email = $_SESSION['email'] ?? '';
    $car_make = $_POST['car_make'] ?? '';
    $car_model = $_POST['car_model'] ?? '';
    $year = $_POST['year'] ?? '';
    $price_per_day = $_POST['price_per_day'] ?? '';
    $location = $_POST['location'] ?? '';
    $description = $_POST['description'] ?? '';
    $car_image_url = $_POST['car_image_url'] ?? '';

    // Basic validation
    if ($owner_name && $email && $car_make && $car_model && $year && $price_per_day && $location && $description && $car_image_url) {
        // Prepare SQL statement
        $stmt = $conn->prepare("INSERT INTO cars (owner_name, email, make, model, year, price_per_day, location, description, image, availability) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
        $stmt->bind_param("sssssdsss", $owner_name, $email, $car_make, $car_model, $year, $price_per_day, $location, $description, $car_image_url);
        if ($stmt->execute()) {
            echo "<h2>Car listed for rent successfully!</h2>";
            echo "<a href='rent.html'>List another car</a>";
            echo "<br><a href='dashboard.php'>Go to Dashboard</a>";
        } else {
            echo "<h2>Error: Unable to list car for rent.</h2>";
        }
        $stmt->close();
        $conn->close();
    } else {
        echo "<h2>Please fill in all required fields.</h2>";
    }
} else {
    echo "<h2>Invalid request.</h2>";
}
?>
