<?php
// api/public/masters.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();

$master_id = isset($_GET['master_id']) ? $_GET['master_id'] : null;

if ($master_id) {
    $query = "SELECT m.*, u.full_name, u.email, u.phone, u.avatar_url
              FROM masters m 
              JOIN users u ON m.id = u.id 
              WHERE m.id = :master_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':master_id', $master_id);
} else {
    $query = "SELECT m.*, u.full_name, u.email, u.phone, u.avatar_url
              FROM masters m 
              JOIN users u ON m.id = u.id 
              ORDER BY u.full_name";
    $stmt = $conn->prepare($query);
}

$stmt->execute();
$masters = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(["success" => true, "data" => $masters]);
?>