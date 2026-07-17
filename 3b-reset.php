<!DOCTYPE html>
<html>
  <head>
    <title>Password Reset</title>
    <meta charset="utf-8">
    <link rel="stylesheet" href="x-dummy.css">
  </head>
  <body>
    <div class="note">
    <?php
      require "2-lib.php";
      if (isset($_GET["i"], $_GET["h"])) {
        if (reset_password($_GET["i"], $_GET["h"])) {
          echo "A new password has been sent to your email.";
        } else {
          echo $_SESSION['error'];
        }
      } else {
        echo "Invalid password reset request.";
      }
    ?>
    </div>
  </body>
</html>
