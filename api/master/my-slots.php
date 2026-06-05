<?php
// api/master/my-slots.php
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

$query = "SELECT ts.*, 
          CASE WHEN b.id IS NOT NULL THEN 1 ELSE 0 END as is_booked
          FROM time_slots ts
          LEFT JOIN bookings b ON b.master_id = ts.master_id 
              AND DATE(b.booking_datetime) = DATE(ts.slot_datetime)
              AND TIME(b.booking_datetime) = TIME(ts.slot_datetime)
              AND b.status != 'cancelled'
          WHERE ts.master_id = :master_id
          ORDER BY ts.slot_datetime ASC";

$stmt = $conn->prepare($query);
$stmt->bindParam(':master_id', $master_id);
$stmt->execute();
$slots = $stmt->fetchAll();

foreach ($slots as &$slot) {
    $slot['is_available'] = $slot['is_available'] && !$slot['is_booked'];
}

echo json_encode(["success" => true, "data" => $slots]);
?>