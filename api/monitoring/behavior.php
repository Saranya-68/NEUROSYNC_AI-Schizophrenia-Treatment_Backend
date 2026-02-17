<?php
require "../../config/db.php";
require "../../config/cors.php";
require "../../utils/response.php";
require "../../utils/jwt.php";

$user = verifyJWT();
$caregiver_id = $user['caregiver_id'];

$input = json_decode(file_get_contents("php://input"), true);

$patient_id        = $input['patient_id'] ?? null;
$agitation_level   = $input['agitation_level'] ?? null;
$social_withdrawal = $input['social_withdrawal'] ?? null;
$mood              = $input['mood'] ?? null;

if ($patient_id === null) {
    sendResponse(false, "patient_id is required");
}

/* Verify patient belongs to caregiver */
$patient = $conn->query(
    "SELECT id FROM patients 
     WHERE id = $patient_id AND caregiver_id = $caregiver_id"
);

if ($patient->num_rows === 0) {
    sendResponse(false, "Unauthorized patient access");
}

/* Get today's log */
$today = date("Y-m-d");

$log = $conn->query(
    "SELECT id FROM daily_logs 
     WHERE patient_id = $patient_id AND log_date = '$today'"
);

if ($log->num_rows === 0) {
    sendResponse(false, "Daily monitoring not started for today");
}

$log_id = $log->fetch_assoc()['id'];

/* Update behavior */
$conn->query(
    "UPDATE daily_logs SET
        agitation_level = $agitation_level,
        social_withdrawal = $social_withdrawal,
        mood = $mood
     WHERE id = $log_id"
);

sendResponse(true, "Behavior data saved successfully");
