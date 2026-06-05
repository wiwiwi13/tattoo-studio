<?php
// api/client/profile.php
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

$query = "SELECT u.full_name, u.email, u.phone, u.avatar_url, 
          c.bonus_points, c.total_visits, c.total_spent
          FROM users u
          JOIN clients c ON u.id = c.id
          WHERE u.id = :client_id";

$stmt = $conn->prepare($query);
$stmt->bindParam(':client_id', $client_id);
$stmt->execute();
$profile = $stmt->fetch();

echo json_encode(["success" => true, "data" => $profile]);
?>