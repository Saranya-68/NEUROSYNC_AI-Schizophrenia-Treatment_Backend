<?php
require "config/cors.php";

echo json_encode([
    "status" => true,
    "message" => "NeuroSync Backend API is running"
]);
