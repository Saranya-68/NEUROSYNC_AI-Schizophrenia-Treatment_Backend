<?php
$conn = new mysqli("localhost", "root", "", "neurosync");

if ($conn->connect_error) {
    die("DB Connection failed");
}
