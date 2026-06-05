<?php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($user['role'] !== 'admin') {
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

$query = "DELETE FROM portfolio WHERE id = :portfolio_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':portfolio_id', $data->portfolio_id);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Работа удалена"]);
} else {
    http_response_code(500);
    echo json_encode(["error" => "Ошибка при удалении работы"]);
}
?>