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

if (!isset($data->booking_id)) {
    http_response_code(400);
    echo json_encode(["error" => "booking_id обязателен"]);
    exit();
}

// Сначала удаляем связанный депозит
$deposit_query = "DELETE FROM deposits WHERE booking_id = :booking_id";
$deposit_stmt = $conn->prepare($deposit_query);
$deposit_stmt->bindParam(':booking_id', $data->booking_id);
$deposit_stmt->execute();

// Затем удаляем запись
$query = "DELETE FROM bookings WHERE id = :booking_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':booking_id', $data->booking_id);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Запись удалена"]);
} else {
    http_response_code(500);
    echo json_encode(["error" => "Ошибка при удалении записи"]);
}
?>