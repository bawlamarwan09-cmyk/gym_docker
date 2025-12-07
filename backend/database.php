<?php
$host = "db"; 
$dbname = "gym";
$user = "gymuser";
$pass = "gympass";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die(json_encode([
        "success" => false,
        "message" => "DB connection failed",
        "error" => $e->getMessage()
    ]));
}
?>
