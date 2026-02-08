<?php
session_start();
if (!isset($_SESSION['uid'])) {
    header('Location: login.html');
    exit();
}

// rent_details.php - Collect number of days and calculate amount before confirming booking
include 'db_connection.php';
// include Razorpay public key id for client-side Checkout
if (file_exists(__DIR__ . '/razorpay_config.php')) {
    include 'razorpay_config.php';
}

$id = $_GET['id'] ?? null;
if (!$id) {
    echo "<p>Invalid car ID.</p>";
    exit();
}

$stmt = $conn->prepare("SELECT id, make, model, year, price_per_day, image, description, availability FROM cars WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    echo "<p>Car not found.</p>";
    exit();
}
$car = $result->fetch_assoc();
if ($car['availability'] != 1) {
    echo "<p>This car is not available for booking.</p>";
    exit();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rent Details - <?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background:#f7f7f7; color:#333; margin:0 }
        header { background: linear-gradient(135deg, #1e3c72, #2a5298); color:white; padding:1.5rem; text-align:center }
        .container { max-width:900px; margin:2rem auto; background:white; padding:1.5rem; border-radius:8px; box-shadow:0 6px 20px rgba(0,0,0,0.08) }
        .car-top { display:flex; gap:1.5rem; align-items:center }
        .car-top img { width:320px; height:200px; object-fit:cover; border-radius:6px }
        .car-meta { flex:1 }
        label { display:block; margin:0.5rem 0 0.25rem }
        input[type="number"] { width:120px; padding:0.5rem; border-radius:6px; border:1px solid #ccc }
        .amount { font-size:1.25rem; font-weight:600; margin-top:0.5rem }
        .actions { margin-top:1rem }
        button { padding:0.6rem 1rem; border-radius:6px; border:none; cursor:pointer }
        .btn-primary { background:#007bff; color:#fff }
        .btn-secondary { background:#e0e0e0; margin-left:0.5rem }
    </style>
</head>
<body>
<header>
    <h1>Rent - <?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?></h1>
</header>

<div class="container">
    <div class="car-top">
        <img src="<?= htmlspecialchars($car['image']) ?>" alt="<?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?>">
        <div class="car-meta">
            <h2><?= htmlspecialchars($car['year'] . ' ' . $car['make'] . ' ' . $car['model']) ?></h2>
            <p><?= nl2br(htmlspecialchars($car['description'])) ?></p>
            <p><strong>Price per day:</strong> ₹<span id="pricePerDay"><?= htmlspecialchars($car['price_per_day']) ?></span></p>

            <form id="rentForm">
                <input type="hidden" id="car_id" name="car_id" value="<?= htmlspecialchars($car['id']) ?>">

                <label for="days">Number of days</label>
                <input id="days" name="days" type="number" min="1" value="1" required>

                <p class="amount">Total amount: ₹<span id="totalAmount"><?= htmlspecialchars($car['price_per_day']) ?></span></p>

                <div class="actions">
                    <button id="payBtn" type="button" class="btn-primary">Pay & Confirm Booking</button>
                    <a href="rentaldetails.php?id=<?= htmlspecialchars($car['id']) ?>"><button type="button" class="btn-secondary">Cancel</button></a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function(){
    const daysInput = document.getElementById('days');
    const price = parseFloat(document.getElementById('pricePerDay').textContent) || 0;
    const totalEl = document.getElementById('totalAmount');
    const payBtn = document.getElementById('payBtn');
    const carId = document.getElementById('car_id').value;

    function updateTotal(){
        let days = parseInt(daysInput.value, 10);
        if (!isFinite(days) || days < 1) days = 1;
        const total = (price * days).toFixed(2);
        totalEl.textContent = total;
    }

    daysInput.addEventListener('input', updateTotal);
    // ensure initial calc
    updateTotal();

    // Razorpay flow
    payBtn && payBtn.addEventListener('click', async function(){
        const days = parseInt(daysInput.value, 10) || 1;
        // create order on server
        const resp = await fetch('create_order.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ car_id: carId, days: days })
        });
        const data = await resp.json();
        if (!resp.ok || data.error) {
            alert('Error creating order: ' + (data.error || JSON.stringify(data)));
            return;
        }

        const order = data.order;
        const amount = data.amount; // rupees

        // load Razorpay script dynamically if not present
        function loadRzp(){
            return new Promise((resolve, reject) => {
                if (window.Razorpay) return resolve();
                const s = document.createElement('script');
                s.src = 'https://checkout.razorpay.com/v1/checkout.js';
                s.onload = resolve;
                s.onerror = reject;
                document.body.appendChild(s);
            });
        }

        try {
            await loadRzp();
        } catch (e) {
            alert('Failed to load Razorpay SDK');
            return;
        }

        // Replace this with your test key id from server config or safely embed a public key
        const key_id = '<?= addslashes($razorpay_key_id ?? '') ?>';

        if (!key_id) {
            alert('Payment configuration error: missing Razorpay key ID. Please contact admin.');
            return;
        }

        const options = {
            key: key_id,
            amount: order.amount, // paise
            currency: order.currency,
            name: 'DriveHub Rentals',
            description: 'Car Rental Payment',
            order_id: order.id,
            handler: async function (response){
                // send to server to verify
                const verifyResp = await fetch('verify_payment.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        razorpay_payment_id: response.razorpay_payment_id,
                        razorpay_order_id: response.razorpay_order_id,
                        razorpay_signature: response.razorpay_signature,
                        car_id: carId,
                        days: days
                    })
                });
                const verifyData = await verifyResp.json();
                if (verifyData.success) {
                    // Redirect to friendly success page provided by server
                    if (verifyData.success_url) {
                        window.location.href = verifyData.success_url;
                    } else {
                        alert('Payment successful! Total: ₹' + (verifyData.total_amount || 0).toFixed(2));
                        window.location.href = 'dashboard.php';
                    }
                } else {
                    alert('Payment verification failed: ' + JSON.stringify(verifyData));
                }
            },
            prefill: {
                name: '<?= addslashes($_SESSION['name'] ?? '') ?>',
                email: '<?= addslashes($_SESSION['email'] ?? '') ?>'
            },
            theme: { color: '#2a5298' }
        };

        const rzp = new Razorpay(options);
        rzp.open();
    });
})();
</script>

</body>
</html>
