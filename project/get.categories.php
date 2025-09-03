<?php
include 'config.php';
header('Content-Type: application/json');

$query = mysqli_query($conn, "SELECT * FROM `categories`");
$categories = array();

while($row = mysqli_fetch_assoc($query)) {
    $categories[] = $row;
}

echo json_encode($categories);
?>