<?php

require "../../config/db.php";
require "../../utils/response.php";
require "../../utils/jwt.php";

$user = verifyJWT();   // ✅ now works
$id = $user['caregiver_id'];

$res = $conn->query(
    "SELECT id, full_name, email, phone 
     FROM caregivers 
     WHERE id = $id"
);

sendResponse(true, "Profile fetched", $res->fetch_assoc());
