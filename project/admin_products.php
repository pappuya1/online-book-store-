<?php
include 'config.php';
session_start();

$admin_id = $_SESSION['admin_id'];

if(!isset($admin_id)){
   header('location:login.php');
}

// Add Category
if(isset($_POST['add_category'])){
   $category_name = mysqli_real_escape_string($conn, $_POST['category_name']);
   
   $select_category = mysqli_query($conn, "SELECT name FROM `categories` WHERE name = '$category_name'") or die('query failed');
   
   if(mysqli_num_rows($select_category) > 0){
      $message[] = 'Category already exists';
   }else{
      mysqli_query($conn, "INSERT INTO `categories`(name) VALUES('$category_name')") or die('query failed');
      $message[] = 'Category added successfully!';
   }
}

// Delete Category
if(isset($_GET['delete_category'])){
   $delete_category_id = $_GET['delete_category'];
   
   // Check if any products are using this category
   $check_products = mysqli_query($conn, "SELECT id FROM `products` WHERE category_id = '$delete_category_id'") or die('query failed');
   
   if(mysqli_num_rows($check_products) > 0){
      $message[] = 'Cannot delete category - there are products assigned to it!';
   }else{
      mysqli_query($conn, "DELETE FROM `categories` WHERE id = '$delete_category_id'") or die('query failed');
      $message[] = 'Category deleted successfully!';
   }
   header('location:admin_products.php');
}

// Add Product
if(isset($_POST['add_product'])){
   $name = mysqli_real_escape_string($conn, $_POST['name']);
   $price = $_POST['price'];
   $image = $_FILES['image']['name'];
   $image_size = $_FILES['image']['size'];
   $image_tmp_name = $_FILES['image']['tmp_name'];
   $image_folder = 'uploaded_img/'.$image;
   $available = isset($_POST['available']) ? 1 : 0;
   $product_type = $_POST['product_type'];
   $category_id = $_POST['category_id'];
   $author = mysqli_real_escape_string($conn, $_POST['author']);
   $description = mysqli_real_escape_string($conn, $_POST['description']);

   $select_product_name = mysqli_query($conn, "SELECT name FROM `products` WHERE name = '$name'") or die('query failed');

   if(mysqli_num_rows($select_product_name) > 0){
      $message[] = 'Product name already exists';
   }else{
      $add_product_query = mysqli_query($conn, "INSERT INTO `products`(name, price, image, available, product_type, category_id, author, description) VALUES('$name', '$price', '$image', '$available', '$product_type', '$category_id', '$author', '$description')") or die('query failed');

      if($add_product_query){
         if($image_size > 2000000){
            $message[] = 'Image size is too large';
         }else{
            move_uploaded_file($image_tmp_name, $image_folder);
            $message[] = 'Product added successfully!';
         }
      }else{
         $message[] = 'Product could not be added!';
      }
   }
}

// Delete Product
if(isset($_GET['delete'])){
   $delete_id = $_GET['delete'];
   $delete_image_query = mysqli_query($conn, "SELECT image FROM `products` WHERE id = '$delete_id'") or die('query failed');
   $fetch_delete_image = mysqli_fetch_assoc($delete_image_query);
   unlink('uploaded_img/'.$fetch_delete_image['image']);
   mysqli_query($conn, "DELETE FROM `products` WHERE id = '$delete_id'") or die('query failed');
   header('location:admin_products.php');
}

// Update Product
if(isset($_POST['update_product'])){
   $update_p_id = $_POST['update_p_id'];
   $update_name = $_POST['update_name'];
   $update_price = $_POST['update_price'];
   $update_available = isset($_POST['update_available']) ? 1 : 0;
   $update_product_type = $_POST['update_product_type'];
   $update_category_id = $_POST['update_category_id'];
   $update_author = mysqli_real_escape_string($conn, $_POST['update_author']);
   $update_description = mysqli_real_escape_string($conn, $_POST['update_description']);

   mysqli_query($conn, "UPDATE `products` SET name = '$update_name', price = '$update_price', available = '$update_available', product_type = '$update_product_type', category_id = '$update_category_id', author = '$update_author', description = '$update_description' WHERE id = '$update_p_id'") or die('query failed');

   $update_image = $_FILES['update_image']['name'];
   $update_image_tmp_name = $_FILES['update_image']['tmp_name'];
   $update_image_size = $_FILES['update_image']['size'];
   $update_folder = 'uploaded_img/'.$update_image;
   $update_old_image = $_POST['update_old_image'];

   if(!empty($update_image)){
      if($update_image_size > 2000000){
         $message[] = 'Image file size is too large';
      }else{
         mysqli_query($conn, "UPDATE `products` SET image = '$update_image' WHERE id = '$update_p_id'") or die('query failed');
         move_uploaded_file($update_image_tmp_name, $update_folder);
         unlink('uploaded_img/'.$update_old_image);
      }
   }
   header('location:admin_products.php');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Books Management</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/admin_style.css">
   <style>
      .availability {
         font-size: 1.5rem;
         margin: 0.5rem 0;
      }
      .available {
         color: green;
      }
      .not-available {
         color: red;
      }
      .switch {
         position: relative;
         display: inline-block;
         width: 60px;
         height: 34px;
      }
      .switch input {
         opacity: 0;
         width: 0;
         height: 0;
      }
      .slider {
         position: absolute;
         cursor: pointer;
         top: 0;
         left: 0;
         right: 0;
         bottom: 0;
         background-color: #ccc;
         transition: .4s;
      }
      .slider:before {
         position: absolute;
         content: "";
         height: 26px;
         width: 26px;
         left: 4px;
         bottom: 4px;
         background-color: white;
         transition: .4s;
      }
      input:checked + .slider {
         background-color: #FF0000;
      }
      input:focus + .slider {
         box-shadow: 0 0 1px #FF0000;
      }
      input:checked + .slider:before {
         transform: translateX(26px);
      }
      .slider.round {
         border-radius: 34px;
      }
      .slider.round:before {
         border-radius: 50%;
      }
      .product-type {
         padding: 8px;
         border-radius: 5px;
         margin: 10px 0;
         font-size: 15px;
      }
      .type-rent {
         background-color: #ffe6cc;
         color: #e67300;
      }
      .type-sale {
         background-color: #e6ffe6;
         color: #009900;
      }
      .type-free {
         background-color: #e6f3ff;
         color: #0066cc;
      }
      .description {
         font-size: 14px;
         color: #666;
         margin: 10px 0;
      }
      .author {
         font-style: italic;
         color: #555;
      }
      .category {
         display: inline-block;
         background-color: #f0f0f0;
         padding: 5px 10px;
         border-radius: 15px;
         margin: 5px;
         font-size: 14px;
      }
      .category-actions {
         margin-top: 20px;
         border-top: 1px solid #eee;
         padding-top: 20px;
      }
      .category-form {
         margin-bottom: 20px;
      }
      
      /* New styles for image consistency and scrolling */
      .show-products .box img {
         width: 100%;
         height: 200px;
         object-fit: contain;
         border: 1px solid #eee;
         margin-bottom: 10px;
      }

      .show-products .box-container {
         display: grid;
         grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
         gap: 20px;
         max-height: 70vh;
         overflow-y: auto;
         padding: 10px;
      }

      .show-products .box-container::-webkit-scrollbar {
         width: 8px;
      }

      .show-products .box-container::-webkit-scrollbar-track {
         background: #f1f1f1;
      }

      .show-products .box-container::-webkit-scrollbar-thumb {
         background: #888;
         border-radius: 4px;
      }

      .show-products .box-container::-webkit-scrollbar-thumb:hover {
         background: #555;
      }

      /* Modal styles */
      .modal {
         display: none;
         position: fixed;
         z-index: 1000;
         left: 0;
         top: 0;
         width: 100%;
         height: 100%;
         background-color: rgba(0,0,0,0.4);
      }

      .modal-content {
         background-color: #fefefe;
         margin: 15% auto;
         padding: 20px;
         border-radius: 5px;
         width: 80%;
         max-width: 400px;
         position: relative;
      }

      .close {
         color: #aaa;
         float: right;
         font-size: 28px;
         font-weight: bold;
         cursor: pointer;
         position: absolute;
         right: 15px;
         top: 5px;
      }

      .close:hover {
         color: black;
      }

      /* Responsive adjustments */
      @media (max-width: 768px) {
         .show-products .box-container {
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
         }
      }

      @media (max-width: 480px) {
         .show-products .box-container {
            grid-template-columns: 1fr;
         }
      }
      .dropdown-btn {
    font-size: 24px; /* Increase the size */
    color: red;   /* Change text color */
    background-color: transparent; /* Optional: make background transparent */
    border: none;     /* Optional: remove border */
    cursor: pointer;
}

.dropdown-btn.delete {
    /* You can customize delete button separately if needed */
    font-size: 24px;
    color: red;
}

   </style>
</head>
<body>
   
<?php include 'admin_header.php'; ?>

<section class="add-products">
   <h1 class="title">Books Management</h1>

   <form action="" method="post" enctype="multipart/form-data">
      <h3>Add Book</h3>
      <input type="text" name="name" class="box" placeholder="Enter book title" required>
      <input type="text" name="author" class="box" placeholder="Enter author name" required>
      <textarea name="description" class="box" placeholder="Enter book description" required></textarea>
      
      <select name="product_type" class="box" required>
         <option value="">Select Book Type</option>
         <option value="rent">For Rent</option>
         <option value="sale">For Sale</option>
         <option value="free">Free Study Material</option>
      </select>
      
      <div class="category-dropdown-container">
         <label><h2>Category</h2></label>
         <div class="dropdown-combo">
            <select name="category_id" id="categorySelect" class="box">
               <option value=""><h2>select category</h2></option>
               <?php
                  $categories = mysqli_query($conn, "SELECT * FROM `categories` ORDER BY name") or die('query failed');
                  while($category = mysqli_fetch_assoc($categories)){
                     echo '<option value="'.$category['id'].'">'.$category['name'].'</option>';
                  }
               ?>
            </select>
            <button type="button" class="dropdown-btn" id="addCategoryBtn">+</button>
                <button type="button" class="dropdown-btn delete" id="deleteCategoryBtn">−</button>

         </div>
      </div>
      
      <input type="number" min="0" name="price" class="box" placeholder="Enter price/rent per day" required>
      <input type="file" name="image" accept="image/jpg, image/jpeg, image/png" class="box" required>
      
      <div class="availability-toggle">
         <label class="switch">
            <input type="checkbox" name="available" checked>
            <span class="slider round"></span>
         </label>
         <span>Book Available</span>
      </div>
      
      <input type="submit" value="Add Book" name="add_product" class="btn">
   </form>
</section>

<!-- Modal for Add Category -->
<div id="categoryModal" class="modal">
   <div class="modal-content">
      <span class="close">&times;</span>
      <h3>Add New Category</h3>
      <form id="addCategoryForm">
         <input type="text" id="newCategoryName" class="box" placeholder="Enter category name" required>
         <button type="submit" class="btn">Add Category</button>
      </form>
   </div>
</div>

<section class="show-products">
   <div class="box-container-wrapper">
      <div class="box-container">
         <?php
            $select_products = mysqli_query($conn, "SELECT p.*, c.name as category_name FROM `products` p LEFT JOIN `categories` c ON p.category_id = c.id") or die('query failed');
            if(mysqli_num_rows($select_products) > 0){
               while($fetch_products = mysqli_fetch_assoc($select_products)){
         ?>
         <div class="box">
            <img src="uploaded_img/<?php echo $fetch_products['image']; ?>" alt="">
            <div class="name"><?php echo $fetch_products['name']; ?></div>
            <div class="author">by <?php echo $fetch_products['author']; ?></div>
            <div class="description"><?php echo $fetch_products['description']; ?></div>
            
            <?php if(!empty($fetch_products['category_name'])): ?>
            <div class="category"><?php echo $fetch_products['category_name']; ?></div>
            <?php endif; ?>
            
            <div class="product-type type-<?php echo $fetch_products['product_type']; ?>">
               <?php 
                  if($fetch_products['product_type'] == 'rent') echo 'For Rent';
                  elseif($fetch_products['product_type'] == 'sale') echo 'For Sale';
                  else echo 'Free Study Material';
               ?>
            </div>
            
            <?php if($fetch_products['product_type'] != 'free'): ?>
            <div class="price">
               <?php 
                  if($fetch_products['product_type'] == 'rent') echo '$'. $fetch_products['price'] . '/day';
                  else echo '$'. $fetch_products['price'];
               ?>
            </div>
            <?php endif; ?>
            
            <div class="availability <?php echo $fetch_products['available'] ? 'available' : 'not-available'; ?>">
               <?php echo $fetch_products['available'] ? 'Available' : 'Out of Stock'; ?>
            </div>
            <a href="admin_products.php?update=<?php echo $fetch_products['id']; ?>" class="option-btn">Update</a>
            <a href="admin_products.php?delete=<?php echo $fetch_products['id']; ?>" class="delete-btn" onclick="return confirm('Delete this book?');">Delete</a>
         </div>
         <?php
               }
            }else{
               echo '<p class="empty">No books added yet!</p>';
            }
         ?>
      </div>
   </div>
</section>
<section class="edit-product-form">
   <?php
      if(isset($_GET['update'])){
         $update_id = $_GET['update'];
         $update_query = mysqli_query($conn, "SELECT * FROM `products` WHERE id = '$update_id'") or die('query failed');
         if(mysqli_num_rows($update_query) > 0){
            while($fetch_update = mysqli_fetch_assoc($update_query)){
   ?>
  <div class="edit-form-container">
   <form action="" method="post" enctype="multipart/form-data">
      <input type="hidden" name="update_p_id" value="<?php echo $fetch_update['id']; ?>">
      <input type="hidden" name="update_old_image" value="<?php echo $fetch_update['image']; ?>">

      <div class="image-container">
         <img src="uploaded_img/<?php echo $fetch_update['image']; ?>" alt="<?php echo htmlspecialchars($fetch_update['name']); ?>">
      </div>

      <div class="form-group">
         <label>Book Title</label>
         <input type="text" name="update_name" value="<?php echo htmlspecialchars($fetch_update['name']); ?>" class="box" required placeholder="Enter book title">
      </div>

      <div class="form-group">
         <label>Author</label>
         <input type="text" name="update_author" value="<?php echo htmlspecialchars($fetch_update['author']); ?>" class="box" required placeholder="Enter author name">
      </div>

      <div class="form-group">
         <label>Description</label>
         <textarea name="update_description" class="box" required placeholder="Enter book description"><?php echo htmlspecialchars($fetch_update['description']); ?></textarea>
      </div>

      <div class="form-group">
         <label>Book Type</label>
         <select name="update_product_type" class="box" id="productTypeSelect" required>
            <option value="rent" <?php echo $fetch_update['product_type'] == 'rent' ? 'selected' : ''; ?>>For Rent</option>
            <option value="sale" <?php echo $fetch_update['product_type'] == 'sale' ? 'selected' : ''; ?>>For Sale</option>
            <option value="free" <?php echo $fetch_update['product_type'] == 'free' ? 'selected' : ''; ?>>Free Study Material</option>
         </select>
      </div>

      <div class="form-group">
         <label>Category</label>
         <select name="update_category_id" id="updateCategorySelect" class="box">
            <option value="">No Category</option>
            <?php
               $categories = mysqli_query($conn, "SELECT * FROM `categories`") or die('query failed');
               while($category = mysqli_fetch_assoc($categories)){
                  $selected = ($category['id'] == $fetch_update['category_id']) ? 'selected' : '';
                  echo '<option value="'.$category['id'].'" '.$selected.'>'.htmlspecialchars($category['name']).'</option>';
               }
            ?>
         </select>
      </div>

      <div class="form-group" id="priceField">
         <label>Price/Rent per Day</label>
         <input type="number" name="update_price" id="update_price_input" value="<?php echo $fetch_update['price']; ?>" min="0" class="box" placeholder="Enter price/rent per day">
      </div>

      <div class="form-group availability-toggle">
         <label>Availability</label>
         <label class="switch">
            <input type="checkbox" name="update_available" <?php echo $fetch_update['available'] ? 'checked' : ''; ?>>
            <span class="slider round"></span>
         </label>
         <span><?php echo $fetch_update['available'] ? 'Available' : 'Out of Stock'; ?></span>
      </div>

      <div class="form-group">
         <label>Update Image</label>
         <input type="file" class="box" name="update_image" accept="image/jpg, image/jpeg, image/png">
      </div>

      <div class="form-actions">
         <input type="submit" value="Update Book" name="update_product" class="btn">
         <input type="reset" value="Cancel" id="close-update" class="option-btn">
      </div>
   </form>
</div>

<script>
   document.addEventListener("DOMContentLoaded", function () {
      const productTypeSelect = document.getElementById("productTypeSelect");
      const priceField = document.getElementById("priceField");
      const priceInput = document.getElementById("update_price_input");

      function togglePriceField() {
         if (productTypeSelect.value === "free") {
            priceField.style.display = "none";
            priceInput.disabled = true;
            priceInput.required = false;
            priceInput.value = 0;
         } else {
            priceField.style.display = "block";
            priceInput.disabled = false;
            priceInput.required = true;
         }
      }

      // Initial check
      togglePriceField();

      // Update on change
      productTypeSelect.addEventListener("change", togglePriceField);
   });
</script>

   <?php
            }
         }
      }else{
         echo '<script>document.querySelector(".edit-product-form").style.display = "none";</script>';
      }
   ?>
</section>

<style>
/* Add these styles to your existing CSS */
.edit-product-form {
   position: fixed;
   top: 0;
   left: 0;
   width: 100%;
   height: 100%;
   background-color: rgba(0,0,0,0.7);
   z-index: 1000;
   display: flex;
   align-items: center;
   justify-content: center;
   padding: 20px;
   overflow-y: auto;
}

.edit-form-container {
   background: white;
   padding: 30px;
   border-radius: 10px;
   width: 100%;
   max-width: 800px;
   max-height: 90vh;
   overflow-y: auto;
}

.edit-form-container form {
   display: grid;
   grid-template-columns: 1fr 1fr;
   gap: 20px;
}

.image-container {
   grid-column: 1 / -1;
   text-align: center;
}

.image-container img {
   max-height: 300px;
   max-width: 100%;
   object-fit: contain;
   border: 1px solid #ddd;
   border-radius: 5px;
}

.form-group {
   margin-bottom: 15px;
}

.form-group label {
   display: block;
   margin-bottom: 5px;
   font-weight: bold;
}

.form-actions {
   grid-column: 1 / -1;
   display: flex;
   justify-content: space-between;
   margin-top: 20px;
}

@media (max-width: 768px) {
   .edit-form-container form {
      grid-template-columns: 1fr;
   }
}
</style>

<script>
// Update the close button functionality
document.querySelector('#close-update').onclick = (e) => {
   e.preventDefault();
   document.querySelector('.edit-product-form').style.display = 'none';
   window.location.href = 'admin_products.php';
};
</script>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
   // Modal elements
   const modal = document.getElementById("categoryModal");
   const addBtn = document.getElementById("addCategoryBtn");
   const deleteBtn = document.getElementById("deleteCategoryBtn");
   const closeBtn = document.querySelector(".close");
   const categorySelect = document.getElementById("categorySelect");

   // Open add category modal
   addBtn.onclick = function() {
      modal.style.display = "block";
      document.getElementById("newCategoryName").focus();
   }

   // Close modal
   closeBtn.onclick = function() {
      modal.style.display = "none";
      document.getElementById("newCategoryName").value = "";
   }

   // Delete category
   deleteBtn.onclick = function() {
      const selectedId = categorySelect.value;
      if (!selectedId) {
         alert("Please select a category to delete");
         return;
      }
      
      if (confirm("Are you sure you want to delete this category?\n\nProducts with this category will not be deleted but will lose their category association.")) {
         $.ajax({
            url: window.location.href,
            type: 'GET',
            data: { delete_category: selectedId },
            success: function(response) {
               if(response.includes("admin_products.php")) {
                  location.reload();
               } else {
                  window.location.href = response;
               }
            },
            error: function(xhr, status, error) {
               alert("Error deleting category: " + error);
            }
         });
      }
   }

   // Add new category
   $("#addCategoryForm").submit(function(e) {
      e.preventDefault();
      const categoryName = $("#newCategoryName").val().trim();
      
      if (!categoryName) {
         alert("Please enter a category name");
         return;
      }

      $.ajax({
         url: window.location.href,
         type: 'POST',
         data: { 
            add_category: true,
            category_name: categoryName 
         },
         success: function(response) {
            if(response.includes("admin_products.php")) {
               location.reload();
            } else {
               window.location.href = response;
            }
         },
         error: function(xhr, status, error) {
            alert("Error adding category: " + error);
         }
      });
   });

   // Close modal when clicking outside
   window.onclick = function(event) {
      if (event.target == modal) {
         modal.style.display = "none";
         document.getElementById("newCategoryName").value = "";
      }
   }
   
   // Add smooth scrolling behavior
   const boxContainer = document.querySelector('.box-container');
   if(boxContainer) {
      boxContainer.style.scrollBehavior = 'smooth';
   }
});

// Close edit form
document.querySelector('#close-update').onclick = () => {
   document.querySelector('.edit-product-form').style.display = 'none';
   window.location.href = 'admin_products.php';
}
</script>

<script src="js/admin_script.js"></script>

</body>
</html>