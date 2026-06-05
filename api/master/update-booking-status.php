<?php
// api/master/update-booking-status.php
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

if (!isset($data->booking_id) || !isset($data->status)) {
    http_response_code(400);
    echo json_encode(["error" => "Недостаточно данных"]);
    exit();
}

$master_id = $user['user_id'];

$check = "SELECT id FROM bookings WHERE id = :booking_id AND master_id = :master_id";
$stmt = $conn->prepare($check);
$stmt->bindParam(':booking_id', $data->booking_id);
$stmt->bindParam(':master_id', $master_id);
$stmt->execute();

if ($stmt->rowCount() === 0) {
    http_response_code(403);
    echo json_encode(["error" => "Запись не найдена"]);
    exit();
}

$query = "UPDATE bookings SET status = :status WHERE id = :booking_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':status', $data->status);
$stmt->bindParam(':booking_id', $data->booking_id);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Статус обновлён"]);
} else {
    http_response_code(500);
    echo json_encode(["error" => "Ошибка обновления"]);
}
?>