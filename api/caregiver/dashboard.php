<?php
require "../../config/db.php";
require "../../utils/response.php";
require "../../utils/jwt.php";

$user = verifyJWT();
$caregiver_id = $user['caregiver_id'];

/* 1. Get caregiver name */
$caregiver = $conn->query(
    "SELECT full_name FROM caregivers WHERE id = $caregiver_id"
)->fetch_assoc();

/* 2. Total patients */
$patients = $conn->query(
    "SELECT COUNT(*) AS total FROM patients WHERE caregiver_id = $caregiver_id"
)->fetch_assoc();

/* 3. Total medications (via patients) */
$medications = $conn->query(
    "SELECT COUNT(*) AS total
     FROM medications m
     JOIN patients p ON m.patient_id = p.id
     WHERE p.caregiver_id = $caregiver_id"
)->fetch_assoc();

/* 4. Alerts (via patients) */
$alerts = $conn->query(
    "SELECT COUNT(*) AS total
     FROM alerts a
     JOIN patients p ON a.patient_id = p.id
     WHERE p.caregiver_id = $caregiver_id"
)->fetch_assoc();

/* 5. Risk reports (via patients) */
$risk = $conn->query(
    "SELECT COUNT(*) AS total
     FROM risk_reports r
     JOIN patients p ON r.patient_id = p.id
     WHERE p.caregiver_id = $caregiver_id"
)->fetch_assoc();

sendResponse(true, "Dashboard data fetched", [
    "caregiver_name"   => $caregiver['full_name'],
    "total_patients"   => $patients['total'],
    "total_medications"=> $medications['total'],
    "alerts"           => $alerts['total'],
    "risk_reports"     => $risk['total']
]);
