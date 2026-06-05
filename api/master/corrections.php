<?php
// api/master/corrections.php
require_once '../config/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$user = verifyToken();

if ($user['role'] !== 'master') {
    http_response_code(403);
    echo json_encode(["error" => "Доступ запрещен"]);
    exit();
}

$master_id = $user['user_id'];

try {
    $query = "SELECT 
                cr.id,
                cr.booking_id,
                cr.client_id,
                cr.description,
                cr.preferred_date,
                cr.status,
                cr.created_at,
                COALESCE(u.full_name, 'Клиент') as client_name,
                b.booking_datetime as booking_date
              FROM correction_requests cr
              LEFT JOIN clients c ON cr.client_id = c.id
              LEFT JOIN users u ON c.id = u.id
              LEFT JOIN bookings b ON cr.booking_id = b.id
              WHERE cr.master_id = :master_id
              ORDER BY cr.created_at DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':master_id', $master_id, PDO::PARAM_INT);
    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(["success" => true, "data" => $requests]);
    
} catch (Exception $e) {
    echo json_encode(["success" => true, "data" => []]);
}
?>