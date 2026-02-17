<?php
require "../../config/db.php";
require "../../config/cors.php";
require "../../utils/response.php";
require "../../utils/jwt.php";

$user = verifyJWT();
$caregiver_id = $user['caregiver_id'];

$input = json_decode(file_get_contents("php://input"), true);
$patient_id = $input['patient_id'] ?? null;

if (!$patient_id) {
    sendResponse(false, "patient_id is required");
}

/* 1️⃣ Verify patient belongs to caregiver */
$checkPatient = $conn->query(
    "SELECT id FROM patients 
     WHERE id = $patient_id AND caregiver_id = $caregiver_id"
);

if ($checkPatient->num_rows === 0) {
    sendResponse(false, "Unauthorized patient access");
}

/* 2️⃣ Check if today's log already exists */
$today = date("Y-m-d");

$checkLog = $conn->query(
    "SELECT id FROM daily_logs 
     WHERE patient_id = $patient_id AND log_date = '$today'"
);

if ($checkLog->num_rows > 0) {
    sendResponse(false, "Daily monitoring already started for this patient");
}

/* 3️⃣ Insert daily log */
$conn->query(
    "INSERT INTO daily_logs (patient_id, log_date)
     VALUES ($patient_id, '$today')"
);

sendResponse(true, "Daily monitoring started successfully");
