<?php
// api/admin/add-style.php
require_once '../config/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($user['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["error" => "Доступ запрещен"]);
    exit();
}

$data = json_decode(file_get_contents("php://input"));

if (!isset($data->name) || empty(trim($data->name))) {
    http_response_code(400);
    echo json_encode(["error" => "Название стиля обязательно"]);
    exit();
}

$name = trim($data->name);
$complexity_factor = isset($data->complexity_factor) ? floatval($data->complexity_factor) : 1.0;

try {
    // Проверяем, не существует ли уже такой стиль
    $check = "SELECT id FROM styles WHERE name = :name";
    $stmt = $conn->prepare($check);
    $stmt->bindParam(':name', $name);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $style = $stmt->fetch();
        echo json_encode(["success" => true, "style_id" => $style['id'], "message" => "Стиль уже существует"]);
        exit();
    }
    
    $query = "INSERT INTO styles (name, complexity_factor) VALUES (:name, :complexity_factor)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':complexity_factor', $complexity_factor);
    
    if ($stmt->execute()) {
        $style_id = $conn->lastInsertId();
        echo json_encode(["success" => true, "style_id" => $style_id, "message" => "Стиль добавлен"]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Ошибка при добавлении стиля"]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>