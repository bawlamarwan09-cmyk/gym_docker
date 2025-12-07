<?php
session_start();

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json");

require_once "database.php";

error_reporting(E_ALL);
ini_set("display_errors", 1);

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

$username = $data["email"] ?? null;
$password = $data["password"] ?? null;

if (!$username || !$password) {
    echo json_encode(["success" => false, "message" => "Missing username or password"]);
    exit;
}

/*
|--------------------------------------------------------------------------
| ADMIN
|--------------------------------------------------------------------------
*/
$stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ? LIMIT 1");
$stmt->execute([$username]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if ($admin) {
    if ($password === $admin["password"]) {

        $_SESSION["logged_in"] = true;
        $_SESSION["role"] = "admin";
        $_SESSION["fullname"] = $admin["username"];

        echo json_encode([
            "success" => true,
            "role" => "admin",
            "fullname" => $admin["username"]
        ]);
        exit;
    }
    echo json_encode(["success" => false, "message" => "Wrong password"]);
    exit;
}

/*
|--------------------------------------------------------------------------
| COACH
|--------------------------------------------------------------------------
*/
$stmt = $pdo->prepare("
    SELECT 
        c.cin,
        c.coach_name,
        login.password
    FROM coaches c
    LEFT JOIN coaches_login login ON c.cin = login.cin
    WHERE c.cin = ?
    LIMIT 1
");
$stmt->execute([$username]);
$coach = $stmt->fetch(PDO::FETCH_ASSOC);

if ($coach) {

    if (!$coach["password"]) {
        echo json_encode(["success" => false, "message" => "Coach has no password"]);
        exit;
    }

    if (password_verify($password, $coach["password"])) {

        $_SESSION["logged_in"] = true;
        $_SESSION["role"] = "coach";
        $_SESSION["fullname"] = $coach["coach_name"];
        $_SESSION["coach_cin"] = $coach["cin"];

        echo json_encode([
            "success" => true,
            "role" => "coach",
            "fullname" => $coach["coach_name"],
            "coach_cin" => $coach["cin"]
        ]);
        exit;
    }

    echo json_encode(["success" => false, "message" => "Wrong password"]);
    exit;
}

/*
|--------------------------------------------------------------------------
| CAISIER
|--------------------------------------------------------------------------
*/
$stmt = $pdo->prepare("
    SELECT 
        cin,
        name,
        password
    FROM caisiers
    WHERE cin = ?
    LIMIT 1
");
$stmt->execute([$username]);
$caisier = $stmt->fetch(PDO::FETCH_ASSOC);

if ($caisier) {

    if (password_verify($password, $caisier["password"])) {

        $_SESSION["logged_in"] = true;
        $_SESSION["role"] = "caisier";
        $_SESSION["fullname"] = $caisier["name"];
        $_SESSION["cin"] = $caisier["cin"];

        echo json_encode([
            "success" => true,
            "role" => "caisier",
            "fullname" => $caisier["name"],
            "cin" => $caisier["cin"]
        ]);
        exit;
    }

    echo json_encode(["success" => false, "message" => "Wrong password"]);
    exit;
}

echo json_encode(["success" => false, "message" => "User not found"]);
exit;
?>
