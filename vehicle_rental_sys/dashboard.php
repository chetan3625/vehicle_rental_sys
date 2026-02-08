<?php
session_start();
if (!isset($_SESSION['uid'])) {
    header('Location: login.html');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DriveHub Rentals - Rent Your Ride Today</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            line-height: 1.6;
            color: #333;
        }

        header {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            color: white;
            padding: 1.5rem 0;
            text-align: center;
        }

        nav {
            background-color: rgba(255, 255, 255, 0.9);
            padding: 1rem 0;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        nav a {
            margin: 0 1.5rem;
            text-decoration: none;
            color: #333;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        nav a:hover {
            color: #007bff;
        }

        .hero {
            background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('img2.jpg'); 
            background-size: cover;
            background-position: center;
            color: white;
            text-align: center;
            padding: 8rem 0;
        }

        .hero h1 {
            font-size: 4rem;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.8);
        }

        .hero p {
            font-size: 1.4rem;
            margin-bottom: 2rem;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.8);
        }

        .hero button {
            background-color: #007bff;
            color: white;
            padding: 1.2rem 2.5rem;
            border: none;
            border-radius: 8px;
            font-size: 1.2rem;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .hero button:hover {
            background-color: #0056b3;
        }

        .featured-cars {
            padding: 3rem;
            text-align: center;
            background-color: #f9f9f9;
        }

        .car-grid {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 2rem;
            padding: 2rem;
        }

        .car-item {
            background-color: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            max-width: fit-content;
            min-width: 350px;
            min-height: 400px;
        }

        .car-item:hover {
            transform: translateY(-5px);
        }

        .car-item img {
            height: 200px; 
            width: 100%;
            object-fit: cover;
        }

        .car-item-content {
            padding: 1.5rem;
            text-align: left;
        }

        .car-item h3 {
            margin-bottom: 0.5rem;
        }

        .car-item p {
            margin-bottom: 1rem;
            color: #666;
        }

        .car-item a {
            display: inline-block;
            background-color: #007bff;
            color: white;
            padding: 0.8rem 1.5rem;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }

        .car-item a:hover {
            background-color: #0056b3;
        }

        footer {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            color: white;
            text-align: center;
            padding: 1.5rem 0;
        }
    </style>
</head>
<body>

    <header>
        <h1>DriveHub Rentals</h1>
    </header>

    <nav>
        <a href="#">Home</a>
        <a href="listings.php">Available Vehicles</a>
        <a href="rent.html">Rent a Vehicle</a>
        <a href="contact.html">Contact</a>
        <a href="logout.php" style="display:inline-block;margin-left:1.5rem;padding:8px 20px;background:#e74c3c;color:#fff;border:none;border-radius:6px;font-weight:500;text-decoration:none;transition:background 0.2s;">Logout</a>
    </nav>

    <section class="hero">
        <h1>Find the Perfect Ride</h1>
        <p>From cars to bikes – rent your ideal vehicle with ease.</p>
        <a href="listings.php">
            <button>Book Now</button>
        </a>
    </section>

    <section class="featured-cars">
        <h2>Available for Rent</h2>
        <div class="car-grid">
        <?php
        // Include database connection
        include 'db_connection.php';

        // Fetch rental vehicles from the database
        $sql = "SELECT * FROM cars";  // change table name from 'cars' to 'rentals'
        $result = $conn->query($sql);

        if ($result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
        ?>
            <div class="car-item">
                <img src="<?= $row['image'] ?>" alt="Vehicle">
                <div class="car-item-content">
                    <h3><?= $row['year'] ?> <?= $row['make'] ?> <?= $row['model'] ?></h3>
                    <p>Rent per day: ₹<?= $row['price_per_day'] ?></p>
                    <p>Availability: <?= $row['availability'] ? 'Available' : 'Not Available' ?></p>
                    <a href="rentaldetails.php?id=<?= $row['id'] ?>">View & Rent</a>
                </div>
            </div>
        <?php
            }
        } else {
            echo "No vehicles available right now.";
        }

        $conn->close();
        ?>
        </div>
    </section>

    <footer>
        <p>&copy; 2024 DriveHub Rentals - Ride Your Way</p>
    </footer>

</body>
</html>
