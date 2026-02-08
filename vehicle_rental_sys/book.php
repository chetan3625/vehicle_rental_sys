<?php
session_start();
if (!isset($_SESSION['uid'])) {
    header('Location: login.html');
    exit();
}
?>
<?php
// book.php - Mark car as rented by user
include 'db_connection.php';

$car_id = $_GET['id'] ?? '';
$user_id = $_SESSION['uid'] ?? '';

if ($car_id && $user_id) {
	$stmt = $conn->prepare("UPDATE cars SET availability = 0, rented_by_uid = ? WHERE id = ?");
	$stmt->bind_param("ss", $user_id, $car_id);
	if ($stmt->execute()) {
		echo "<h2>Car booked successfully!</h2>";
		echo "<a href='dashboard.php'>Go to Dashboard</a>";
	} else {
		echo "<h2>Error: Unable to book car.</h2>";
	}
	$stmt->close();
	$conn->close();
} else {
	echo "<h2>Invalid car ID or user session.</h2>";
}
?>