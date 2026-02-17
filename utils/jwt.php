<?php

function verifyJWT()
{
    // Get headers and normalize to lowercase
    $headers = array_change_key_case(getallheaders(), CASE_LOWER);

    if (!isset($headers['authorization'])) {
        sendResponse(false, "Authorization token missing");
        exit;
    }

    $authHeader = $headers['authorization'];

    if (!str_starts_with($authHeader, "Bearer ")) {
        sendResponse(false, "Invalid authorization format");
        exit;
    }

    $token = str_replace("Bearer ", "", $authHeader);

    // Decode base64 token
    $decoded = base64_decode($token);
    $data = json_decode($decoded, true);

    if (!$data || !isset($data['caregiver_id'])) {
        sendResponse(false, "Invalid or expired token");
        exit;
    }

    return $data;
}
