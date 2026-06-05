<?php
// api/client/reviews.php - Оставление отзывов клиентом
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($user['role'] !== 'client') {
    http_response_code(403);
    echo json_encode(["error" => "Доступ запрещен"]);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$client_id = $user['user_id'];

if ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    
    if (!isset($data->booking_id) || !isset($data->rating) || !isset($data->comment)) {
        http_response_code(400);
        echo json_encode(["error" => "booking_id, rating, comment обязательны"]);
        exit();
    }
    
    // Проверяем, что запись принадлежит клиенту и выполнена
    $check = "SELECT b.id, b.estimated_price, b.master_id 
              FROM bookings b 
              WHERE b.id = :booking_id AND b.client_id = :client_id AND b.status = 'completed'";
    $stmt = $conn->prepare($check);
    $stmt->bindParam(':booking_id', $data->booking_id);
    $stmt->bindParam(':client_id', $client_id);
    $stmt->execute();
    $booking = $stmt->fetch();
    
    if (!$booking) {
        http_response_code(403);
        echo json_encode(["error" => "Нельзя оставить отзыв на эту запись. Запись должна быть выполнена."]);
        exit();
    }
    
    // Проверяем, не оставлял ли уже отзыв
    $checkReview = "SELECT id FROM reviews WHERE booking_id = :booking_id AND client_id = :client_id";
    $stmt = $conn->prepare($checkReview);
    $stmt->bindParam(':booking_id', $data->booking_id);
    $stmt->bindParam(':client_id', $client_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        // Обновляем существующий отзыв
        $query = "UPDATE reviews SET rating = :rating, comment = :comment, updated_at = NOW() 
                  WHERE booking_id = :booking_id AND client_id = :client_id";
    } else {
        // Создаем новый отзыв
        $query = "INSERT INTO reviews (booking_id, client_id, rating, comment, created_at) 
                  VALUES (:booking_id, :client_id, :rating, :comment, NOW())";
    }
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':booking_id', $data->booking_id);
    $stmt->bindParam(':client_id', $client_id);
    $stmt->bindParam(':rating', $data->rating);
    $stmt->bindParam(':comment', $data->comment);
    
    if ($stmt->execute()) {
        // Начисляем бонусные баллы за отзыв (если новый)
        if ($stmt->rowCount() > 0 && !isset($data->is_update)) {
            $bonus_query = "UPDATE clients SET bonus_points = bonus_points + 50 WHERE id = :client_id";
            $bonus_stmt = $conn->prepare($bonus_query);
            $bonus_stmt->bindParam(':client_id', $client_id);
            $bonus_stmt->execute();
        }
        
        echo json_encode(["success" => true, "message" => "Отзыв оставлен, +50 бонусов"]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Ошибка при сохранении отзыва"]);
    }
} elseif ($method === 'GET') {
    $booking_id = isset($_GET['booking_id']) ? $_GET['booking_id'] : null;
    
    if ($booking_id) {
        $query = "SELECT * FROM reviews WHERE booking_id = :booking_id AND client_id = :client_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':booking_id', $booking_id);
        $stmt->bindParam(':client_id', $client_id);
    } else {
        $query = "SELECT r.*, b.master_id, u.full_name as master_name, b.style_id, s.name as style_name
                  FROM reviews r
                  JOIN bookings b ON r.booking_id = b.id
                  JOIN users u ON b.master_id = u.id
                  JOIN styles s ON b.style_id = s.id
                  WHERE r.client_id = :client_id
                  ORDER BY r.created_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':client_id', $client_id);
    }
    
    $stmt->execute();
    $reviews = $stmt->fetchAll();
    
    echo json_encode(["success" => true, "data" => $reviews]);
}
?>