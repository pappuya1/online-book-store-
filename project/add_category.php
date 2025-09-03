<?php
include 'config.php';
session_start();

if(!isset($_SESSION['admin_id'])){
    die(json_encode(['success' => false, 'message' => 'Unauthorized access']));
}

if(isset($_POST['category_name'])){
    $category_name = mysqli_real_escape_string($conn, $_POST['category_name']);
    
    $select_category = mysqli_query($conn, "SELECT name FROM `categories` WHERE name = '$category_name'");
    
    if(mysqli_num_rows($select_category) > 0){
        echo json_encode(['success' => false, 'message' => 'Category already exists']);
    }else{
        mysqli_query($conn, "INSERT INTO `categories`(name) VALUES('$category_name')");
        $id = mysqli_insert_id($conn);
        echo json_encode(['success' => true, 'id' => $id, 'message' => 'Category added successfully!']);
    }
}
?>