<?php
require "../../config/cors.php";
require "../../config/db.php";
require "../../utils/response.php";
require "../../utils/jwt.php";

/* 1️⃣ Verify JWT */
$user = verifyJWT();
$caregiver_id = $user['caregiver_id'];

/* 2️⃣ Read JSON body */
$data = json_decode(file_get_contents("php://input"), true);

$patient_id = $data['patient_id'] ?? '';
$drug_name  = $data['drug_name'] ?? '';
$dosage     = $data['dosage'] ?? '';
$frequency  = $data['frequency'] ?? '';
$time       = $data['time'] ?? '';

if ($patient_id === '' || $drug_name === '') {
    sendResponse(false, "patient_id and drug_name are required");
}

/* 3️⃣ Check patient belongs to caregiver */
$check = $conn->query(
    "SELECT id FROM patients 
     WHERE id = $patient_id AND caregiver_id = $caregiver_id"
);

if ($check->num_rows === 0) {
    sendResponse(false, "Unauthorized patient access");
}

/* 4️⃣ Insert medication */
$sql = "
INSERT INTO medications (patient_id, drug_name, dosage, frequency, time)
VALUES ('$patient_id', '$drug_name', '$dosage', '$frequency', '$time')
";

if ($conn->query($sql)) {
    sendResponse(true, "Medication added successfully");
} else {
    sendResponse(false, "Failed to add medication");
}
