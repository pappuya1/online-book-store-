<?php
include 'config.php';
session_start();

$admin_id = $_SESSION['admin_id'];

if(!isset($admin_id)){
   header('location:login.php');
}

// Delete user
if(isset($_GET['delete'])){
   $delete_id = $_GET['delete'];
   mysqli_query($conn, "DELETE FROM `users` WHERE id = '$delete_id'") or die('query failed');
   header('location:admin_users.php');
}

// Update user role
if(isset($_POST['update_role'])){
   $update_id = $_POST['user_id'];
   $update_role = $_POST['update_role'];
   mysqli_query($conn, "UPDATE `users` SET role = '$update_role' WHERE id = '$update_id'") or die('query failed');
   header('location:admin_users.php');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>User Management</title>
   <!-- font awesome cdn link  -->
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <!-- custom admin css file link  -->
   <style>
      :root {
         --blue:#3498db;
         --red:#e74c3c;
         --orange:#f39c12;
         --black:#333;
         --white:#fff;
         --light-bg:#eee;
         --box-shadow:0 5px 10px rgba(0,0,0,.1);
         --border:2px solid var(--black);
         --light-color:#666;
      }
      
      * {
         font-family: 'Poppins', sans-serif;
         margin:0; padding:0;
         box-sizing: border-box;
         outline: none; border:none;
         text-decoration: none;
      }
      
      /* Header/Navbar Styles */
      .header {
         background: var(--white);
         box-shadow: var(--box-shadow);
         position: sticky;
         top:0; left:0; right:0;
         z-index: 1000;
      }
      
      .header .flex {
         display: flex;
         align-items: center;
         justify-content: space-between;
         padding:1.5rem 7%;
         max-width: 1200px;
         margin:0 auto;
      }
      
      .header .flex .logo {
         font-size: 2.5rem;
         font-weight: bolder;
         color:var(--black);
      }
      
      .header .flex .logo i {
         color:var(--orange);
      }
      
      .header .flex .navbar a {
         margin:0 1rem;
         font-size: 1.7rem;
         color:var(--light-color);
      }
      
      .header .flex .navbar a:hover {
         color:var(--orange);
      }
      
      .header .flex .icons div,
      .header .flex .icons a {
         height:4.5rem;
         width:4.5rem;
         line-height:4.5rem;
         font-size: 2rem;
         color:var(--black);
         background:var(--light-bg);
         border-radius: .5rem;
         margin-left: .5rem;
         text-align: center;
         cursor: pointer;
      }
      
      .header .flex .icons div:hover,
      .header .flex .icons a:hover {
         background:var(--orange);
         color:var(--white);
      }
      
      #menu-btn {
         display: none;
      }
      
      .header .flex .profile {
         position: absolute;
         top:120%; right:7%;
         background:var(--white);
         box-shadow: var(--box-shadow);
         border:var(--border);
         border-radius: .5rem;
         padding:2rem;
         width:30rem;
         padding-top: 1.2rem;
         display: none;
         animation: fadeIn .2s linear;
      }
      
      .header .flex .profile.active {
         display: inline-block;
      }
      
      .header .flex .profile p {
         text-align: center;
         color:var(--black);
         font-size: 2rem;
         margin-bottom:1rem;
      }
      
      .header .flex .profile .flex-btn {
         display: flex;
         gap:1rem;
         justify-content: space-between;
         margin-top: .5rem;
      }
      
      /* Main Content Styles */
      body {
         background-color: var(--light-bg);
         padding-bottom: 7rem;
      }
      
      .btn,
      .delete-btn,
      .option-btn {
         display: inline-block;
         margin-top: 1rem;
         border-radius: .5rem;
         padding:1rem 3rem;
         font-size: 1.7rem;
         text-transform: capitalize;
         color:var(--white);
         cursor: pointer;
         text-align: center;
      }
      
      .btn {
         background-color: var(--blue);
      }
      
      .delete-btn {
         background-color: var(--red);
      }
      
      .option-btn {
         background-color: var(--orange);
      }
      
      .btn:hover,
      .delete-btn:hover,
      .option-btn:hover {
         background-color: var(--black);
      }
      
      .title {
         text-align: center;
         margin-bottom: 2rem;
         text-transform: uppercase;
         color:var(--black);
         font-size: 3.5rem;
         padding-top: 2rem;
      }
      
      /* Users Section */
      .users .box-container {
         display: grid;
         grid-template-columns: repeat(auto-fit, minmax(30rem, 1fr));
         gap:1.5rem;
         align-items: flex-start;
         max-width: 1200px;
         margin:0 auto;
         padding:0 1.5rem;
      }
      
      .users .box-container .box {
         background-color: var(--white);
         padding:2rem;
         border:var(--border);
         box-shadow: var(--box-shadow);
         border-radius: .5rem;
      }
      
      .users .box-container .box p {
         font-size: 1.8rem;
         color:var(--black);
         line-height: 1.5;
         padding:1rem 0;
      }
      
      .users .box-container .box p span {
         color:var(--blue);
      }
      
      .users .box-container .box select {
         width: 100%;
         margin:1rem 0;
         padding:1rem;
         font-size: 1.6rem;
         border:var(--border);
         border-radius: .5rem;
         background-color: var(--light-bg);
         color:var(--black);
      }
      
      .empty {
         text-align: center;
         font-size: 2rem;
         color:var(--red);
         padding:1.5rem;
         background:var(--white);
         border-radius: .5rem;
         border:var(--border);
         box-shadow: var(--box-shadow);
         max-width: 1200px;
         margin:0 auto;
      }
      
      @media (max-width:768px) {
         #menu-btn {
            display: inline-block;
         }
         
         .header .flex .navbar {
            position: absolute;
            top:99%; left:0; right:0;
            background:var(--white);
            border-top: var(--border);
            border-bottom: var(--border);
            clip-path: polygon(0 0, 100% 0, 100% 0, 0 0);
         }
         
         .header .flex .navbar.active {
            clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%);
         }
         
         .header .flex .navbar a {
            display: block;
            margin:2rem;
         }
      }
   </style>
</head>
<body>
   
<!-- Header/Navbar Section -->
<header class="header">
   <div class="flex">
      <a href="admin_page.php" class="logo">Bookly.<span></span></a>
      <nav class="navbar">
         <a href="admin_page.php">home</a>
         <a href="admin_products.php">products</a>
         <a href="admin_orders.php">orders</a>
         <a href="admin_users.php">users</a>
         <a href="admin_contacts.php">messages</a>
      </nav>
      <div class="icons">
         <div id="menu-btn" class="fas fa-bars"></div>
         <div id="user-btn" class="fas fa-user"></div>
      </div>
      <div class="profile">
         <p>username : <span><?php echo $_SESSION['admin_name']; ?></span></p>
         <div class="flex-btn">
            <a href="login.php" class="option-btn">login</a>
            <a href="register.php" class="option-btn">register</a>
         </div>
         <a href="logout.php" class="delete-btn">logout</a>
      </div>
   </div>
</header>

<!-- Users Management Section -->
<section class="users">
   <h1 class="title">User Accounts</h1>
   <div class="box-container">
      <?php
         $select_users = mysqli_query($conn, "SELECT * FROM `users`") or die('query failed');
         if(mysqli_num_rows($select_users) > 0){
            while($fetch_users = mysqli_fetch_assoc($select_users)){
      ?>
      <div class="box">
         <p>User ID: <span><?php echo $fetch_users['id']; ?></span></p>
         <p>Username: <span><?php echo $fetch_users['name']; ?></span></p>
         <p>Email: <span><?php echo $fetch_users['email']; ?></span></p>
         <p>User Type: 
            <span style="color:<?php if($fetch_users['role'] == 'admin'){ echo 'var(--orange)'; } ?>">
               <?php echo $fetch_users['role']; ?>
            </span>
         </p>
         <form action="" method="post">
            <input type="hidden" name="user_id" value="<?php echo $fetch_users['id']; ?>">
            <select name="update_role" class="box">
               <option value="user" <?php if($fetch_users['role'] == 'user') echo 'selected'; ?>>User</option>
               <option value="admin" <?php if($fetch_users['role'] == 'admin') echo 'selected'; ?>>Admin</option>
            </select>
            <input type="submit" value="Update Role" class="option-btn" name="update_user">
            <a href="admin_users.php?delete=<?php echo $fetch_users['id']; ?>" onclick="return confirm('Delete this user?');" class="delete-btn">Delete User</a>
         </form>
      </div>
      <?php
            }
         } else {
            echo '<p class="empty">No users found!</p>';
         }
      ?>
   </div>
</section>

<!-- JavaScript -->
<script>
   // Toggle profile dropdown
   document.querySelector('#user-btn').onclick = () => {
      document.querySelector('.profile').classList.toggle('active');
   }
   
   // Toggle mobile menu
   document.querySelector('#menu-btn').onclick = () => {
      document.querySelector('.navbar').classList.toggle('active');
   }
   
   // Confirmation for delete actions
   document.querySelectorAll('.delete-btn').forEach(button => {
      button.addEventListener('click', function(e) {
         if(!confirm('Are you sure you want to delete this user?')) {
            e.preventDefault();
         }
      });
   });
   
   // Close dropdown when clicking outside
   window.onscroll = () => {
      document.querySelector('.profile').classList.remove('active');
   }
</script>

</body>
</html>