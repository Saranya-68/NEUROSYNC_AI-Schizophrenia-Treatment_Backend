<?php
require "../../config/db.php";
require "../../config/cors.php";
require "../../utils/response.php";
require "../../utils/jwt.php";

/* 1️⃣ Verify JWT */
$user = verifyJWT();
$caregiver_id = $user['caregiver_id'];

/* 2️⃣ Read JSON input */
$data = json_decode(file_get_contents("php://input"), true);

$patient_id       = isset($data['patient_id']) ? intval($data['patient_id']) : null;
$target_bedtime   = $data['target_bedtime'] ?? null;
$target_wake_time = $data['target_wake_time'] ?? null;
$track_hygiene    = isset($data['track_hygiene']) ? intval($data['track_hygiene']) : 0;
$track_meals      = isset($data['track_meals']) ? intval($data['track_meals']) : 0;
$track_activity   = isset($data['track_activity']) ? intval($data['track_activity']) : 0;
$track_social     = isset($data['track_social']) ? intval($data['track_social']) : 0;

/* 3️⃣ Validate required fields */
if (!$patient_id) {
    sendResponse(false, "patient_id is required");
}

if (!$target_bedtime || !$target_wake_time) {
    sendResponse(false, "Bedtime and wake time are required");
}

/* 4️⃣ Verify patient belongs to caregiver */
$checkStmt = $conn->prepare("
    SELECT id FROM patients
    WHERE id = ? AND caregiver_id = ?
");
$checkStmt->bind_param("ii", $patient_id, $caregiver_id);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows === 0) {
    sendResponse(false, "Unauthorized patient");
}

/* 5️⃣ Check if routine already exists */
$existingStmt = $conn->prepare("
    SELECT id FROM routine_goals
    WHERE patient_id = ?
");
$existingStmt->bind_param("i", $patient_id);
$existingStmt->execute();
$existingResult = $existingStmt->get_result();

if ($existingResult->num_rows > 0) {

    /* 🔄 UPDATE existing routine */
    $updateRoutine = $conn->prepare("
        UPDATE routine_goals SET
            target_bedtime = ?,
            target_wake_time = ?,
            track_hygiene = ?,
            track_meals = ?,
            track_activity = ?,
            track_social = ?
        WHERE patient_id = ?
    ");

    $updateRoutine->bind_param(
        "ssiiiii",
        $target_bedtime,
        $target_wake_time,
        $track_hygiene,
        $track_meals,
        $track_activity,
        $track_social,
        $patient_id
    );

    if (!$updateRoutine->execute()) {
        sendResponse(false, "Failed to update routine");
    }

} else {

    /* ➕ INSERT new routine */
    $insertRoutine = $conn->prepare("
        INSERT INTO routine_goals
        (patient_id, target_bedtime, target_wake_time,
         track_hygiene, track_meals, track_activity, track_social)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $insertRoutine->bind_param(
        "issiiii",
        $patient_id,
        $target_bedtime,
        $target_wake_time,
        $track_hygiene,
        $track_meals,
        $track_activity,
        $track_social
    );

    if (!$insertRoutine->execute()) {
        sendResponse(false, "Failed to insert routine");
    }
}

/* 6️⃣ Mark setup as completed */
$updatePatient = $conn->prepare("
    UPDATE patients 
    SET setup_completed = 1
    WHERE id = ?
");

$updatePatient->bind_param("i", $patient_id);

if (!$updatePatient->execute()) {
    sendResponse(false, "Failed to update patient setup status");
}

/* 7️⃣ Final response */
sendResponse(true, "Routine goals saved successfully");
