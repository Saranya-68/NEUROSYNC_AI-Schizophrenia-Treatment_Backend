<?php
require "../../config/db.php";
require "../../config/cors.php";
require "../../utils/response.php";
require "../../utils/jwt.php";

/* 1️⃣ Verify JWT */
$user = verifyJWT();
$caregiver_id = $user['caregiver_id'];

$input = json_decode(file_get_contents("php://input"), true);

$patient_id = $input['patient_id'] ?? null;
$risk_score = $input['risk_score'] ?? null;
$risk_level = $input['risk_level'] ?? null;

if (!$patient_id || !$risk_level) {
    sendResponse(false, "Missing data");
}

$today = date("Y-m-d");

/* 2️⃣ Update daily_logs */
$stmt = $conn->prepare("
    UPDATE daily_logs 
    SET risk_score = ?, risk_level = ?
    WHERE patient_id = ? AND log_date = ?
");

$stmt->bind_param("isis", $risk_score, $risk_level, $patient_id, $today);
$stmt->execute();

/* 3️⃣ Update patients latest_status */
$stmt = $conn->prepare("
    UPDATE patients 
    SET latest_status = ?
    WHERE id = ?
");

$stmt->bind_param("si", $risk_level, $patient_id);
$stmt->execute();

/* 4️⃣ Insert alert for HIGH risk */
if ($risk_level === "HIGH") {

    $message = "High risk detected for patient today";

    $stmt = $conn->prepare("
        INSERT INTO alerts 
        (patient_id, caregiver_id, alert_type, message, priority)
        VALUES (?, ?, 'HIGH_RISK', ?, 'HIGH')
    ");

    $stmt->bind_param("iis", $patient_id, $caregiver_id, $message);
    $stmt->execute();
}

/* 5️⃣ Insert alert for MODERATE risk */
if ($risk_level === "MODERATE") {

    $message = "Warning signs detected for patient";

    $stmt = $conn->prepare("
        INSERT INTO alerts 
        (patient_id, caregiver_id, alert_type, message, priority)
        VALUES (?, ?, 'MODERATE_RISK', ?, 'MEDIUM')
    ");

    $stmt->bind_param("iis", $patient_id, $caregiver_id, $message);
    $stmt->execute();
}

sendResponse(true, "Analysis saved successfully");
