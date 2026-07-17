<?php
include '../db.php';
session_start();
$doctor_id = $_SESSION['user_id'];
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_firstname = $doctor['firstname'];
// Ensure the user is logged in and is either a doctor or a nurse
if (!isset($_SESSION['user_id']) || ($_SESSION['role_id'] != 3 && $_SESSION['role_id'] != 9)) {
    header("Location: ../login.php");
    exit();
}

$current_user_id = $_SESSION['user_id'];
$current_user_role = $_SESSION['role_id'];

// Update last activity for online status
$sql = "UPDATE users SET last_activity = NOW() WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $current_user_id);
$stmt->execute();

// Get the list of opposite role users (doctors see nurses, nurses see doctors)
$opposite_role_id = ($current_user_role == 3) ? 9 : 3;

$sql = "SELECT user_id, firstname,lastname, last_activity FROM users WHERE role_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $opposite_role_id);
$stmt->execute();
$users = $stmt->get_result();

$receiver_id = isset($_GET['receiver_id']) ? intval($_GET['receiver_id']) : null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <!-- Bootstrap CSS -->
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <link rel="stylesheet" href="../hms_css/clock.css">
    <script src="../bootstrap/jquery-3.6.0.min.js"></script>
    <style>
        body {
            background-color: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .chat-container {
            display: flex;
            height: 90vh;
            border-radius: 8px;
            overflow: hidden;
            margin: 20px auto;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            max-width: 1100px;
            background-color: #ffffff;
        }

        .users-list {
            width: 25%;
            background-color: #2C3E50;
            color: #fff;
            padding: 15px;
            overflow-y: auto;
        }

        .users-list h3 {
            margin-bottom: 20px;
            font-size: 20px;
            text-align: center;
            border-bottom: 2px solid #1ABC9C;
            padding-bottom: 10px;
        }

        .users-list ul {
            list-style-type: none;
            padding: 0;
        }

        .users-list li {
            margin-bottom: 10px;
        }

        .users-list a {
            color: #fff;
            text-decoration: none;
            display: block;
            padding: 10px;
            border-radius: 5px;
            background: #34495E;
            transition: background-color 0.3s ease;
        }

        .users-list a:hover {
            background-color: #1ABC9C;
        }

        .users-list .online-status {
            color: #1ABC9C;
            font-size: 12px;
            margin-left: 5px;
        }

        .users-list .offline-status {
            color: #E74C3C;
            font-size: 12px;
            margin-left: 5px;
        }

        .chat-box {
            width: 75%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 15px;
            background: #ffffff;
            border-left: 1px solid #ddd;
        }

        .messages {
            flex-grow: 1;
            overflow-y: auto;
            padding: 15px;
            background: #f0f0f0;
            border-radius: 8px;
            box-shadow: inset 0 0 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 10px;
        }

        .message {
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            cursor: context-menu;
        }

        .message.sent {
            justify-content: flex-end;
        }

        .message.received {
            justify-content: flex-start;
        }

        .message .bubble {
            max-width: 60%;
            padding: 10px;
            border-radius: 15px;
            position: relative;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .message.sent .bubble {
            background-color: #1ABC9C;
            color: white;
            border-bottom-right-radius: 0;
        }

        .message.received .bubble {
            background-color: #ecf0f1;
            color: #333;
            border-bottom-left-radius: 0;
        }

        .message .bubble::after {
            content: '';
            position: absolute;
            width: 0;
            height: 0;
            border-style: solid;
        }

        .message.sent .bubble::after {
            top: 0;
            right: -10px;
            border-width: 0 0 10px 10px;
            border-color: transparent transparent transparent #1ABC9C;
        }

        .message.received .bubble::after {
            top: 0;
            left: -10px;
            border-width: 0 10px 10px 0;
            border-color: transparent #ecf0f1 transparent transparent;
        }

        .message small {
            display: block;
            margin-top: 5px;
            font-size: 12px;
            color: #95a5a6;
        }

        .message-form {
            display: flex;
            align-items: center;
            background-color: #f9f9f9;
            padding: 10px;
            border-radius: 25px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .message-input {
            flex-grow: 1;
            padding: 10px;
            border-radius: 25px;
            border: 1px solid #ccc;
            margin-right: 10px;
            outline: none;
            transition: border-color 0.3s ease;
        }

        .message-input:focus {
            border-color: #1ABC9C;
        }

        .send-button {
            padding: 10px 20px;
            border: none;
            background-color: #3498DB;
            color: white;
            cursor: pointer;
            border-radius: 25px;
            outline: none;
            transition: background-color 0.3s ease;
        }

        .send-button:hover {
            background-color: #2980B9;
        }

        /* Context menu styles */
        .context-menu {
            display: none;
            position: absolute;
            background-color: white;
            border: 1px solid #ccc;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            width: 120px;
            border-radius: 5px;
        }

        .context-menu ul {
            list-style: none;
            padding: 5px 0;
            margin: 0;
        }

        .context-menu li {
            padding: 8px 15px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .context-menu li:hover {
            background-color: #f1f1f1;
        }
    </style>
</head>
<body>
<!-- Topbar and Sidebar -->
<?php include 'topbar.php'; ?>
<?php include 'sidebar.php'; ?>

<div id="mainContent" class="main-content">
    <div class="chat-container">
        <div class="users-list">
            <h3>Chat with:</h3>
            <ul>
                <?php while ($user = $users->fetch_assoc()):
                    $online_status = (strtotime('now') - strtotime($user['last_activity']) <= 300) ? 'online' : 'offline';
                    $status_class = $online_status == 'online' ? 'online-status' : 'offline-status';
                ?>
                    <li>
                        <a href="?receiver_id=<?php echo $user['user_id']; ?>">
                           <?php echo htmlspecialchars($user['firstname'] . ' ' . $user['lastname']); ?>
                            <span class="<?php echo $status_class; ?>"><?php echo ucfirst($online_status); ?></span>
                        </a>
                    </li>
                <?php endwhile; ?>
            </ul>
        </div>

        <div class="chat-box">
            <div class="messages" id="messages">
                <!-- Messages will be loaded here via AJAX -->
            </div>
            <?php if ($receiver_id): ?>
            <form class="message-form" id="chatForm">
                <input type="hidden" name="receiver_id" value="<?php echo $receiver_id; ?>">
                <input type="text" name="message" class="message-input" placeholder="Type your message here..." required>
                <button type="submit" class="send-button">Send</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Context menu for deleting messages -->
<div class="context-menu" id="contextMenu">
    <ul>
        <li id="deleteMessage">Delete</li>
    </ul>
</div>

<script>
    let messageIdToDelete;

    function loadMessages() {
        $.ajax({
            url: 'load_messages.php',
            method: 'GET',
            data: { receiver_id: <?php echo $receiver_id ? $receiver_id : 'null'; ?> },
            success: function(data) {
                $('#messages').html(data);
                $('#messages').scrollTop($('#messages')[0].scrollHeight); // Scroll to the bottom
            }
        });
    }

    $(document).ready(function() {
        loadMessages(); // Load messages initially
        setInterval(loadMessages, 5000); // Refresh every 5 seconds

        // Right-click context menu for messages
        $(document).on('contextmenu', '.message', function(e) {
            e.preventDefault();
            messageIdToDelete = $(this).data('id'); // Get message ID
            $('#contextMenu').css({ top: e.pageY + 'px', left: e.pageX + 'px' }).show();
        });

        $(document).click(function() {
            $('#contextMenu').hide(); // Hide the context menu when clicking outside
        });

        $('#deleteMessage').click(function() {
            if (messageIdToDelete) {
                $.ajax({
                    url: 'delete_message.php',
                    method: 'POST',
                    data: { message_id: messageIdToDelete },
                    success: function() {
                        loadMessages(); // Reload messages after deletion
                    }
                });
            }
        });

        $('#chatForm').on('submit', function(e) {
            e.preventDefault();
            $.ajax({
                url: 'send_message.php',
                method: 'POST',
                data: $(this).serialize(),
                success: function() {
                    loadMessages(); // Reload messages after sending
                    $('.message-input').val(''); // Clear the input
                }
            });
        });
    });
</script>
<?php include '../top_side_footer/footer.php'; ?>

<script src="../hms_js/doctor.js"></script>
</body>
</html>
