<?php
// api/public/styles.php
require_once '../config/db.php';

$database = new Database();
$conn = $database->getConnection();

try {
    $query = "SELECT id, name FROM styles ORDER BY name";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $styles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(["success" => true, "data" => $styles]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "error" => $e->getMessage()]);
}
?>