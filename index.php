<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="images/log.png"/>
    <title>HOME PAGE</title>
    <!-- Include Swiper CSS from CDN -->
    <link rel="stylesheet" href="bootstrap/swiper-bundle.min.css">
    <!-- Include FontAwesome for Icons -->
   <link rel="stylesheet" href="Font-Awesome-5.15.4/css/all.min.css">
    <!-- Include Google Fonts for Professional Font -->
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

        /* Additional Styling for Home Page */
        /* Swiper Carousel Styling */
        .swiper-container {
            width: 100%;
            height: 500px;
            margin: 30px 0;
        }

        .swiper-slide {
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #f0f0f0;
        }

        .swiper-slide img {
            width: 55%;
            height: 100%;
            object-fit: cover;
            border-radius: 15px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
        }

        .slide-caption {
            width: 45%;
            padding: 20px;
            background-color: rgba(0, 128, 128, 0.85);
            color: #fff;
            margin-left: 20px;
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .slide-caption h5 {
            font-size: 2em;
            font-weight: bold;
            color: #ffd700;
            margin-bottom: 15px;
        }

        .slide-caption p {
            font-size: 1.2em;
            line-height: 1.6;
        }

        /* Swiper Navigation Buttons */
        .swiper-button-next,
        .swiper-button-prev {
            color: #003366;
        }

        /* Footer Styling */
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

<!-- Modern, Horizontal Top Bar -->
<nav class="navbar navbar-expand-lg navbar-dark">
     <div class="navbar-brand">
        <img src="images/log.png" alt="Hospital Logo"> DTCSH
    </div>
    <div class="navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ml-auto">
            <li class="nav-item active">
                <a class="nav-link" href="index.php"><i class="fas fa-home"></i> Home</a>
            </li>
            <li class="nav-item">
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

<!-- Swiper.js Carousel -->
<div class="swiper-container">
    <div class="swiper-wrapper">
	<!-- Slide 1 -->
        <div class="swiper-slide">
            <img src="images/debre.jpg" alt="Advanced Medical Equipment">
            <div class="slide-caption">
                <h5>Advanced Medical Equipment</h5>
                <p>Our hospital is equipped with the latest medical technology for accurate diagnostics and treatments.</p>
            </div>
        </div>
        <!-- Slide 2 -->
        <div class="swiper-slide">
            <img src="images/debre t.jpg" alt="State-of-the-Art Facilities">
            <div class="slide-caption">
                <h5>State-of-the-Art Facilities</h5>
                <p>Our hospital offers cutting-edge technology and services to ensure the best care for patients.</p>
            </div>
        </div>
        <!-- Slide 3 -->
        <div class="swiper-slide">
            <img src="images/dtucare.jpg" alt="Compassionate Care">
            <div class="slide-caption">
                <h5>Compassionate Care</h5>
                <p>We provide compassionate care to every patient, treating them like family.</p>
            </div>
        </div>
        <!-- Slide 4 -->
        <div class="swiper-slide">
            <img src="images/reception.jfif" alt="Friendly Receptionist">
            <div class="slide-caption">
                <h5>Friendly Receptionist</h5>
                <p>Our receptionists are here to welcome you with a warm smile and help guide you through the process.</p>
            </div>
        </div>
        
    </div>

    <!-- Swiper Navigation Controls -->
    <div class="swiper-button-next"></div>
    <div class="swiper-button-prev"></div>
</div>

<!-- Professional Footer -->
<footer>
    <p>&copy; 2026 DTCSH || <a href="contact.php">Contact Us</a></p>
</footer>

<!-- Include Swiper.js and Initialize it -->
<script src="https://unpkg.com/swiper/swiper-bundle.min.js"></script>

<!-- Add Bootstrap JS and jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.bundle.min.js"></script>

<script>
    const swiper = new Swiper('.swiper-container', {
        loop: true,
        autoplay: {
            delay: 4000,
        },
        navigation: {
            nextEl: '.swiper-button-next',
            prevEl: '.swiper-button-prev',
        },
    });
</script>
</body>
</html>
