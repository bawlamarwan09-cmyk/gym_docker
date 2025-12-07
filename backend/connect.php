<?php
$host = "db";      
$user = "gymuser";
$pass = "gympass";
$dbname = "gymdb";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
