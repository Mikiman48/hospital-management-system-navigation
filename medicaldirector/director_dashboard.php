<?php
include('../db.php');
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}


$doctor_id = $_SESSION['user_id'];

// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();

if ($doctor) {
    $doctor_firstname = $doctor['firstname'];
} else {
    $doctor_firstname = "No name found";
}

// Fetch data for graphs
$sql_daily = "SELECT COUNT(*) as count FROM patients WHERE DATE(registration_date) = CURDATE()";
$sql_weekly = "SELECT COUNT(*) as count FROM patients WHERE YEARWEEK(registration_date, 1) = YEARWEEK(CURDATE(), 1)";
$sql_monthly = "SELECT COUNT(*) as count FROM patients WHERE MONTH(registration_date) = MONTH(CURDATE()) AND YEAR(registration_date) = YEAR(CURDATE())";
$sql_yearly = "SELECT COUNT(*) as count FROM patients WHERE YEAR(registration_date) = YEAR(CURDATE())";
$sql_total_patients = "SELECT COUNT(*) as count FROM patients";
$sql_total_users = "SELECT COUNT(*) as count FROM users";

$daily_count = $conn->query($sql_daily)->fetch_assoc()['count'];
$weekly_count = $conn->query($sql_weekly)->fetch_assoc()['count'];
$monthly_count = $conn->query($sql_monthly)->fetch_assoc()['count'];
$yearly_count = $conn->query($sql_yearly)->fetch_assoc()['count'];
$total_patients = $conn->query($sql_total_patients)->fetch_assoc()['count'];
$total_users = $conn->query($sql_total_users)->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Director Dashboard</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <!-- Bootstrap CSS -->
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <!-- Chart.js -->
    <script src="../hms_js/chart.js"></script>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <style>
        /* Custom CSS for the chart */
        .chart-container {
            position: relative;
            height: 350px; /* Increased height for a larger chart */
            width: 100%; /* Full width */
         
            margin: 0 auto; /* Center the container */
        }

        .chart-title {
            text-align: center;
            font-size: 28px; /* Increased font size for the title */
            font-family: 'Arial', sans-serif;
            color: #333;
            margin-bottom: 20px;
        }
        
        /* Custom CSS for the report dropdown */
        .report-dropdown {
            margin-bottom: 20px; /* Space above the dropdown */
        }
    </style>
</head>
<body>
    <!-- Top Bar -->
    <?php include 'topbar.php'; ?>

    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div id="mainContent" class="main-content">
        <div class="container-fluid">
            <!-- Report Dropdown -->
            <div class="report-dropdown">
               
                <div class="dropdown-menu" aria-labelledby="reportDropdown">
                    <a class="dropdown-item" href="#">Daily Report</a>
                    <a class="dropdown-item" href="#">Weekly Report</a>
                    <a class="dropdown-item" href="#">Monthly Report</a>
                    <a class="dropdown-item" href="#">Yearly Report</a>
                </div>
            </div>

            <!-- Chart Title -->
            <h1 class="chart-title">Medical Director Dashboard</h1>

            <!-- Chart Container -->
            <div class="chart-container">
                <canvas id="patientChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include ('../top_side_footer/footer.php'); ?>

    <!-- Bootstrap JS, jQuery -->
    <script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
    <script src="../bootstrap/dist/umd/popper.min.js"></script>
    <script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="../hms_js/doctor.js"></script>

    <!-- Chart.js Script -->
    <script>
        const ctx = document.getElementById('patientChart').getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 600); // Adjust gradient height to match the chart
        gradient.addColorStop(0, 'rgba(255, 99, 132, 0.6)');
        gradient.addColorStop(1, 'rgba(255, 99, 132, 0.2)');

        const patientChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Daily', 'Weekly', 'Monthly', 'Yearly', 'Total Patients', 'Total Users'],
                datasets: [{
                    label: 'Patient & User Statistics',
                    data: [<?php echo $daily_count; ?>, <?php echo $weekly_count; ?>, <?php echo $monthly_count; ?>, <?php echo $yearly_count; ?>, <?php echo $total_patients; ?>, <?php echo $total_users; ?>],
                    backgroundColor: [
                        gradient, // Gradient background for the first bar
                        'rgba(255, 159, 64, 0.6)',
                        'rgba(255, 205, 86, 0.6)',
                        'rgba(75, 192, 192, 0.6)',
                        'rgba(153, 102, 255, 0.6)',
                        'rgba(255, 99, 132, 0.6)'
                    ],
                    borderColor: [
                        'rgba(255, 99, 132, 1)',
                        'rgba(255, 159, 64, 1)',
                        'rgba(255, 205, 86, 1)',
                        'rgba(75, 192, 192, 1)',
                        'rgba(153, 102, 255, 1)',
                        'rgba(255, 99, 132, 1)'
                    ],
                    borderWidth: 2,
                    borderRadius: 8, // Increased border radius for more rounded corners
                    borderSkipped: false // Ensures all borders are drawn
                }]
            },
            options: {
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(200, 200, 200, 0.2)' // Custom grid line color
                        },
                        ticks: {
                            color: '#000', // Y-axis label color
                            font: {
                                size: 16, // Increase font size for y-axis labels
                                family: "'Arial', sans-serif"
                            }
                        }
                    },
                    x: {
                        ticks: {
                            color: '#000', // X-axis label color
                            font: {
                                size: 20, // Increase font size for x-axis labels
                                family: "'Arial', sans-serif"
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        labels: {
                            font: {
                                size: 20, // Increase font size for legend
                                family: "'Arial', sans-serif", // Custom font for the legend
                                weight: 'bold'
                            },
                            color: '#333' // Legend text color
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.7)', // Tooltip background color
                        titleFont: {
                            size: 20, // Increase font size for tooltip title
                            family: "'Arial', sans-serif",
                            weight: 'bold'
                        },
                        bodyFont: {
                            size: 18, // Increase font size for tooltip body
                            family: "'Arial', sans-serif"
                        }
                    }
                },
                responsive: true,
                maintainAspectRatio: false, // Allows chart to be more responsive
            }
        });
    </script>
</body>
</html>
