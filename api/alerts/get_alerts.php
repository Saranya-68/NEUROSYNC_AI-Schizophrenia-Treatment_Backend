<?php
require "../../config/db.php";
require "../../config/cors.php";
require "../../utils/response.php";
require "../../utils/jwt.php";

$user = verifyJWT();
$caregiver_id = $user['caregiver_id'];

/*
 Get the LATEST daily_log per patient
 (based on max id for that patient)
*/
$sql = "
SELECT d.patient_id,
       d.risk_level,
       d.risk_score,
       p.full_name
FROM daily_logs d
JOIN patients p ON d.patient_id = p.id
WHERE p.caregiver_id = $caregiver_id
AND d.risk_level IS NOT NULL
AND d.id IN (
    SELECT MAX(id)
    FROM daily_logs
    GROUP BY patient_id
)
ORDER BY d.id DESC
";


$result = $conn->query($sql);

$alerts = [];

while ($row = $result->fetch_assoc()) {

    if (empty($row['risk_level'])) {
        continue; // Skip if not analyzed yet
    }

    $alerts[] = [
        "patient_id" => $row['patient_id'],
        "patient" => $row['full_name'],
        "alerts" => [
            "Overall Risk: " . $row['risk_level']
        ],
        "severity" => $row['risk_level'] // directly use analysis result
    ];
}

sendResponse(true, "Latest alerts fetched", $alerts);
