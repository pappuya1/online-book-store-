<?php
include 'config.php';
session_start();

$user_id = $_SESSION['user_id'] ?? null;
$message = [];

if(!isset($user_id)){
   header('location:login.php');
   exit();
}

// Get book details
$book_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$book_query = "SELECT p.*, c.name as category_name FROM `products` p 
               LEFT JOIN `categories` c ON p.category_id = c.id 
               WHERE p.id = ?";
$stmt = $conn->prepare($book_query);
$stmt->bind_param("i", $book_id);
$stmt->execute();
$book_result = $stmt->get_result();

if($book_result->num_rows == 0) {
    header('location:shop.php');
    exit();
}

$book = $book_result->fetch_assoc();

// =============================================
// ADD TO CART FUNCTIONALITY
// =============================================

if(isset($_POST['add_to_cart'])){
    $product_id = $book['id'];
    $product_name = $book['name'];
    $product_price = floatval($book['price']);
    $product_image = $book['image'];
    $product_quantity = intval($_POST['product_quantity'] ?? 1);
    $product_available = $book['available'];
    $product_type = $book['product_type'];
    $rental_days = ($product_type == 'rent') ? intval($_POST['rental_days'] ?? 7) : 0;

    if($product_available == 0){
        $message[] = 'This product is currently out of stock!';
    } else {
        try {
            // Check if product already in cart
            $check_query = "SELECT * FROM `cart` WHERE user_id = ? AND product_id = ?";
            $stmt = $conn->prepare($check_query);
            $stmt->bind_param("ii", $user_id, $product_id);
            $stmt->execute();
            $check_result = $stmt->get_result();
            
            if($check_result->num_rows > 0){
                $message[] = 'This product is already in your cart!';
            } else {
                // Calculate total price
                $total_price = ($product_type == 'rent') 
                    ? $product_price * $rental_days 
                    : $product_price * $product_quantity;
                
                // Insert into cart
                $insert_query = "INSERT INTO `cart` (
                    user_id, product_id, name, price, quantity, 
                    image, product_type, rental_days, total_price
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = $conn->prepare($insert_query);
                $stmt->bind_param(
                    "iisdissid", 
                    $user_id, $product_id, $product_name, $product_price, 
                    $product_quantity, $product_image, $product_type, 
                    $rental_days, $total_price
                );
                
                if($stmt->execute()){
                    $message[] = 'Product added to cart successfully!';
                } else {
                    $message[] = 'Failed to add product to cart! Error: ' . $stmt->error;
                }
            }
        } catch (Exception $e) {
            $message[] = 'An error occurred. Please try again. Error: ' . $e->getMessage();
            error_log("Cart Error: " . $e->getMessage());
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
   <title><?php echo htmlspecialchars($book['name']); ?> - Book Details</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/style.css">
   <style>
      .message{
         position: sticky;
         top:0;
         left:0;
         right:0;
         background-color: var(--light-bg);
         padding:1.5rem;
         margin:0 auto;
         max-width: 1200px;
         display: flex;
         align-items: center;
         justify-content: space-between;
         z-index: 1000;
         gap:1.5rem;
      }
      .book-detail-container {
         display: flex;
         gap: 3rem;
         max-width: 1200px;
         margin: 2rem auto;
         padding: 0 1rem;
      }
      .book-image {
         flex: 1;
         max-width: 400px;
      }
      .book-image img {
         width: 100%;
         border-radius: 10px;
         box-shadow: 0 5px 15px rgba(0,0,0,0.1);
      }
      .book-info {
         flex: 2;
      }
      .book-title {
         font-size: 2.5rem;
         margin-bottom: 0.5rem;
         color: var(--black);
      }
      .book-author {
         font-size: 1.5rem;
         color: #555;
         margin-bottom: 1.5rem;
         font-style: italic;
      }
      .book-meta {
         display: flex;
         gap: 1rem;
         margin-bottom: 1.5rem;
         flex-wrap: wrap;
      }
      .book-price {
         font-size: 2rem;
         font-weight: bold;
         color: var(--black);
      }
      .book-type {
         padding: 5px 15px;
         border-radius: 20px;
         font-size: 1rem;
         font-weight: bold;
         color: white;
      }
      .type-rent { background: #ff9800; }
      .type-sale { background: #2196F3; }
      .type-free { background: #4CAF50; }
      .book-stock {
         padding: 5px 15px;
         border-radius: 20px;
         font-size: 1rem;
         font-weight: bold;
         color: white;
      }
      .in-stock { background: #28a745; }
      .out-of-stock { background: #dc3545; }
      .book-category {
         padding: 5px 15px;
         border-radius: 20px;
         font-size: 1rem;
         background: #f0f0f0;
      }
      .book-description {
         font-size: 1.1rem;
         line-height: 1.6;
         margin: 2rem 0;
         color: #333;
      }
      .action-section {
         margin-top: 2rem;
         padding-top: 2rem;
         border-top: 1px solid #eee;
      }
      .rental-days {
         margin: 1rem 0;
      }
      .rental-days label {
         display: block;
         margin-bottom: 0.5rem;
         font-weight: bold;
      }
      .rental-days input {
         padding: 10px;
         width: 100px;
         border: 1px solid #ddd;
         border-radius: 5px;
      }
      .quantity {
         margin: 1rem 0;
      }
      .quantity label {
         display: block;
         margin-bottom: 0.5rem;
         font-weight: bold;
      }
      .quantity input {
         padding: 10px;
         width: 100px;
         border: 1px solid #ddd;
         border-radius: 5px;
      }
      .btn-large {
         padding: 12px 25px;
         font-size: 1.1rem;
      }
      .back-link {
         display: inline-block;
         margin-top: 2rem;
         color: var(--black);
         text-decoration: none;
         font-size: 1.1rem;
      }
      .back-link:hover {
         text-decoration: underline;
      }
      @media (max-width: 768px) {
         .book-detail-container {
            flex-direction: column;
         }
         .book-image {
            max-width: 100%;
         }
      }
   </style>
</head>
<body>
   
<?php include 'header.php'; ?>

<?php
if(!empty($message) && is_array($message)){
    foreach($message as $msg){
        echo '<div class="message">'.htmlspecialchars($msg).'</div>';
    }
}
?>

<div class="heading">
   <h3>Book Details</h3>
   <p><a href="home.php">home</a> / <a href="shop.php">shop</a> / <?php echo htmlspecialchars($book['name']); ?></p>
</div>

<section class="book-detail-container">
   <div class="book-image">
      <img src="uploaded_img/<?php echo $book['image']; ?>" alt="<?php echo htmlspecialchars($book['name']); ?>">
   </div>
   
   <div class="book-info">
      <h1 class="book-title"><?php echo htmlspecialchars($book['name']); ?></h1>
      <p class="book-author">by <?php echo htmlspecialchars($book['author']); ?></p>
      
      <div class="book-meta">
         <span class="book-type type-<?php echo $book['product_type']; ?>">
            <?php 
               if($book['product_type'] == 'rent') echo 'For Rent';
               elseif($book['product_type'] == 'sale') echo 'For Sale';
               else echo 'Free Study Material';
            ?>
         </span>
         
         <span class="book-stock <?php echo $book['available'] ? 'in-stock' : 'out-of-stock'; ?>">
            <?php echo $book['available'] ? 'In Stock' : 'Out of Stock'; ?>
         </span>
         
         <?php if(!empty($book['category_name'])): ?>
            <span class="book-category"><?php echo htmlspecialchars($book['category_name']); ?></span>
         <?php endif; ?>
      </div>
      
      <?php if($book['product_type'] != 'free'): ?>
         <div class="book-price">
            <?php 
               if($book['product_type'] == 'rent') {
                  echo '$'. number_format($book['price'], 2) . '/day';
               } else {
                  echo '$'. number_format($book['price'], 2);
               }
            ?>
         </div>
      <?php else: ?>
         <div class="book-price" style="color: #4CAF50; font-weight: bold;">FREE</div>
      <?php endif; ?>
      
      <div class="book-description">
         <?php echo nl2br(htmlspecialchars($book['description'])); ?>
      </div>
      
      <form action="" method="post" class="action-section">
         <?php if($book['product_type'] == 'rent' && $book['available']): ?>
            <div class="rental-days">
               <label for="rental_days">Rental Days:</label>
               <input type="number" min="1" max="30" name="rental_days" value="7" required>
            </div>
         <?php endif; ?>
         
         <?php if($book['product_type'] != 'free' && $book['available']): ?>
            <div class="quantity">
               <label for="product_quantity">Quantity:</label>
               <input type="number" min="1" name="product_quantity" value="1" class="qty">
            </div>
         <?php endif; ?>
         
         <input type="hidden" name="product_id" value="<?php echo $book['id']; ?>">
         <input type="hidden" name="product_name" value="<?php echo $book['name']; ?>">
         <input type="hidden" name="product_price" value="<?php echo $book['price']; ?>">
         <input type="hidden" name="product_image" value="<?php echo $book['image']; ?>">
         <input type="hidden" name="product_available" value="<?php echo $book['available']; ?>">
         <input type="hidden" name="product_type" value="<?php echo $book['product_type']; ?>">
         
         <?php if($book['available'] && $book['product_type'] != 'free'): ?>
            <input type="submit" value="Add to Cart" name="add_to_cart" class="btn btn-large">
         <?php elseif($book['product_type'] == 'free'): ?>
            <a href="uploaded_img/<?php echo $book['image']; ?>" download class="btn btn-large">Download Now</a>
         <?php else: ?>
            <button type="button" class="btn btn-large out-of-stock-btn" disabled>Out of Stock</button>
         <?php endif; ?>
      </form>
      
      <a href="shop.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Shop</a>
   </div>
</section>

<?php include 'footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
   // Display messages for 3 seconds
   const messages = document.querySelectorAll('.message');
   if(messages.length > 0){
      setTimeout(() => {
         messages.forEach(msg => {
            msg.style.display = 'none';
         });
      }, 3000);
   }
});
</script>

<script src="js/script.js"></script>
</body>
</html>