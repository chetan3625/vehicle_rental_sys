<?php
session_start();
include 'db_connection.php';

$rental_id = intval($_GET['rental_id'] ?? 0);
if (!$rental_id) {
    echo "<p>Invalid rental id.</p>";
    exit();
}

$stmt = $conn->prepare("SELECT r.*, c.make, c.model, c.year, c.image FROM rentals r LEFT JOIN cars c ON r.car_id = c.id WHERE r.id = ? LIMIT 1");
$stmt->bind_param('i', $rental_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    echo "<p>Booking not found.</p>";
    exit();
}
$row = $res->fetch_assoc();

?>
<!DOCTYPE html>
<html lang="en">
<head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Payment Successful - DriveHub</title>
        <!-- Tailwind CDN -->
        <script src="https://cdn.tailwindcss.com"></script>
        <style>
        /* Animated circle & check drawing */
        .circle { stroke-dasharray: 314; stroke-dashoffset: 314; animation: draw 0.8s ease forwards; }
        .check { stroke-dasharray: 100; stroke-dashoffset: 100; animation: draw 0.5s 0.85s ease forwards; }
        @keyframes draw { to { stroke-dashoffset: 0; } }
        /* pop animation for the container */
        .pop { transform-origin: center; animation: pop 0.5s ease forwards; }
        @keyframes pop { from { transform: scale(.8); opacity: 0 } to { transform: scale(1); opacity: 1 } }
        </style>
</head>
<body class="bg-slate-50 text-slate-800 py-12">
    <div class="max-w-3xl mx-auto bg-white p-8 rounded-lg shadow-lg pop">
        <div class="flex flex-col items-center gap-6">
            <!-- Animated green tick -->
            <div class="w-36 h-36 flex items-center justify-center bg-green-50 rounded-full">
                <svg class="w-24 h-24" viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <circle cx="60" cy="60" r="50" fill="none" stroke="#10B981" stroke-width="6" class="circle" />
                    <path d="M35 65 L52 82 L86 46" fill="none" stroke="#059669" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" class="check" />
                </svg>
            </div>

            <div class="text-center">
                <h1 class="text-2xl font-semibold">Payment Successful</h1>
                <p class="text-slate-600 mt-2">Thank you — your booking is confirmed.</p>
            </div>
        </div>

        <div class="mt-8 border-t pt-6">
            <h2 class="text-lg font-medium mb-4">Booking details</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <p class="text-sm text-slate-500">Booking ID</p>
                    <p class="font-medium"><?= htmlspecialchars($row['id']) ?></p>

                    <p class="text-sm text-slate-500 mt-3">Car</p>
                    <p class="font-medium"><?= htmlspecialchars($row['year'] . ' ' . $row['make'] . ' ' . $row['model']) ?></p>

                    <p class="text-sm text-slate-500 mt-3">Days</p>
                    <p class="font-medium"><?= htmlspecialchars($row['days']) ?></p>
                </div>

                <div>
                    <p class="text-sm text-slate-500">Total paid</p>
                    <p class="font-medium">₹<?= number_format($row['total_amount'], 2) ?></p>

                    <p class="text-sm text-slate-500 mt-3">Payment ID</p>
                    <p class="font-medium"><?= htmlspecialchars($row['razorpay_payment_id'] ?? '') ?></p>

                </div>
            </div>

            <!-- <?php if (!empty($row['image'])): ?>
                <div class="mt-6">
                    <img src="<?= htmlspecialchars($row['image']) ?>" alt="Car image" class="w-full rounded-md" />
                </div>
            <?php endif; ?> -->

            <div class="mt-6">
                <a href="dashboard.php" class="inline-block bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">Go to Dashboard</a>
            </div>
        </div>
    </div>
</body>
</html>
