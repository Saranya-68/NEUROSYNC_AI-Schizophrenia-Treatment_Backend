<?php
require "../../config/cors.php";
require "../../config/db.php";
require "../../utils/response.php";

$data = json_decode(file_get_contents("php://input"), true);

$email = $data['email'] ?? '';

if (!$email) {
    sendResponse(false, "Email is required");
}

/* Check if email exists */
$stmt = $conn->prepare("SELECT id FROM caregivers WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendResponse(false, "Email not found");
}

/* Generate secure token */
$token = bin2hex(random_bytes(32));

/* Store token and let MySQL calculate expiry */
$update = $conn->prepare(
    "UPDATE caregivers 
     SET reset_token = ?, 
         reset_token_expiry = DATE_ADD(NOW(), INTERVAL 10 MINUTE)
     WHERE email = ?"
);

$update->bind_param("ss", $token, $email);

if (!$update->execute()) {
    sendResponse(false, "Failed to generate reset token");
}

/* Return token (for testing/demo only) */
sendResponse(true, "Password reset token generated", [
    "reset_token" => $token
]);
