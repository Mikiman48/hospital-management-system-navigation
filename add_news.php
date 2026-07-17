<?php
// Include the database connection
include('db.php');
session_start();

// Ensure that the session is started and user_id is set
if (!isset($_SESSION['user_id'])) {
    die("User is not logged in");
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

// Initialize variables for edit and delete functionality
$news_id = null;
$news_header = "";
$news_description = "";
$message = "";

// Check if the form was submitted for adding or editing
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['news_id']) && !empty($_POST['news_id'])) {
        // Edit existing news
        $news_id = $_POST['news_id'];
        $news_header = $_POST['news_header'];
        $news_description = $_POST['news_description'];

        // Update the news in the database
        $sql = "UPDATE news SET news_header = ?, news_description = ? WHERE news_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $news_header, $news_description, $news_id);

        if ($stmt->execute()) {
            $message = "News updated successfully!";
           
        } else {
            $message = "Error updating news: " . $conn->error;
        }
    } else {
        // Add new news
        $news_header = $_POST['news_header'];
        $news_description = $_POST['news_description'];

        // Insert the news into the database
        $sql = "INSERT INTO news (news_header, news_description) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $news_header, $news_description);

        if ($stmt->execute()) {
            $message = "News added successfully!";
        } else {
            $message = "Error adding news: " . $conn->error;
        }
    }
}

// Delete logic
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $delete_id = $_GET['delete'];

    // Delete the news from the database
    $sql = "DELETE FROM news WHERE news_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $delete_id);

    if ($stmt->execute()) {
        $message = "News deleted successfully!";
    } else {
        $message = "Error deleting news: " . $conn->error;
    }
}

// Fetch the existing news records
$sql = "SELECT * FROM news ORDER BY news_id DESC";
$stmt = $conn->prepare($sql);
$stmt->execute();
$news_result = $stmt->get_result();

// Check if editing
if (isset($_GET['edit']) && !empty($_GET['edit'])) {
    $edit_id = $_GET['edit'];

    // Fetch the news details for editing
    $sql = "SELECT * FROM news WHERE news_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $edit_result = $stmt->get_result();

    if ($edit_news = $edit_result->fetch_assoc()) {
        $news_id = $edit_news['news_id'];
        $news_header = $edit_news['news_header'];
        $news_description = $edit_news['news_description'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add News</title>
    <link href="bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="hms_css/sidebar_topbar_footer.css">
    <style>
        .form-container {
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            border: 1px solid #ccc;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .form-container h1 {
            text-align: center;
            margin-bottom: 30px;
        }

        .news-card {
            margin-bottom: 20px;
        }

        .news-card .btn {
            margin-left: 10px;
        }

        .news-actions {
            display: flex;
            justify-content: flex-end;
            align-items: center;
        }
 .hide {
            display: none;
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
        <div class="container">
            <div class="form-container">
                <h1><?php echo isset($news_id) ? "Edit News" : "Add News"; ?></h1>

                <?php if (!empty($message)): ?>
                    <div class="alert alert-info"  id="message" ><?php echo $message; ?></div>
                <?php endif; ?>

                <form method="POST" action="add_news.php">
                    <input type="hidden" name="news_id" value="<?php echo $news_id; ?>">
                    <div class="form-group">
                        <label for="news_header">News Header</label>
                        <input type="text" class="form-control" id="news_header" name="news_header" value="<?php echo htmlspecialchars($news_header); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="news_description">News Description</label>
                        <textarea class="form-control" id="news_description" name="news_description" rows="5" required><?php echo htmlspecialchars($news_description); ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary"><?php echo isset($news_id) ? "Update News" : "Add News"; ?></button>
                </form>
            </div>

            <hr>

            <!-- Display News Cards -->
         <h2>Latest News</h2>

<?php if ($news_result->num_rows > 0): ?>
    <?php while ($news = $news_result->fetch_assoc()): ?>
        <div class="card news-card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-9">
                        <h5 class="card-title"><?php echo htmlspecialchars($news['news_header']); ?></h5>
                        <p class="card-text"><?php echo htmlspecialchars($news['news_description']); ?></p>
                        <p class="card-text text-muted"><small>Posted on <?php echo date('F j, Y, g:i a', strtotime($news['created_at'])); ?></small></p>
                    </div>
                    <div class="col-md-3 news-actions">
                        <a href="add_news.php?edit=<?php echo $news['news_id']; ?>" class="btn btn-warning">Edit</a>
                        <a href="add_news.php?delete=<?php echo $news['news_id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this news?');">Delete</a>
                    </div>
                </div>
            </div>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <div class="alert alert-warning">No news available.</div>
<?php endif; ?>


    <!-- Footer -->
    <?php include 'top_side_footer/footer.php'; ?>

    <!-- Bootstrap JS, jQuery -->
    <script src="bootstrap/jquery-3.5.1.slim.min.js"></script>
    <script src="bootstrap/dist/umd/popper.min.js"></script>
    <script src="bootstrap/4.5.2/js/bootstrap.min.js"></script>

    <!-- Custom JS -->
    <script>
        document.getElementById('hamburgerIcon').addEventListener('click', function () {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');

            sidebar.classList.toggle('sidebar-collapsed');
            mainContent.classList.toggle('main-content-collapsed');
        });

 window.addEventListener('load', function() {
            const messageElement = document.getElementById('message');
            if (messageElement) {
                setTimeout(function() {
                    messageElement.classList.add('hide');
                }, 3000); // 3seconds
            }
        });


    </script>
</body>
</html>
