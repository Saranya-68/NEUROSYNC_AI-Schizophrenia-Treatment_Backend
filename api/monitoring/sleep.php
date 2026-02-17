<?php
require "../../config/db.php";
require "../../config/cors.php";
require "../../utils/response.php";
require "../../utils/jwt.php";

$user = verifyJWT();
$caregiver_id = $user['caregiver_id'];

$input = json_decode(file_get_contents("php://input"), true);

$patient_id    = $input['patient_id'] ?? null;
$sleep_hours   = $input['sleep_hours'] ?? null;
$sleep_quality = $input['sleep_quality'] ?? null;

if (!$patient_id || $sleep_hours === null || !$sleep_quality) {
    sendResponse(false, "patient_id, sleep_hours and sleep_quality are required");
}

/* 1️⃣ Verify patient belongs to caregiver */
$checkPatient = $conn->query(
    "SELECT id FROM patients 
     WHERE id = $patient_id AND caregiver_id = $caregiver_id"
);

if ($checkPatient->num_rows === 0) {
    sendResponse(false, "Unauthorized patient access");
}

/* 2️⃣ Find today's daily log */
$today = date("Y-m-d");

$log = $conn->query(
    "SELECT id FROM daily_logs 
     WHERE patient_id = $patient_id AND log_date = '$today'"
);

if ($log->num_rows === 0) {
    sendResponse(false, "Daily monitoring not started for today");
}

$log_id = $log->fetch_assoc()['id'];

/* 3️⃣ Update sleep data */
$conn->query(
    "UPDATE daily_logs 
     SET sleep_hours = '$sleep_hours',
         sleep_quality = '$sleep_quality'
     WHERE id = $log_id"
);

sendResponse(true, "Sleep data saved successfully");
