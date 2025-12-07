<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json");

require_once "database.php";

$action = $_GET["action"] ?? "";
function validateInputs($data) {



    // ===== Validate Phone (06 / 07 / 05 AND +2126 / +2127 / +2125) =====
    if (
        !preg_match("/^(06|07|05)[0-9]{8}$/", $data['phone']) &&       // 06XXXXXXXX
        !preg_match("/^\+212(6|7|5)[0-9]{8}$/", $data['phone'])        // +2126XXXXXXXX
    ) {
        return "Numéro de téléphone invalide. Exemple: 06XXXXXXXX ou +2126XXXXXXXX";
    }

    

    return true;
}

if ($action === "list") {
    $stmt = $pdo->query("
        SELECT c.*, s.sport_name AS sport_name
        FROM coaches c
        LEFT JOIN sports s ON s.id = c.sport_id
        ORDER BY c.coach_name
    ");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($action === "add") {
    $cin = $_POST["cin"];
    $name = $_POST["coach_name"];
    $phone = $_POST["phone"];
    $sport_id = $_POST["sport_id"];

    $check = $pdo->prepare("SELECT cin FROM coaches WHERE cin=?");
    $check->execute([$cin]);

    if ($check->rowCount() > 0) {
        echo json_encode(["success" => false, "message" => "CIN already exists"]);
        exit;
    }
     $validation = validateInputs([
   
    "phone" => $phone,
]);

if ($validation !== true) {
    echo json_encode(["success" => false, "message" => $validation]);
    exit;
}
    $stmt = $pdo->prepare("
        INSERT INTO coaches (cin, coach_name, phone, sport_id)
        VALUES (?, ?, ?, ?)
    ");
    $ok = $stmt->execute([$cin, $name, $phone, $sport_id]);

    if (!$ok) {
        echo json_encode(["success" => false, "message" => "Failed to add coach"]);
        exit;
    }

   $password_raw = strtoupper(substr($cin, 0, 4)); 
    $password_hashed = password_hash($password_raw, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO coaches_login (cin, password) VALUES (?, ?)");
    $stmt->execute([$cin, $password_hashed]);

        echo json_encode([
            "success" => true,
            "default_password" => $password_raw // باش يبان ليك فالفرونت
        ]);
        exit;


    echo json_encode(["success" => true, "default_password" => $password]);
    exit;
}

if ($action === "update") {
    $stmt = $pdo->prepare("
        UPDATE coaches 
        SET coach_name=?, phone=?, sport_id=?
        WHERE cin=?
    ");

    $ok = $stmt->execute([
        $_POST["coach_name"],
        $_POST["phone"],
        $_POST["sport_id"],
        $_POST["cin"]
    ]);

    echo json_encode(["success" => $ok]);
    exit;
}

if ($action === "delete") {
    $cin = $_POST["cin"];

    $pdo->prepare("DELETE FROM coaches_login WHERE cin=?")->execute([$cin]);

    $stmt = $pdo->prepare("DELETE FROM coaches WHERE cin=?");
    $ok = $stmt->execute([$cin]);

    echo json_encode(["success" => $ok]);
    exit;
}

echo json_encode(["success" => false, "message" => "Invalid action"]);
