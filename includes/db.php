<?php
$host = "localhost";
$user = "root";
$pass = ""; // change as needed
$db   = "job_portal";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>