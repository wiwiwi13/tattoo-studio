<?php
require_once 'config/db.php';

$database = new Database();
$conn = $database->getConnection();

$query = "SELECT * FROM body_parts ORDER BY name";
$stmt = $conn->prepare($query);
$stmt->execute();
$bodyParts = $stmt->fetchAll();

echo json_encode(["success" => true, "data" => $bodyParts]);
?>