<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json");

require_once("database.php");

$action = $_GET["action"] ?? "";

/* ------------------------------
   Helper — read JSON safely
--------------------------------*/
function readJSON() {
    $raw = file_get_contents("php://input");
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}


/* ============================================================
    1) LIST INCOMES
   ============================================================ */
if ($action === "list_incomes") {
    $from = $_GET["from"] ?? null;
    $to   = $_GET["to"]   ?? null;

    $sql = "SELECT * FROM incomes WHERE 1=1";
    $params = [];

    if ($from) { $sql .= " AND date_income >= ?"; $params[] = $from; }
    if ($to)   { $sql .= " AND date_income <= ?"; $params[] = $to; }

    $sql .= " ORDER BY id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}


/* ============================================================
    2) LIST EXPENSES
   ============================================================ */
if ($action === "list_expenses") {
    $from = $_GET["from"] ?? null;
    $to   = $_GET["to"]   ?? null;

    $sql = "SELECT * FROM expenses WHERE 1=1";
    $params = [];

    if ($from) { $sql .= " AND date_expense >= ?"; $params[] = $from; }
    if ($to)   { $sql .= " AND date_expense <= ?"; $params[] = $to; }

    $sql .= " ORDER BY id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}


/* ============================================================
    3) TOTALS
   ============================================================ */
if ($action === "totals") {
    $from = $_GET["from"] ?? null;
    $to   = $_GET["to"]   ?? null;

    // incomes
    $sql1 = "SELECT COALESCE(SUM(amount),0) FROM incomes WHERE 1=1";
    $p1 = [];

    if ($from) { $sql1 .= " AND date_income >= ?"; $p1[] = $from; }
    if ($to)   { $sql1 .= " AND date_income <= ?"; $p1[] = $to; }

    $stmt1 = $pdo->prepare($sql1);
    $stmt1->execute($p1);
    $totalInc = $stmt1->fetchColumn();

    // expenses
    $sql2 = "SELECT COALESCE(SUM(amount),0) FROM expenses WHERE 1=1";
    $p2 = [];

    if ($from) { $sql2 .= " AND date_expense >= ?"; $p2[] = $from; }
    if ($to)   { $sql2 .= " AND date_expense <= ?"; $p2[] = $to; }

    $stmt2 = $pdo->prepare($sql2);
    $stmt2->execute($p2);
    $totalExp = $stmt2->fetchColumn();

    echo json_encode([
        "total_incomes"  => (float)$totalInc,
        "total_expenses" => (float)$totalExp,
        "profit"         => (float)$totalInc - (float)$totalExp
    ]);

    exit;
}



/* ============================================================
    4) ADD INCOME (Subscription, Payment...)
   ============================================================ */
if ($action === "add_income") {
    $data = readJSON();

    $member_cin  = $data["member_cin"]  ?? $_POST["member_cin"]  ?? null;
    $source      = $data["source"]      ?? $_POST["source"]      ?? "Subscription";
    $amount      = $data["amount"]      ?? $_POST["amount"]      ?? null;
    $date_income = $data["date_income"] ?? $_POST["date_income"] ?? date("Y-m-d");
    $description = $data["description"] ?? $_POST["description"] ?? "";

    if (!$amount || !is_numeric($amount)) {
        echo json_encode(["success" => false, "msg" => "Invalid amount"]);
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO incomes (member_cin, source, amount, date_income, description)
        VALUES (?,?,?,?,?)
    ");

    $ok = $stmt->execute([$member_cin, $source, $amount, $date_income, $description]);

    echo json_encode(["success" => $ok]);
    exit;
}



/* ============================================================
    5) ADD EXPENSE
   ============================================================ */
if ($action === "add_expense") {
    $data = readJSON();

    $category     = $data["category"]     ?? $_POST["category"]     ?? "";
    $amount       = $data["amount"]       ?? $_POST["amount"]       ?? "";
    $date_expense = $data["date_expense"] ?? $_POST["date_expense"] ?? date("Y-m-d");
    $description  = $data["description"]  ?? $_POST["description"]  ?? "";

    if (!$amount || !is_numeric($amount)) {
        echo json_encode(["success" => false, "msg" => "Invalid amount"]);
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO expenses (category, amount, date_expense, description)
        VALUES (?,?,?,?)
    ");

    $ok = $stmt->execute([$category, $amount, $date_expense, $description]);

    echo json_encode(["success" => $ok]);
    exit;
}



/* ============================================================
    6) UPDATE INCOME
   ============================================================ */
if ($action === "update_income") {
    $data = readJSON();

    $id = $data["id"] ?? $_POST["id"] ?? null;
    if (!$id) { echo json_encode(["success"=>false]); exit; }

    $member_cin  = $data["member_cin"]  ?? $_POST["member_cin"]  ?? null;
    $source      = $data["source"]      ?? $_POST["source"]      ?? null;
    $amount      = $data["amount"]      ?? $_POST["amount"]      ?? null;
    $description = $data["description"] ?? $_POST["description"] ?? null;
    $date_income = $data["date_income"] ?? $_POST["date_income"] ?? null;

    $stmt = $pdo->prepare("
        UPDATE incomes 
        SET member_cin=?, source=?, amount=?, description=?, date_income=?
        WHERE id=?
    ");

    $ok = $stmt->execute([$member_cin, $source, $amount, $description, $date_income, $id]);

    echo json_encode(["success" => $ok]);
    exit;
}



/* ============================================================
    7) UPDATE EXPENSE
   ============================================================ */
if ($action === "update_expense") {
    $data = readJSON();

    $id = $data["id"] ?? $_POST["id"] ?? null;
    if (!$id) { echo json_encode(["success"=>false]); exit; }

    $category     = $data["category"]     ?? $_POST["category"]     ?? null;
    $amount       = $data["amount"]       ?? $_POST["amount"]       ?? null;
    $description  = $data["description"]  ?? $_POST["description"]  ?? null;
    $date_expense = $data["date_expense"] ?? $_POST["date_expense"] ?? null;

    $stmt = $pdo->prepare("
        UPDATE expenses 
        SET category=?, amount=?, description=?, date_expense=?
        WHERE id=?
    ");

    $ok = $stmt->execute([$category, $amount, $description, $date_expense, $id]);

    echo json_encode(["success" => $ok]);
    exit;
}



/* ============================================================
    8) DELETE INCOME
   ============================================================ */
if ($action === "delete_income") {
    $data = readJSON();
    $id = $data["id"] ?? $_POST["id"] ?? null;

    if (!$id) { echo json_encode(["success" => false]); exit; }

    $stmt = $pdo->prepare("DELETE FROM incomes WHERE id=?");
    $ok = $stmt->execute([$id]);

    echo json_encode(["success" => $ok]);
    exit;
}



/* ============================================================
    9) DELETE EXPENSE
   ============================================================ */
if ($action === "delete_expense") {
    $data = readJSON();
    $id = $data["id"] ?? $_POST["id"] ?? null;

    if (!$id) { echo json_encode(["success" => false]); exit; }

    $stmt = $pdo->prepare("DELETE FROM expenses WHERE id=?");
    $ok = $stmt->execute([$id]);

    echo json_encode(["success" => $ok]);
    exit;
}



/* ============================================================
    DEFAULT
   ============================================================ */
echo json_encode(["success" => false, "msg" => "Invalid action"]);
exit;

?>
