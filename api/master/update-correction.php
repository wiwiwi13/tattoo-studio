<?php
require_once '../config/db.php';
header('Content-Type: application/json');
$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($user['role'] !== 'master') {
    http_response_code(403);
    echo json_encode(["error" => "Доступ запрещен"]);
    exit();
}

$data = json_decode(file_get_contents("php://input"));

if (!isset($data->request_id) || !isset($data->status)) {
    http_response_code(400);
    echo json_encode(["error" => "request_id и status обязательны"]);
    exit();
}

$allowed = ['approved', 'rejected', 'completed'];
if (!in_array($data->status, $allowed)) {
    http_response_code(400);
    echo json_encode(["error" => "Недопустимый статус"]);
    exit();
}

$query = "UPDATE correction_requests SET status = :status, updated_at = NOW() WHERE id = :request_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':status', $data->status);
$stmt->bindParam(':request_id', $data->request_id);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Статус обновлён"]);
} else {
    http_response_code(500);
    echo json_encode(["error" => "Ошибка обновления"]);
}
?>