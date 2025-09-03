<?php

include 'config.php';

session_start();

$user_id = $_SESSION['user_id'];

if(!isset($user_id)){
   header('location:login.php');
}

if(isset($_POST['send'])){

   $name = mysqli_real_escape_string($conn, $_POST['name']);
   $email = mysqli_real_escape_string($conn, $_POST['email']);
   $number = $_POST['number'];
   $msg = mysqli_real_escape_string($conn, $_POST['message']);

   $select_message = mysqli_query($conn, "SELECT * FROM `message` WHERE name = '$name' AND email = '$email' AND number = '$number' AND message = '$msg'") or die('query failed');

   if(mysqli_num_rows($select_message) > 0){
      $message[] = 'message sent already!';
   }else{
      mysqli_query($conn, "INSERT INTO `message`(user_id, name, email, number, message) VALUES('$user_id', '$name', '$email', '$number', '$msg')") or die('query failed');
      $message[] = 'message sent successfully!';
   }

}

?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>contact</title>

   <!-- font awesome cdn link  -->
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

   <!-- custom css file link  -->
   <link rel="stylesheet" href="css/style.css">
   <style>
        .heading {
         background: url('https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=1470&q=80') no-repeat center center;
         background-size: cover;
         padding: 3rem 0;
         text-align: center;
         color: white;
         box-shadow: inset 0 0 0 2000px rgba(0, 123, 255, 0.3); /* sky blue overlay */
      }
   </style>

</head>
<body>
   
<?php include 'header.php'; ?>

<div class="heading">
   <h3>contact us</h3>
   <p style="color: black; font-weight: bold;">
   <a href="home.php" style="color: red; text-decoration: none;">home</a> / contact
</p>

</div>

<section class="contact" style="background-color: #f5f1e6; padding: 2rem; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1);">

   <form action="" method="post">
      <h3 style="color: #5a3e2b;">say something!</h3>
      <input type="text" name="name" required placeholder="enter your name" class="box" style="background-color: #fffbe6; border: 1px solid #d6c8b0;">
      <input type="email" name="email" required placeholder="enter your email" class="box" style="background-color: #fffbe6; border: 1px solid #d6c8b0;">
      <input type="number" name="number" required placeholder="enter your number" class="box" style="background-color: #fffbe6; border: 1px solid #d6c8b0;">
      <textarea name="message" class="box" placeholder="enter your message" cols="30" rows="10" style="background-color: #fffbe6; border: 1px solid #d6c8b0;"></textarea>
      <input type="submit" value="send message" name="send" class="btn" style="background-color: #8d6748; color: white; border: none; cursor: pointer;">
   </form>

</section>









<?php include 'footer.php'; ?>

<!-- custom js file link  -->
<script src="js/script.js"></script>

</body>
</html>