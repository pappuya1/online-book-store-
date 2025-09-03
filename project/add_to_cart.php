<?php
session_start();
include 'config.php'; // Ensure config.php is included correctly

if (isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];

    // Fetch product details, including availability
    $sql = "SELECT * FROM products WHERE id = '$product_id'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
        $availability = $product['availability'];

        // Check if the product is available before adding to cart
        if ($availability === 'available') {
            $_SESSION['cart'][] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'image' => $product['image']
            ];
            echo "<script>alert('Product added to cart!'); window.location.href='cart.php';</script>";
        } else {
            echo "<script>alert('This product is not available!'); window.location.href='shop.php';</script>";
        }
    } else {
        echo "<script>alert('Product not found!'); window.location.href='shop.php';</script>";
    }
}
?>
