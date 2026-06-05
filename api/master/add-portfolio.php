<?php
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

if (!isset($data->master_id) || !isset($data->style_id) || !isset($data->body_part_id) || !isset($data->image_url)) {
    http_response_code(400);
    echo json_encode(["error" => "Недостаточно данных"]);
    exit();
}

$query = "INSERT INTO portfolio (master_id, style_id, body_part_id, image_url, description) 
          VALUES (:master_id, :style_id, :body_part_id, :image_url, :description)";
$stmt = $conn->prepare($query);
$stmt->bindParam(':master_id', $data->master_id);
$stmt->bindParam(':style_id', $data->style_id);
$stmt->bindParam(':body_part_id', $data->body_part_id);
$stmt->bindParam(':image_url', $data->image_url);
$stmt->bindParam(':description', $data->description);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Работа добавлена"]);
} else {
    http_response_code(500);
    echo json_encode(["error" => "Ошибка при добавлении работы"]);
}
?>