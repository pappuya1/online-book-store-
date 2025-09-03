<?php
include 'config.php';
session_start();

function generateToken() {
    return bin2hex(random_bytes(32));
}

function sendResetEmail($email, $token) {
    $reset_link = "http://".$_SERVER['HTTP_HOST'].$_SERVER['PHP_SELF']."?token=$token";
    return $reset_link;
}

$check_table = mysqli_query($conn, "SHOW TABLES LIKE 'password_resets'");
if(mysqli_num_rows($check_table) == 0) {
    mysqli_query($conn, "CREATE TABLE `password_resets` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `user_id` int(11) NOT NULL,
        `token` varchar(64) NOT NULL,
        `expires` datetime NOT NULL,
        PRIMARY KEY (`id`),
        KEY `user_id` (`user_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

if(isset($_POST['submit'])){
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $pass = mysqli_real_escape_string($conn, md5($_POST['password']));
    $select_users = mysqli_query($conn, "SELECT * FROM `users` WHERE email = '$email' AND password = '$pass'") or die('query failed');

    if(mysqli_num_rows($select_users) > 0){
        $row = mysqli_fetch_assoc($select_users);
        if($row['role'] == 'admin'){
            $_SESSION['admin_name'] = $row['name'];
            $_SESSION['admin_email'] = $row['email'];
            $_SESSION['admin_id'] = $row['id'];
            header('location:admin_page.php');
        } elseif($row['role'] == 'customer'){
            $_SESSION['user_name'] = $row['name'];
            $_SESSION['user_email'] = $row['email'];
            $_SESSION['user_id'] = $row['id'];
            header('location:home.php');
        }
    } else {
        $message[] = 'Incorrect email or password!';
    }
}

if(isset($_POST['reset_request'])){
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $user_query = mysqli_query($conn, "SELECT * FROM `users` WHERE email = '$email'");
    if(mysqli_num_rows($user_query) > 0){
        $user = mysqli_fetch_assoc($user_query);
        $token = generateToken();
        $expiry = date("Y-m-d H:i:s", time() + 3600);
        $column_check = mysqli_query($conn, "SHOW COLUMNS FROM `password_resets` LIKE 'expires_at'");
        $column_name = (mysqli_num_rows($column_check) > 0) ? 'expires_at' : 'expires';
        mysqli_query($conn, "INSERT INTO `password_resets` (user_id, token, $column_name) VALUES ('{$user['id']}', '$token', '$expiry')") or die(mysqli_error($conn));
        $reset_link = sendResetEmail($email, $token);
        $message[] = "Password reset link (simulated): $reset_link";
    } else {
        $message[] = "If this email exists, a reset link has been sent.";
    }
}

if(isset($_POST['reset_password'])){
    $token = mysqli_real_escape_string($conn, $_POST['token']);
    $new_password = mysqli_real_escape_string($conn, md5($_POST['new_password']));
    $confirm_password = mysqli_real_escape_string($conn, md5($_POST['confirm_password']));
    if($new_password !== $confirm_password){
        $message[] = "Passwords don't match!";
    } else {
        $column_check = mysqli_query($conn, "SHOW COLUMNS FROM `password_resets` LIKE 'expires_at'");
        $column_name = (mysqli_num_rows($column_check) > 0) ? 'expires_at' : 'expires';
        $reset_query = mysqli_query($conn, "SELECT * FROM `password_resets` WHERE token = '$token' AND $column_name > NOW()");
        if(mysqli_num_rows($reset_query) > 0){
            $reset_data = mysqli_fetch_assoc($reset_query);
            mysqli_query($conn, "UPDATE `users` SET password = '$new_password' WHERE id = '{$reset_data['user_id']}'");
            mysqli_query($conn, "DELETE FROM `password_resets` WHERE token = '$token'");
            $message[] = "Password updated successfully! You can now login.";
        } else {
            $message[] = "Invalid or expired token!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login | Bookly</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
    body {
      margin: 0;
      padding: 0;
      background: url('https://images.unsplash.com/photo-1544947950-fa07a98d237f?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80') no-repeat center center;
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Segoe UI', sans-serif;
      height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      position: relative;
    }
    body::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: rgba(0, 0, 0, 0.4);
      z-index: -1;
    }
    .form-container {
      position: relative;
      background: rgba(255, 255, 255, 0.85);
      padding: 35px;
      width: 400px;
      border-radius: 20px;
      box-shadow: 0 0 25px rgba(0, 0, 0, 0.3);
      text-align: center;
      z-index: 1;
      animation: slideIn 1s ease-out;
    }
    @keyframes slideIn {
      from { transform: translateY(50px); opacity: 0; }
      to { transform: translateY(0); opacity: 1; }
    }
    .form-container h3 {
      color: #6c5ce7;
      margin-bottom: 20px;
      font-size: 30px;
    }
    .form-container .box {
      width: 100%;
      padding: 12px;
      margin: 10px 0;
      border-radius: 8px;
      border: 1.5px solid #ccc;
      font-size: 16px;
      box-sizing: border-box;
    }
    .form-container .btn {
      background: #6c5ce7;
      color: white;
      border: none;
      padding: 12px;
      width: 100%;
      border-radius: 8px;
      cursor: pointer;
      font-size: 16px;
      margin-top: 10px;
    }
    .form-container .btn:hover {
      background: #fd79a8;
    }
    .form-container a {
      color: #fd79a8;
      font-weight: bold;
      display: inline-block;
      margin-top: 12px;
    }
    .reset-form {
      display: none;
    }
    .show-reset {
      display: block;
    }
    .message {
      position: fixed;
      top: 20px;
      right: 20px;
      background: white;
      padding: 12px 20px;
      border-radius: 8px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
      z-index: 10;
      border-left: 4px solid #fd79a8;
      animation: fadeSlide 0.5s ease-in-out;
    }
    @keyframes fadeSlide {
      from { transform: translateX(100%); opacity: 0; }
      to { transform: translateX(0); opacity: 1; }
    }
    .fire-frame {
      position: absolute;
      top: -15px;
      left: -15px;
      right: -15px;
      bottom: -15px;
      border-radius: 30px;
      pointer-events: none;
      z-index: 0;
    }
    /* .fire-frame::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0; bottom: 0;
      background: url('https://media.giphy.com/media/IThjAlJnD9WNO/giphy.gif') no-repeat center center/cover;
      opacity: 0.4;
      border-radius: 30px;
      animation: pulse 3s ease-in-out infinite;
    } */
    @keyframes pulse {
      0%, 100% { transform: scale(1); opacity: 0.4; }
      50% { transform: scale(1.02); opacity: 0.6; }
    }
  </style>
</head>
<body>

<?php if(isset($message)){ foreach($message as $msg){ ?>
  <div class="message">
    <span><?php echo $msg; ?></span>
  </div>
<?php }} ?>

<div class="form-container">
  <div class="fire-frame"></div>
  <?php if(isset($_GET['token'])): ?>
    <form action="" method="post" class="show-reset">
      <h3>Reset Password</h3>
      <input type="hidden" name="token" value="<?php echo $_GET['token']; ?>">
      <input type="password" name="new_password" placeholder="New Password" required class="box">
      <input type="password" name="confirm_password" placeholder="Confirm New Password" required class="box">
      <input type="submit" name="reset_password" value="Reset Password" class="btn">
      <p><a href="login.php">Back to Login</a></p>
    </form>
  <?php else: ?>
    <form action="" method="post" id="loginForm">
      <h3>Welcome to Bookly</h3>
      <input type="email" name="email" placeholder="Enter your email" required class="box">
      <input type="password" name="password" placeholder="Enter your password" required class="box">
      <a href="#" onclick="showResetForm()">Forgot Password?</a>
      <input type="submit" name="submit" value="Login Now" class="btn">
      <p>Don't have an account? <a href="register.php">Register now</a></p>
    </form>

    <form action="" method="post" id="resetForm" class="reset-form">
      <h3>Reset Password</h3>
      <input type="email" name="email" placeholder="Enter your email" required class="box">
      <input type="submit" name="reset_request" value="Send Reset Link" class="btn">
      <p><a href="#" onclick="showLoginForm()">Back to Login</a></p>
    </form>
  <?php endif; ?>
</div>

<script>
  function showResetForm() {
    document.getElementById('loginForm').style.display = 'none';
    document.getElementById('resetForm').style.display = 'block';
  }

  function showLoginForm() {
    document.getElementById('resetForm').style.display = 'none';
    document.getElementById('loginForm').style.display = 'block';
  }

  // Auto-hide message after 4 seconds
  setTimeout(function () {
    const messageBox = document.querySelector('.message');
    if (messageBox) {
      messageBox.style.transition = 'opacity 0.5s ease';
      messageBox.style.opacity = '0';
      setTimeout(() => messageBox.remove(), 500);
    }
  }, 4000);
</script>

</body>
</html>
