<?php
include 'config.php';
session_start();

$user_id = $_SESSION['user_id'] ?? null;

if (!isset($user_id)) {
   header('location:login.php');
   exit();
}

if (isset($_POST['add_to_cart'])) {
   $product_id = $_POST['product_id'] ?? null;
   $product_name = $_POST['product_name'] ?? '';
   $product_price = $_POST['product_price'] ?? 0;
   $product_image = $_POST['product_image'] ?? '';
   $product_quantity = $_POST['product_quantity'] ?? 1;
   $product_available = $_POST['product_available'] ?? 0;
   $is_free = $_POST['is_free'] ?? 0;

   if (empty($product_id)) {
      $message[] = 'Product ID is missing!';
   } else {
      if ($is_free == 1) {
         header('location: free_download.php?id=' . $product_id);
         exit();
      }

      if ($product_available == 0) {
         $message[] = 'This product is currently out of stock!';
      } else {
         $check_cart = $conn->prepare("SELECT * FROM `cart` WHERE product_id = ? AND user_id = ?");
         $check_cart->bind_param("ii", $product_id, $user_id);
         $check_cart->execute();
         $check_cart->store_result();

         if ($check_cart->num_rows > 0) {
            $message[] = 'Product already added to cart!';
         } else {
            $insert_cart = $conn->prepare("INSERT INTO `cart` (user_id, product_id, name, price, quantity, image) VALUES (?, ?, ?, ?, ?, ?)");
            $insert_cart->bind_param("iisdis", $user_id, $product_id, $product_name, $product_price, $product_quantity, $product_image);

            if ($insert_cart->execute()) {
               $message[] = 'Product added to cart!';
            } else {
               $message[] = 'Failed to add product to cart!';
            }
         }
      }
   }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Home</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/style.css">
   <style>
      .availability {
         font-size: 1.4rem;
         margin: 0.5rem 0;
         font-weight: bold;
      }
      .available {
         color: green;
      }
      .not-available {
         color: red;
      }
      .out-of-stock-btn {
         background: #ccc;
         cursor: not-allowed;
      }
      .free-book {
         color: #2ecc71;
         font-weight: bold;
      }
      .download-btn {
         background: #2ecc71;
      }
      .download-btn:hover {
         background: #27ae60;
      }
      body {
         font-family: 'Poppins', sans-serif;
         margin: 0;
         padding: 0;
         background-color: #f9f9f9;
      }
      .container {
         max-width: 1200px;
         margin: 0 auto;
         padding: 0 15px;
      }
      .box-container {
         display: grid;
         grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
         gap: 20px;
         margin-top: 20px;
      }
      .box {
         background: #fff;
         border-radius: 8px;
         box-shadow: 0 5px 15px rgba(0,0,0,0.1);
         padding: 20px;
         text-align: center;
         transition: transform 0.3s ease;
      }
      .box:hover {
         transform: translateY(-5px);
      }
      .image {
         height: 200px;
         width: 100%;
         object-fit: contain;
         margin-bottom: 15px;
      }
      .btn {
         display: inline-block;
         padding: 10px 20px;
         color: #fff;
         border: none;
         border-radius: 5px;
         cursor: pointer;
         font-size: 16px;
         transition: background 0.3s ease;
      }
      .btn:hover {
         opacity: 0.9;
      }
      .white-btn {
         background: #fff;
         color: #333;
      }
      .white-btn:hover {
         background: #eee;
      }
      .option-btn {
         background: #666;
         color: #fff;
      }
      .qty {
         width: 60px;
         padding: 8px;
         text-align: center;
         border: 1px solid #ddd;
         border-radius: 5px;
         margin: 10px 0;
      }
      .flex {
         display: flex;
         align-items: center;
         flex-wrap: wrap;
         gap: 30px;
      }
      .flex .image {
         flex: 1 1 400px;
      }
      .flex .content {
         flex: 1 1 400px;
      }
      .home {
         background: url('https://images.unsplash.com/photo-1507842217343-583bb7270b66?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80') no-repeat center center/cover;
         padding: 100px 0;
         text-align: center;
         color: #fff;
         text-shadow: 1px 1px 3px rgba(0,0,0,0.8);
      }
      /* Notification styles */
      .message {
         position: fixed;
         top: 20px;
         right: 20px;
         padding: 15px 20px;
         border-radius: 5px;
         color: #fff;
         font-weight: bold;
         z-index: 1000;
         box-shadow: 0 3px 10px rgba(0,0,0,0.2);
         animation: slideIn 0.5s, fadeOut 0.5s 2.5s forwards;
      }
      .message.success {
         background-color: #2ecc71;
      }
      .message.error {
         background-color: #e74c3c;
      }
      @keyframes slideIn {
         from { transform: translateX(100%); }
         to { transform: translateX(0); }
      }
      @keyframes fadeOut {
         from { opacity: 1; }
         to { opacity: 0; }
      }
      
   </style>
</head>
<body>

<?php include 'header.php'; ?>

<?php
if (!empty($message) && is_array($message)) {
   foreach ($message as $msg) {
      echo '<div class="message" style="background-color: ' . (strpos($msg, 'failed') !== false ? '#e74c3c' : '#2ecc71') . '">' . htmlspecialchars($msg) . '</div>';
   }
}
?>

<section class="home">
<div class="content">
   <h3 style="color: White;">Handpicked Reads, Straight to Your Door.</h3>
   <h5><p style="color: white;">Discover your next favorite book from our carefully curated collection of the latest titles across all genres.</p></h5>
   <a href="about.php" class="white-btn">discover more</a>
</div>

</section>

<section class="products" style="background: url('https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&w=1400&q=80') no-repeat center center/cover; padding: 3rem 0;">
   <div class="container" style="background-color: rgba(255, 255, 255, 0.92); padding: 2rem; border-radius: 10px;">
      <h1 class="title">latest products</h1>
      <div class="box-container">
         <?php  
            $select_products = mysqli_query($conn, "SELECT * FROM `products` WHERE price > 0 LIMIT 6") or die('query failed');
            if(mysqli_num_rows($select_products) > 0){
               while($fetch_products = mysqli_fetch_assoc($select_products)){
         ?>
         <form action="" method="post" class="box">
            <img class="image" src="uploaded_img/<?php echo htmlspecialchars($fetch_products['image']); ?>" alt="<?php echo htmlspecialchars($fetch_products['name']); ?>">
            <div class="name"><?php echo htmlspecialchars($fetch_products['name']); ?></div>
            <div class="price">$<?php echo htmlspecialchars($fetch_products['price']); ?>/-</div>

            <div class="availability <?php echo $fetch_products['available'] ? 'available' : 'not-available'; ?>">
               <?php echo $fetch_products['available'] ? 'in stock' : 'Out of Stock'; ?>
            </div>
            
            <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($fetch_products['id']); ?>">
            <input type="hidden" name="product_name" value="<?php echo htmlspecialchars($fetch_products['name']); ?>">
            <input type="hidden" name="product_price" value="<?php echo htmlspecialchars($fetch_products['price']); ?>">
            <input type="hidden" name="product_image" value="<?php echo htmlspecialchars($fetch_products['image']); ?>">
            <input type="hidden" name="product_available" value="<?php echo htmlspecialchars($fetch_products['available']); ?>">
            <input type="hidden" name="is_free" value="0">
            
            <?php if($fetch_products['available']): ?>
               <input type="number" min="1" name="product_quantity" value="1" class="qty">
               <input type="submit" value="add to cart" name="add_to_cart" class="btn" style="background: #333;">
            <?php else: ?>
               <button type="button" class="btn out-of-stock-btn" disabled>Out of Stock</button>
            <?php endif; ?>
         </form>
         <?php
               }
            } else {
               echo '<p class="empty">no products available at the moment!</p>';
            }
         ?>
      </div>

      <div class="load-more" style="margin-top: 2rem; text-align:center">
         <a href="shop.php" class="option-btn">load more</a>
      </div>
   </div>
</section>

<section class="about">
   <div class="container">
      <div class="flex">
         <div class="image">
            <img src="images/about-img.jpg" alt="About Us">
         </div>
         <div class="content">
            <h3>about us</h3>
            <p>We are passionate about books and committed to providing the best reading experience for our customers. Our team carefully selects each title to ensure quality and diversity in our collection.</p>
            <a href="about.php" class="btn" style="background: #333;">read more</a>
         </div>
      </div>
   </div>
</section>

<section class="home-contact">
   <div class="container">
      <div class="content">
         <h3>have any questions?</h3>
         <p>Our customer service team is here to help with any inquiries you might have about our products or services.</p>
         <a href="contact.php" class="white-btn">contact us</a>
      </div>
   </div>
</section>

<?php include 'footer.php'; ?>
<script src="js/script.js"></script>
<script>
   // Auto-hide messages after 3 seconds
   document.addEventListener('DOMContentLoaded', function() {
      const messages = document.querySelectorAll('.message');
      messages.forEach(message => {
         setTimeout(() => {
            message.style.display = 'none';
         }, 3000);
      });
   });
</script>
</body>
</html>