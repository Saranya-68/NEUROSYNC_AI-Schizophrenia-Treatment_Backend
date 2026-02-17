<?php
require "../../config/cors.php";
require "../../config/db.php";
require "../../utils/response.php";

$data = json_decode(file_get_contents("php://input"), true);

$full_name = $data['full_name'] ?? '';
$email = $data['email'] ?? '';
$phone = $data['phone'] ?? '';
$password = $data['password'] ?? '';

if (!$full_name || !$email || !$phone || !$password) {
    sendResponse(false, "All fields are required");
}

$hash = password_hash($password, PASSWORD_DEFAULT);

/* ✅ CHECK EMAIL FIRST */
$check = $conn->query("SELECT id FROM caregivers WHERE email='$email'");
if ($check->num_rows > 0) {
    sendResponse(false, "Email already exists");
}

/* ✅ INSERT ONLY IF EMAIL NOT EXISTS */
$sql = "INSERT INTO caregivers (full_name, email, phone, password_hash)
        VALUES ('$full_name', '$email', '$phone', '$hash')";

if ($conn->query($sql)) {
    sendResponse(true, "Registered successfully", [
        "caregiver_id" => $conn->insert_id
    ]);
}

sendResponse(false, "Registration failed");
