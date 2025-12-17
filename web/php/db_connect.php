<?php
// php/db_connect.php - AWARDSPACE CONFIGURATION
// You must get these details from your AwardSpace Database Manager page

$host = "localhost"; // EXAMPLE ONLY! Check your specific Host/Server name in AwardSpace
$user = "root";      // Your AwardSpace Database User
$pass = "";     // The password you set when creating the DB
$db   = "4674278_bilibili";      // Your AwardSpace Database Name (with the prefix)

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    // On a live site, it's safer not to show the specific error to users, but helpful for debugging now:
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>