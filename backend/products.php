<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json");

require_once("database.php");
$action = $_GET["action"] ?? "";

if ($action === "list") {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY product_name ASC");
    echo json_encode($stmt->fetchAll());
    exit;
}

if ($action === "add") {

    $name = $_POST["product_name"] ?? "";
    $category = $_POST["category"] ?? "";
    $price = $_POST["price"] ?? 0;
    $stock = $_POST["stock"] ?? 0;

    $stmt = $pdo->prepare("INSERT INTO products (product_name, category, price, stock)
                           VALUES (?, ?, ?, ?)");

    $stmt->execute([$name, $category, $price, $stock]);

    echo json_encode(["success" => true]);
    exit;
}

if ($action === "updateStock") {

    $id = $_POST["id"] ?? "";
    $newStock = $_POST["stock"] ?? 0;

    $stmt = $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?");
    $stmt->execute([$newStock, $id]);

    echo json_encode(["success" => true]);
    exit;
}

echo json_encode(["error" => "Invalid action"]);
