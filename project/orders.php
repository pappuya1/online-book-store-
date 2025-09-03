<?php
include 'config.php';
session_start();

$user_id = $_SESSION['user_id'];

if(!isset($user_id)){
   header('location:login.php');
}

// Function to get product details
function getProductDetails($conn, $product_name) {
    $product_query = mysqli_query($conn, "SELECT * FROM `products` WHERE name = '$product_name'");
    return mysqli_fetch_assoc($product_query);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Your Orders</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/style.css">
   <style>
      .order-type {
         padding: 0.5rem;
         border-radius: 0.5rem;
         font-weight: bold;
         margin: 0.5rem 0;
         display: inline-block;
      }
      .purchase {
         background-color: #d4edda;
         color: #155724;
      }
      .rental {
         background-color: #fff3cd;
         color: #856404;
      }
      .free-study {
         background-color: #cce5ff;
         color: #004085;
      }
      .product-details {
         margin: 0.5rem 0;
         padding: 0.5rem;
         border-left: 3px solid #ddd;
         background-color: #f9f9f9;
      }
      .product-list {
         margin: 1rem 0;
         border: 1px solid #eee;
         padding: 1rem;
         border-radius: 0.5rem;
      }
      .box {
         position: relative;
      }
      .order-status {
         position: absolute;
         top: 1rem;
         right: 1rem;
         padding: 0.5rem 1rem;
         border-radius: 0.5rem;
         font-weight: bold;
      }
      .status-pending {
         background-color: #ffeeba;
         color: #856404;
      }
      .status-completed {
         background-color: #c3e6cb;
         color: #155724;
      }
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
   <h3>your orders</h3>
   <p style="color: black; font-weight: bold;">
   <a href="home.php" style="color: red; text-decoration: none;">home</a> / orders
</p>

</div>

<section class="placed-orders">
   <h1 class="title">placed orders</h1>
   <div class="box-container">
      <?php
         $order_query = mysqli_query($conn, "SELECT * FROM `orders` WHERE user_id = '$user_id' ORDER BY placed_on DESC") or die('query failed');
         
         if(mysqli_num_rows($order_query) > 0){
            while($fetch_orders = mysqli_fetch_assoc($order_query)){
               $products = json_decode($fetch_orders['total_products'], true);
               $status_class = $fetch_orders['payment_status'] == 'pending' ? 'status-pending' : 'status-completed';
      ?>
      <div class="box">
         <div class="order-status <?php echo $status_class; ?>">
            <?php echo ucfirst($fetch_orders['payment_status']); ?>
         </div>
         
         <p><i class="fas fa-calendar-alt"></i> <span><?php echo $fetch_orders['placed_on']; ?></span></p>
         <p><i class="fas fa-user"></i> <span><?php echo $fetch_orders['name']; ?></span></p>
         <p><i class="fas fa-phone"></i> <span><?php echo $fetch_orders['number']; ?></span></p>
         <p><i class="fas fa-envelope"></i> <span><?php echo $fetch_orders['email']; ?></span></p>
         <p><i class="fas fa-map-marker-alt"></i> <span><?php echo $fetch_orders['address']; ?></span></p>
         <p><i class="fas fa-credit-card"></i> <span><?php echo $fetch_orders['method']; ?></span></p>
         
         <div class="product-list">
    <h4><i class="fas fa-book"></i> Ordered Items:</h4>
    <?php 
    // Decode products from order record
    $products = isset($fetch_orders['total_products']) 
                ? json_decode($fetch_orders['total_products'], true) 
                : [];

   // Check if decoding failed
if (!is_array($products) || empty($products)) {
   echo '';

   // Optional: show raw content if available
   if (isset($fetch_orders['total_products']) && !empty($fetch_orders['total_products'])) {
       echo '<p><strong>Ordered Items:</strong> ' . htmlspecialchars($fetch_orders['total_products']) . '</p>';
   }
}else {
        foreach($products as $product) {
            // Skip if required fields missing
            if (!isset($product['name'], $product['quantity'], $product['price'])) {
                continue;
            }

            // Optional: fetch extra details from DB
            $product_details = getProductDetails($conn, $product['name']);
            
            // Determine order type
            if (!empty($product_details) && isset($product_details['is_free']) && $product_details['is_free'] == 1) {
                $order_type = '<span class="order-type free-study"><i class="fas fa-gift"></i> Free Study</span>';
                $price_info = 'Free';
            } elseif(isset($product['is_rental']) && $product['is_rental']) {
                $order_type = '<span class="order-type rental"><i class="fas fa-clock"></i> Rental</span>';
                $price_info = '$' . $product['price'] . '/day';
            } else {
                $order_type = '<span class="order-type purchase"><i class="fas fa-shopping-bag"></i> Purchase</span>';
                $price_info = '$' . $product['price'];
            }
    ?>
    <div class="product-details">
        <?php echo $order_type; ?>
        <p>
            <strong><?php echo htmlspecialchars($product['name']); ?></strong> 
            (Qty: <?php echo intval($product['quantity']); ?>) - <?php echo $price_info; ?>
        </p>
        <?php if (isset($product['rental_days']) && $product['is_rental']): ?>
            <p><i class="fas fa-calendar-day"></i> Rental period: <?php echo intval($product['rental_days']); ?> days</p>
            <p><i class="fas fa-calculator"></i> Rental total: $<?php echo ($product['price'] * $product['rental_days'] * $product['quantity']); ?></p>
        <?php endif; ?>
    </div>
    <?php 
        } // foreach
    } // else
    ?>
</div>


         
         <div class="total-price">
            <p><i class="fas fa-receipt"></i> Total amount: <span>$<?php echo $fetch_orders['total_price']; ?></span></p>
         </div>
      </div>
      <?php
            }
         } else {
            echo '<div class="empty"><i class="fas fa-box-open"></i> No orders placed yet!</div>';
         }
      ?>
   </div>
</section>

<?php include 'footer.php'; ?>

<script src="js/script.js"></script>
</body>
</html>