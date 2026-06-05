<?php
// api/master/delete-slot.php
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

if (!isset($data->slot_id)) {
    http_response_code(400);
    echo json_encode(["error" => "slot_id обязателен"]);
    exit();
}

$master_id = $user['user_id'];

$query = "DELETE FROM time_slots WHERE id = :slot_id AND master_id = :master_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':slot_id', $data->slot_id);
$stmt->bindParam(':master_id', $master_id);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Слот удалён"]);
} else {
    http_response_code(500);
    echo json_encode(["error" => "Ошибка удаления"]);
}
?>