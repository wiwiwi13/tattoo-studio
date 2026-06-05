<?php
// api/master/delete-portfolio.php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($user['role'] !== 'master') {
    http_response_code(403);
    echo json_encode(["error" => "Доступ запрещен"]);
    exit();
}

$data = json_decode(file_get_contents("php://input"));

if (!isset($data->portfolio_id)) {
    http_response_code(400);
    echo json_encode(["error" => "portfolio_id обязателен"]);
    exit();
}

$master_id = $user['user_id'];

// Проверяем, что работа принадлежит мастеру
$check = "SELECT id, image_url FROM portfolio WHERE id = :portfolio_id AND master_id = :master_id";
$stmt = $conn->prepare($check);
$stmt->bindParam(':portfolio_id', $data->portfolio_id);
$stmt->bindParam(':master_id', $master_id);
$stmt->execute();
$portfolio = $stmt->fetch();

if (!$portfolio) {
    http_response_code(403);
    echo json_encode(["error" => "Доступ запрещен"]);
    exit();
}

// Удаляем файл
$file_path = dirname(__DIR__, 2) . $portfolio['image_url'];
if (file_exists($file_path)) {
    unlink($file_path);
}

$query = "DELETE FROM portfolio WHERE id = :portfolio_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':portfolio_id', $data->portfolio_id);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Работа удалена"]);
} else {
    http_response_code(500);
    echo json_encode(["error" => "Ошибка при удалении"]);
}
?>