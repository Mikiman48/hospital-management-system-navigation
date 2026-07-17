<?php
// Start the session
session_start();

// Include the database connection file
include('db.php');

// Fetch news from the database
$query = "SELECT news_header, news_description, created_at FROM news ORDER BY created_at DESC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="images/log.png"/>
    <title>NEWS PAGE</title>
    <link rel="stylesheet" href="bootstrap/swiper-bundle.min.css">
    <link rel="stylesheet" href="Font-Awesome-5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
         /* Common Navbar Styles */
        .navbar {
            background: linear-gradient(90deg, #1c1c1c, #333);
            padding: 15px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            font-size: 1.8rem;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            color: #fff;
            text-transform: uppercase;
        }

        .navbar-brand img {
            width: 45px;
            margin-right: 12px;
        }

        .navbar-nav {
            display: flex;
            align-items: center;
            list-style-type: none;
            margin: 0;
            padding: 0;
        }

        .navbar-nav .nav-item {
            margin-left: 20px;
        }

        .navbar-nav .nav-link {
            color: #f8f9fa;
            font-size: 1.05rem;
            font-family: 'Poppins', sans-serif;
            font-weight: 400;
            padding: 8px 18px;
            text-decoration: none;
            transition: color 0.3s ease, background-color 0.3s ease, transform 0.3s;
        }

        .navbar-nav .nav-link:hover {
            color: #ffcc00;
            background-color: rgba(255, 255, 255, 0.08);
            border-radius: 5px;
            transform: scale(1.05);
            text-shadow: 0px 0px 8px rgba(255, 204, 0, 0.7);
        }

        .navbar-toggler {
            display: none;
        }

        .navbar-collapse {
            display: flex !important;
        }

        @media (max-width: 991px) {
            .navbar-nav {
                flex-direction: row;
                justify-content: space-between;
                width: 100%;
            }
        }

        .smart-card {
            max-width: 1000px;
            margin: 40px auto;
            padding: 50px;
            background-color:#6EACDA;
            border-radius: 15px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
        }

        .smart-card img {
            width: 100%;
            border-radius: 20px;
            margin-bottom: 20px;
        }

        .news-item {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            border-left: 8px solid #FF4500;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            border-radius: 10px;
            transition: transform 0.1s ease, box-shadow 0.1s ease;
        }

        .news-item:hover {
            transform: scale(1.02);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
        }

        .news-header {
            font-size: 1.8em;
            background: -webkit-linear-gradient(45deg, #ff4500, #ffcc00);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .news-description {
            font-size: 1.2em;
            color: #333;
            line-height: 1.6;
        }

        .news-date {
            font-size: 0.9em;
            color: #666;
            margin-top: 10px;
            text-align: right;
        }

        /* Footer */
        footer {
            background-color: #1c1c1c;
            color: #f8f9fa;
            padding: 30px 20px;
            text-align: center;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
        }

        footer a {
            color: #ffcc00;
            margin: 0 10px;
            font-weight: 500;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        footer a:hover {
            color: #fff;
        }
	
    </style>
</head>
<body>

<!-- Top Bar (Consistent Navbar) -->
<nav class="navbar navbar-expand-lg navbar-dark">
     <div class="navbar-brand">
        <img src="images/log.png" alt="Hospital Logo"> dtcsh
    </div>
    <div class="navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ml-auto">
            <li class="nav-item">
                <a class="nav-link" href="index.php"><i class="fas fa-home"></i> Home</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="about.php"><i class="fas fa-info-circle"></i> About</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="contact.php"><i class="fas fa-envelope"></i> Contact Us</a>
            </li>
            <li class="nav-item active">
                <a class="nav-link" href="news.php"><i class="fas fa-newspaper"></i> News</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="developer.php"><i class="fas fa-code"></i> Developer</a>
            </li>
        </ul>
    </div>
</nav>

<!-- Smart Card Section -->
<div class="smart-card">
    <img src="images/news.gif" alt="News GIF">

    <!-- News items -->
    <?php
    // Check if there are news records in the database
    if ($result->num_rows > 0) {
        // Output each news item
        while ($row = $result->fetch_assoc()) {
            echo "<div class='news-item'>";
            echo "<div class='news-header'>" . htmlspecialchars($row['news_header']) . "</div>";
            echo "<div class='news-description'>" . nl2br(htmlspecialchars($row['news_description'])) . "</div>";
            echo "<div class='news-date'>Posted on: " . date("F j, Y, g:i a", strtotime($row['created_at'])) . "</div>";
            echo "</div>";
        }
    } else {
        echo "<p>No news available at the moment.</p>";
    }

    // Close the database connection
    $conn->close();
    ?>
</div>

<!-- Footer -->
<footer>
    <p>&copy; 2025 DTCSH || <a href="contact.php">Contact Us</a></p>
</footer>

<!-- Include Bootstrap JS and jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.bundle.min.js"></script>

</body>
</html>
