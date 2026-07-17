<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="images/log.png"/>
    <title>About Us - Smart Hospital Management System</title>
    <link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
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

        /* Additional Styling for About Page */
        .about-section {
            display: flex;
            flex-wrap: wrap;
            padding: 40px;
            justify-content: space-between;
            align-items: center;
            background-color: #f7f8fa;
        }

        .about-images {
            flex: 1;
            text-align: center;
        }

        .about-images img {
            max-width: 90%;
            height: auto;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
            margin-bottom: 20px;
        }

        .about-content {
            flex: 1.5;
            padding: 20px;
        }

        .about-content h1 {
            font-size: 2.5em;
            color: #003366;
            margin-bottom: 20px;
        }

        .about-content p {
            font-size: 1.2em;
            line-height: 1.6;
            color: #333;
            margin-bottom: 20px;
        }

        .statistics {
            display: flex;
            justify-content: space-between;
            padding: 40px;
            background-color: #fff;
            flex-wrap: wrap;
            gap: 20px;
        }

        .stat-card {
            flex: 1;
            min-width: 200px;
            background-color: #003366;
            color: white;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
        }

        .stat-card i {
            font-size: 2.5em;
            color: #ffd700;
            margin-bottom: 15px;
        }

        .stat-card h3 {
            font-size: 2em;
            margin-bottom: 10px;
        }

        .stat-card p {
            font-size: 1.1em;
        }

        .mission-vision {
            background: linear-gradient(45deg, #ffcc00, #ff6600);
            padding: 60px 20px;
            color: white;
            text-align: center;
        }

        .mission-vision h2 {
            font-size: 2.8em;
            margin-bottom: 30px;
            font-weight: bold;
        }

        .mission-vision .section {
            margin-bottom: 40px;
        }

        .mission-vision h3 {
            font-size: 2em;
            margin-bottom: 15px;
            color: #003366;
            font-weight: bold;
        }

        .mission-vision p {
            font-size: 1.2em;
            line-height: 1.8;
            max-width: 800px;
            margin: 0 auto;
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
            <li class="nav-item active">
                <a class="nav-link" href="about.php"><i class="fas fa-info-circle"></i> About</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="contact.php"><i class="fas fa-envelope"></i> Contact Us</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="news.php"><i class="fas fa-newspaper"></i> News</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="developer.php"><i class="fas fa-code"></i> Navigation</a>
            </li>
        </ul>
    </div>
</nav>

<!-- About Section -->
<div class="about-section">
    <div class="about-images">
        <img src="images/about.jpg" alt="Hospital Image 1">
        <img src="images/image1.jfif" alt="Hospital Image 2">
    </div>
    <div class="about-content">
        <h1>About Debre Tabor Comprehensive Specialized Hospital</h1>
        <p>Debre Tabor Comprehensive Specialized Hospital is a major healthcare institution located in Debre Tabor town, South Gondar Zone, Amhara Region, Ethiopia. It serves as a referral and teaching hospital for a catchment population of over 3 million people, providing advanced medical, surgical, maternal, pediatric, and psychiatric services. The hospital was upgraded from a general hospital to a comprehensive specialized hospital around 2020 to expand its capacity and specialized care. It also collaborates closely with Debre Tabor University in training medical and health science students while delivering essential healthcare services to the surrounding communities.</p>
        
    </div>
</div>

<!-- Statistics Section with Modern Cards -->
<div class="statistics">
    <div class="stat-card">
        <i class="fas fa-users"></i>
        <h3>1 Million</h3>
        <p>Serves over 30,000 people in the catchment area.</p>
    </div>
    <div class="stat-card">
        <i class="fas fa-bed"></i>
        <h3>60 Beds</h3>
        <p>With 28 wards and 15 outpatient service areas.</p>
    </div>
    <div class="stat-card">
        <i class="fas fa-procedures"></i>
        <h3>10000 Outpatients</h3>
        <p>Seen annually across all outpatient departments.</p>
    </div>
    <div class="stat-card">
        <i class="fas fa-syringe"></i>
        <h3>4700 Surgeries</h3>
        <p>Performed annually along with great number deliveries.</p>
    </div>
</div>

<!-- Colorful Mission and Vision Section -->
<div class="mission-vision">
    <h2>Mission & Vision</h2>
    <div class="section">
        <h3>Mission</h3>
        <p>Provide sustainable, high-quality patient care with an unrelenting attention to clinical excellence, patient safety, and commitment to the community through compassionate service delivery and leadership.</p>
    </div>
    <div class="section">
        <h3>Vision</h3>
        <p>To be the hospital of choice for patients, physicians, and employees in South Gounder Ethiopia, known for preeminent patient care and teaching programs by the year 2026 G.C.</p>
    </div>
</div>

<!-- Footer -->
<footer>
    <p>&copy; 2025 DTCSH | <a href="#">Privacy Policy</a>  | <a href="contact.php">Contact Us</a></p>
</footer>

<!-- Include Bootstrap JS, Swiper.js -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.bundle.min.js"></script>

</body>
</html>
