<?php
require_once 'config/db.php';

$database = new Database();
$conn = $database->getConnection();

// Получаем параметры фильтрации
$master_id = isset($_GET['master_id']) ? $_GET['master_id'] : null;
$style_id = isset($_GET['style_id']) ? $_GET['style_id'] : null;
$body_part_id = isset($_GET['body_part_id']) ? $_GET['body_part_id'] : null;

$query = "SELECT p.*, 
          u.full_name as master_name, 
          s.name as style_name,
          bp.name as body_part_name
          FROM portfolio p
          JOIN masters m ON p.master_id = m.id
          JOIN users u ON m.id = u.id
          JOIN styles s ON p.style_id = s.id
          JOIN body_parts bp ON p.body_part_id = bp.id
          WHERE 1=1";

if ($master_id) {
    $query .= " AND p.master_id = :master_id";
}
if ($style_id) {
    $query .= " AND p.style_id = :style_id";
}
if ($body_part_id) {
    $query .= " AND p.body_part_id = :body_part_id";
}

$query .= " ORDER BY p.created_at DESC";

$stmt = $conn->prepare($query);

if ($master_id) {
    $stmt->bindParam(':master_id', $master_id);
}
if ($style_id) {
    $stmt->bindParam(':style_id', $style_id);
}
if ($body_part_id) {
    $stmt->bindParam(':body_part_id', $body_part_id);
}

$stmt->execute();
$portfolio = $stmt->fetchAll();

echo json_encode(["success" => true, "data" => $portfolio]);
?>