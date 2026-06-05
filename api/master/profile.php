<?php
// api/master/profile.php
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

$query = "SELECT u.id, u.full_name, u.email, u.phone, u.avatar_url, 
          m.hourly_rate, m.specialization, m.bio,
          (SELECT COUNT(*) FROM portfolio WHERE master_id = m.id) as portfolio_count,
          (SELECT COUNT(*) FROM bookings WHERE master_id = m.id AND status = 'pending') as pending_bookings,
          (SELECT COUNT(*) FROM bookings WHERE master_id = m.id AND status = 'confirmed') as confirmed_bookings
          FROM users u
          JOIN masters m ON u.id = m.id
          WHERE u.id = :master_id";

$stmt = $conn->prepare($query);
$stmt->bindParam(':master_id', $master_id);
$stmt->execute();
$profile = $stmt->fetch();

echo json_encode(["success" => true, "data" => $profile]);
?>