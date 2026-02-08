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
    <title>2018 Honda City - DriveHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            line-height: 1.6;
            color: #333;
        }

        header, footer {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            color: white;
            text-align: center;
            padding: 1.5rem 0;
        }

        .car-details-container {
            padding: 3rem;
            background-color: #f9f9f9;
            text-align: center;
        }

        .car-image {
            max-width: 100%;
            height: auto;
            border-radius: 10px;
        }

        .car-info {
            margin-top: 2rem;
            text-align: left;
            padding: 1.5rem;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .car-info h2 {
            margin-bottom: 1rem;
        }

        .car-info p {
            margin-bottom: 1rem;
            color: #666;
        }
    </style>
</head>
<body>

    <header>
        <h1>DriveHub</h1>
    </header>

    <div class="car-details-container">
    <?php
                // Include database connection
                include 'db_connection.php';

                // Get the car ID from the URL
                $id = $_GET['id'];

                // Fetch car details from the database
                $stmt = $conn->prepare("SELECT * FROM cars WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    $row = $result->fetch_assoc();
        ?>
        <h2><?= $row['year']; ?> <?= $row['make']; ?> <?= $row['model']; ?></h2>
        <img src="<?= $row['image']; ?>" alt="<?= $row['make']; ?> <?= $row['model']; ?>" class="car-image">
        
        <div class="car-info">
            <h2>Car Information</h2>
                    <p><strong>Price:</strong> <?= $row['price_per_day']; ?></p>
                    <p><strong>Model:</strong> <?= $row['year']; ?> <?= $row['make']; ?> <?= $row['model']; ?></p>
                    <p><strong>Description:</strong> <?= $row['description']; ?></p>
                    <a href="rent_details.php?id=<?= $id ?>"><button>Book Now</button></a>
                <?php
                } else {
                    echo "No details found for this car.";
                }

                // Close the database connection
                $conn->close();
            ?>

        </div>
    </div>

    <footer>
        <p>&copy; 2024 DriveHub - Your Next Car Awaits</p>
    </footer>

</body>
</html>
