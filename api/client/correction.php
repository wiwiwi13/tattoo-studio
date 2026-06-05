<?php
require_once '../config/db.php';
header('Content-Type: application/json');
$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($user['role'] !== 'client') {
    http_response_code(403);
    echo json_encode(["error" => "Доступ запрещен"]);
    exit();
}

$data = json_decode(file_get_contents("php://input"));

if (!isset($data->booking_id) || !isset($data->description)) {
    http_response_code(400);
    echo json_encode(["error" => "booking_id и description обязательны"]);
    exit();
}

$client_id = $user['user_id'];

$check = "SELECT b.id, b.master_id FROM bookings b 
          WHERE b.id = :booking_id AND b.client_id = :client_id AND b.status = 'completed'";
$stmt = $conn->prepare($check);
$stmt->bindParam(':booking_id', $data->booking_id);
$stmt->bindParam(':client_id', $client_id);
$stmt->execute();
$booking = $stmt->fetch();

if (!$booking) {
    http_response_code(403);
    echo json_encode(["error" => "Нельзя записаться на коррекцию этой записи"]);
    exit();
}

$query = "INSERT INTO correction_requests (booking_id, client_id, master_id, description, preferred_date, status, created_at) 
          VALUES (:booking_id, :client_id, :master_id, :description, :preferred_date, 'pending', NOW())";
$stmt = $conn->prepare($query);
$stmt->bindParam(':booking_id', $data->booking_id);
$stmt->bindParam(':client_id', $client_id);
$stmt->bindParam(':master_id', $booking['master_id']);
$stmt->bindParam(':description', $data->description);
$stmt->bindParam(':preferred_date', $data->preferred_date);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Заявка отправлена"]);
} else {
    http_response_code(500);
    echo json_encode(["error" => "Ошибка отправки"]);
}
?>