<?php
// api/master/reviews.php - Отзывы о мастере
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($user['role'] !== 'master') {
    http_response_code(403);
    echo json_encode(["error" => "Доступ запрещен"]);
    exit();
}

$master_id = $user['user_id'];

$query = "SELECT r.*, 
          u_client.full_name as client_name,
          b.style_id, s.name as style_name,
          b.booking_datetime
          FROM reviews r
          JOIN bookings b ON r.booking_id = b.id
          JOIN clients c ON r.client_id = c.id
          JOIN users u_client ON c.id = u_client.id
          JOIN styles s ON b.style_id = s.id
          WHERE b.master_id = :master_id
          ORDER BY r.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bindParam(':master_id', $master_id);
$stmt->execute();
$reviews = $stmt->fetchAll();

echo json_encode(["success" => true, "data" => $reviews]);
?>