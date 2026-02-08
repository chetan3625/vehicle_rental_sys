<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['uid'])) {
    echo json_encode(['error' => 'not_logged_in']);
    exit();
}

include 'db_connection.php';
include 'razorpay_config.php';

// Expect POST: car_id, days
$raw = json_decode(file_get_contents('php://input'), true);
$car_id = intval($raw['car_id'] ?? 0);
$days = intval($raw['days'] ?? 0);

if ($car_id <= 0 || $days <= 0) {
    echo json_encode(['error' => 'invalid_input']);
    exit();
}

// fetch current price and availability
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

$price = floatval($car['price_per_day']);
$amount = $price * $days; // in INR

// Razorpay expects amount in paise (integer)
$amount_paise = intval(round($amount * 100));

// create order via Razorpay REST API using basic auth
$orderData = [
    'amount' => $amount_paise,
    'currency' => 'INR',
    'receipt' => 'rcpt_' . time() . '_' . $car_id,
    'payment_capture' => 1
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://api.razorpay.com/v1/orders');
curl_setopt($ch, CURLOPT_USERPWD, $razorpay_key_id . ':' . $razorpay_key_secret);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($orderData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
$response = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
if ($response === false) {
    echo json_encode(['error' => 'curl_error', 'message' => curl_error($ch)]);
    exit();
}
curl_close($ch);

$respObj = json_decode($response, true);
if ($code !== 200 && $code !== 201) {
    echo json_encode(['error' => 'razorpay_error', 'response' => $respObj]);
    exit();
}

// Persist order.id to local DB for later verification and reconciliation
$razorpay_order_id = $respObj['id'] ?? null;
if ($razorpay_order_id) {
    $createSql = "CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        razorpay_order_id VARCHAR(255) NOT NULL,
        user_id VARCHAR(255) NOT NULL,
        car_id INT NOT NULL,
        days INT NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB";
    $conn->query($createSql);

    $user_id = $_SESSION['uid'];
    $ins = $conn->prepare("INSERT INTO orders (razorpay_order_id, user_id, car_id, days, amount) VALUES (?, ?, ?, ?, ?)");
    $ins->bind_param('ssiid', $razorpay_order_id, $user_id, $car_id, $days, $amount);
    $ins->execute();
}

// Return order details to client
echo json_encode(['order' => $respObj, 'amount' => $amount, 'amount_paise' => $amount_paise]);

?>
