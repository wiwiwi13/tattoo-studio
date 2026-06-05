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

$query = "SELECT b.*, 
          uc.full_name as client_name,
          um.full_name as master_name,
          s.name as style_name,
          bp.name as body_part_name
          FROM bookings b
          JOIN clients c ON b.client_id = c.id
          JOIN users uc ON c.id = uc.id
          JOIN masters m ON b.master_id = m.id
          JOIN users um ON m.id = um.id
          JOIN styles s ON b.style_id = s.id
          JOIN body_parts bp ON b.body_part_id = bp.id
          ORDER BY b.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->execute();
$bookings = $stmt->fetchAll();

echo json_encode(["success" => true, "data" => $bookings]);
?>