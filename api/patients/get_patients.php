<?php
require "../../config/cors.php";
require "../../config/db.php";
require "../../utils/response.php";
require "../../utils/jwt.php";

/**
 * 1️⃣ Verify JWT and get caregiver_id
 */
$user = verifyJWT();
$caregiver_id = $user['caregiver_id'];

/**
 * 2️⃣ Fetch ONLY completed patients
 */
$sql = "
    SELECT 
        id,
        full_name,
        age,
        gender,
        emergency_name,
        emergency_phone,
        created_at
    FROM patients
    WHERE caregiver_id = $caregiver_id
    AND setup_completed = 1
    ORDER BY created_at DESC
";

$result = $conn->query($sql);

$patients = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $patients[] = $row;
    }
}

/**
 * 3️⃣ Send response
 */
sendResponse(true, "Patients fetched successfully", $patients);
