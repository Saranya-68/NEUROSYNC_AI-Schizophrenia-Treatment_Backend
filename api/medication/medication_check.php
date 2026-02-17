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

$medication_id = $data['medication_id'] ?? '';
$status = $data['status'] ?? '';

if ($medication_id === '' || $status === '') {
    sendResponse(false, "medication_id and status required");
}

/* 3️⃣ Check medication belongs to caregiver */
$sql = "
SELECT m.id, m.patient_id
FROM medications m
JOIN patients p ON m.patient_id = p.id
WHERE m.id = $medication_id
AND p.caregiver_id = $caregiver_id
";

$check = $conn->query($sql);

if ($check->num_rows === 0) {
    sendResponse(false, "Unauthorized medication access");
}

$row = $check->fetch_assoc();
$patient_id = $row['patient_id'];

/* 4️⃣ Update medication status */
$conn->query("UPDATE medications SET taken = $status WHERE id = $medication_id");

/* 5️⃣ Update daily_logs */
$today = date("Y-m-d");

$conn->query("
    UPDATE daily_logs SET medication_taken = $status
    WHERE patient_id = $patient_id
    AND log_date = '$today'
");

sendResponse(true, "Medication updated successfully");
