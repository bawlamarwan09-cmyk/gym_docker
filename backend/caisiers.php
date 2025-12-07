<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json");

require_once "database.php";

$action = $_GET["action"] ?? "";

/* =======================================================
   LIST CAISIERS
======================================================= */
if ($action === "list") {
    $stmt = $pdo->query("
        SELECT 
            id, 
            cin, 
            name AS fullname,
            phone,
            created_at
        FROM caisiers 
        ORDER BY id DESC
    ");

    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

/* =======================================================
   ADD CAISIER
======================================================= */
if ($action === "add") {

    $fullname = $_POST["fullname"] ?? null;
    $cin      = $_POST["cin"] ?? null;
    $phone    = $_POST["phone"] ?? null;
    $password = $_POST["password"] ?? null;

    if (!$fullname || !$cin || !$password) {
        echo json_encode([
            "success" => false,
            "msg" => "Missing fields"
        ]);
        exit;
    }

    // check duplicate CIN
    $check = $pdo->prepare("SELECT cin FROM caisiers WHERE cin=? LIMIT 1");
    $check->execute([$cin]);

    if ($check->rowCount() > 0) {
        echo json_encode([
            "success" => false,
            "msg" => "CIN already exists"
        ]);
        exit;
    }

    $hashed = password_hash($password, PASSWORD_BCRYPT);

    // insert into DB
    $stmt = $pdo->prepare("
        INSERT INTO caisiers (cin, name, phone, username, password, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");

    $ok = $stmt->execute([$cin, $fullname, $phone, $cin, $hashed]);

    echo json_encode(["success" => $ok]);
    exit;
}

/* =======================================================
   DELETE CAISIER
======================================================= */
if ($action === "delete") {

   $cin = $_POST["cin"] ?? null;

if (!$cin) {
    echo json_encode(["success" => false, "msg" => "Missing CIN"]);
    exit;
}

$stmt = $pdo->prepare("DELETE FROM caisiers WHERE cin=?");
$ok = $stmt->execute([$cin]);

echo json_encode(["success" => $ok]);
exit;

}

echo json_encode(["success" => false, "msg" => "Invalid action"]);
exit;
