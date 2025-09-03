<?php
include 'config.php';

// Fetch all completed orders
$completed_orders = mysqli_query($conn, "SELECT * FROM orders WHERE status = 'Completed'");

if (mysqli_num_rows($completed_orders) > 0) {
    while ($order = mysqli_fetch_assoc($completed_orders)) {
        $order_id = $order['id'];
        $book_id = $order['book_id'];
        $quantity = $order['quantity'];

        echo "Processing order ID: " . $order_id . "<br>";

        // Check if already added to sold
        $check_sold = mysqli_query($conn, "SELECT * FROM sold WHERE order_id = '$order_id'");
        if (mysqli_num_rows($check_sold) == 0) {
            $insert = mysqli_query($conn, "INSERT INTO sold (order_id, book_id, quantity) VALUES ('$order_id', '$book_id', '$quantity')");
            if ($insert) {
                echo "Inserted into sold successfully!<br>";
            } else {
                echo "Insert failed!<br>";
            }
        } else {
            echo "Already added to sold.<br>";
        }
    }
} else {
    echo "No completed orders found.<br>";
}
?>
