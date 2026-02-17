<?php
require "../../config/cors.php";
require "../../config/db.php";
require "../../utils/response.php";

$data = json_decode(file_get_contents("php://input"), true);

$email = $data['email'] ?? '';
$password = $data['password'] ?? '';

if (!$email || !$password) {
    sendResponse(false, "Email and password required");
}

$res = $conn->query("SELECT * FROM caregivers WHERE email='$email'");

if ($res->num_rows === 0) {
    sendResponse(false, "Invalid credentials");
}

$user = $res->fetch_assoc();

if (!password_verify($password, $user['password_hash'])) {
    sendResponse(false, "Invalid credentials");
}

$payload = [
    "caregiver_id" => $user['id'],
    "time" => time()
];

$token = base64_encode(json_encode($payload));

sendResponse(true, "Login successful", [
    "token" => $token,
    "caregiver_id" => $user['id']
]);
