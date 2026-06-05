<?php
// api/master/add-slot.php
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

if (!isset($data->slot_datetime)) {
    http_response_code(400);
    echo json_encode(["error" => "slot_datetime обязателен"]);
    exit();
}

$master_id = $user['user_id'];
$slot_datetime = $data->slot_datetime;

$check = "SELECT id FROM time_slots WHERE master_id = :master_id AND slot_datetime = :slot_datetime";
$stmt = $conn->prepare($check);
$stmt->bindParam(':master_id', $master_id);
$stmt->bindParam(':slot_datetime', $slot_datetime);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    http_response_code(400);
    echo json_encode(["error" => "Такой слот уже существует"]);
    exit();
}

$query = "INSERT INTO time_slots (master_id, slot_datetime, is_available) VALUES (:master_id, :slot_datetime, 1)";
$stmt = $conn->prepare($query);
$stmt->bindParam(':master_id', $master_id);
$stmt->bindParam(':slot_datetime', $slot_datetime);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Слот добавлен"]);
} else {
    http_response_code(500);
    echo json_encode(["error" => "Ошибка добавления"]);
}
?>