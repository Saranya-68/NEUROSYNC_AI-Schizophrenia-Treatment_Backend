<?php
require "../../config/db.php";
require "../../config/cors.php";
require "../../utils/response.php";
require "../../utils/jwt.php";

/* 1️⃣ Verify JWT */
$user = verifyJWT();
$caregiver_id = $user['caregiver_id'];

/* 2️⃣ Read JSON input */
$data = json_decode(file_get_contents("php://input"), true);

$full_name = $data['full_name'] ?? '';
$age = $data['age'] ?? null;
$gender = $data['gender'] ?? null;
$emergency_name = $data['emergency_name'] ?? null;
$emergency_phone = $data['emergency_phone'] ?? null;

/* 3️⃣ Validate required fields */
if ($full_name === '') {
    sendResponse(false, "Patient full name is required");
}

/* 4️⃣ Insert into DB */
$sql = "INSERT INTO patients 
        (caregiver_id, full_name, age, gender, emergency_name, emergency_phone)
        VALUES 
        ('$caregiver_id', '$full_name', '$age', '$gender', '$emergency_name', '$emergency_phone')";

if ($conn->query($sql)) {
    sendResponse(true, "Patient added successfully", [
        "patient_id" => $conn->insert_id
    ]);
} else {
    sendResponse(false, "Failed to add patient");
}
