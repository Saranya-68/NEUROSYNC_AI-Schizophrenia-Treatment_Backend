<?php
require "../../config/cors.php";
require "../../config/db.php";
require "../../utils/response.php";

$data = json_decode(file_get_contents("php://input"), true);

$token = $data['token'] ?? '';
$new_password = $data['new_password'] ?? '';

if (!$token || !$new_password) {
    sendResponse(false, "Token and new password required");
}

/* Validate token and expiry */
$stmt = $conn->prepare(
    "SELECT id FROM caregivers 
     WHERE reset_token = ? 
     AND reset_token_expiry > NOW()"
);

$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendResponse(false, "Invalid or expired token");
}

$user = $result->fetch_assoc();

/* Hash new password */
$hash = password_hash($new_password, PASSWORD_DEFAULT);

/* Update password and clear token */
$update = $conn->prepare(
    "UPDATE caregivers 
     SET password_hash = ?, 
         reset_token = NULL, 
         reset_token_expiry = NULL 
     WHERE id = ?"
);

$update->bind_param("si", $hash, $user['id']);

if (!$update->execute()) {
    sendResponse(false, "Password reset failed");
}

sendResponse(true, "Password reset successful");
