<?php
function generateSignature($data, $secretKey) {
    $hash = hash_hmac('sha256', $data, $secretKey, true);
    return base64_encode($hash);
}
?>
