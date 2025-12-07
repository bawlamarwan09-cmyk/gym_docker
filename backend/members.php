<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json");

require_once "database.php";

$action = $_GET["action"] ?? "";
function validateInputs($data) {

  

    // ===== Validate Name (letters + spaces) =====
    if (!preg_match("/^[a-zA-ZÀ-ÿ\s]{3,50}$/", $data['name'])) {
        return "Le nom doit contenir uniquement des lettres et espaces.";
    }

    // ===== Validate Phone (06 / 07 / 05 AND +2126 / +2127 / +2125) =====
    if (
        !preg_match("/^(06|07|05)[0-9]{8}$/", $data['phone']) &&       // 06XXXXXXXX
        !preg_match("/^\+212(6|7|5)[0-9]{8}$/", $data['phone'])        // +2126XXXXXXXX
    ) {
        return "Numéro de téléphone invalide. Exemple: 06XXXXXXXX ou +2126XXXXXXXX";
    }

    

    return true;
}


function calculateExpiry($subscription_type) {
    if ($subscription_type === "monthly") return 30;
    if ($subscription_type === "3months") return 90;
    if ($subscription_type === "6months") return 180;
    return 30;
}

/* ================= LIST ================= */
if ($action === "list") {
    $stmt = $pdo->query("
    SELECT 
        m.*,
        s.sport_name AS sport_name,
        c.coach_name
    FROM members m
    LEFT JOIN sports s ON m.sport_id = s.id
    LEFT JOIN coaches c ON m.coach_cin = c.cin
    ORDER BY m.date_inscription DESC
");

    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

/* ================= ADD MEMBER ================= */
if ($action === "add") {

    $cin = $_POST["cin"];
    $name = $_POST["name"];
    $phone = $_POST["phone"];
    $sport_id = $_POST["sport_id"];
    $coach_cin = $_POST["coach_cin"];
    $subscription_type = $_POST["subscription_type"];

    $has_paid = $_POST["has_paid"] ?? "0";
    $amount = $_POST["amount"] ?? 0;

    // statut correct
    $statut = ($has_paid == "1" && $amount > 0) ? "paid" : "unpaid";

    // expiry date ONLY if paid
    if ($statut === "paid") {
        $days = calculateExpiry($subscription_type);
        $expiry = date("Y-m-d", strtotime("+$days days"));
    } else {
        $expiry = NULL;
    }
    $validation = validateInputs([
    "cin"   => $cin,
    "name"  => $name,
    "phone" => $phone,
    "email" => $_POST["email"] ?? ""
]);

if ($validation !== true) {
    echo json_encode(["success" => false, "message" => $validation]);
    exit;
}


    // INSERT MEMBER
    $stmt = $pdo->prepare("
        INSERT INTO members (cin, name, phone, sport_id, coach_cin, subscription_type, statut_paiement, amount, expiry_date)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $cin, $name, $phone, $sport_id, $coach_cin,
        $subscription_type, $statut, $amount, $expiry
    ]);

    // insert income ONLY if paid
    if ($statut === "paid") {
        $inc = $pdo->prepare("
            INSERT INTO incomes (member_cin, source, amount, date_income, description)
            VALUES (?, 'Subscription', ?, CURDATE(), 'Initial membership payment')
        ");
        $inc->execute([$cin, $amount]);
    }

    echo json_encode([
        "success" => true,
        "statut" => $statut,
        "expiry_date" => $expiry
    ]);
    exit;
}

/* ================= PAY ================= */
if ($action === "pay") {

    $cin = $_POST["cin"];
    $amount = $_POST["amount"];

    // get subscription type & old expiry
    $stmt = $pdo->prepare("
        SELECT subscription_type, expiry_date 
        FROM members WHERE cin=? LIMIT 1
    ");
    $stmt->execute([$cin]);
    $m = $stmt->fetch(PDO::FETCH_ASSOC);

    $days = calculateExpiry($m["subscription_type"]);

    $base = strtotime($m["expiry_date"]) > time()
        ? strtotime($m["expiry_date"])
        : time();

    $new_expiry = date("Y-m-d", strtotime("+$days days", $base));

    // update member
    $stmt = $pdo->prepare("
        UPDATE members SET 
            statut_paiement='paid',
            amount = amount + ?,
            expiry_date = ?
        WHERE cin=?
    ");

    $ok = $stmt->execute([$amount, $new_expiry, $cin]);

    // add income
    $inc = $pdo->prepare("
        INSERT INTO incomes (member_cin, source, amount, date_income, description)
        VALUES (?, 'Subscription', ?, CURDATE(), 'Membership payment')
    ");

    $inc->execute([$cin, $amount]);

    echo json_encode(["success" => $ok, "expiry_date" => $new_expiry]);
    exit;
}

/* ================= UPDATE ================= */
if ($action === "update") {
    $validation = validateInputs([
    "cin"   => $_POST["cin"],
    "name"  => $_POST["name"],
    "phone" => $_POST["phone"],
    "email" => $_POST["email"] ?? ""
]);

if ($validation !== true) {
    echo json_encode(["success" => false, "message" => $validation]);
    exit;
}

    $stmt = $pdo->prepare("
        UPDATE members SET 
            name=?, phone=?, sport_id=?, coach_cin=?, subscription_type=?
        WHERE cin=?
    ");

    $ok = $stmt->execute([
        $_POST["name"], $_POST["phone"], $_POST["sport_id"],
        $_POST["coach_cin"], $_POST["subscription_type"], $_POST["cin"]
    ]);

    echo json_encode(["success" => $ok]);
    exit;
}

/* ================= DELETE ================= */
if ($action === "delete") {

    $cin = $_POST["cin"] ?? null;

    if (!$cin) {
        echo json_encode(["success" => false, "msg" => "cin missing"]);
        exit;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM members WHERE cin=?");
        $ok = $stmt->execute([$cin]);

        echo json_encode([
            "success" => $ok,
            "deleted" => $cin,
        ]);
    } catch (Exception $e) {
        echo json_encode(["success" => false, "msg" => $e->getMessage()]);
    }
    exit;
}

/* ================= INVALID ================= */
echo json_encode(["success" => false, "message" => "Invalid action"]);
exit;
?>
