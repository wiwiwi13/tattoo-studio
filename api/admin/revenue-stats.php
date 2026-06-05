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

$query = "SELECT DATE_FORMAT(booking_datetime, '%Y-%m') as month, SUM(estimated_price) as total
          FROM bookings WHERE status = 'completed' 
          GROUP BY month ORDER BY month DESC LIMIT 12";

$stmt = $conn->prepare($query);
$stmt->execute();
$data = $stmt->fetchAll();

echo json_encode(["success" => true, "data" => $data]);
?>