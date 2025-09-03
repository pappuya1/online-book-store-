<?php
include 'config.php';
session_start();

$user_id = $_SESSION['user_id'] ?? null;
$message = [];

if(!isset($user_id)){
   header('location:login.php');
   exit();
}

// Database structure checks
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'cart'");
if(mysqli_num_rows($table_check) == 0) {
    $create_table = "CREATE TABLE `cart` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `user_id` int(11) NOT NULL,
        `product_id` int(11) NOT NULL,
        `name` varchar(255) NOT NULL,
        `price` decimal(10,2) NOT NULL,
        `quantity` int(11) NOT NULL,
        `image` varchar(255) NOT NULL,
        `product_type` enum('sale','rent','free') NOT NULL DEFAULT 'sale',
        `rental_days` int(11) DEFAULT NULL,
        `total_price` decimal(10,2) NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`),
        UNIQUE KEY `user_product` (`user_id`,`product_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if(!mysqli_query($conn, $create_table)) {
        $message[] = "Failed to create cart table: " . mysqli_error($conn);
    }
}

// Add to cart functionality
if(isset($_POST['add_to_cart'])){
    $product_id = mysqli_real_escape_string($conn, $_POST['product_id'] ?? '');
    $product_name = mysqli_real_escape_string($conn, $_POST['product_name'] ?? '');
    $product_price = floatval($_POST['product_price'] ?? 0);
    $product_image = mysqli_real_escape_string($conn, $_POST['product_image'] ?? '');
    $product_quantity = intval($_POST['product_quantity'] ?? 1);
    $product_available = intval($_POST['product_available'] ?? 0);
    $product_type = isset($_POST['product_type']) ? mysqli_real_escape_string($conn, $_POST['product_type']) : 'sale';
    $rental_days = ($product_type == 'rent') ? intval($_POST['rental_days'] ?? 7) : 0;

    if($product_available == 0){
        $message[] = 'This product is currently out of stock!';
    } else {
        try {
            $check_query = "SELECT * FROM `cart` WHERE user_id = ? AND product_id = ?";
            $stmt = $conn->prepare($check_query);
            $stmt->bind_param("ii", $user_id, $product_id);
            $stmt->execute();
            $check_result = $stmt->get_result();
            
            if($check_result->num_rows > 0){
                $message[] = 'This product is already in your cart!';
            } else {
                $total_price = ($product_type == 'rent') 
                    ? $product_price * $rental_days 
                    : $product_price * $product_quantity;
                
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
        }
    }
}

// Filter functionality
$category_filter = $_GET['category'] ?? '';
$type_filter = $_GET['type'] ?? '';
$search_query = $_GET['search'] ?? '';

$query = "SELECT p.*, c.name as category_name FROM `products` p 
          LEFT JOIN `categories` c ON p.category_id = c.id 
          WHERE 1=1";

if(!empty($category_filter)) {
    $query .= " AND c.name = '" . mysqli_real_escape_string($conn, $category_filter) . "'";
}

if(!empty($type_filter)) {
    $query .= " AND p.product_type = '" . mysqli_real_escape_string($conn, $type_filter) . "'";
}

if(!empty($search_query)) {
    $query .= " AND (p.name LIKE '%" . mysqli_real_escape_string($conn, $search_query) . "%' 
              OR p.author LIKE '%" . mysqli_real_escape_string($conn, $search_query) . "%'
              OR p.description LIKE '%" . mysqli_real_escape_string($conn, $search_query) . "%')";
}

$query .= " ORDER BY p.id DESC";
$select_products = mysqli_query($conn, $query) or die('query failed');
$categories = mysqli_query($conn, "SELECT * FROM `categories` ORDER BY name") or die('query failed');
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Book Shop</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/style.css">
   <style>
      :root {
         --primary: #3498db;
         --secondary: #2ecc71;
         --danger: #e74c3c;
         --warning: #f39c12;
         --light: #ecf0f1;
         --dark: #2c3e50;
         --gray: #95a5a6;
      }

      /* Fixed Filter Section */
      .filters {
         background: white;
         padding: 20px;
         border-radius: 8px;
         margin-bottom: 30px;
         box-shadow: 0 2px 5px rgba(0,0,0,0.05);
      }

      .filter-row {
         display: grid;
         grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
         gap: 20px;
         margin-bottom: 15px;
         align-items: end;
      }

      .filter-group {
         margin-bottom: 0;
      }

      .filter-group label {
         display: block;
         margin-bottom: 8px;
         font-weight: 600;
         color: var(--dark);
         font-size: 14px;
      }

      .filter-group select,
      .filter-group input {
         width: 100%;
         padding: 10px 12px;
         border: 1px solid #ddd;
         border-radius: 6px;
         font-size: 14px;
         background: white;
      }

      .filter-actions {
         display: flex;
         gap: 10px;
         margin-top: 10px;
      }

      .filter-actions button,
      .filter-actions a {
         padding: 10px 20px;
         border: none;
         border-radius: 6px;
         cursor: pointer;
         font-size: 14px;
         font-weight: 600;
      }

      .filter-actions .apply {
         background: var(--primary);
         color: white;
      }

      .filter-actions .reset {
         background: var(--gray);
         color: white;
      }

      /* Product Styles */
      .products {
         padding: 2rem 5%;
      }

      .box-container {
         display: grid;
         grid-template-columns: repeat(auto-fill, minmax(25rem, 1fr));
         gap: 2rem;
      }

      .box {
         position: relative;
         border-radius: 8px;
         background: white;
         box-shadow: 0 3px 10px rgba(0,0,0,0.1);
         overflow: hidden;
         transition: all 0.3s ease;
      }

      .book-link {
         display: block;
         text-decoration: none;
         color: inherit;
      }

      .badge-container {
         position: absolute;
         top: 10px;
         right: 10px;
         display: flex;
         flex-direction: column;
         gap: 5px;
         z-index: 10;
      }

      .stock-badge, .product-type {
         padding: 3px 8px;
         border-radius: 4px;
         font-size: 11px;
         font-weight: bold;
         color: white;
         text-align: center;
      }

      .in-stock { background: var(--secondary); }
      .out-of-stock { background: var(--danger); }
      .type-rent { background: var(--warning); }
      .type-sale { background: var(--primary); }
      .type-free { background: var(--secondary); }

      .image-container {
         padding: 15px;
         background: #f8f9fa;
         text-align: center;
         height: 200px;
         display: flex;
         align-items: center;
         justify-content: center;
      }

      .image {
         max-height: 100%;
         max-width: 100%;
         object-fit: contain;
      }

      .box-content {
         padding: 15px;
      }

      .name {
         font-size: 16px;
         font-weight: 600;
         margin-bottom: 5px;
         line-height: 1.3;
      }

      .author {
         font-size: 13px;
         color: #666;
         margin-bottom: 8px;
         font-style: italic;
      }

      .category {
         display: inline-block;
         background: #f0f0f0;
         padding: 3px 10px;
         border-radius: 15px;
         font-size: 11px;
         margin-bottom: 10px;
      }

      .description {
         font-size: 13px;
         color: #666;
         margin-bottom: 10px;
         line-height: 1.4;
         display: -webkit-box;
         -webkit-line-clamp: 3;
         -webkit-box-orient: vertical;
         overflow: hidden;
      }

      .price-container {
         padding: 10px 15px;
         background: #f8f9fa;
         border-top: 1px solid #eee;
      }

      .price {
         font-size: 15px;
         font-weight: 700;
         color: #333;
         text-align: center;
         margin: 0;
      }

      .price-free {
         color: var(--secondary);
      }

      .per-day {
         font-size: 12px;
         opacity: 0.8;
      }

      .add-to-cart-form {
         padding: 10px 15px;
         background: #f8f9fa;
      }

      .quantity-controls {
         display: flex;
         gap: 5px;
         margin-top: 5px;
      }

      .quantity-controls input {
         width: 50px;
         padding: 5px;
         text-align: center;
         border: 1px solid #ddd;
         border-radius: 4px;
      }

      .btn {
         flex-grow: 1;
         background: var(--primary);
         color: white;
         border: none;
         padding: 8px;
         border-radius: 4px;
         cursor: pointer;
      }

      .message {
         position: sticky;
         top: 0;
         left: 0;
         right: 0;
         padding: 15px;
         background: var(--light);
         color: var(--dark);
         text-align: center;
         z-index: 1000;
      }

      @media (max-width: 768px) {
         .box-container {
            grid-template-columns: repeat(auto-fill, minmax(20rem, 1fr));
         }
         
         .image-container {
            height: 160px;
         }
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

<?php
if(!empty($message) && is_array($message)){
    foreach($message as $msg){
        echo '<div class="message">'.htmlspecialchars($msg).'</div>';
    }
}
?>

<div class="heading">
   <h3>Our Book Store</h3>
   <p style="color: black; font-weight: bold;">
   <a href="home.php" style="color: red; text-decoration: none;">home</a> / shop
</p>

</div>

<section class="filters">
   <form method="get" action="">
      <div class="filter-row">
         <div class="filter-group">
            <label for="search">Search Books</label>
            <input type="text" id="search" name="search" placeholder="Title, author or description" 
                   value="<?php echo htmlspecialchars($search_query); ?>">
         </div>
         
         <div class="filter-group">
            <label for="category">Category</label>
            <select id="category" name="category">
               <option value="">All Categories</option>
               <?php mysqli_data_seek($categories, 0); ?>
               <?php while($category = mysqli_fetch_assoc($categories)): ?>
                  <option value="<?php echo htmlspecialchars($category['name']); ?>" 
                     <?php echo ($category_filter == $category['name']) ? 'selected' : ''; ?>>
                     <?php echo htmlspecialchars($category['name']); ?>
                  </option>
               <?php endwhile; ?>
            </select>
         </div>
         
         <div class="filter-group">
            <label for="type">Book Type</label>
            <select id="type" name="type">
               <option value="">All Types</option>
               <option value="sale" <?php echo ($type_filter == 'sale') ? 'selected' : ''; ?>>For Sale</option>
               <option value="rent" <?php echo ($type_filter == 'rent') ? 'selected' : ''; ?>>For Rent</option>
               <option value="free" <?php echo ($type_filter == 'free') ? 'selected' : ''; ?>>Free</option>
            </select>
         </div>
      </div>
      
      <div class="filter-actions">
         <button type="submit" class="btn apply">Apply Filters</button>
         <a href="shop.php" class="btn reset">Reset Filters</a>
      </div>
      
      <?php if(!empty($category_filter) || !empty($type_filter) || !empty($search_query)): ?>
      <div class="active-filters">
         <strong>Active Filters:</strong>
         <?php if(!empty($category_filter)): ?>
            <span class="active-filter">
               Category: <?php echo htmlspecialchars($category_filter); ?>
               <a href="shop.php?<?php 
                  echo http_build_query(array_filter(array_merge($_GET, ['category' => ''])));
               ?>" class="remove-filter">×</a>
            </span>
         <?php endif; ?>
         
         <?php if(!empty($type_filter)): ?>
            <span class="active-filter">
               Type: <?php echo htmlspecialchars(ucfirst($type_filter)); ?>
               <a href="shop.php?<?php 
                  echo http_build_query(array_filter(array_merge($_GET, ['type' => ''])));
               ?>" class="remove-filter">×</a>
            </span>
         <?php endif; ?>
         
         <?php if(!empty($search_query)): ?>
            <span class="active-filter">
               Search: "<?php echo htmlspecialchars($search_query); ?>"
               <a href="shop.php?<?php 
                  echo http_build_query(array_filter(array_merge($_GET, ['search' => ''])));
               ?>" class="remove-filter">×</a>
            </span>
         <?php endif; ?>
      </div>
      <?php endif; ?>
   </form>
</section>

<section class="products">
   <h1 class="title">Latest Books</h1>
   <div class="box-container">
      <?php if(mysqli_num_rows($select_products) > 0): ?>
         <?php while($fetch_products = mysqli_fetch_assoc($select_products)): ?>
            <div class="box">
               <a href="book_detail.php?id=<?php echo $fetch_products['id']; ?>" class="book-link">
                  <div class="badge-container">
                     <div class="stock-badge <?php echo $fetch_products['available'] ? 'in-stock' : 'out-of-stock'; ?>">
                        <?php echo $fetch_products['available'] ? 'In Stock' : 'Out of Stock'; ?>
                     </div>
                     <div class="product-type type-<?php echo $fetch_products['product_type']; ?>">
                        <?php 
                           if($fetch_products['product_type'] == 'rent') echo 'Rent';
                           elseif($fetch_products['product_type'] == 'sale') echo 'Sale';
                           else echo 'Free';
                        ?>
                     </div>
                  </div>
                  
                  <div class="image-container">
                     <img class="image" src="uploaded_img/<?php echo $fetch_products['image']; ?>" alt="<?php echo htmlspecialchars($fetch_products['name']); ?>">
                  </div>
 <div class="box-content">
                     <div class="name"><?php echo htmlspecialchars($fetch_products['name']); ?></div>
                     <div class="author">by <?php echo htmlspecialchars($fetch_products['author']); ?></div>
                     <?php if(!empty($fetch_products['category_name'])): ?>
                        <div class="category"><?php echo htmlspecialchars($fetch_products['category_name']); ?></div>
                     <?php endif; ?>
                     <div class="description"><?php echo htmlspecialchars($fetch_products['description']); ?></div>
                  </div>
                  
                  <div class="price-container">
                     <?php if($fetch_products['product_type'] != 'free'): ?>
                        <div class="price <?php echo ($fetch_products['product_type'] == 'rent') ? 'price-rent' : ''; ?>">
                           $<?php echo number_format($fetch_products['price'], 2); ?>
                           <?php if($fetch_products['product_type'] == 'rent'): ?>
                              <span class="per-day">/day</span>
                           <?php endif; ?>
                        </div>
                     <?php else: ?>
                        <div class="price price-free">FREE</div>
                     <?php endif; ?>
                  </div>
               </a>
               
               <form action="" method="post" class="add-to-cart-form">
                  <input type="hidden" name="product_id" value="<?php echo $fetch_products['id']; ?>">
                  <input type="hidden" name="product_name" value="<?php echo $fetch_products['name']; ?>">
                  <input type="hidden" name="product_price" value="<?php echo $fetch_products['price']; ?>">
                  <input type="hidden" name="product_image" value="<?php echo $fetch_products['image']; ?>">
                  <input type="hidden" name="product_type" value="<?php echo $fetch_products['product_type']; ?>">
                  <input type="hidden" name="product_available" value="<?php echo $fetch_products['available']; ?>">
                  
                  <?php if($fetch_products['product_type'] != 'free'): ?>
                     <div class="quantity-controls">
                        <input type="number" name="product_quantity" min="1" max="<?php echo $fetch_products['available']; ?>" value="1">
                        <?php if($fetch_products['product_type'] == 'rent'): ?>
                           <input type="number" name="rental_days" min="1" max="30" value="7">
                        <?php endif; ?>
                        <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
                     </div>
                  <?php else: ?>
                     <button type="submit" name="add_to_cart" class="btn">Download</button>
                  <?php endif; ?>
               </form>
            </div>
         <?php endwhile; ?>
      <?php else: ?>
         <p class="empty">No books found matching your criteria!</p>
      <?php endif; ?>
   </div>
</section>

<?php include 'footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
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
