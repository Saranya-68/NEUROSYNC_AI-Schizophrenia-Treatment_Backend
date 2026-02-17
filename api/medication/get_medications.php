<?php
require "../../config/cors.php";
require "../../config/db.php";
require "../../utils/response.php";
require "../../utils/jwt.php";

/* 1️⃣ Verify JWT */
$user = verifyJWT();
$caregiver_id = $user['caregiver_id'];

/* 2️⃣ Get patient_id from query */
$patient_id = isset($_GET['patient_id']) ? intval($_GET['patient_id']) : 0;

if (!$patient_id) {
    sendResponse(false, "patient_id is required");
}

/* 3️⃣ Verify patient belongs to caregiver */
$check = $conn->query("
    SELECT id FROM patients
    WHERE id = $patient_id
    AND caregiver_id = $caregiver_id
");

if ($check->num_rows === 0) {
    sendResponse(false, "Unauthorized patient access");
}

/* 4️⃣ Fetch medications */
$result = $conn->query("
    SELECT id, drug_name, dosage, frequency, time
    FROM medications
    WHERE patient_id = $patient_id
    ORDER BY created_at DESC
");

$medications = [];

while ($row = $result->fetch_assoc()) {
    $row['id'] = (int)$row['id'];
    $medications[] = $row;
}

sendResponse(true, "Medications fetched successfully", $medications);
