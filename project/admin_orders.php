<?php

include 'config.php';

session_start();

$admin_id = $_SESSION['admin_id'];

if(!isset($admin_id)){
   header('location:login.php');
}

if(isset($_POST['update_order'])){
   $order_update_id = $_POST['order_id'];

   if(isset($_POST['update_payment']) && !empty($_POST['update_payment'])) {
       $update_payment = $_POST['update_payment'];
       mysqli_query($conn, "UPDATE `orders` SET payment_status = '$update_payment' WHERE id = '$order_update_id'") or die('query failed');
       $message[] = 'Payment status has been updated!';
   } else {
       $message[] = 'Please select a payment status!';
   }
}

if(isset($_GET['delete'])){
   $delete_id = $_GET['delete'];
   mysqli_query($conn, "DELETE FROM `orders` WHERE id = '$delete_id'") or die('query failed');
   header('location:admin_orders.php');
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Orders</title>

   <!-- font awesome cdn link  -->
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

   <!-- custom admin css file link  -->
   <link rel="stylesheet" href="css/admin_style.css">

   <style>
      .orders-table {
         width: 100%;
         border-collapse: collapse;
         margin-top: 20px;
      }
      .orders-table th, .orders-table td {
         padding: 12px 15px;
         text-align: left;
         border-bottom: 1px solid #ddd;
      }
      .orders-table th {
         background-color: #f2f2f2;
         font-weight: bold;
      }
      .orders-table tr:hover {
         background-color: #f5f5f5;
      }
      .action-form {
         display: flex;
         gap: 10px;
         align-items: center;
      }
      .action-form select {
         padding: 5px;
         border-radius: 4px;
         border: 1px solid #ddd;
      }
      .empty-orders {
         text-align: center;
         padding: 20px;
         font-size: 18px;
         color: #666;
      }
   </style>
</head>
<body>
   
<?php include 'admin_header.php'; ?>

<section class="orders">

   <h1 class="title">Placed Orders</h1>

   <?php
if(isset($message)){
   // Check if $message is an array
   if(is_array($message)){
      foreach($message as $msg){
         echo '
         <div class="message">
            <span>'.$msg.'</span>
            <i class="fas fa-times" onclick="this.parentElement.remove();"></i>
         </div>
         ';
      }
   } else {
      // If $message is just a string, show it directly
      echo '
      <div class="message">
         <span>'.$message.'</span>
         <i class="fas fa-times" onclick="this.parentElement.remove();"></i>
      </div>
      ';
   }
}
?>

   <div class="table-container">
      <?php
      $select_orders = mysqli_query($conn, "SELECT * FROM `orders` ORDER BY placed_on DESC") or die('query failed');
      if(mysqli_num_rows($select_orders) > 0){
      ?>
      <table class="orders-table">
         <thead>
            <tr>
               <th>Order ID</th>
               <th>User ID</th>
               <th>Date</th>
               <th>Customer</th>
               <th>Products</th>
               <th>Total</th>
               <th>Payment Method</th>
               <th>Status</th>
               <th>Actions</th>
            </tr>
         </thead>
         <tbody>
            <?php
            while($fetch_orders = mysqli_fetch_assoc($select_orders)){
            ?>
            <tr>
               <td><?php echo $fetch_orders['id']; ?></td>
               <td><?php echo $fetch_orders['user_id']; ?></td>
               <td><?php echo date('M d, Y', strtotime($fetch_orders['placed_on'])); ?></td>
               <td>
                  <?php echo $fetch_orders['name']; ?><br>
                  <small><?php echo $fetch_orders['email']; ?></small>
               </td>
               <td><?php echo $fetch_orders['total_products']; ?></td>
               <td>$<?php echo $fetch_orders['total_price']; ?></td>
               <td><?php echo $fetch_orders['method']; ?></td>
               <td><?php echo ucfirst($fetch_orders['payment_status']); ?></td>
               <td>
                  <form class="action-form" action="" method="post">
                     <input type="hidden" name="order_id" value="<?php echo $fetch_orders['id']; ?>">
                     <select name="update_payment">
                        <option value="" disabled selected>Update</option>
                        <option value="pending">Pending</option>
                        <option value="completed">Completed</option>
                     </select>
                     <button type="submit" name="update_order" class="option-btn"><i class="fas fa-sync-alt"></i></button>
                     <a href="admin_orders.php?delete=<?php echo $fetch_orders['id']; ?>" onclick="return confirm('Delete this order?');" class="delete-btn"><i class="fas fa-trash"></i></a>
                  </form>
               </td>
            </tr>
            <?php
            }
            ?>
         </tbody>
      </table>
      <?php
      } else {
         echo '<p class="empty-orders">No orders placed yet!</p>';
      }
      ?>
   </div>

</section>

<!-- custom admin js file link  -->
<script src="js/admin_script.js"></script>

</body>
</html>