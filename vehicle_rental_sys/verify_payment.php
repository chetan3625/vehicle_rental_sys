<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['uid'])) {
    echo json_encode(['error' => 'not_logged_in']);
    exit();
}

include 'db_connection.php';
include 'razorpay_config.php';

$raw = json_decode(file_get_contents('php://input'), true);
$razorpay_payment_id = $raw['razorpay_payment_id'] ?? '';
$razorpay_order_id = $raw['razorpay_order_id'] ?? '';
$razorpay_signature = $raw['razorpay_signature'] ?? '';
$car_id = intval($raw['car_id'] ?? 0);
$days = intval($raw['days'] ?? 0);

if (!$razorpay_payment_id || !$razorpay_order_id || !$razorpay_signature || $car_id <= 0 || $days <= 0) {
    echo json_encode(['error' => 'invalid_input']);
    exit();
}

// verify signature
$data = $razorpay_order_id . '|' . $razorpay_payment_id;
$expected_signature = hash_hmac('sha256', $data, $razorpay_key_secret);
// --- DEBUG LOG: write expected vs received to a temp log for troubleshooting ---
$logLine = date('c') . " | user:" . ($_SESSION['uid'] ?? '') . " | order:" . $razorpay_order_id . " | payment:" . $razorpay_payment_id . " | expected:" . $expected_signature . " | received:" . $razorpay_signature . PHP_EOL;
@file_put_contents(__DIR__ . '/razorpay_debug.log', $logLine, FILE_APPEND | LOCK_EX);
// Remove the above debug logging after you finish troubleshooting.
if (!hash_equals($expected_signature, $razorpay_signature)) {
    echo json_encode(['error' => 'invalid_signature']);
    exit();
}

// fetch car and price
$stmt = $conn->prepare("SELECT price_per_day, availability FROM cars WHERE id = ?");
$stmt->bind_param('i', $car_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    echo json_encode(['error' => 'car_not_found']);
    exit();
}
$car = $res->fetch_assoc();
if ($car['availability'] != 1) {
    echo json_encode(['error' => 'not_available']);
    exit();
}

$current_price = floatval($car['price_per_day']);
$total_amount = $current_price * $days;

$conn->begin_transaction();
try {
    $upd = $conn->prepare("UPDATE cars SET availability = 0, rented_by_uid = ? WHERE id = ? AND availability = 1");
    $user_id = $_SESSION['uid'];
    $upd->bind_param('si', $user_id, $car_id);
    $upd->execute();
    if ($upd->affected_rows === 0) throw new Exception('failed_reserve');

    $createSql = "CREATE TABLE IF NOT EXISTS rentals (
        id INT AUTO_INCREMENT PRIMARY KEY,
        car_id INT NOT NULL,
        user_id VARCHAR(255) NOT NULL,
        days INT NOT NULL,
        price_per_day DECIMAL(10,2) NOT NULL,
        total_amount DECIMAL(12,2) NOT NULL,
        razorpay_order_id VARCHAR(255),
        razorpay_payment_id VARCHAR(255),
        rented_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB";
    $conn->query($createSql);


    $ins = $conn->prepare("INSERT INTO rentals (car_id, user_id, days, price_per_day, total_amount, razorpay_order_id, razorpay_payment_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $ins->bind_param('isiddss', $car_id, $user_id, $days, $current_price, $total_amount, $razorpay_order_id, $razorpay_payment_id);
    if (!$ins->execute()) throw new Exception('failed_insert_rental');

    $conn->commit();
    // Return rental id so client can redirect to a success page
    $rental_id = $ins->insert_id ?? null;

    $successUrl = 'payment_success.php?rental_id=' . urlencode($rental_id);
    echo json_encode(['success' => true, 'total_amount' => $total_amount, 'rental_id' => $rental_id, 'success_url' => $successUrl]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['error' => $e->getMessage()]);
}

?>
