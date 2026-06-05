<?php
// api/admin/reviews.php - Управление отзывами (админ)
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($user['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["error" => "Доступ запрещен"]);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $query = "SELECT r.*, 
              u_client.full_name as client_name,
              u_master.full_name as master_name,
              b.style_id, s.name as style_name,
              b.booking_datetime
              FROM reviews r
              JOIN bookings b ON r.booking_id = b.id
              JOIN clients c ON r.client_id = c.id
              JOIN users u_client ON c.id = u_client.id
              JOIN masters m ON b.master_id = m.id
              JOIN users u_master ON m.id = u_master.id
              JOIN styles s ON b.style_id = s.id
              ORDER BY r.created_at DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $reviews = $stmt->fetchAll();
    
    echo json_encode(["success" => true, "data" => $reviews]);
} elseif ($method === 'DELETE') {
    $data = json_decode(file_get_contents("php://input"));
    
    if (!isset($data->review_id)) {
        http_response_code(400);
        echo json_encode(["error" => "review_id обязателен"]);
        exit();
    }
    
    $query = "DELETE FROM reviews WHERE id = :review_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':review_id', $data->review_id);
    
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Отзыв удален"]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Ошибка при удалении"]);
    }
}
?>