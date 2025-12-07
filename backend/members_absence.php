<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json");

require_once "database.php";

$action = $_GET["action"] ?? "";
if ($action === "list_members") {

    $coach_cin = $_GET["coach_cin"] ?? null;

    if (!$coach_cin) {
        echo json_encode([]);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT 
            m.cin,
            m.name,
            s.sport_name AS sport_name
        FROM members m
        LEFT JOIN sports s ON s.id = m.sport_id
        WHERE m.coach_cin = ?
        ORDER BY m.name
    ");
    $stmt->execute([$coach_cin]);

    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}
if ($action === "daily") {
    $date = $_GET["date"] ?? date("Y-m-d");

    $stmt = $pdo->prepare("
        SELECT 
            a.id,
            a.member_cin,
            a.date_absence,
            a.status,
            
            m.name,
            m.phone,
            
            s.sport_name AS sport_name,
            
            c.coach_name
        FROM members_absence a

        LEFT JOIN members m ON m.cin = a.member_cin
        LEFT JOIN sports s ON s.id = m.sport_id
        LEFT JOIN coaches c ON c.cin = m.coach_cin

        WHERE a.date_absence = ?
        ORDER BY a.id DESC
    ");
    $stmt->execute([$date]);

    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($action === "add") {
    $cin = $_POST["member_cin"];
    $status = $_POST["status"] ?? "absent";
    $date = $_POST["date"] ?? date("Y-m-d");

    $stmt = $pdo->prepare("
        INSERT INTO members_absence (member_cin, status, date_absence)
        VALUES (?, ?, ?)
    ");

    $ok = $stmt->execute([$cin, $status, $date]);

    echo json_encode(["success" => $ok]);
    exit;
}
if ($action === "save") {

    $raw = file_get_contents("php://input");
    $data = json_decode($raw, true);

    $date = $data["date"] ?? date("Y-m-d");
    $absences = $data["absences"] ?? [];

    // Delete old records for that date (clean and replace)
    $stmt = $pdo->prepare("DELETE FROM members_absence WHERE date_absence = ?");
    $stmt->execute([$date]);

    $stmt = $pdo->prepare("
        INSERT INTO members_absence (member_cin, status, date_absence)
        VALUES (?, ?, ?)
    ");

    foreach ($absences as $a) {
        $stmt->execute([
            $a["member_cin"],
            $a["status"],
            $date
        ]);
    }

    echo json_encode(["success" => true]);
    exit;
}

echo json_encode(["success" => false, "message" => "Invalid action"]);
