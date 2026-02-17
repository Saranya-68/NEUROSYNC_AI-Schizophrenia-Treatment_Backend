<?php
require "../../config/db.php";
require "../../config/cors.php";
require "../../utils/response.php";
require "../../utils/jwt.php";

$user = verifyJWT();
$caregiver_id = $user['caregiver_id'];

$input = json_decode(file_get_contents("php://input"), true);

$patient_id       = $input['patient_id'] ?? null;
$routine_hygiene  = $input['routine_hygiene'] ?? null;
$routine_meals    = $input['routine_meals'] ?? null;
$routine_activity = $input['routine_activity'] ?? null;
$routine_social   = $input['routine_social'] ?? null;

if ($patient_id === null) {
    sendResponse(false, "patient_id is required");
}

/* 1️⃣ Check patient belongs to caregiver */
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

/* 3️⃣ Update routine data */
$conn->query(
    "UPDATE daily_logs SET
        routine_hygiene = $routine_hygiene,
        routine_meals = $routine_meals,
        routine_activity = $routine_activity,
        routine_social = $routine_social
     WHERE id = $log_id"
);

sendResponse(true, "Routine data saved successfully");
