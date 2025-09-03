<?php
session_start();
include 'helpers.php';

$order = $_SESSION['temp_order'] ?? null;
$txn_id = $_GET['txn_id'] ?? null;
$amount = $_GET['amount'] ?? 0;

if (!$order || !$txn_id) {
    die("Invalid transaction session.");
}

$tax = 0;
$service = 0;
$delivery = 0;
$total = $amount + $tax + $service + $delivery;

$product_code = "EPAYTEST";
$success_url = "http://localhost/project/esewa-php/success.php";
$fail_url = "http://localhost/project/esewa-php/fail.php";

$to_sign = "total_amount=$total,transaction_uuid=$txn_id,product_code=$product_code";
$signature = generateSignature($to_sign, "8gBm/:&EnhH.1/q"); // Sandbox secret
?>

<form id="esewa_form" action="https://rc-epay.esewa.com.np/api/epay/main/v2/form" method="POST">
    <input type="hidden" name="amount" value="<?= $amount ?>">
    <input type="hidden" name="tax_amount" value="<?= $tax ?>">
    <input type="hidden" name="total_amount" value="<?= $total ?>">
    <input type="hidden" name="transaction_uuid" value="<?= $txn_id ?>">
    <input type="hidden" name="product_code" value="<?= $product_code ?>">
    <input type="hidden" name="product_service_charge" value="<?= $service ?>">
    <input type="hidden" name="product_delivery_charge" value="<?= $delivery ?>">
    <input type="hidden" name="success_url" value="<?= $success_url ?>">
    <input type="hidden" name="failure_url" value="<?= $fail_url ?>">
    <input type="hidden" name="signed_field_names" value="total_amount,transaction_uuid,product_code">
    <input type="hidden" name="signature" value="<?= $signature ?>">
</form>

<script>document.getElementById("esewa_form").submit();</script>
