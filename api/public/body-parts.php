<?php
// api/public/body-parts.php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();

try {
    $query = "SELECT id, name, complexity_factor FROM body_parts ORDER BY name";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $bodyParts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(["success" => true, "data" => $bodyParts]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "error" => $e->getMessage()]);
}
?>