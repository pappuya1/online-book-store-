<?php
session_start();
include '../config.php';

$order = $_SESSION['temp_order'] ?? null;
$txn_id = $_SESSION['txn_uuid'] ?? null;

if (!$order || !$txn_id) {
    echo "<h2>❌ Payment Failed or Session Expired.</h2>";
    echo '<a href="../home.php" style="color:blue;">Return to Home</a>';
    exit;
}

// Insert order in DB
extract($order);
mysqli_query($conn, "INSERT INTO `orders`(user_id, name, number, email, method, address, total_products, total_price, placed_on) VALUES('$user_id', '$name', '$number', '$email', '$method', '$address', '$total_products', '$total_price', '$placed_on')") or die('query failed');
mysqli_query($conn, "DELETE FROM `cart` WHERE user_id = '$user_id'") or die('query failed');

unset($_SESSION['temp_order']);
unset($_SESSION['txn_uuid']);

echo "<h2>✅ Esewa Payment Success. Order Placed!</h2>";
echo '<a href="../home.php" style="color:green; font-weight:bold;">Return to Home</a>';
?>
