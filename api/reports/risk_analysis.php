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

/* Verify patient ownership */
$patient = $conn->query(
    "SELECT id FROM patients 
     WHERE id = $patient_id AND caregiver_id = $caregiver_id"
);

if ($patient->num_rows === 0) {
    sendResponse(false, "Unauthorized patient access");
}

$today = date("Y-m-d");

/* Get today's log */
$log = $conn->query(
    "SELECT * FROM daily_logs
     WHERE patient_id = $patient_id AND log_date = '$today'"
);

if ($log->num_rows === 0) {
    sendResponse(false, "No daily data found for today");
}

$data = $log->fetch_assoc();

/* Risk calculation */
$risk_score = 0;

if ($data['medication_taken'] == 0) $risk_score += 30;
if ($data['sleep_hours'] < 5) $risk_score += 20;
if ($data['sleep_quality'] == "poor") $risk_score += 10;
if ($data['agitation_level'] >= 4) $risk_score += 20;
if ($data['social_withdrawal'] >= 4) $risk_score += 20;

/* Risk level */
if ($risk_score >= 60) {
    $risk_level = "High";
} elseif ($risk_score >= 30) {
    $risk_level = "Medium";
} else {
    $risk_level = "Low";
}

sendResponse(true, "Risk analysis generated", [
    "risk_score" => $risk_score,
    "risk_level" => $risk_level,
    "recommendation" => $risk_level === "High"
        ? "Immediate clinical attention recommended"
        : "Continue regular monitoring"
]);
