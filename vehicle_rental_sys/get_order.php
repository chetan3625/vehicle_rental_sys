<?php
// get_order.php?order_id=<razorpay_order_id>
include 'db_connection.php';
$order_id = $_GET['order_id'] ?? '';
if (!$order_id) { echo json_encode(['error' => 'missing_order_id']); exit(); }
$stmt = $conn->prepare("SELECT * FROM orders WHERE razorpay_order_id = ? LIMIT 1");
$stmt->bind_param('s', $order_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res && $res->num_rows > 0) {
    echo json_encode($res->fetch_assoc());
} else {
    echo json_encode(['error' => 'not_found']);
}
?>
