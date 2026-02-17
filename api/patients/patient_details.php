<?php
require "../../config/cors.php";
require "../../config/db.php";
require "../../utils/response.php";
require "../../utils/jwt.php";

/* 1️⃣ Verify JWT */
$user = verifyJWT();
$caregiver_id = $user['caregiver_id'];

/* 2️⃣ Validate patient_id */
if (!isset($_GET['patient_id']) || empty($_GET['patient_id'])) {
    sendResponse(false, "patient_id is required");
}

$patient_id = intval($_GET['patient_id']);

/* 3️⃣ Fetch patient securely including latest_status */
$stmt = $conn->prepare("
    SELECT 
        id,
        full_name,
        age,
        gender,
        emergency_name,
        emergency_phone,
        created_at,
        latest_status
    FROM patients
    WHERE id = ? AND caregiver_id = ?
");

$stmt->bind_param("ii", $patient_id, $caregiver_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendResponse(false, "Patient not found");
}

/* 4️⃣ Return patient details */
$patient = $result->fetch_assoc();

sendResponse(true, "Patient details fetched", $patient);
