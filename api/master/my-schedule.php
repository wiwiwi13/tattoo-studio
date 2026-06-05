<?php
// api/master/my-schedule.php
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

$query = "SELECT b.*, u.full_name as client_name, u.phone as client_phone,
          s.name as style_name, bp.name as body_part_name
          FROM bookings b
          JOIN clients c ON b.client_id = c.id
          JOIN users u ON c.id = u.id
          JOIN styles s ON b.style_id = s.id
          JOIN body_parts bp ON b.body_part_id = bp.id
          WHERE b.master_id = :master_id AND b.status != 'cancelled'
          ORDER BY b.booking_datetime ASC";

$stmt = $conn->prepare($query);
$stmt->bindParam(':master_id', $master_id);
$stmt->execute();
$schedule = $stmt->fetchAll();

echo json_encode(["success" => true, "data" => $schedule]);
?>