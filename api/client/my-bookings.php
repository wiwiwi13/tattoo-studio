<?php
// api/client/my-bookings.php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($user['role'] !== 'client') {
    http_response_code(403);
    echo json_encode(["error" => "Доступ запрещен"]);
    exit();
}

$client_id = $user['user_id'];

$query = "SELECT b.*, 
          u.full_name as master_name, 
          s.name as style_name,
          bp.name as body_part_name,
          d.amount as deposit_amount,
          d.paid_at as deposit_paid_at,
          CASE WHEN r.id IS NOT NULL THEN 1 ELSE 0 END as has_review
          FROM bookings b
          JOIN masters m ON b.master_id = m.id
          JOIN users u ON m.id = u.id
          JOIN styles s ON b.style_id = s.id
          JOIN body_parts bp ON b.body_part_id = bp.id
          LEFT JOIN deposits d ON b.id = d.booking_id
          LEFT JOIN reviews r ON b.id = r.booking_id
          WHERE b.client_id = :client_id
          ORDER BY b.booking_datetime DESC";

$stmt = $conn->prepare($query);
$stmt->bindParam(':client_id', $client_id);
$stmt->execute();
$bookings = $stmt->fetchAll();

foreach ($bookings as &$booking) {
    $booking['deposit_paid'] = !is_null($booking['deposit_paid_at']);
}

echo json_encode(["success" => true, "data" => $bookings]);
?>