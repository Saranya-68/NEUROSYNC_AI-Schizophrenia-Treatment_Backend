<?php
require "../../config/db.php";
require "../../config/cors.php";
require "../../utils/response.php";
require "../../utils/jwt.php";

$user = verifyJWT();
$caregiver_id = $user['caregiver_id'];

$patient_id = $_GET['patient_id'] ?? null;

if (!$patient_id) {
    sendResponse(false, "patient_id is required");
}

/* 1️⃣ Verify patient belongs to caregiver */
$patient = $conn->query(
    "SELECT id FROM patients 
     WHERE id = $patient_id AND caregiver_id = $caregiver_id"
);

if ($patient->num_rows === 0) {
    sendResponse(false, "Unauthorized patient access");
}

/* 2️⃣ Get today's log */
$today = date("Y-m-d");

$log = $conn->query(
    "SELECT 
        medication_taken,
        sleep_hours,
        sleep_quality,
        routine_hygiene,
        routine_meals,
        routine_activity,
        routine_social,
        agitation_level,
        social_withdrawal,
        mood,
        created_at
     FROM daily_logs
     WHERE patient_id = $patient_id AND log_date = '$today'"
);

if ($log->num_rows === 0) {
    sendResponse(false, "No daily data found for today");
}

sendResponse(true, "Daily summary fetched", $log->fetch_assoc());
