<?php
include 'config.php';
session_start();

if(!isset($_SESSION['admin_id'])){
    die(json_encode(['success' => false, 'message' => 'Unauthorized access']));
}

if(isset($_GET['delete_category'])){
    $delete_category_id = $_GET['delete_category'];
    
    // Check if any products are using this category
    $check_products = mysqli_query($conn, "SELECT id FROM `products` WHERE category_id = '$delete_category_id'");
    
    if(mysqli_num_rows($check_products) > 0){
        echo json_encode(['success' => false, 'message' => 'Cannot delete category - there are products assigned to it!']);
    }else{
        mysqli_query($conn, "DELETE FROM `categories` WHERE id = '$delete_category_id'");
        echo json_encode(['success' => true, 'message' => 'Category deleted successfully!']);
    }
}
?>