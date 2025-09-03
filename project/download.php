<?php
include 'config.php';
session_start();

// Check if user is logged in
if(!isset($_SESSION['user_id'])){
    header('location:login.php');
    exit();
}

// Get product ID
$product_id = $_GET['id'] ?? 0;

// Validate product ID
if($product_id <= 0){
    header('location:home.php');
    exit();
}

// Get product details
$product_query = $conn->prepare("SELECT * FROM products WHERE id = ?");
$product_query->bind_param("i", $product_id);
$product_query->execute();
$product_result = $product_query->get_result();

if($product_result->num_rows == 0){
    header('location:home.php');
    exit();
}

$product = $product_result->fetch_assoc();

// Verify it's a free product
if($product['price'] != 0){
    header('location:home.php');
    exit();
}

// Verify file exists
$file_path = $product['file_path'];
if(!file_exists($file_path)){
    header('location:home.php?error=file_not_found');
    exit();
}

// Get file info
$file_name = basename($file_path);
$file_size = filesize($file_path);
$file_extension = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));

// Set appropriate headers
header("Content-Type: application/octet-stream");
header("Content-Disposition: attachment; filename=" . rawurlencode($file_name));
header("Content-Length: " . $file_size);
header("Content-Transfer-Encoding: binary");
header("Expires: 0");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header("Pragma: public");

// Clear output buffer
ob_clean();
flush();

// Read the file and output it
readfile($file_path);

// Update download count
$update_download = $conn->prepare("UPDATE products SET download_count = download_count + 1 WHERE id = ?");
$update_download->bind_param("i", $product_id);
$update_download->execute();

exit();
?>