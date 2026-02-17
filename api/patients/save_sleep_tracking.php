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
$hours_slept = $data['hours_slept'] ?? '';
$quality = $data['quality'] ?? '';

if ($patient_id === '' || $hours_slept === '' || $quality === '') {
    sendResponse(false, "All fields required");
}

/* 3️⃣ Check patient belongs to caregiver */
$check = $conn->query("
    SELECT id FROM patients
    WHERE id = $patient_id
    AND caregiver_id = $caregiver_id
");

if ($check->num_rows === 0) {
    sendResponse(false, "Unauthorized patient");
}

/* 4️⃣ Update daily_logs instead of inserting */
$today = date("Y-m-d");

$update = $conn->query("
    UPDATE daily_logs SET
        sleep_hours = $hours_slept,
        sleep_quality = '$quality'
    WHERE patient_id = $patient_id
    AND log_date = '$today'
");

if ($update) {
    sendResponse(true, "Sleep tracking saved");
} else {
    sendResponse(false, "Failed to save sleep data");
}
