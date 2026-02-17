<?php
require "../../config/db.php";
require "../../config/cors.php";
require "../../utils/response.php";
require "../../utils/jwt.php";

// Verify JWT
$user = verifyJWT();
$caregiver_id = $user['caregiver_id'];

// Read JSON input
$input = json_decode(file_get_contents("php://input"), true);

$full_name = $input['full_name'] ?? null;
$phone     = $input['phone'] ?? null;

// Validation
if (!$full_name || !$phone) {
    sendResponse(false, "Full name and phone are required", null);
}

// Update query
$stmt = $conn->prepare(
    "UPDATE caregivers SET full_name = ?, phone = ? WHERE id = ?"
);
$stmt->bind_param("ssi", $full_name, $phone, $caregiver_id);

if ($stmt->execute()) {
    sendResponse(true, "Profile updated successfully", null);
} else {
    sendResponse(false, "Failed to update profile", null);
}
