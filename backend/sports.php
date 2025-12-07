<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json");

require_once "database.php";
file_put_contents("debug_sports.txt", print_r($_POST, true));

$action = $_GET["action"] ?? "";

/* --------------------------------------------------
   LIST SPORTS
-------------------------------------------------- */
if ($action === "list") {
    $stmt = $pdo->query("SELECT id, sport_name FROM sports ORDER BY id DESC");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

/* --------------------------------------------------
   ADD SPORT
-------------------------------------------------- */
if ($action === "add") {

    $name = $_POST["sport_name"] ?? null;   // ✔ الصحيح

    if (!$name) {
        echo json_encode(["success" => false, "msg" => "Sport name required"]);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO sports (sport_name) VALUES (?)");
    $ok = $stmt->execute([$name]);

    echo json_encode(["success" => $ok]);
    exit;
}

/* --------------------------------------------------
   UPDATE SPORT
-------------------------------------------------- */
if ($action === "update") {

    $id   = $_POST["id"] ?? null;
    $name = $_POST["sport_name"] ?? null;   // ✔ الصحيح

    if (!$id || !$name) {
        echo json_encode(["success" => false, "msg" => "Missing data"]);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE sports SET sport_name=? WHERE id=?");
    $ok = $stmt->execute([$name, $id]);

    echo json_encode(["success" => $ok]);
    exit;
}

/* --------------------------------------------------
   DELETE SPORT
-------------------------------------------------- */
if ($action === "delete") {

    $id = $_POST["id"] ?? null;

    if (!$id) {
        echo json_encode(["success" => false, "msg" => "Missing id"]);
        exit;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM sports WHERE id=?");
        $stmt->execute([$id]);

        echo json_encode(["success" => true]);
    }
    catch (Exception $e) {
        echo json_encode([
            "success" => false,
            "msg" => "Cannot delete: sport used by members or coaches"
        ]);
    }

    exit;
}

/* --------------------------------------------------
   INVALID ACTION
-------------------------------------------------- */
echo json_encode(["success" => false, "msg" => "Invalid action"]);
exit;

?>
