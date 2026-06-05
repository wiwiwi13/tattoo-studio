<?php
// api/public/reviews.php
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

try {
    // Запрос к вашей БД
    $query = "SELECT r.*, 
              u.full_name as client_name,
              b.style_id, 
              s.name as style_name,
              b.booking_datetime
              FROM reviews r
              JOIN bookings b ON r.booking_id = b.id
              JOIN clients c ON r.client_id = c.id
              JOIN users u ON c.id = u.id
              LEFT JOIN styles s ON b.style_id = s.id
              ORDER BY r.created_at DESC
              LIMIT 10";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        "success" => true,
        "data" => $reviews
    ], JSON_UNESCAPED_UNICODE);
    
} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "error" => $e->getMessage(),
        "data" => []
    ]);
}
?>