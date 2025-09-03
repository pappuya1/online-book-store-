<?php
require('config.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookly</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* ===== Global Styles ===== */
        :root {
            --orange: #f39c12;
            --dark-orange: #e67e22;
            --black: #333;
            --light-color: #666;
            --white: #fff;
            --light-bg: #f5f5f5;
            --border: 0.1rem solid rgba(0,0,0,0.1);
            --box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
            text-decoration: none;
            outline: none;
            border: none;
        }
        
        /* ===== Header Styles ===== */
        .header {
            background: var(--white);
            box-shadow: var(--box-shadow);
            position: sticky;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
        }
        
        /* Header Top Section */
        .header-1 {
            background: var(--black);
            padding: 0.8rem 9%;
        }
        
        .header-1 .flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .header-1 .share a {
            color: var(--white);
            font-size: 1.5rem;
            margin-right: 1.5rem;
            transition: 0.3s;
        }
        
        .header-1 .share a:hover {
            color: var(--orange);
        }
        
        .header-1 p {
            color: var(--white);
            font-size: 1.4rem;
        }
        
        .header-1 p a {
            color: var(--orange);
            margin-left: 0.5rem;
        }
        
        .header-1 p a:hover {
            text-decoration: underline;
        }
        
        /* Header Main Section */
        .header-2 {
            padding: 1.5rem 9%;
        }
        
        .header-2 .flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
            gap: 2rem;
        }
        
        /* Logo Styles */
        .logo img {
            height: 4.5rem;
            transition: transform 0.3s;
        }
        
        .logo:hover img {
            transform: scale(1.05);
        }
        
        /* Navigation Styles */
        .navbar {
            display: flex;
            gap: 2rem;
        }
        
        .navbar a {
            color: var(--black);
            font-size: 1.6rem;
            font-weight: 500;
            padding: 0.5rem 0;
            position: relative;
        }
        
        .navbar a::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--orange);
            transition: width 0.3s;
        }
        
        .navbar a:hover::before {
            width: 100%;
        }
        
        /* Icons Styles */
        .icons {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        
        .icons > * {
            font-size: 1.8rem;
            color: var(--black);
            cursor: pointer;
            transition: 0.3s;
        }
        
        .icons > *:hover {
            color: var(--orange);
        }
        
        .icons a.fa-shopping-cart {
            position: relative;
        }
        
        .icons a.fa-shopping-cart span {
            position: absolute;
            top: -0.8rem;
            right: -0.8rem;
            background: var(--orange);
            color: var(--white);
            border-radius: 50%;
            width: 1.8rem;
            height: 1.8rem;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        /* User Box */
        .user-box {
            position: absolute;
            top: 120%;
            right: 2rem;
            background: var(--white);
            box-shadow: var(--box-shadow);
            border-radius: 0.5rem;
            padding: 1.5rem;
            width: 25rem;
            display: none;
        }
        
        .user-box.active {
            display: block;
        }
        
        .user-box p {
            font-size: 1.5rem;
            color: var(--light-color);
            margin-bottom: 1rem;
        }
        
        .user-box p span {
            color: var(--black);
            font-weight: 600;
        }
        
        .delete-btn {
            display: inline-block;
            background: var(--orange);
            color: var(--white);
            padding: 0.5rem 1.5rem;
            border-radius: 0.5rem;
            font-size: 1.4rem;
            cursor: pointer;
        }
        
        .delete-btn:hover {
            background: var(--dark-orange);
        }
        
        /* Message Notifications */
        .message {
            position: sticky;
            top: 0;
            left: 0;
            right: 0;
            padding: 1.5rem;
            background: var(--orange);
            color: var(--white);
            font-size: 1.5rem;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 1100;
        }
        
        .message i {
            cursor: pointer;
        }
        
        /* Responsive Styles */
        @media (max-width: 768px) {
            .header-1 .flex {
                flex-direction: column;
                gap: 1rem;
            }
            
            .header-2 .flex {
                flex-direction: column;
                gap: 1.5rem;
            }
            
            .navbar {
                flex-direction: column;
                gap: 1rem;
                align-items: center;
            }
            
            .user-box {
                right: 50%;
                transform: translateX(50%);
            }
        }
    </style>
</head>
<body>
    <?php
    if(isset($message)){
       foreach($message as $message){
          echo '
          <div class="message">
             <span>'.$message.'</span>
             <i class="fas fa-times" onclick="this.parentElement.remove();"></i>
          </div>
          ';
       }
    }
    
    $user_id = null;
    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
    }
    ?>

    <header class="header">
       <div class="header-1">
          <div class="flex">
             <div class="share">
                <a href="https://www.facebook.com/rohityadav0516" class="fab fa-facebook-f" target="_blank"></a>
                <a href="#" class="fab fa-twitter"></a>
                <a href="#" class="fab fa-instagram"></a>
                <a href="#" class="fab fa-linkedin"></a>
             </div>
<!--              
             <p> new <a href="login.php">login</a> | <a href="register.php">register</a> </p> -->
          </div>
       </div>

       <div class="header-2">
          <div class="flex">
             <a href="home.php" class="logo">
                <img src="images/Bookly..png" alt="Bookly Logo">
             </a>

             <nav class="navbar">
                <a href="home.php">Home</a>
                <a href="book.php">Book Listings</a>
                <a href="about.php">About</a>
                <a href="shop.php">Shop</a>
                <a href="contact.php">Contact</a>
                <a href="orders.php">Orders</a>
             </nav>

             <div class="icons">
                <div id="menu-btn" class="fas fa-bars"></div>
                <a href="search_page.php" class="fas fa-search"></a>
                <div id="user-btn" class="fas fa-user"></div>
                <?php
                   $select_cart_number = mysqli_query($conn, "SELECT * FROM `cart` WHERE user_id = '$user_id'") or die('query failed');
                   $cart_rows_number = mysqli_num_rows($select_cart_number); 
                ?>
                <a href="cart.php"> <i class="fas fa-shopping-cart"></i> <span>(<?php echo $cart_rows_number; ?>)</span> </a>
             </div>

             <div class="user-box">
                <p>username : <span><?php echo $_SESSION['user_name'] ?? 'Guest'; ?></span></p>
                <p>email : <span><?php echo $_SESSION['user_email'] ?? ''; ?></span></p>
                <a href="logout.php" class="delete-btn">logout</a>
             </div>
          </div>
       </div>
    </header>

    <script>
        // Toggle user box
        document.getElementById('user-btn').onclick = () => {
            document.querySelector('.user-box').classList.toggle('active');
        };
        
        // Toggle mobile menu (you'll need to implement this)
        document.getElementById('menu-btn').onclick = () => {
            document.querySelector('.navbar').classList.toggle('active');
            document.querySelector('.header-2').classList.toggle('active');
        };
    </script>
</body>
</html>