<?php
session_start();
if (!isset($_SESSION['uid'])) {
    header('Location: login.html');
    exit();
}

include 'db_connection.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo "<p>Invalid request method.</p>";
    exit();
}

$car_id = intval($_POST['car_id'] ?? 0);
$days = intval($_POST['days'] ?? 0);
$price_per_day = floatval($_POST['price_per_day'] ?? 0);
$user_id = $_SESSION['uid'];

// Basic validation
$errors = [];
if ($car_id <= 0) $errors[] = 'Invalid car ID.';
if ($days <= 0) $errors[] = 'Number of days must be at least 1.';
if ($price_per_day <= 0) $errors[] = 'Invalid price.';

if (!empty($errors)) {
    foreach ($errors as $e) echo '<p>' . htmlspecialchars($e) . '</p>';
    exit();
}

// Re-fetch car to ensure availability and current price
$stmt = $conn->prepare("SELECT price_per_day, availability FROM cars WHERE id = ?");
$stmt->bind_param("i", $car_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    echo "<p>Car not found.</p>";
    exit();
}
$row = $res->fetch_assoc();
if ($row['availability'] != 1) {
    echo "<p>Car is not available.</p>";
    exit();
}
$current_price = floatval($row['price_per_day']);

// Use price from DB to avoid tampering
$total_amount = $current_price * $days;

// Begin transaction
$conn->begin_transaction();

try {
    // Mark car unavailable and set rented_by_uid
    $upd = $conn->prepare("UPDATE cars SET availability = 0, rented_by_uid = ? WHERE id = ? AND availability = 1");
    $upd->bind_param("si", $user_id, $car_id);
    $upd->execute();
    if ($upd->affected_rows === 0) {
        // someone else took it
        throw new Exception('Failed to reserve the car (it may have been booked).');
    }

    // Insert into rentals table. If no rentals table exists, create minimal record in a generic bookings table or skip.
    // We'll try to create a `rentals` table if it doesn't exist.
    $createSql = "CREATE TABLE IF NOT EXISTS rentals (
        id INT AUTO_INCREMENT PRIMARY KEY,
        car_id INT NOT NULL,
        user_id VARCHAR(255) NOT NULL,
        days INT NOT NULL,
        price_per_day DECIMAL(10,2) NOT NULL,
        total_amount DECIMAL(12,2) NOT NULL,
        rented_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB";
    $conn->query($createSql);

    $ins = $conn->prepare("INSERT INTO rentals (car_id, user_id, days, price_per_day, total_amount) VALUES (?, ?, ?, ?, ?)");
    $ins->bind_param("isidd", $car_id, $user_id, $days, $current_price, $total_amount);
    if (!$ins->execute()) {
        throw new Exception('Failed to create rental record.');
    }

    $conn->commit();

    echo "<h2>Booking confirmed!</h2>";
    echo "<p>Car ID: " . htmlspecialchars($car_id) . "</p>";
    echo "<p>Days: " . htmlspecialchars($days) . "</p>";
    echo "<p>Total amount: ₹" . number_format($total_amount, 2) . "</p>";
    echo "<p><a href='dashboard.php'>Go to Dashboard</a></p>";

} catch (Exception $e) {
    $conn->rollback();
    echo "<h2>Error</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
}

// Close
$conn->close();

?>